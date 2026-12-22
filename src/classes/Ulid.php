<?php

declare(strict_types=1);

namespace yamaneyuta;

use yamaneyuta\Exception\InvalidHexException;
use yamaneyuta\Exception\InvalidTimeException;
use yamaneyuta\Exception\InvalidUlidException;
use yamaneyuta\Exception\InvalidUuidException;
use yamaneyuta\Exception\UlidOverflowException;

class Ulid
{
    /** @var int<0, 255>[] */
    private $ulid_bytes;

    const ULID_CHARS = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /** @var int */
    private static $prev_time = 0;
    /** @var int<0, 255>[]|null */
    private static $prev_random = null;

    /**
     * 最小サポートが PHP 7.0 のため明示的な null 許容型(?array)が使えず、
     * 代わりに暗黙的に null 許容な構文(array $x = null)は PHP 8.4 で非推奨のため、型は PHPDoc で表現する。
     * @param int<0, 255>[]|null $ulid_bytes
     * @throws UlidOverflowException 同一ミリ秒内の生成でランダム部が桁あふれした場合
     */
    public function __construct($ulid_bytes = null)
    {
        $this->init($ulid_bytes);
    }

    /**
     * インスタンスの初期化処理を行います。
     * @param int<0, 255>[]|null $ulid_bytes
     * @return void
     * @throws UlidOverflowException 同一ミリ秒内の生成でランダム部が桁あふれした場合
     */
    private function init($ulid_bytes = null)
    {
        $this->ulid_bytes = is_null($ulid_bytes) ? $this->createNewUlidBytes() : $ulid_bytes;
    }

    /**
     * ULIDのバイト配列を生成します。
     * @return int<0, 255>[]
     * @throws UlidOverflowException 同一ミリ秒内の生成でランダム部が桁あふれした場合
     */
    private function createNewUlidBytes(): array
    {
        // 現在時刻(ミリ秒単位)を取得
        $time = $this->getCurrentTime();

        if ($time === self::$prev_time && self::$prev_random !== null) {
            // 同一ミリ秒内での生成の場合は前回のランダム値をインクリメント
            $random = $this->incrementBytes(self::$prev_random);
        } else {
            // 下位10バイトのランダム値に相当する配列を作成
            $random = $this->createRandomBytes();
        }

        // static変数に今回の情報を保存
        self::$prev_time = $time;
        self::$prev_random = $random;

        // ULIDの上位6バイトに現在の時間を格納
        return array_merge(self::toTimeByteArray($time), $random);
    }

    /**
     * 下位10バイトのランダム値に相当する配列を作成します。
     * @return int<0, 255>[]
     */
    protected function createRandomBytes(): array
    {
        return self::toByteArray(random_bytes(10));
    }

    /**
     * 現在時刻(ミリ秒単位)を取得します。
     * @return int ミリ秒で取得した現在時刻を1000倍し、小数点以下を切り捨てた整数値
     */
    protected function getCurrentTime(): int
    {
        return (int)(microtime(true) * 1000);
    }

    /**
     * バイト配列をインクリメントします。
     * @param int<0, 255>[] $bytes
     * @return int<0, 255>[]
     * @throws UlidOverflowException 全ての桁からの繰り上げが発生した場合
     */
    private function incrementBytes(array $bytes): array
    {
        for ($i = count($bytes) - 1; $i >= 0; $i--) {
            $byte = $bytes[ $i ];
            if ($byte === 0xff) {
                // オーバーフローした桁は 0 にして上位桁へ繰り上げる
                $bytes[ $i ] = 0;
                continue;
            }
            $bytes[ $i ] = $byte + 1;
            return $bytes;
        }

        // 全ての桁からの繰り上げが発生した場合はエラー
        throw new UlidOverflowException('ULID increment overflow: random part has reached the maximum value.');
    }

    /**
     * @param string $value バイナリ文字列
     * @return int<0, 255>[]
     */
    private static function toByteArray(string $value): array
    {
        return array_map('ord', str_split($value));
    }

    /**
     * ミリ秒単位の時刻を上位6バイトのバイト配列に変換します。
     * @param int $time
     * @return int<0, 255>[]
     */
    private static function toTimeByteArray(int $time): array
    {
        $bytes = array();
        for ($i = 5; $i >= 0; $i--) {
            array_unshift($bytes, $time & 0xff);
            $time >>= 8;
        }
        return $bytes;
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * @return string ULID format.
     */
    public function toString(): string
    {
        $bytes = $this->ulid_bytes;

        $result      = '';
        $val         = 0;
        $remain_bits = 0;
        for ($i = count($bytes) - 1; $i >= 0; $i--) {
            $val         += $bytes[ $i ] << $remain_bits;
            $remain_bits += 8;
            while ($remain_bits >= 5) {
                $result       = self::ULID_CHARS[ $val & 0x1f ] . $result;
                $remain_bits -= 5;
                $val        >>= 5;
            }
        }
        if ($remain_bits > 0) {
            $result = self::ULID_CHARS[ $val & 0x1f ] . $result;
        }

        return $result;
    }

    /**
     * @return string Hex format.
     */
    public function toHex(): string
    {
        return bin2hex(implode('', array_map('chr', $this->ulid_bytes)));
    }

    /**
     * @return string UUID format.
     */
    public function toUuid(): string
    {
        $hex = str_pad($this->toHex(), 32, '0', STR_PAD_LEFT);
        return implode(
            '-',
            array(
                substr($hex, 0, 8),
                substr($hex, 8, 4),
                substr($hex, 12, 4),
                substr($hex, 16, 4),
                substr($hex, 20)
            )
        );
    }

    /**
     * @return int Unix time in milliseconds.
     */
    public function getTimeMs(): int
    {
        $val = 0;
        for ($i = 0; $i < 6; $i++) {
            $val <<= 8;
            $val  += $this->ulid_bytes[ $i ];
        }
        return $val;
    }

    /**
     * @return float Unix time.
     */
    public function getTime(): float
    {
        return $this->getTimeMs() / 1000;
    }

    /**
     * @return self 下位10バイト(ランダム部)を0x00にしたインスタンスを返します。
     */
    public function withMinRandomness(): self
    {
        return $this->withRandomness(0x00);
    }

    /**
     * @return self 下位10バイト(ランダム部)を0xFFにしたインスタンスを返します。
     */
    public function withMaxRandomness(): self
    {
        return $this->withRandomness(0xff);
    }

    /**
     * @param int<0, 255> $byte
     * @return self
     */
    private function withRandomness(int $byte): self
    {
        $time_bytes = array_slice($this->ulid_bytes, 0, 6);
        return new self(array_merge($time_bytes, array_fill(0, 10, $byte)));
    }

    /**
     * 指定したミリ秒単位の時刻からULIDを生成します。
     * @param int $time_ms ミリ秒単位のUnixタイムスタンプ
     * @return self
     * @throws InvalidTimeException 時刻がULIDで扱える範囲外の場合
     */
    public static function fromTimeMs(int $time_ms): self
    {
        if ($time_ms < 0 || $time_ms > 0xffffffffffff) {
            throw new InvalidTimeException(
                'Invalid time format: expected 0 to 281474976710655, got ' . $time_ms . '.'
            );
        }
        return new self(array_merge(self::toTimeByteArray($time_ms), self::toByteArray(random_bytes(10))));
    }

    /**
     * @param string $value ULID format.
     * @return Ulid
     * @throws InvalidUlidException ULID形式として不正な文字列の場合
     */
    public static function from(string $value): self
    {
        return self::fromUlid($value);
    }

    /**
     * 大文字小文字を区別してULID形式の文字列かどうかを判定します。
     * @param string $value
     * @return bool
     */
    public static function isValid(string $value): bool
    {
        return preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $value) === 1;
    }

    /**
     * @param string $value
     * @return self
     * @throws InvalidUlidException ULID形式として不正な文字列の場合
     */
    private static function fromUlid(string $value): self
    {
        if (strlen($value) !== 26) {
            throw new InvalidUlidException(
                'Invalid ULID format: expected 26 characters, got ' . strlen($value) . '.'
            );
        }

        $chars = str_split(strtoupper($value));
        $bytes = array();
        $val   = 0;
        $bits  = 0;
        for ($i = 25; $i >= 0; $i--) {
            $char = $chars[ $i ];
            $idx  = strpos(self::ULID_CHARS, $char);
            if (false === $idx) {
                throw new InvalidUlidException(
                    'Invalid ULID format: unexpected character "' . $char . '" at position ' . $i . '.'
                );
            }
            $val  += $idx << $bits;
            $bits += 5;
            if ($bits >= 8) {
                array_unshift($bytes, $val & 0xff);
                $val >>= 8;
                $bits -= 8;
            }
        }

        // ULIDで扱えない範囲の値が指定された場合はエラー
        if ($val > 0) {
            throw new InvalidUlidException(
                'Invalid ULID format: value exceeds the maximum ULID value.'
            );
        }

        return new self($bytes);
    }

    /**
     * @param string $value
     * @return self
     * @throws InvalidUuidException UUID形式として不正な文字列の場合
     */
    public static function fromUuid(string $value): self
    {
        $format = '/^([0-9a-f]{8})-([0-9a-f]{4})-([0-9a-f]{4})-([0-9a-f]{4})-([0-9a-f]{12})$/';
        if (! preg_match($format, strtolower($value))) {
            throw new InvalidUuidException(
                'Invalid UUID format: expected 8-4-4-4-12 hexadecimal format.'
            );
        }
        return self::fromHex(str_replace('-', '', $value));
    }

    /**
     * @param string $value
     * @return self
     * @throws InvalidHexException 16進数として不正な文字列の場合
     */
    public static function fromHex(string $value): self
    {
        // `0x`が付いている場合は削除
        if (0 === strpos($value, '0x')) {
            $value = substr($value, 2);
        }
        // 32文字未満の場合は32文字になるように0埋め
        $value = str_pad($value, 32, '0', STR_PAD_LEFT);

        // フォーマットチェック
        if (! preg_match('/^[0-9a-f]{32}$/', strtolower($value))) {
            throw new InvalidHexException(
                'Invalid hex format: expected up to 32 hexadecimal characters.'
            );
        }
        $bytes = hex2bin($value);
        if (false === $bytes) {
            throw new InvalidHexException('Invalid hex format: failed to decode hex string.');
        }
        return new self(self::toByteArray($bytes));
    }
}

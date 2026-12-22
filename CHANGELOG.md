# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-22

### Added

- `Ulid::fromTimeMs()` を追加。指定したミリ秒単位の時刻で ULID を生成します。
- `Ulid::getTimeMs()` を追加。ミリ秒単位のタイムスタンプを返します。
- `Ulid::withMinRandomness()` を追加。下位 10 バイトのランダム部を `0x00` にしたインスタンスを返します。
- `Ulid::withMaxRandomness()` を追加。下位 10 バイトのランダム部を `0xFF` にしたインスタンスを返します。
- `Ulid::isValid()` を追加。大文字小文字を区別して ULID 形式の文字列かどうかを判定します。

### Removed

- **BREAKING:** `Ulid::from()` が UUID や 16 進数文字列を受け付ける機能を削除。`Ulid::from()` は ULID 文字列専用になり、ULID 形式以外の文字列は `InvalidUlidException` を投げます。UUID や 16 進数から生成する場合は `Ulid::fromUuid()` / `Ulid::fromHex()` を使用してください。

### Changed

- `Ulid::fromUuid()` と `Ulid::fromHex()` を public に変更。
- 不正な値に対して投げる例外を `yamaneyuta\Exception` 名前空間の専用の例外クラスに変更。`InvalidUlidException` / `InvalidUuidException` / `InvalidHexException` / `InvalidTimeException` / `UlidOverflowException` を追加し、例外メッセージに原因の詳細を含めるようにしました。

## [1.1.0] - 2026-11-22

### Added

- PHP 8.4 / 8.5 / 8.6 に対応。

### Changed

- `Ulid::__construct()` の引数の型宣言を削除し、型を PHPDoc で表現するように変更（PHP 8.4 で非推奨となった暗黙的な null 許容を回避するため）。

## [1.0.0] - 2024-04-26

### Added

- 同一ミリ秒内で生成した場合でも単調増加するように変更。

[2.0.0]: https://github.com/yamaneyuta/php-ulid/compare/v1.1.0...v2.0.0
[1.1.0]: https://github.com/yamaneyuta/php-ulid/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/yamaneyuta/php-ulid/compare/v0.2.1...v1.0.0
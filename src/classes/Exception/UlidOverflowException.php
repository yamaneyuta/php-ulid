<?php

declare(strict_types=1);

namespace yamaneyuta\Exception;

/**
 * 同一ミリ秒内の生成でランダム部が桁あふれした場合に投げられる例外。
 */
class UlidOverflowException extends \OverflowException
{
}

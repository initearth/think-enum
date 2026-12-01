<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Contracts;

/**
 * 提供枚举实例间的比较能力。
 */
interface ComparableEnum
{
    /**
     * 与另一个枚举实例比较；跨枚举比较返回 false。
     */
    public function is(\BackedEnum $enum): bool;

    /**
     * is() 的否定形式。
     */
    public function isNot(\BackedEnum $enum): bool;

    /**
     * @param list<\BackedEnum> $enums
     */
    public function isAny(array $enums): bool;
}

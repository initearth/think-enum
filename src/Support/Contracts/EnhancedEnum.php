<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Contracts;

/**
 * 枚举增强聚合契约，由 {@see \Initearth\ThinkEnum\Support\Traits\EnumEnhance} 提供实现。
 *
 * 本接口只做能力组合；实现此接口的枚举必须是 int 或 string backed，unit enum 不受支持。
 */
interface EnhancedEnum extends \BackedEnum, ComparableEnum, DescribableEnum, ExportableEnum, ResolvableEnum
{
}

<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Integration;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;

/**
 * 在模型的 initialize() 中调用 initializeEnumCast()，
 * 让 EnhancedEnum 字段在读取时输出 description()。
 *
 * @phpstan-require-extends \think\Model
 */
trait EnumModelCast
{
    /**
     * 兼容旧调用；实际转换在 getAttr() 中按实例类型完成。
     */
    public function initializeEnumCast(): void
    {
    }

    /**
     * 仅转换本包增强枚举，原生 BackedEnum 字段保持原值。
     *
     * @return mixed
     */
    public function getAttr(string $name)
    {
        $value = parent::getAttr($name);

        return $value instanceof EnhancedEnum ? $value->description() : $value;
    }
}

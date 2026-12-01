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
     * 兼容旧调用；转换已在 get() 与 toArray() 中按实例类型完成。
     */
    public function initializeEnumCast(): void
    {
    }

    /**
     * 覆盖属性读取，兼容 $model->field、get() 与 getAttr()。
     *
     * @return mixed
     */
    public function get(string $name, bool $attr = true)
    {
        return self::convertEnumDescription(parent::get($name, $attr));
    }

    /**
     * 覆盖数组与 JSON 序列化输出。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        /** @var array<string, mixed> $data */
        $data = parent::toArray();

        foreach ($data as $key => $value) {
            $data[$key] = self::convertEnumDescription($value);
        }

        return $data;
    }

    private static function convertEnumDescription(mixed $value): mixed
    {
        return $value instanceof EnhancedEnum ? $value->description() : $value;
    }
}

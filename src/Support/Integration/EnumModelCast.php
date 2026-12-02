<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Integration;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;

/**
 * 用法：在模型中实现 enumDescriptionResolver()，从构造器注入的描述解析器返回。
 *
 * @phpstan-require-extends \think\Model
 */
trait EnumModelCast
{
    /**
     * 兼容旧调用的空实现；不再需要手工初始化。
     */
    #[\Deprecated(
        since: '8.1.0',
        message: 'EnumModelCast no longer requires initialization; remove initializeEnumCast().',
    )]
    public function initializeEnumCast(): void
    {
    }

    abstract protected function enumDescriptionResolver(): EnumDescriptionResolver;

    /**
     * 覆盖属性读取，兼容 $model->field、get() 与 getAttr()。
     *
     * @return array<array-key, bool|float|int|object|string|null>|bool|float|int|object|string|null
     */
    public function get(string $name, bool $attr = true): array|bool|float|int|object|string|null
    {
        return self::convertEnumDescription(
            parent::get($name, $attr),
            $this->enumDescriptionResolver()
        );
    }

    /**
     * 覆盖数组与 JSON 序列化输出。
     *
     * @return array<string, array<array-key, bool|float|int|object|string|null>|bool|float|int|object|string|null>
     */
    public function toArray(): array
    {
        /** @var array<string, array<array-key, bool|float|int|object|string|null>|bool|float|int|object|string|null> $data */
        $data = parent::toArray();
        $resolver = $this->enumDescriptionResolver();

        foreach ($data as $key => $value) {
            $data[$key] = self::convertEnumDescription($value, $resolver);
        }

        return $data;
    }

    /**
     * @param array<array-key, bool|float|int|object|string|null>|bool|float|int|object|string|null $value
     *
     * @return array<array-key, bool|float|int|object|string|null>|bool|float|int|object|string|null
     */
    private static function convertEnumDescription(
        array|bool|float|int|object|string|null $value,
        EnumDescriptionResolver $descriptions,
    ): array|bool|float|int|object|string|null {
        return $value instanceof EnhancedEnum ? $descriptions->describe($value) : $value;
    }
}

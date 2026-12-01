<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\contracts;

use Initearth\enum\think\support\enums\ResolveMode;
use Initearth\enum\think\support\exception\DuplicateValueException;

/**
 * 枚举增强契约，由 {@see \Initearth\enum\think\support\traits\EnumEnhance} 提供实现。
 *
 * 实现此接口的枚举必须是 int 或 string backed；unit enum 不受支持。
 */
interface EnhancedEnum extends \BackedEnum
{
    /**
     * 返回当前 case 的描述文案，未配置翻译时回退为根据 name 生成的文案。
     *
     * @param string $localizationGroup 语言包分组名，默认 `enums`
     */
    public function description(string $localizationGroup = 'enums'): string;

    /**
     * 清空当前枚举类的描述缓存。
     */
    public static function clearDescriptionCache(): void;

    /**
     * 与另一个枚举实例比较；跨枚举比较返回 false。
     */
    public function is(\BackedEnum $enum): bool;

    /**
     * is() 的否定形式。
     */
    public function isNot(\BackedEnum $enum): bool;

    /**
     * 判断当前 case 是否属于给定集合。
     *
     * @param list<\BackedEnum> $enums 待比较的枚举实例列表
     */
    public function isAny(array $enums): bool;

    /**
     * 返回全部 case 的名称，顺序与定义一致。
     *
     * @return list<string>
     */
    public static function names(): array;

    /**
     * 返回全部 case 的 backing value，顺序与定义一致。
     *
     * @return list<int|string>
     */
    public static function values(): array;

    /**
     * 判断是否存在指定名称的 case，始终区分大小写。
     */
    public static function hasName(string $name): bool;

    /**
     * 严格按类型判断是否存在指定 backing value；歧义值返回 false。
     */
    public static function hasValue(int|string $value): bool;

    /**
     * 判断给定值是否对应多个 case。
     */
    public static function hasAmbiguousValue(int|string $value): bool;

    /**
     * 自检入口，存在重复 backing value 时抛出异常。
     *
     * @throws DuplicateValueException
     */
    public static function assertUniqueValues(): void;

    /**
     * 按名称查找 case，未找到返回 null。
     */
    public static function tryFromName(string $name): ?static;

    /**
     * 严格按类型查找 case，未找到或存在歧义时返回 null。
     */
    public static function tryFromValue(int|string $value): ?static;

    /**
     * 先按名称、再按值查找 case，未找到或存在歧义时返回 null。
     */
    public static function tryGuess(int|string $key): ?static;

    /**
     * 按名称实例化 case。
     *
     * @throws \ValueError 名称不存在时抛出
     */
    public static function fromName(string $name): static;

    /**
     * 严格按类型实例化 case。
     *
     * @throws \ValueError            值不存在时抛出
     * @throws DuplicateValueException 值存在歧义时抛出
     */
    public static function fromValue(int|string $value): static;

    /**
     * 先按名称、再按值实例化 case，名称优先。
     *
     * @throws \ValueError            未匹配时抛出
     * @throws DuplicateValueException 值存在歧义时抛出
     */
    public static function guess(int|string $key): static;

    /**
     * 按指定模式查找 case，未匹配时返回 null。
     */
    public static function tryResolve(int|string $key, ResolveMode $mode = ResolveMode::AUTO): ?static;

    /**
     * tryResolve() 的异常版本，未匹配时抛出 \ValueError。
     *
     * @throws \ValueError            未匹配或 NAME 模式收到非字符串时抛出
     * @throws DuplicateValueException 值存在歧义时抛出
     */
    public static function resolve(int|string $key, ResolveMode $mode = ResolveMode::AUTO): static;

    /**
     * 批量按 backing value 实例化，非法值会聚合后一次性报告。
     *
     * @param list<int|string> $values 待实例化的值列表
     *
     * @return list<static>
     *
     * @throws \ValueError            存在非法值时抛出
     * @throws DuplicateValueException 值存在歧义时抛出
     */
    public static function fromValues(array $values): array;

    /**
     * 按 backing value 建立 case 映射，歧义值会被跳过。
     *
     * @return array<int|string, static>
     */
    public static function map(): array;

    /**
     * 返回 case 名称到描述的映射。
     *
     * @return array<string, string>
     */
    public static function labels(string $localizationGroup = 'enums'): array;

    /**
     * 返回适合文档展示的 case 明细列表。
     *
     * @return list<array{name: string, value: int|string, description: string}>
     */
    public static function toArray(string $localizationGroup = 'enums'): array;

    /**
     * 返回适合前端组件使用的 label/value 列表。
     *
     * @return list<array{label: string, value: int|string}>
     */
    public static function options(string $localizationGroup = 'enums'): array;

    /**
     * 返回 backing value 到描述的映射；纯数字字符串键会被 PHP 转为整数。
     *
     * @return array<int|string, string>
     *
     * @throws DuplicateValueException 存在重复值时抛出
     */
    public static function toSelectArray(string $localizationGroup = 'enums'): array;
}

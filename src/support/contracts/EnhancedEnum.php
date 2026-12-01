<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\contracts;

use Initearth\enum\think\support\enums\ResolveMode;

/**
 * 枚举增强契约，由 EnumEnhance trait 提供实现。
 */
interface EnhancedEnum extends \BackedEnum
{
    public function description(string $localizationGroup = 'enums'): string;

    public static function clearDescriptionCache(): void;

    public function is(\BackedEnum $enum): bool;

    public function isNot(\BackedEnum $enum): bool;

    /**
     * @param list<\BackedEnum> $enums
     */
    public function isAny(array $enums): bool;

    /**
     * @return list<string>
     */
    public static function names(): array;

    /**
     * @return list<int|string>
     */
    public static function values(): array;

    public static function hasName(string $name): bool;

    public static function hasValue(int|string $value): bool;

    public static function hasAmbiguousValue(int|string $value): bool;

    public static function assertUniqueValues(): void;

    public static function tryFromName(string $name): ?static;

    public static function tryFromValue(int|string $value): ?static;

    public static function tryGuess(int|string $key): ?static;

    public static function fromName(string $name): static;

    public static function fromValue(int|string $value): static;

    public static function guess(int|string $key): static;

    public static function tryResolve(int|string $key, ResolveMode $mode = ResolveMode::AUTO): ?static;

    public static function resolve(int|string $key, ResolveMode $mode = ResolveMode::AUTO): static;

    /**
     * @param list<int|string> $values
     *
     * @return list<static>
     */
    public static function fromValues(array $values): array;

    /**
     * @return array<int|string, static>
     */
    public static function map(): array;

    /**
     * @return array<string, string>
     */
    public static function labels(string $localizationGroup = 'enums'): array;

    /**
     * @return list<array{name: string, value: int|string, description: string}>
     */
    public static function toArray(string $localizationGroup = 'enums'): array;

    /**
     * @return list<array{label: string, value: int|string}>
     */
    public static function options(string $localizationGroup = 'enums'): array;

    /**
     * @return array<int|string, string>
     */
    public static function toSelectArray(string $localizationGroup = 'enums'): array;
}

<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Contracts;

use Initearth\ThinkEnum\Support\Enums\ResolveMode;
use Initearth\ThinkEnum\Support\Exception\DuplicateValueException;

/**
 * 提供枚举 case 的查找、严格实例化与自检能力。
 */
interface ResolvableEnum
{
    public static function hasName(string $name): bool;

    public static function hasValue(int|string $value): bool;

    public static function hasAmbiguousValue(int|string $value): bool;

    /**
     * @throws DuplicateValueException
     */
    public static function assertUniqueValues(): void;

    public static function tryFromName(string $name): ?static;

    public static function tryFromValue(int|string $value): ?static;

    public static function tryGuess(int|string $key): ?static;

    /**
     * @throws \ValueError
     */
    public static function fromName(string $name): static;

    /**
     * @throws \ValueError
     * @throws DuplicateValueException
     */
    public static function fromValue(int|string $value): static;

    /**
     * @throws \ValueError
     * @throws DuplicateValueException
     */
    public static function guess(int|string $key): static;

    public static function tryResolve(int|string $key, ResolveMode $mode = ResolveMode::AUTO): ?static;

    /**
     * @throws \ValueError
     * @throws DuplicateValueException
     */
    public static function resolve(int|string $key, ResolveMode $mode = ResolveMode::AUTO): static;

    /**
     * @param list<bool|float|int|object|string|null> $values
     *
     * @return list<static>
     *
     * @throws \ValueError
     * @throws DuplicateValueException
     */
    public static function fromValues(array $values): array;
}

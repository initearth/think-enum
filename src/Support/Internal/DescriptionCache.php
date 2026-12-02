<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Internal;

/**
 * 枚举描述缓存。枚举本身不允许声明属性，因此缓存按类名存放在独立类中。
 * 采用 LRU 淘汰，避免长驻进程反复切换语言时无限增长。
 *
 * @internal
 */
final class DescriptionCache
{
    private const int DEFAULT_MAX_ENTRIES = 256;

    private static int $maxEntries = self::DEFAULT_MAX_ENTRIES;

    /** @var array<string, string> */
    private static array $cache = [];

    public static function get(string $enumClass, string $key): ?string
    {
        $fullKey = $enumClass . "\0" . $key;
        if (!isset(self::$cache[$fullKey])) {
            return null;
        }

        $value = self::$cache[$fullKey];
        unset(self::$cache[$fullKey]);
        self::$cache[$fullKey] = $value;

        return $value;
    }

    public static function set(string $enumClass, string $key, string $description): void
    {
        $fullKey = $enumClass . "\0" . $key;
        unset(self::$cache[$fullKey]);
        self::$cache[$fullKey] = $description;

        self::trim();
    }

    /**
     * 调整容量；缩小容量时立即淘汰最旧条目。
     */
    public static function configure(int $maxEntries): void
    {
        if ($maxEntries < 1) {
            throw new \InvalidArgumentException('Description cache capacity must be at least 1');
        }

        self::$maxEntries = $maxEntries;
        self::trim();
    }

    public static function maxEntries(): int
    {
        return self::$maxEntries;
    }

    private static function trim(): void
    {
        if (count(self::$cache) > self::$maxEntries) {
            self::$cache = array_slice(self::$cache, -self::$maxEntries, null, true);
        }
    }

    public static function clear(string $enumClass): void
    {
        $prefix = $enumClass . "\0";
        foreach (array_keys(self::$cache) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset(self::$cache[$key]);
            }
        }
    }

    public static function clearAll(): void
    {
        self::$cache = [];
    }

    public static function count(): int
    {
        return count(self::$cache);
    }
}

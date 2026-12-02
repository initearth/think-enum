<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\I18n;

/**
 * 枚举描述缓存。实例级状态，可随请求生命周期创建与销毁。
 *
 * @internal
 */
final class DescriptionCache
{
    private const int DEFAULT_MAX_ENTRIES = 256;

    /** @var array<string, string> */
    private array $entries = [];

    private int $capacity = self::DEFAULT_MAX_ENTRIES;

    public private(set) int $maxEntries {
        get => $this->capacity;
        set {
            if ($value < 1) {
                throw new \InvalidArgumentException('Description cache capacity must be at least 1');
            }

            $this->capacity = $value;
            $this->trim();
        }
    }

    public int $count {
        get => count($this->entries);
    }

    public function __construct(int $maxEntries = self::DEFAULT_MAX_ENTRIES)
    {
        $this->maxEntries = $maxEntries;
    }

    public function get(string $enumClass, string $key): ?string
    {
        $fullKey = $this->fullKey($enumClass, $key);
        if (!isset($this->entries[$fullKey])) {
            return null;
        }

        $value = $this->entries[$fullKey];
        unset($this->entries[$fullKey]);
        $this->entries[$fullKey] = $value;

        return $value;
    }

    public function set(string $enumClass, string $key, string $description): void
    {
        $fullKey = $this->fullKey($enumClass, $key);
        unset($this->entries[$fullKey]);
        $this->entries[$fullKey] = $description;

        $this->trim();
    }

    public function clear(string $enumClass): void
    {
        $prefix = $enumClass . "\0";
        foreach (array_keys($this->entries) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset($this->entries[$key]);
            }
        }
    }

    public function clearAll(): void
    {
        $this->entries = [];
    }

    private function fullKey(string $enumClass, string $key): string
    {
        return $enumClass . "\0" . $key;
    }

    private function trim(): void
    {
        if ($this->count > $this->capacity) {
            $this->entries = array_slice($this->entries, -$this->capacity, null, true);
        }
    }
}

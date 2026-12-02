<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\I18n;

use BackedEnum;
use Initearth\ThinkEnum\Support\Contracts\DescribableEnum;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\Key\EnumTranslationKey;

/**
 * 枚举描述解析器：翻译来源与缓存均由构造器注入，不保留请求级全局状态。
 */
final class EnumDescriptionResolver
{
    public function __construct(
        private readonly TranslationProvider $provider,
        private readonly DescriptionCache $cache,
    ) {
    }

    /**
     * 翻译来源命名空间，作为派生缓存键使用。
     */
    public string $namespace {
        get => $this->provider->identity() . '|' . $this->provider->cacheKey();
    }

    /**
     * @param array<int|string, string> $defaultMessages
     */
    public function describe(
        BackedEnum&DescribableEnum $case,
        string $localizationGroup = DescribableEnum::DEFAULT_LOCALIZATION_GROUP,
        array $defaultMessages = [],
    ): string {
        $key = $this->cacheKey($case, $localizationGroup);
        $cached = $this->cache->get($case::class, $key);
        if ($cached !== null) {
            return $cached;
        }

        $description = $this->translate($case, $localizationGroup, $defaultMessages)
            ?? self::fallback($case);

        $this->cache->set($case::class, $key, $description);

        return $description;
    }

    public function cacheKey(BackedEnum&DescribableEnum $case, string $localizationGroup): string
    {
        return implode('|', [
            $this->namespace,
            strtolower($localizationGroup),
            EnumTranslationKey::forCase($case, $localizationGroup),
        ]);
    }

    /**
     * @param class-string $enumClass
     */
    public function forgetEnum(string $enumClass): void
    {
        $this->cache->clear($enumClass);
    }

    public function clear(): void
    {
        $this->cache->clearAll();
    }

    public static function fallback(BackedEnum $case): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $case->name)));
    }

    /**
     * @param array<int|string, string> $defaultMessages
     */
    private function translate(
        BackedEnum $case,
        string $localizationGroup,
        array $defaultMessages,
    ): ?string {
        $key = EnumTranslationKey::forCase($case, $localizationGroup);
        $translated = self::normalize($this->provider->translate($key));
        if ($translated !== null && $translated !== $key) {
            return $translated;
        }

        return self::normalize($defaultMessages[$case->value] ?? null)
            ?? self::normalize($defaultMessages[EnumTranslationKey::valueKey($case->value)] ?? null);
    }

    private static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return $value;
    }
}

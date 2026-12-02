<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\I18n;

use BackedEnum;
use Initearth\ThinkEnum\Support\Contracts\DescribableEnum;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\Key\EnumTranslationKey;

final class EnumDescriptionResolver
{
    /**
     * @param array<int|string, string> $defaultMessages
     */
    public static function resolve(
        BackedEnum $case,
        string $localizationGroup = DescribableEnum::DEFAULT_LOCALIZATION_GROUP,
        ?TranslationProvider $provider = null,
        array $defaultMessages = [],
    ): string {
        return self::translate($case, $localizationGroup, $provider, $defaultMessages)
            ?? self::fallback($case);
    }

    /**
     * @param array<int|string, string> $defaultMessages
     */
    public static function translate(
        BackedEnum $case,
        string $localizationGroup = DescribableEnum::DEFAULT_LOCALIZATION_GROUP,
        ?TranslationProvider $provider = null,
        array $defaultMessages = [],
    ): ?string {
        $provider ??= TranslationProviderRegistry::get();
        $key = EnumTranslationKey::forCase($case, $localizationGroup);

        $translated = self::normalize($provider->translate($key));
        if ($translated !== null && $translated !== $key) {
            return $translated;
        }

        return self::normalize($defaultMessages[$case->value] ?? null)
            ?? self::normalize($defaultMessages[EnumTranslationKey::valueKey($case->value)] ?? null);
    }

    public static function cacheKey(
        BackedEnum $case,
        string $localizationGroup,
        TranslationProvider $provider,
    ): string {
        return implode('|', [
            (string) TranslationProviderRegistry::generation(),
            $provider->identity(),
            $provider->cacheKey(),
            strtolower($localizationGroup),
            EnumTranslationKey::forCase($case, $localizationGroup),
        ]);
    }

    public static function fallback(BackedEnum $case): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $case->name)));
    }

    private static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return $value;
    }
}

<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum CaseSensitiveValueEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case DRAFT = 'Draft';
    case PUBLISHED = 'draft';

    protected function translationProvider(): TranslationProvider
    {
        return new CallbackTranslationProvider(static fn (string $key): ?string => match (true) {
            str_ends_with($key, ':Draft') => '草稿',
            str_ends_with($key, ':draft') => '已发布',
            default                       => null,
        });
    }
}

<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\contracts\EnhancedEnum;
use Initearth\enum\think\support\contracts\TranslationProvider;
use Initearth\enum\think\support\traits\EnumEnhance;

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

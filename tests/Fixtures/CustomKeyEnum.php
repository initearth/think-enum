<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\contracts\EnhancedEnum;
use Initearth\enum\think\support\contracts\TranslationProvider;
use Initearth\enum\think\support\traits\EnumEnhance;

enum CustomKeyEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case ACTIVE = 'active';

    protected function translationProvider(): TranslationProvider
    {
        return new CallbackTranslationProvider(static fn (string $key): ?string => str_ends_with($key, ':active') ? '启用' : null);
    }
}

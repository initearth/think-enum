<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\contracts\EnhancedEnum;
use Initearth\enum\think\support\contracts\TranslationProvider;
use Initearth\enum\think\support\traits\EnumEnhance;

enum TestIntEnum: int implements EnhancedEnum
{
    use EnumEnhance;

    case ADMIN = 0;
    case MODERATOR = 1;
    case SUBSCRIBER = 2;

    protected function translationProvider(): TranslationProvider
    {
        return new CallbackTranslationProvider(static fn (string $key): ?string => [
            'enums.' . self::class . '.i:0' => '管理员',
            'enums.' . self::class . '.i:1' => '主持人',
            'enums.' . self::class . '.i:2' => '订阅用户',
        ][$key] ?? null);
    }
}

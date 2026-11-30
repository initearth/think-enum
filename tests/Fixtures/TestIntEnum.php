<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhance;

enum TestIntEnum: int
{
    use EnumEnhance;

    case ADMIN = 0;
    case MODERATOR = 1;
    case SUBSCRIBER = 2;

    protected function translate(string $key): ?string
    {
        return [
            'enums.' . self::class . '.i:0' => '管理员',
            'enums.' . self::class . '.i:1' => '主持人',
            'enums.' . self::class . '.i:2' => '订阅用户',
        ][$key] ?? null;
    }
}

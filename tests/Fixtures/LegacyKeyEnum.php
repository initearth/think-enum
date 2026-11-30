<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhance;

enum LegacyKeyEnum: string
{
    use EnumEnhance;

    case ACTIVE = 'Active';

    protected function translate(string $key): ?string
    {
        return $key === 'enums.' . strtolower(self::class . '.Active')
            ? '旧版翻译'
            : null;
    }
}

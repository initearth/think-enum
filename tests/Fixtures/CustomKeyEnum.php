<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhance;

enum CustomKeyEnum: string
{
    use EnumEnhance;

    case ACTIVE = 'active';

    protected function translate(string $key): ?string
    {
        return str_ends_with($key, ':active') ? '启用' : null;
    }
}

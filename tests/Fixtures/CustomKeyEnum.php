<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhanceCore;

enum CustomKeyEnum: string
{
    use EnumEnhanceCore;

    case ACTIVE = 'active';

    protected function translate(string $key): ?string
    {
        return str_ends_with($key, ':active') ? '启用' : null;
    }
}

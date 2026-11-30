<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhanceCore;

enum EmptyTranslationEnum: string
{
    use EnumEnhanceCore;

    case ACTIVE = 'active';

    protected function translate(string $key): ?string
    {
        return str_contains($key, '.') ? '' : null;
    }
}

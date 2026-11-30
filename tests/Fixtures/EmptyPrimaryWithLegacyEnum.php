<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhance;

enum EmptyPrimaryWithLegacyEnum: string
{
    use EnumEnhance;

    case ACTIVE = 'active';

    protected function translate(string $key): ?string
    {
        return match (true) {
            str_contains($key, ':') => '',
            str_contains($key, '.') => '旧键兜底',
            default                 => null,
        };
    }
}

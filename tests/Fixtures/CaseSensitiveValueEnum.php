<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhance;

enum CaseSensitiveValueEnum: string
{
    use EnumEnhance;

    case DRAFT = 'Draft';
    case PUBLISHED = 'draft';

    protected function translate(string $key): ?string
    {
        return match (true) {
            str_ends_with($key, ':Draft') => '草稿',
            str_ends_with($key, ':draft') => '已发布',
            default                       => null,
        };
    }
}

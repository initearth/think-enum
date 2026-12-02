<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum CaseSensitiveValueEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case DRAFT = 'Draft';
    case PUBLISHED = 'draft';
}

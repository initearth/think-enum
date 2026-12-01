<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\contracts\EnhancedEnum;
use Initearth\enum\think\support\traits\EnumEnhance;

enum DuplicateStringValueEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case FIRST = '1';
    case SECOND = '1';
}

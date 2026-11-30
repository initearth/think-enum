<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhance;

enum NumericStringEnum: string
{
    use EnumEnhance;

    case ONE = '1';
    case LEAD = '01';
}

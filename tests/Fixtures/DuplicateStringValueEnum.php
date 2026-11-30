<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhanceCore;

enum DuplicateStringValueEnum: string
{
    use EnumEnhanceCore;

    case FIRST = '1';
    case SECOND = '1';
}

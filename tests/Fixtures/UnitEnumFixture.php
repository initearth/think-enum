<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhanceCore;

enum UnitEnumFixture
{
    use EnumEnhanceCore;

    case X;
}

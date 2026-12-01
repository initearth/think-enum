<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum UnitEnumFixture
{
    use EnumEnhance;

    case X;
}

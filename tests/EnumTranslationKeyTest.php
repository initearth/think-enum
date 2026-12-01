<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\Key\EnumTranslationKey;
use Initearth\ThinkEnum\Tests\Fixtures\DuplicateValueEnum;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;
use PHPUnit\Framework\TestCase;

final class EnumTranslationKeyTest extends TestCase
{
    public function testValueKeyPreservesType(): void
    {
        self::assertSame('i:1', EnumTranslationKey::valueKey(1));
        self::assertSame('s:1', EnumTranslationKey::valueKey('1'));
    }

    public function testKeyFormat(): void
    {
        self::assertSame(
            'enums.' . TestStringEnum::class . '.s:active',
            EnumTranslationKey::forValue(TestStringEnum::class, 'active', 'ENUMS')
        );
        self::assertSame(
            'custom.' . TestStringEnum::class . '.s:active',
            EnumTranslationKey::forValue(TestStringEnum::class, 'active', 'custom')
        );
    }

    public function testForCaseKeepsSimpleKeyForNonAmbiguousEnum(): void
    {
        self::assertSame(
            'enums.' . TestStringEnum::class . '.s:active',
            EnumTranslationKey::forCase(TestStringEnum::ACTIVE, 'enums')
        );
    }

    public function testForCaseAppendsNameForAmbiguousEnum(): void
    {
        self::assertSame(
            'enums.' . DuplicateValueEnum::class . '.i:1.FIRST',
            EnumTranslationKey::forCase(DuplicateValueEnum::fromName('FIRST'), 'enums')
        );
    }

    public function testAmbiguousKeyIncludesCaseName(): void
    {
        self::assertSame(
            'enums.' . TestStringEnum::class . '.s:active.ACTIVE',
            EnumTranslationKey::forValue(TestStringEnum::class, 'active', 'enums', 'ACTIVE')
        );
    }
}

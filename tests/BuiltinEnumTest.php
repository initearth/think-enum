<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests;

use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\enum\think\support\internal\EnumIndex;
use Initearth\enum\think\tests\Fixtures\NumericStringEnum;
use Initearth\enum\think\tests\Fixtures\TestIntEnum;
use PHPUnit\Framework\TestCase;

final class BuiltinEnumTest extends TestCase
{
    public function testAllHttpStatusCodesAreUnique(): void
    {
        HttpStatusCode::assertUniqueValues();

        self::assertNotEmpty(HttpStatusCode::values());
        self::assertTrue(HttpStatusCode::hasValue(404));
        self::assertSame(HttpStatusCode::HTTP_NOT_FOUND, HttpStatusCode::fromValue(404));
    }

    public function testValueKeyIsolatesIntegerAndStringBackingValues(): void
    {
        self::assertSame('i:1', EnumIndex::valueKey(1));
        self::assertSame('s:1', EnumIndex::valueKey('1'));

        self::assertTrue(TestIntEnum::hasValue(1));
        self::assertFalse(TestIntEnum::hasValue('1'));
        self::assertTrue(NumericStringEnum::hasValue('1'));
        self::assertFalse(NumericStringEnum::hasValue(1));
        self::assertSame(NumericStringEnum::ONE, NumericStringEnum::fromValue('1'));
    }
}

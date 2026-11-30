<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests;

use PHPUnit\Framework\TestCase;
use think\Container;
use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\enum\think\tests\Fixtures\AmbiguousGuessEnum;
use Initearth\enum\think\tests\Fixtures\ArrayTranslationEnum;
use Initearth\enum\think\tests\Fixtures\CaseSensitiveValueEnum;
use Initearth\enum\think\tests\Fixtures\ConstAliasEnum;
use Initearth\enum\think\tests\Fixtures\NoTranslationEnum;
use Initearth\enum\think\tests\Fixtures\CustomKeyEnum;
use Initearth\enum\think\tests\Fixtures\DuplicateStringValueEnum;
use Initearth\enum\think\tests\Fixtures\DuplicateValueEnum;
use Initearth\enum\think\tests\Fixtures\EmptyPrimaryWithLegacyEnum;
use Initearth\enum\think\tests\Fixtures\EmptyTranslationEnum;
use Initearth\enum\think\tests\Fixtures\LegacyKeyEnum;
use Initearth\enum\think\tests\Fixtures\LegacyRealLangEnum;
use Initearth\enum\think\tests\Fixtures\NoContainerEnum;
use Initearth\enum\think\tests\Fixtures\NumericStringEnum;
use Initearth\enum\think\tests\Fixtures\RealLangIntEnum;
use Initearth\enum\think\tests\Fixtures\TestIntEnum;
use Initearth\enum\think\tests\Fixtures\TestStringEnum;
use Initearth\enum\think\tests\Fixtures\UnitEnumFixture;

final class EnumEnhanceTest extends TestCase
{
    private function assertUnitEnumRejected(callable $callback): void
    {
        try {
            $callback();
            self::fail('Expected a LogicException for unit enum.');
        } catch (\LogicException $error) {
            self::assertStringContainsString('backed enum', $error->getMessage());
        }
    }

    public function testNativeNameAndValue(): void
    {
        self::assertSame('MODERATOR', TestIntEnum::MODERATOR->name);
        self::assertSame(1, TestIntEnum::MODERATOR->value);
    }

    public function testNamesAndValues(): void
    {
        self::assertSame(['ADMIN', 'MODERATOR', 'SUBSCRIBER'], TestIntEnum::names());
        self::assertSame([0, 1, 2], TestIntEnum::values());
    }

    public function testHasNameAndHasValue(): void
    {
        self::assertTrue(TestIntEnum::hasName('MODERATOR'));
        self::assertFalse(TestIntEnum::hasName('NOT_EXIST'));
        self::assertTrue(TestIntEnum::hasValue(1));
        self::assertFalse(TestIntEnum::hasValue(999));
    }

    public function testHasNameIsCaseSensitiveEvenWhenLoose(): void
    {
        self::assertFalse(TestIntEnum::hasName('moderator', false));
    }

    public function testFromName(): void
    {
        self::assertSame(TestIntEnum::ADMIN, TestIntEnum::fromName('ADMIN'));
    }

    public function testFromNameThrowsValueError(): void
    {
        $this->expectException(\ValueError::class);
        TestIntEnum::fromName('NOT_EXIST');
    }

    public function testFromValue(): void
    {
        self::assertSame(TestIntEnum::MODERATOR, TestIntEnum::fromValue(1));
    }

    public function testFromValueThrowsValueErrorForNumericString(): void
    {
        $this->expectException(\ValueError::class);
        TestIntEnum::fromValue('1');
    }

    public function testGuessByName(): void
    {
        self::assertSame(TestIntEnum::SUBSCRIBER, TestIntEnum::guess('SUBSCRIBER'));
    }

    public function testGuessByValue(): void
    {
        self::assertSame(TestIntEnum::SUBSCRIBER, TestIntEnum::guess(2));
    }

    public function testGuessThrowsValueErrorForNumericString(): void
    {
        $this->expectException(\ValueError::class);
        TestIntEnum::guess('1');
    }

    public function testStringBackedEnum(): void
    {
        self::assertSame('active', TestStringEnum::ACTIVE->value);
        self::assertSame(TestStringEnum::ACTIVE, TestStringEnum::fromValue('active'));
        self::assertSame(TestStringEnum::ACTIVE, TestStringEnum::guess('ACTIVE'));
    }

    public function testIsAndIsNot(): void
    {
        self::assertTrue(TestIntEnum::ADMIN->is(TestIntEnum::ADMIN));
        self::assertFalse(TestIntEnum::ADMIN->is(TestIntEnum::MODERATOR));
        self::assertTrue(TestIntEnum::ADMIN->isNot(TestIntEnum::MODERATOR));
    }

    public function testIsAny(): void
    {
        self::assertTrue(TestIntEnum::ADMIN->isAny([TestIntEnum::ADMIN, TestIntEnum::MODERATOR]));
        self::assertFalse(TestIntEnum::ADMIN->isAny([TestIntEnum::MODERATOR]));
    }

    public function testDescription(): void
    {
        self::assertSame('主持人', TestIntEnum::MODERATOR->description());
    }

    public function testDescriptionFallback(): void
    {
        self::assertSame('Http Ok', HttpStatusCode::HTTP_OK->description());
    }

    public function testDescriptionWithRealLangFacade(): void
    {
        self::assertSame('激活', TestStringEnum::ACTIVE->description());
        self::assertSame('已启用', TestStringEnum::ACTIVE->description('custom'));
    }

    public function testIntegerKeyWithRealLangFacade(): void
    {
        self::assertSame('启用', RealLangIntEnum::ENABLED->description());
        self::assertSame('自定义启用', RealLangIntEnum::ENABLED->description('custom'));
    }

    public function testLegacyLowercaseKeyWithRealLangFacade(): void
    {
        self::assertSame('旧键真实翻译', LegacyRealLangEnum::ACTIVE->description());
    }

    public function testToArrayWithRealLangFacade(): void
    {
        self::assertSame([
            ['name' => 'ACTIVE', 'value' => 'active', 'description' => '激活'],
            ['name' => 'INACTIVE', 'value' => 'inactive', 'description' => '停用'],
        ], TestStringEnum::toArray());

        self::assertSame([
            'active'   => '已启用',
            'inactive' => 'Inactive',
        ], TestStringEnum::toSelectArray('custom'));
    }

    public function testToArray(): void
    {
        self::assertSame([
            ['name' => 'ADMIN', 'value' => 0, 'description' => '管理员'],
            ['name' => 'MODERATOR', 'value' => 1, 'description' => '主持人'],
            ['name' => 'SUBSCRIBER', 'value' => 2, 'description' => '订阅用户'],
        ], TestIntEnum::toArray());
    }

    public function testToSelectArray(): void
    {
        self::assertSame([
            0 => '管理员',
            1 => '主持人',
            2 => '订阅用户',
        ], TestIntEnum::toSelectArray());
    }

    public function testToSelectArrayCastsNumericStringKeys(): void
    {
        self::assertSame([1 => 'One', '01' => 'Lead'], NumericStringEnum::toSelectArray());
    }

    public function testNumericStringValuesRemainAddressable(): void
    {
        self::assertSame(NumericStringEnum::ONE, NumericStringEnum::fromValue('1'));
        self::assertSame(NumericStringEnum::LEAD, NumericStringEnum::fromValue('01'));
        self::assertSame(NumericStringEnum::ONE, NumericStringEnum::tryFromValue('1'));
        self::assertSame(NumericStringEnum::LEAD, NumericStringEnum::tryFromValue('01'));
        self::assertTrue(NumericStringEnum::hasValue('1'));
        self::assertTrue(NumericStringEnum::hasValue('01'));
        self::assertFalse(NumericStringEnum::hasAmbiguousValue('1'));
        self::assertTrue(NumericStringEnum::hasAmbiguousValue('1', false));
        self::assertSame(NumericStringEnum::ONE, NumericStringEnum::guess('1'));
        self::assertSame(NumericStringEnum::LEAD, NumericStringEnum::guess('01'));
    }

    public function testDescriptionKeepsValueCase(): void
    {
        self::assertSame('草稿', CaseSensitiveValueEnum::DRAFT->description());
        self::assertSame('已发布', CaseSensitiveValueEnum::PUBLISHED->description());
    }

    public function testLegacyLowercaseTranslationKeyStillWorks(): void
    {
        self::assertSame('旧版翻译', LegacyKeyEnum::ACTIVE->description());
    }

    public function testEmptyTranslationFallsBackToName(): void
    {
        self::assertSame('Active', EmptyTranslationEnum::ACTIVE->description());
    }

    public function testDuplicateValueCannotBeResolved(): void
    {
        self::assertNull(DuplicateValueEnum::tryFromValue(1));
        self::assertFalse(DuplicateValueEnum::hasValue(1));
        self::assertFalse(DuplicateValueEnum::hasValue('1', false));
        self::assertTrue(DuplicateValueEnum::hasAmbiguousValue(1));

        try {
            DuplicateValueEnum::guess(1);
            self::fail('Expected a ValueError from guess().');
        } catch (\ValueError $error) {
            self::assertStringContainsString('duplicate', $error->getMessage());
        }

        try {
            DuplicateValueEnum::fromValue(1);
            self::fail('Expected a ValueError from fromValue().');
        } catch (\ValueError $error) {
            self::assertStringContainsString('duplicate', $error->getMessage());
        }
    }

    public function testDuplicateValueCannotBuildSelectArray(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('duplicate backing values');

        DuplicateValueEnum::toSelectArray();
    }

    public function testHasValueUsesStrictTypeMatchingByDefault(): void
    {
        self::assertSame(['FIRST', 'SECOND'], DuplicateValueEnum::names());
        self::assertTrue(TestIntEnum::hasValue(1));
        self::assertFalse(TestIntEnum::hasValue('1'));
        self::assertTrue(TestIntEnum::hasValue('1', false));
    }

    public function testTraitFallsBackToNameWithoutTranslation(): void
    {
        self::assertSame('Active', NoTranslationEnum::ACTIVE->description());
        self::assertSame(['ACTIVE'], NoTranslationEnum::names());
    }

    public function testAdapterDegradesWhenLangContainerIsMissing(): void
    {
        self::assertSame('容器内翻译', NoContainerEnum::ACTIVE->description());

        $container = Container::getInstance();
        $lang = $container->make('lang');

        try {
            $container->delete('lang');
            self::assertSame('Active', NoContainerEnum::ACTIVE->description());
        } finally {
            $container->instance('lang', $lang);
        }

        self::assertSame('容器内翻译', NoContainerEnum::ACTIVE->description());
    }

    public function testUnitEnumIsRejectedByAllEntryPoints(): void
    {
        $this->assertUnitEnumRejected(static fn() => UnitEnumFixture::tryFromName('X'));
        $this->assertUnitEnumRejected(static fn() => UnitEnumFixture::X->description());
        $this->assertUnitEnumRejected(static fn() => @UnitEnumFixture::X->value());
        $this->assertUnitEnumRejected(static fn() => @UnitEnumFixture::X->name());
        $this->assertUnitEnumRejected(static fn() => UnitEnumFixture::names());
    }

    public function testTryMethodsReturnNullInsteadOfThrowing(): void
    {
        self::assertSame(TestIntEnum::MODERATOR, TestIntEnum::tryFromName('MODERATOR'));
        self::assertNull(TestIntEnum::tryFromName('NOT_EXIST'));
        self::assertSame(TestIntEnum::MODERATOR, TestIntEnum::tryFromValue(1));
        self::assertNull(TestIntEnum::tryFromValue('1'));
        self::assertSame(TestIntEnum::SUBSCRIBER, TestIntEnum::tryGuess(2));
        self::assertNull(TestIntEnum::tryGuess('1'));
    }

    public function testGuessPrefersNameOverValue(): void
    {
        self::assertSame(AmbiguousGuessEnum::VALUE, AmbiguousGuessEnum::tryGuess('VALUE'));
    }

    public function testDeprecatedNameAndValueMethods(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            if ($errno !== E_USER_DEPRECATED) {
                return false;
            }

            $deprecations[] = $errstr;

            return true;
        });

        try {
            self::assertSame('MODERATOR', TestIntEnum::MODERATOR->name());
            self::assertSame(1, TestIntEnum::MODERATOR->value());
        } finally {
            restore_error_handler();
        }

        self::assertCount(2, $deprecations);
        self::assertStringContainsString('$name', $deprecations[0]);
        self::assertStringContainsString('$value', $deprecations[1]);
    }

    public function testCustomTranslateKeyExample(): void
    {
        self::assertSame('启用', CustomKeyEnum::ACTIVE->description());
    }

    public function testStringDuplicateValueIsAmbiguousInBothDirections(): void
    {
        self::assertTrue(DuplicateStringValueEnum::hasAmbiguousValue('1'));
        self::assertFalse(DuplicateStringValueEnum::hasAmbiguousValue(1));
        self::assertTrue(DuplicateStringValueEnum::hasAmbiguousValue(1, false));
        self::assertTrue(DuplicateStringValueEnum::hasAmbiguousValue('01', false));
        self::assertFalse(DuplicateStringValueEnum::hasValue('1'));
        self::assertFalse(DuplicateStringValueEnum::hasValue(1));
        self::assertFalse(DuplicateStringValueEnum::hasValue(1, false));
        self::assertFalse(DuplicateStringValueEnum::hasValue('01', false));
        self::assertNull(DuplicateStringValueEnum::tryFromValue('1'));
    }

    public function testConstantAliasIsNotTreatedAsCaseName(): void
    {
        self::assertFalse(ConstAliasEnum::hasName('ALIAS'));
        self::assertNull(ConstAliasEnum::tryFromName('ALIAS'));
        self::assertNull(ConstAliasEnum::tryGuess('ALIAS'));

        try {
            ConstAliasEnum::fromName('ALIAS');
            self::fail('Expected a ValueError for constant alias.');
        } catch (\ValueError $error) {
            self::assertStringContainsString('not a valid backing name', $error->getMessage());
        }
    }

    public function testTryGuessResolvesStringBackingValue(): void
    {
        self::assertSame(TestStringEnum::ACTIVE, TestStringEnum::tryGuess('active'));
        self::assertSame(NumericStringEnum::LEAD, NumericStringEnum::tryGuess('01'));
    }

    public function testEmptyPrimaryTranslationFallsBackToLegacyKey(): void
    {
        self::assertSame('旧键兜底', EmptyPrimaryWithLegacyEnum::ACTIVE->description());
    }

    public function testNonStringLangValueFallsBackToName(): void
    {
        self::assertSame('Active', ArrayTranslationEnum::ACTIVE->description());
    }

    public function testLocalizationGroupIsCaseInsensitive(): void
    {
        self::assertSame('已启用', TestStringEnum::ACTIVE->description('CUSTOM'));
        self::assertSame('已启用', TestStringEnum::toSelectArray('CUSTOM')['active']);
    }

    public function testHasNameLooseStillFindsExactName(): void
    {
        self::assertTrue(TestIntEnum::hasName('MODERATOR', false));
    }

    public function testTryFromNameRejectsInvalidCaseNames(): void
    {
        self::assertNull(TestIntEnum::tryFromName('0'));
        self::assertNull(TestIntEnum::tryFromName('A-B'));
    }

    public function testTryGuessReturnsNullForAmbiguousValue(): void
    {
        self::assertNull(DuplicateValueEnum::tryGuess(1));
    }

    public function testToArrayHonorsLocalizationGroup(): void
    {
        self::assertSame([
            ['name' => 'ACTIVE', 'value' => 'active', 'description' => '已启用'],
            ['name' => 'INACTIVE', 'value' => 'inactive', 'description' => 'Inactive'],
        ], TestStringEnum::toArray('custom'));
    }
}

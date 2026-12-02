<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\Enums\HttpStatusCode;
use Initearth\ThinkEnum\Support\Exception\DuplicateValueException;
use Initearth\ThinkEnum\Support\I18n\ThinkLangProvider;
use Initearth\ThinkEnum\Support\I18n\TranslationProviderRegistry;
use Initearth\ThinkEnum\Tests\Fixtures\AmbiguousGuessEnum;
use Initearth\ThinkEnum\Tests\Fixtures\ArrayTranslationEnum;
use Initearth\ThinkEnum\Tests\Fixtures\CallbackTranslationProvider;
use Initearth\ThinkEnum\Tests\Fixtures\CaseSensitiveValueEnum;
use Initearth\ThinkEnum\Tests\Fixtures\ConstAliasEnum;
use Initearth\ThinkEnum\Tests\Fixtures\CustomKeyEnum;
use Initearth\ThinkEnum\Tests\Fixtures\DefaultMessageEnum;
use Initearth\ThinkEnum\Tests\Fixtures\DuplicateStringValueEnum;
use Initearth\ThinkEnum\Tests\Fixtures\DuplicateValueEnum;
use Initearth\ThinkEnum\Tests\Fixtures\EmptyTranslationEnum;
use Initearth\ThinkEnum\Tests\Fixtures\NoContainerEnum;
use Initearth\ThinkEnum\Tests\Fixtures\NoTranslationEnum;
use Initearth\ThinkEnum\Tests\Fixtures\NumericStringEnum;
use Initearth\ThinkEnum\Tests\Fixtures\RealLangIntEnum;
use Initearth\ThinkEnum\Tests\Fixtures\TestIntEnum;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;
use Initearth\ThinkEnum\Tests\Fixtures\UnitEnumFixture;
use PHPUnit\Framework\TestCase;
use think\Container;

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

    public function testHasNameIsCaseSensitive(): void
    {
        self::assertFalse(TestIntEnum::hasName('moderator'));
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
        self::assertSame(NumericStringEnum::ONE, NumericStringEnum::guess('1'));
        self::assertSame(NumericStringEnum::LEAD, NumericStringEnum::guess('01'));
    }

    public function testDescriptionKeepsValueCase(): void
    {
        self::assertSame('草稿', CaseSensitiveValueEnum::DRAFT->description());
        self::assertSame('已发布', CaseSensitiveValueEnum::PUBLISHED->description());
    }

    public function testEmptyTranslationFallsBackToName(): void
    {
        self::assertSame('Active', EmptyTranslationEnum::ACTIVE->description());
    }

    public function testDuplicateValueCannotBeResolved(): void
    {
        self::assertNull(DuplicateValueEnum::tryFromValue(1));
        self::assertFalse(DuplicateValueEnum::hasValue(1));
        self::assertTrue(DuplicateValueEnum::hasAmbiguousValue(1));

        try {
            DuplicateValueEnum::guess(1);
            self::fail('Expected a DuplicateValueException from guess().');
        } catch (DuplicateValueException $error) {
            self::assertStringContainsString('duplicate backing value', $error->getMessage());
        }

        try {
            DuplicateValueEnum::fromValue(1);
            self::fail('Expected a DuplicateValueException from fromValue().');
        } catch (DuplicateValueException $error) {
            self::assertStringContainsString('duplicate backing value', $error->getMessage());
        }
    }

    public function testDuplicateValueCannotBuildSelectArray(): void
    {
        $this->expectException(DuplicateValueException::class);
        $this->expectExceptionMessage('duplicate backing values');

        DuplicateValueEnum::toSelectArray();
    }

    public function testAssertUniqueValues(): void
    {
        TestIntEnum::assertUniqueValues();

        $this->expectException(DuplicateValueException::class);
        $this->expectExceptionMessage('duplicate backing values');

        DuplicateValueEnum::assertUniqueValues();
    }

    public function testHasValueUsesStrictTypeMatching(): void
    {
        self::assertSame(['FIRST', 'SECOND'], DuplicateValueEnum::names());
        self::assertTrue(TestIntEnum::hasValue(1));
        self::assertFalse(TestIntEnum::hasValue('1'));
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
            NoContainerEnum::clearDescriptionCache();
            self::assertSame('Active', NoContainerEnum::ACTIVE->description());
        } finally {
            $container->instance('lang', $lang);
            NoContainerEnum::clearDescriptionCache();
        }

        self::assertSame('容器内翻译', NoContainerEnum::ACTIVE->description());
    }

    public function testUnitEnumIsRejectedByAllEntryPoints(): void
    {
        $this->assertUnitEnumRejected(static fn () => UnitEnumFixture::tryFromName('X'));
        $this->assertUnitEnumRejected(static fn () => UnitEnumFixture::X->description());
        $this->assertUnitEnumRejected(static fn () => UnitEnumFixture::names());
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

    public function testCustomTranslateKeyExample(): void
    {
        self::assertSame('启用', CustomKeyEnum::ACTIVE->description());
    }

    public function testStringDuplicateValueIsAmbiguous(): void
    {
        self::assertTrue(DuplicateStringValueEnum::hasAmbiguousValue('1'));
        self::assertFalse(DuplicateStringValueEnum::hasAmbiguousValue(1));
        self::assertFalse(DuplicateStringValueEnum::hasValue('1'));
        self::assertFalse(DuplicateStringValueEnum::hasValue(1));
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

    public function testNonStringLangValueFallsBackToName(): void
    {
        self::assertSame('Active', ArrayTranslationEnum::ACTIVE->description());
    }

    public function testLocalizationGroupIsCaseInsensitive(): void
    {
        self::assertSame('已启用', TestStringEnum::ACTIVE->description('CUSTOM'));
        self::assertSame('已启用', TestStringEnum::toSelectArray('CUSTOM')['active']);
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

    public function testRegistryProviderCanBeReplaced(): void
    {
        $provider = new class () implements TranslationProvider {
            public function translate(string $key): ?string
            {
                return str_ends_with($key, '.s:active') ? '全局提供器' : null;
            }

            public function cacheKey(): string
            {
                return 'test-provider';
            }

            public function identity(): string
            {
                return self::class;
            }
        };

        self::assertSame('激活', TestStringEnum::ACTIVE->description());

        TranslationProviderRegistry::set($provider);
        try {
            // set() 自动清空描述缓存，无需手工失效
            self::assertSame('全局提供器', TestStringEnum::ACTIVE->description());
        } finally {
            TranslationProviderRegistry::reset();
        }

        self::assertSame('激活', TestStringEnum::ACTIVE->description());
    }

    public function testThinkLangProviderCacheKeyFollowsContainerLang(): void
    {
        $provider = new ThinkLangProvider();
        $container = Container::getInstance();
        /** @var \think\Lang $lang */
        $lang = $container->make('lang');
        self::assertSame('zh-cn', $provider->cacheKey());

        $replacement = clone $lang;
        $replacement->setLangSet('en');

        try {
            $container->instance('lang', $replacement);
            self::assertSame('en', $provider->cacheKey());
        } finally {
            $container->instance('lang', $lang);
        }

        self::assertSame('zh-cn', $provider->cacheKey());
    }

    public function testCrossEnumComparisonReturnsFalse(): void
    {
        self::assertFalse(TestIntEnum::ADMIN->is(TestStringEnum::ACTIVE));
        self::assertTrue(TestIntEnum::ADMIN->isNot(TestStringEnum::ACTIVE));
        self::assertFalse(TestIntEnum::ADMIN->isAny([TestStringEnum::ACTIVE]));
    }

    public function testOptions(): void
    {
        self::assertSame([
            ['label' => '管理员', 'value' => 0],
            ['label' => '主持人', 'value' => 1],
            ['label' => '订阅用户', 'value' => 2],
        ], TestIntEnum::options());

        self::assertSame([
            ['label' => 'One', 'value' => '1'],
            ['label' => 'Lead', 'value' => '01'],
        ], NumericStringEnum::options());
    }

    public function testDescriptionCacheIsCleared(): void
    {
        $state = new \stdClass();
        $state->value = '缓存值';
        TranslationProviderRegistry::set(new CallbackTranslationProvider(static fn (string $key): string => $state->value));
        try {
            TestStringEnum::clearDescriptionCache();
            $first = TestStringEnum::ACTIVE->description();
            self::assertSame('缓存值', $first);

            $state->value = '新值';
            self::assertSame($first, TestStringEnum::ACTIVE->description());

            TestStringEnum::clearDescriptionCache();
            self::assertSame('新值', TestStringEnum::ACTIVE->description());
        } finally {
            TranslationProviderRegistry::reset();
            TestStringEnum::clearDescriptionCache();
        }
    }

    public function testDefaultMessagesAreUsedWhenTranslationMisses(): void
    {
        TranslationProviderRegistry::set(new CallbackTranslationProvider(static fn (string $key): ?string => null));
        try {
            self::assertSame('内置启用', DefaultMessageEnum::ACTIVE->description());
            self::assertSame('内置停用', DefaultMessageEnum::INACTIVE->description());
        } finally {
            TranslationProviderRegistry::reset();
            DefaultMessageEnum::clearDescriptionCache();
        }
    }

    public function testGenerationChangesWhenProviderChanges(): void
    {
        $before = TranslationProviderRegistry::generation();

        TranslationProviderRegistry::set(new CallbackTranslationProvider(static fn (string $key): string => '第一'));
        self::assertSame($before + 1, TranslationProviderRegistry::generation());

        TranslationProviderRegistry::reset();
        self::assertSame($before + 2, TranslationProviderRegistry::generation());
    }

    public function testProviderReplacementWithoutCacheKeyChangeIsInvalidated(): void
    {
        TranslationProviderRegistry::set(new CallbackTranslationProvider(static fn (string $key): string => '第一'));
        self::assertSame('第一', TestStringEnum::ACTIVE->description());

        TranslationProviderRegistry::set(new CallbackTranslationProvider(static fn (string $key): string => '第二'));
        self::assertSame('第二', TestStringEnum::ACTIVE->description());

        TranslationProviderRegistry::reset();
    }
}

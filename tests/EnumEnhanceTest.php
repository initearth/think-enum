<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\Enums\HttpStatusCode;
use Initearth\ThinkEnum\Support\Exception\DuplicateValueException;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkEnum\Support\I18n\ThinkLangProvider;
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
use think\Lang;

final class EnumEnhanceTest extends TestCase
{
    private function lang(): Lang
    {
        /** @var Lang $lang */
        $lang = Container::getInstance()->make('lang');

        return $lang;
    }

    private function resolver(?TranslationProvider $provider = null): EnumDescriptionResolver
    {
        return new EnumDescriptionResolver(
            $provider ?? new ThinkLangProvider($this->lang()),
            new DescriptionCache()
        );
    }

    /**
     * @param \Closure(string): ?string $callback
     */
    private function callbackResolver(\Closure $callback): EnumDescriptionResolver
    {
        return $this->resolver(new CallbackTranslationProvider($callback));
    }

    private function intResolver(): EnumDescriptionResolver
    {
        return $this->callbackResolver(static fn (string $key): ?string => match ($key) {
            'enums.' . TestIntEnum::class . '.i:0' => '管理员',
            'enums.' . TestIntEnum::class . '.i:1' => '主持人',
            'enums.' . TestIntEnum::class . '.i:2' => '订阅用户',
            default                                => null,
        });
    }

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
        self::assertSame('主持人', TestIntEnum::MODERATOR->describe($this->intResolver()));
    }

    public function testDescriptionFallback(): void
    {
        self::assertSame('Http Ok', HttpStatusCode::HTTP_OK->describe($this->resolver()));
    }

    public function testDescriptionWithInjectedThinkLang(): void
    {
        self::assertSame('激活', TestStringEnum::ACTIVE->describe($this->resolver()));
        self::assertSame('已启用', TestStringEnum::ACTIVE->describe($this->resolver(), 'custom'));
    }

    public function testIntegerKeyWithInjectedThinkLang(): void
    {
        self::assertSame('启用', RealLangIntEnum::ENABLED->describe($this->resolver()));
        self::assertSame('自定义启用', RealLangIntEnum::ENABLED->describe($this->resolver(), 'custom'));
    }

    public function testToArrayWithInjectedThinkLang(): void
    {
        $descriptions = $this->resolver();

        self::assertSame([
            ['name' => 'ACTIVE', 'value' => 'active', 'description' => '激活'],
            ['name' => 'INACTIVE', 'value' => 'inactive', 'description' => '停用'],
        ], TestStringEnum::toArray($descriptions));

        self::assertSame([
            'active'   => '已启用',
            'inactive' => 'Inactive',
        ], TestStringEnum::toSelectArray($descriptions, 'custom'));
    }

    public function testToArray(): void
    {
        self::assertSame([
            ['name' => 'ADMIN', 'value' => 0, 'description' => '管理员'],
            ['name' => 'MODERATOR', 'value' => 1, 'description' => '主持人'],
            ['name' => 'SUBSCRIBER', 'value' => 2, 'description' => '订阅用户'],
        ], TestIntEnum::toArray($this->intResolver()));
    }

    public function testToSelectArray(): void
    {
        self::assertSame([
            0 => '管理员',
            1 => '主持人',
            2 => '订阅用户',
        ], TestIntEnum::toSelectArray($this->intResolver()));
    }

    public function testToSelectArrayCastsNumericStringKeys(): void
    {
        self::assertSame([1 => 'One', '01' => 'Lead'], NumericStringEnum::toSelectArray($this->resolver()));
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
        $descriptions = $this->callbackResolver(static fn (string $key): ?string => match (true) {
            str_ends_with($key, ':Draft') => '草稿',
            str_ends_with($key, ':draft') => '已发布',
            default                       => null,
        });

        self::assertSame('草稿', CaseSensitiveValueEnum::DRAFT->describe($descriptions));
        self::assertSame('已发布', CaseSensitiveValueEnum::PUBLISHED->describe($descriptions));
    }

    public function testEmptyTranslationFallsBackToName(): void
    {
        $descriptions = $this->callbackResolver(static fn (string $key): string => '');

        self::assertSame('Active', EmptyTranslationEnum::ACTIVE->describe($descriptions));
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

        DuplicateValueEnum::toSelectArray($this->resolver());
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
        self::assertSame('Active', NoTranslationEnum::ACTIVE->describe($this->resolver()));
        self::assertSame(['ACTIVE'], NoTranslationEnum::names());
    }

    public function testAdapterUsesInjectedLangInsteadOfContainer(): void
    {
        /** @var \think\App $app */
        $app = Container::getInstance()->make('app');
        $lang = new Lang($app, ['allow_group' => true]);
        $lang->load([__DIR__ . '/lang/zh-cn/enums.php']);

        self::assertSame(
            '容器内翻译',
            NoContainerEnum::ACTIVE->describe($this->resolver(new ThinkLangProvider($lang)))
        );
    }

    public function testUnitEnumIsRejectedByAllEntryPoints(): void
    {
        $this->assertUnitEnumRejected(static fn () => UnitEnumFixture::tryFromName('X'));
        $this->assertUnitEnumRejected(fn () => UnitEnumFixture::X->describe($this->resolver()));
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
        $descriptions = $this->callbackResolver(
            static fn (string $key): ?string => str_ends_with($key, ':active') ? '启用' : null
        );

        self::assertSame('启用', CustomKeyEnum::ACTIVE->describe($descriptions));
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
        self::assertSame('Active', ArrayTranslationEnum::ACTIVE->describe($this->resolver()));
    }

    public function testLocalizationGroupIsCaseInsensitive(): void
    {
        $descriptions = $this->resolver();

        self::assertSame('已启用', TestStringEnum::ACTIVE->describe($descriptions, 'CUSTOM'));
        self::assertSame('已启用', TestStringEnum::toSelectArray($descriptions, 'CUSTOM')['active']);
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
        ], TestStringEnum::toArray($this->resolver(), 'custom'));
    }

    public function testInjectedProviderCanBeReplacedWithoutGlobalState(): void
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

        self::assertSame('激活', TestStringEnum::ACTIVE->describe($this->resolver()));
        self::assertSame('全局提供器', TestStringEnum::ACTIVE->describe($this->resolver($provider)));
        self::assertSame('激活', TestStringEnum::ACTIVE->describe($this->resolver()));
    }

    public function testThinkLangProviderCacheKeyFollowsInjectedLang(): void
    {
        $provider = new ThinkLangProvider($this->lang());
        self::assertSame('zh-cn', $provider->cacheKey());

        $replacement = clone $this->lang();
        $replacement->setLangSet('en');

        self::assertSame('en', (new ThinkLangProvider($replacement))->cacheKey());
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
        $descriptions = $this->intResolver();

        self::assertSame([
            ['label' => '管理员', 'value' => 0],
            ['label' => '主持人', 'value' => 1],
            ['label' => '订阅用户', 'value' => 2],
        ], TestIntEnum::options($descriptions));

        self::assertSame([
            ['label' => 'One', 'value' => '1'],
            ['label' => 'Lead', 'value' => '01'],
        ], NumericStringEnum::options($this->resolver()));
    }

    public function testDescriptionCacheIsCleared(): void
    {
        $state = new \stdClass();
        $state->value = '缓存值';
        $resolver = $this->callbackResolver(static fn (string $key): string => $state->value);

        $first = TestStringEnum::ACTIVE->describe($resolver);
        self::assertSame('缓存值', $first);

        $state->value = '新值';
        self::assertSame($first, TestStringEnum::ACTIVE->describe($resolver));

        $resolver->forgetEnum(TestStringEnum::class);
        self::assertSame('新值', TestStringEnum::ACTIVE->describe($resolver));
    }

    public function testDefaultMessagesAreUsedWhenTranslationMisses(): void
    {
        $descriptions = $this->callbackResolver(static fn (string $key): ?string => null);

        self::assertSame('内置启用', DefaultMessageEnum::ACTIVE->describe($descriptions));
        self::assertSame('内置停用', DefaultMessageEnum::INACTIVE->describe($descriptions));
    }

    public function testResolversAreIsolatedEvenWithSameNamespace(): void
    {
        $first = $this->callbackResolver(static fn (string $key): string => '第一');
        $second = $this->callbackResolver(static fn (string $key): string => '第二');

        self::assertSame($first->namespace, $second->namespace);
        self::assertSame('第一', TestStringEnum::ACTIVE->describe($first));
        self::assertSame('第二', TestStringEnum::ACTIVE->describe($second));
    }
}

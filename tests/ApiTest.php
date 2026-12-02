<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\Enums\ResolveMode;
use Initearth\ThinkEnum\Support\Exception\DuplicateValueException;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkEnum\Support\I18n\ThinkLangProvider;
use Initearth\ThinkEnum\Support\Key\EnumTranslationKey;
use Initearth\ThinkEnum\Tests\Fixtures\AmbiguousGuessEnum;
use Initearth\ThinkEnum\Tests\Fixtures\AmbiguousNameCollisionEnum;
use Initearth\ThinkEnum\Tests\Fixtures\CallbackTranslationProvider;
use Initearth\ThinkEnum\Tests\Fixtures\DuplicateValueEnum;
use Initearth\ThinkEnum\Tests\Fixtures\TestIntEnum;
use PHPUnit\Framework\TestCase;
use think\Container;

final class ApiTest extends TestCase
{
    private function resolver(?TranslationProvider $provider = null): EnumDescriptionResolver
    {
        if ($provider === null) {
            /** @var \think\Lang $lang */
            $lang = Container::getInstance()->make('lang');
            $provider = new ThinkLangProvider($lang);
        }

        return new EnumDescriptionResolver($provider, new DescriptionCache());
    }

    public function testResolveModes(): void
    {
        self::assertSame(TestIntEnum::ADMIN, TestIntEnum::resolve('ADMIN'));
        self::assertSame(TestIntEnum::ADMIN, TestIntEnum::resolve(0, ResolveMode::VALUE));
        self::assertNull(TestIntEnum::tryResolve(0, ResolveMode::NAME));
        self::assertSame(AmbiguousGuessEnum::VALUE, AmbiguousGuessEnum::resolve('other', ResolveMode::VALUE));
        self::assertNull(AmbiguousGuessEnum::tryResolve('other', ResolveMode::NAME));
    }

    public function testResolveThrowsForInvalidInput(): void
    {
        $this->expectException(\ValueError::class);

        TestIntEnum::resolve(0, ResolveMode::NAME);
    }

    public function testResolveThrowsDuplicateValueExceptionForAmbiguousValue(): void
    {
        $caught = 0;
        foreach ([ResolveMode::AUTO, ResolveMode::VALUE] as $mode) {
            try {
                DuplicateValueEnum::resolve(1, $mode);
                self::fail('Expected DuplicateValueException');
            } catch (DuplicateValueException) {
                ++$caught;
            }
        }

        self::assertSame(2, $caught);
    }

    public function testResolvePrefersNameOverAmbiguousValue(): void
    {
        self::assertSame(AmbiguousNameCollisionEnum::fromName('dup'), AmbiguousNameCollisionEnum::resolve('dup'));
    }

    public function testDuplicateValuesHaveDistinctDescriptions(): void
    {
        $key = EnumTranslationKey::forCase(DuplicateValueEnum::fromName('FIRST'), 'enums');
        $provider = new CallbackTranslationProvider(
            static fn (string $item): ?string => $item === $key ? '第一' : null
        );

        $rows = DuplicateValueEnum::toArray($this->resolver($provider));

        self::assertSame('第一', $rows[0]['description']);
        self::assertSame('Second', $rows[1]['description']);
    }

    public function testFromValues(): void
    {
        self::assertSame(
            [TestIntEnum::ADMIN, TestIntEnum::MODERATOR],
            TestIntEnum::fromValues([0, 1])
        );
    }

    public function testFromValuesAggregatesErrors(): void
    {
        $this->expectException(\ValueError::class);
        $this->expectExceptionMessage('99 is not a valid backing value');

        TestIntEnum::fromValues([0, 99]);
    }

    public function testFromValuesRejectsAmbiguousValue(): void
    {
        $this->expectException(DuplicateValueException::class);

        DuplicateValueEnum::fromValues([1]);
    }

    public function testMap(): void
    {
        self::assertSame([
            0 => TestIntEnum::ADMIN,
            1 => TestIntEnum::MODERATOR,
            2 => TestIntEnum::SUBSCRIBER,
        ], TestIntEnum::map());
    }

    public function testLabels(): void
    {
        $provider = new CallbackTranslationProvider(static fn (string $key): ?string => match ($key) {
            'enums.' . TestIntEnum::class . '.i:0' => '管理员',
            'enums.' . TestIntEnum::class . '.i:1' => '主持人',
            'enums.' . TestIntEnum::class . '.i:2' => '订阅用户',
            default                                => null,
        });

        self::assertSame([
            'ADMIN'      => '管理员',
            'MODERATOR'  => '主持人',
            'SUBSCRIBER' => '订阅用户',
        ], TestIntEnum::labels($this->resolver($provider)));
    }
}

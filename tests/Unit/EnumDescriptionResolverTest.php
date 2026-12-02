<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkEnum\Tests\Fixtures\CallbackTranslationProvider;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;

it('describes a case using the injected translation provider', function (): void {
    $provider = new CallbackTranslationProvider(
        static fn (string $key): ?string => str_ends_with($key, '.s:active') ? '已激活' : null
    );
    $resolver = new EnumDescriptionResolver($provider, new DescriptionCache());

    expect($resolver->describe(TestStringEnum::ACTIVE))->toBe('已激活');
});

it('keeps resolver caches isolated', function (): void {
    $first = new EnumDescriptionResolver(
        new CallbackTranslationProvider(static fn (): string => '第一'),
        new DescriptionCache()
    );
    $second = new EnumDescriptionResolver(
        new CallbackTranslationProvider(static fn (): string => '第二'),
        new DescriptionCache()
    );

    expect($first->namespace)->toBe($second->namespace)
        ->and($first->describe(TestStringEnum::ACTIVE))->toBe('第一')
        ->and($second->describe(TestStringEnum::ACTIVE))->toBe('第二');
});

it('forgets only the selected enum cache', function (): void {
    $state = new class () {
        public string $value = '缓存值';
    };
    $resolver = new EnumDescriptionResolver(
        new CallbackTranslationProvider(static fn (): string => $state->value),
        new DescriptionCache()
    );

    expect($resolver->describe(TestStringEnum::ACTIVE))->toBe('缓存值');

    $state->value = '新值';

    expect($resolver->describe(TestStringEnum::ACTIVE))->toBe('缓存值');

    $resolver->forgetEnum(TestStringEnum::class);

    expect($resolver->describe(TestStringEnum::ACTIVE))->toBe('新值');
});

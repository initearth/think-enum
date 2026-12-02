<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Support\I18n\DescriptionCache;

it('evicts the oldest entry when capacity is exceeded', function (): void {
    $cache = new DescriptionCache(2);
    $cache->set('Enum', 'a', 'A');
    $cache->set('Enum', 'b', 'B');
    $cache->set('Enum', 'c', 'C');

    expect($cache->count)->toBe(2)
        ->and($cache->get('Enum', 'a'))->toBeNull()
        ->and($cache->get('Enum', 'b'))->toBe('B')
        ->and($cache->get('Enum', 'c'))->toBe('C');
});

it('promotes a cache hit to most recently used', function (): void {
    $cache = new DescriptionCache(2);
    $cache->set('Enum', 'a', 'A');
    $cache->set('Enum', 'b', 'B');

    expect($cache->get('Enum', 'a'))->toBe('A');

    $cache->set('Enum', 'c', 'C');

    expect($cache->get('Enum', 'b'))->toBeNull()
        ->and($cache->get('Enum', 'a'))->toBe('A')
        ->and($cache->get('Enum', 'c'))->toBe('C');
});

it('validates capacity through the property hook', function (): void {
    expect(static fn (): DescriptionCache => new DescriptionCache(0))
        ->toThrow(InvalidArgumentException::class);
});

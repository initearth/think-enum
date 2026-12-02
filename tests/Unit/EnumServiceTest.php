<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Service\EnumService;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkEnum\Support\I18n\ThinkLangProvider;
use PHPUnit\Framework\Assert;
use think\App;
use think\Config;
use think\Container;
use think\Event;
use think\event\HttpEnd;

it('binds resolver dependencies through the ThinkPHP container', function (): void {
    $previous = Container::getInstance();

    $config = $this->createMock(Config::class);
    $config->method('get')
        ->with(EnumService::CONFIG_KEY, [])
        ->willReturn([]);

    $app = $this->getMockBuilder(App::class)
        ->onlyMethods(['__get'])
        ->setConstructorArgs([dirname(__DIR__, 2)])
        ->getMock();
    $app->method('__get')->willReturnCallback(
        static fn (string $name): object => match ($name) {
            'config' => $config,
            default  => throw new InvalidArgumentException("Unexpected service: {$name}"),
        }
    );

    try {
        (new EnumService($app))->register();

        $cache = $app->make(DescriptionCache::class);
        if (!$cache instanceof DescriptionCache) {
            throw new LogicException('DescriptionCache binding is invalid');
        }

        expect($app->make(TranslationProvider::class))->toBeInstanceOf(ThinkLangProvider::class)
            ->and($cache->maxEntries)->toBe(256)
            ->and($app->make(EnumService::ACCESSOR))->toBeInstanceOf(EnumDescriptionResolver::class);
    } finally {
        Container::setInstance($previous);
    }
});

it('registers an HttpEnd listener when cache cleanup is enabled', function (): void {
    $previous = Container::getInstance();

    $config = $this->createMock(Config::class);
    $config->method('get')->willReturn([]);

    $event = $this->createMock(Event::class);
    $event->expects($this->once())
        ->method('listen')
        ->with(HttpEnd::class, Assert::isType('callable'));

    $app = $this->getMockBuilder(App::class)
        ->onlyMethods(['__get'])
        ->setConstructorArgs([dirname(__DIR__, 2)])
        ->getMock();
    $app->method('__get')->willReturnCallback(
        static fn (string $name): object => match ($name) {
            'config' => $config,
            'event'  => $event,
            default  => throw new InvalidArgumentException("Unexpected service: {$name}"),
        }
    );

    try {
        $service = new EnumService($app);
        $service->register();
        $service->boot();
    } finally {
        Container::setInstance($previous);
    }
});

it('honors published cache configuration and disables cleanup', function (): void {
    $previous = Container::getInstance();

    $config = $this->createMock(Config::class);
    $config->method('get')->willReturn([
        'description_cache' => [
            'max_entries'       => 7,
            'clear_on_http_end' => false,
        ],
    ]);

    $event = $this->createMock(Event::class);
    $event->expects($this->never())->method('listen');

    $app = $this->getMockBuilder(App::class)
        ->onlyMethods(['__get'])
        ->setConstructorArgs([dirname(__DIR__, 2)])
        ->getMock();
    $app->method('__get')->willReturnCallback(
        static fn (string $name): object => match ($name) {
            'config' => $config,
            'event'  => $event,
            default  => throw new InvalidArgumentException("Unexpected service: {$name}"),
        }
    );

    try {
        $service = new EnumService($app);
        $service->register();
        $service->boot();

        $cache = $app->make(DescriptionCache::class);
        if (!$cache instanceof DescriptionCache) {
            throw new LogicException('DescriptionCache binding is invalid');
        }

        expect($cache->maxEntries)->toBe(7);
    } finally {
        Container::setInstance($previous);
    }
});

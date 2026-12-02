<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Facade\EnumDescription;
use Initearth\ThinkEnum\Service\EnumService;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use think\App;
use think\Container;

it('resolves the facade through the registered container alias', function (): void {
    $previous = Container::getInstance();
    $app = new App(dirname(__DIR__, 2));

    try {
        (new EnumService($app))->register();

        expect(EnumDescription::instance())->toBeInstanceOf(EnumDescriptionResolver::class);
    } finally {
        Container::setInstance($previous);
    }
});

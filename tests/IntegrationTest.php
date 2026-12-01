<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\I18n\ThinkLangProvider;
use Initearth\ThinkEnum\Support\Integration\EnumLangLoader;
use Initearth\ThinkEnum\Support\Integration\EnumModelCast;
use Initearth\ThinkEnum\Support\Integration\EnumValidation;
use Initearth\ThinkEnum\Tests\Fixtures\PlainStatus;
use Initearth\ThinkEnum\Tests\Fixtures\TestIntEnum;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;
use PHPUnit\Framework\TestCase;
use think\Container;
use think\Lang;
use think\Model;
use think\Validate;

final class IntegrationTest extends TestCase
{
    private function newModel(): Model
    {
        $model = new class () extends Model {
            use EnumModelCast;

            /**
             * @return array<string, mixed>
             */
            protected function getOptions(): array
            {
                return [
                    'schema' => [
                        'status' => TestIntEnum::class,
                        'plain'  => PlainStatus::class,
                    ],
                    'type' => [
                        'status' => TestIntEnum::class,
                        'plain'  => PlainStatus::class,
                    ],
                ];
            }
        };
        $model->initializeEnumCast();

        return $model;
    }

    public function testEnumModelCastReadsDescription(): void
    {
        $model = $this->newModel();
        $model->setAttr('status', 1);

        self::assertSame('主持人', $model->getAttr('status'));
    }

    public function testEnumModelCastConvertsEnhancedEnumInstance(): void
    {
        $model = $this->newModel();
        $model->setAttr('status', TestIntEnum::SUBSCRIBER);

        self::assertSame('订阅用户', $model->getAttr('status'));
    }

    public function testEnumModelCastKeepsNativeEnumInstance(): void
    {
        $model = $this->newModel();
        $model->setAttr('plain', 1);

        self::assertSame(PlainStatus::ACTIVE, $model->getAttr('plain'));
    }

    public function testEnumModelCastCoversPropertyReadAndSerialization(): void
    {
        $model = $this->newModel();
        $model->setAttr('status', 1);

        self::assertSame('主持人', $model->__get('status'));
        self::assertSame('主持人', $model->toArray()['status']);
        self::assertStringContainsString('"status":"主持人"', (string) json_encode($model, JSON_UNESCAPED_UNICODE));
    }

    public function testStrictEnumValidationRule(): void
    {
        $validate = new Validate();
        EnumValidation::register($validate);
        $rules = ['status' => 'require|' . EnumValidation::RULE . ':' . TestIntEnum::class];

        self::assertTrue($validate->check(['status' => 1], $rules));
        self::assertFalse($validate->check(['status' => '1'], $rules));
        self::assertFalse($validate->check(['status' => 999], $rules));
        self::assertFalse($validate->check(['status' => TestIntEnum::ADMIN->value], [
            'status' => EnumValidation::RULE . ':' . self::class,
        ]));
    }

    public function testEnumLangLoader(): void
    {
        $container = Container::getInstance();
        /** @var Lang $original */
        $original = $container->make('lang');
        /** @var \think\App $app */
        $app = $container->make('app');
        $lang = new Lang($app, ['allow_group' => true]);

        try {
            $container->instance('lang', $lang);
            TestStringEnum::clearDescriptionCache();
            self::assertSame('Active', TestStringEnum::from('active')->description());

            EnumLangLoader::load(__DIR__ . '/lang/zh-cn/enums.php');

            self::assertSame(
                '激活',
                (new ThinkLangProvider())->translate('enums.' . TestStringEnum::class . '.s:active')
            );
            self::assertSame('激活', TestStringEnum::from('active')->description());
        } finally {
            $container->instance('lang', $original);
            TestStringEnum::clearDescriptionCache();
        }
    }

    public function testEnumLangLoaderDiscover(): void
    {
        $container = Container::getInstance();
        /** @var Lang $original */
        $original = $container->make('lang');
        /** @var \think\App $app */
        $app = $container->make('app');
        $lang = new Lang($app, ['allow_group' => true]);

        try {
            $container->instance('lang', $lang);
            EnumLangLoader::discover(__DIR__ . '/lang/zh-cn');

            self::assertSame(
                '激活',
                (new ThinkLangProvider())->translate('enums.' . TestStringEnum::class . '.s:active')
            );
        } finally {
            $container->instance('lang', $original);
        }
    }
}

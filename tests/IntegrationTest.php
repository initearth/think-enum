<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests;

use Initearth\enum\think\support\i18n\ThinkLangProvider;
use Initearth\enum\think\support\integration\EnumLangLoader;
use Initearth\enum\think\support\integration\EnumModelCast;
use Initearth\enum\think\support\integration\EnumValidation;
use Initearth\enum\think\tests\Fixtures\TestIntEnum;
use Initearth\enum\think\tests\Fixtures\TestStringEnum;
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
                    'schema' => ['status' => TestIntEnum::class],
                    'type'   => ['status' => TestIntEnum::class],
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

    public function testEnumModelCastKeepsEnumInstance(): void
    {
        $model = $this->newModel();
        $model->setAttr('status', TestIntEnum::SUBSCRIBER);

        // ThinkORM 原生行为：传入已是枚举实例时不再重复转换
        self::assertSame(TestIntEnum::SUBSCRIBER, $model->getAttr('status'));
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
            EnumLangLoader::load(__DIR__ . '/lang/zh-cn/enums.php');

            self::assertSame(
                '激活',
                (new ThinkLangProvider())->translate('enums.' . TestStringEnum::class . '.s:active')
            );
        } finally {
            $container->instance('lang', $original);
        }
    }
}

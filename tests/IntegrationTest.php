<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Facade\EnumDescription;
use Initearth\ThinkEnum\Service\EnumService;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkEnum\Support\I18n\ThinkLangProvider;
use Initearth\ThinkEnum\Support\Integration\EnumLangLoader;
use Initearth\ThinkEnum\Support\Integration\EnumModelCast;
use Initearth\ThinkEnum\Support\Integration\EnumValidation;
use Initearth\ThinkEnum\Tests\Fixtures\CallbackTranslationProvider;
use Initearth\ThinkEnum\Tests\Fixtures\PlainStatus;
use Initearth\ThinkEnum\Tests\Fixtures\TestIntEnum;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Container;
use think\Lang;
use think\Model;
use think\Validate;

final class IntegrationTest extends TestCase
{
    private function resolver(Lang $lang): EnumDescriptionResolver
    {
        return new EnumDescriptionResolver(new ThinkLangProvider($lang), new DescriptionCache());
    }

    private function intResolver(): EnumDescriptionResolver
    {
        return new EnumDescriptionResolver(
            new CallbackTranslationProvider(static fn (string $key): ?string => match ($key) {
                'enums.' . TestIntEnum::class . '.i:0' => '管理员',
                'enums.' . TestIntEnum::class . '.i:1' => '主持人',
                'enums.' . TestIntEnum::class . '.i:2' => '订阅用户',
                default                                => null,
            }),
            new DescriptionCache()
        );
    }

    private function newModel(): Model
    {
        $descriptions = $this->intResolver();

        return new class ($descriptions) extends Model {
            use EnumModelCast;

            public function __construct(
                private readonly EnumDescriptionResolver $descriptionResolver,
            ) {
                parent::__construct();
            }

            protected function enumDescriptionResolver(): EnumDescriptionResolver
            {
                return $this->descriptionResolver;
            }

            /**
             * @return array{schema: array<string, class-string>, type: array<string, class-string>}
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
        (new EnumValidation())->register($validate);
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
        /** @var App $app */
        $app = Container::getInstance()->make('app');
        $lang = new Lang($app, ['allow_group' => true]);
        $descriptions = $this->resolver($lang);
        $loader = new EnumLangLoader($lang, $descriptions);

        self::assertSame('Active', TestStringEnum::from('active')->describe($descriptions));

        $loader->load(__DIR__ . '/lang/zh-cn/enums.php');

        self::assertSame(
            '激活',
            (new ThinkLangProvider($lang))->translate('enums.' . TestStringEnum::class . '.s:active')
        );
        self::assertSame('激活', TestStringEnum::from('active')->describe($descriptions));
    }

    public function testEnumLangLoaderDiscover(): void
    {
        /** @var App $app */
        $app = Container::getInstance()->make('app');
        $lang = new Lang($app, ['allow_group' => true]);
        $descriptions = $this->resolver($lang);

        (new EnumLangLoader($lang, $descriptions))->discover(__DIR__ . '/lang/zh-cn');

        self::assertSame(
            '激活',
            (new ThinkLangProvider($lang))->translate('enums.' . TestStringEnum::class . '.s:active')
        );
    }

    public function testServiceRegistersBindingsAndFacade(): void
    {
        $previous = Container::getInstance();
        $app = new App(dirname(__DIR__));

        try {
            (new EnumService($app))->register();

            self::assertInstanceOf(ThinkLangProvider::class, $app->make(TranslationProvider::class));
            self::assertInstanceOf(DescriptionCache::class, $app->make(DescriptionCache::class));
            self::assertInstanceOf(EnumDescriptionResolver::class, $app->make(EnumService::ACCESSOR));
            self::assertSame($app->make(EnumService::ACCESSOR), EnumDescription::instance());
            self::assertSame(256, $app->make(DescriptionCache::class)->maxEntries);
        } finally {
            Container::setInstance($previous);
        }
    }

    public function testComposerDeclaresThinkServiceAndPublishableConfig(): void
    {
        $root = dirname(__DIR__);
        $content = file_get_contents($root . '/composer.json');
        self::assertIsString($content);

        /** @var array{extra?: array{think?: array{services?: list<string>, config?: array<string, string>}}} $composer */
        $composer = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame([EnumService::class], $composer['extra']['think']['services'] ?? null);
        self::assertSame('config/think_enum.php', $composer['extra']['think']['config']['think_enum'] ?? null);
        self::assertFileExists($root . '/config/think_enum.php');
    }
}

# think-enum

基于 ThinkPHP 8.1+ / PHP 8.4+ 的枚举增强工具。原生 `BackedEnum` 负责取值，本包提供纯粹的枚举语义；描述渲染由显式注入的解析器负责。

## 概览

- 原生 `BackedEnum` + 细粒度契约，核心零全局依赖、零助手函数；Service 自动注册，门面仅作可选静态代理
- 描述来源通过 `TranslationProvider` 注入，`EnumDescriptionResolver` 负责解析与缓存
- 描述缓存是实例状态，可按请求创建/销毁，不污染常驻进程
- PHP 8.4 属性钩子、不对称可见性、交集类型与 `#[\Deprecated]` 已用于核心对象
- 严格区分 `1` 与 `'1'`；重复 backing value 有统一异常策略
- 面向前端的 `options()`、`map()`、`labels()` 与严格验证规则

## 安装

```shell
composer require initearth/think-enum
php think service:discover
php think vendor:publish
```

`service:discover` 根据 `extra.think.services` 自动注册 `EnumService`；`vendor:publish` 根据 `extra.think.config` 把默认配置复制到宿主项目 `config/think_enum.php`。配置键为 `think_enum`，不发布时扩展也会使用内置默认值。

环境要求：PHP 8.4+、ThinkPHP 8.1+。

## Service 与门面

`EnumService::register()` 通过 `$this->app->bind()` 绑定：

- `TranslationProvider` → 配置指定的实现，默认 `ThinkLangProvider`
- `DescriptionCache` → 按 `think_enum.description_cache.max_entries` 构造的实例
- `think-enum` → `EnumDescriptionResolver`，供门面调用

`boot()` 监听 `think\event\HttpEnd`，在请求结束时清理描述缓存，避免 Think-Swoole 常驻进程跨请求污染。若 `clear_on_http_end` 设为 `false`，则不监听。

宿主项目可使用门面：

```php
use Initearth\ThinkEnum\Facade\EnumDescription;

EnumDescription::describe(UserType::MODERATOR);
EnumDescription::clear();
```

门面带完整 `@method` PHPDoc，IDE 可直接补全解析器的公开方法；业务逻辑仍推荐构造器注入 `EnumDescriptionResolver`。

## 定义枚举

枚举必须实现 `EnhancedEnum` 并使用 `EnumEnhance` trait；必须是 `int` 或 `string` backed，unit enum 不受支持。

```php
<?php

namespace app\enums;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum UserType: int implements EnhancedEnum
{
    use EnumEnhance;

    case ADMINISTRATOR = 0;
    case MODERATOR = 1;
    case SUBSCRIBER = 2;
}
```

`EnhancedEnum` 由 `DescribableEnum`、`ComparableEnum`、`ResolvableEnum`、`ExportableEnum` 组合而成。

## 构造描述解析器（组合根）

所有依赖都在应用启动/组合根创建；业务代码只接收 `EnumDescriptionResolver`：

```php
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkEnum\Support\I18n\ThinkLangProvider;
use think\Container;

/** @var \think\Lang $lang */
$lang = Container::getInstance()->make('lang');

$descriptions = new EnumDescriptionResolver(
    new ThinkLangProvider($lang),
    new DescriptionCache(256)
);
```

`DescriptionCache` 是实例对象；在 Think-Swoole 中建议按请求绑定或每次注入新实例。枚举索引只缓存类元数据，不缓存请求上下文。

## 基础取值与校验

```php
UserType::ADMINISTRATOR->value; // 0
UserType::names();              // ['ADMINISTRATOR', 'MODERATOR', 'SUBSCRIBER']
UserType::values();             // [0, 1, 2]

UserType::hasValue(1);          // true
UserType::hasValue('1');        // false，严格匹配类型
UserType::hasName('MODERATOR'); // true，始终区分大小写
```

## 实例化与比较

```php
$enum = UserType::fromName('MODERATOR');
$enum = UserType::fromValue(1);
$enum = UserType::guess(1);

UserType::tryFromValue('1');      // null
UserType::tryGuess('NOT_EXIST');  // null

$enum->describe($descriptions);              // '主持人'
$enum->is(UserType::MODERATOR);              // true
$enum->isNot(UserType::ADMINISTRATOR);       // true
$enum->isAny([UserType::MODERATOR, UserType::SUBSCRIBER]); // true
```

`guess()` / `tryGuess()` 优先按 name 匹配；`is()` / `isAny()` 接受任意 `BackedEnum`，跨枚举比较返回 `false`。

非法 name 或 value 抛出 `\ValueError`；歧义值抛出 `DuplicateValueException`。

## 描述与多语言

先开启 ThinkPHP 的语言分组支持：

```php
// config/lang.php
return [
    'allow_group' => true,
];
```

在语言目录创建 `enums.php`，`i:` 表示整数值，`s:` 表示字符串值：

```php
<?php

use app\enums\UserType;

return [
    'enums' => [
        UserType::class . '.i:0' => '管理员',
        UserType::class . '.i:1' => '主持人',
        UserType::class . '.i:2' => '订阅用户',
    ],
];
```

调用方式：

```php
$enum->describe($descriptions);
$enum->describe($descriptions, 'custom');

UserType::labels($descriptions);
UserType::toArray($descriptions);
UserType::options($descriptions);
UserType::toSelectArray($descriptions, 'custom');
```

未配置翻译时回退为内置文案或根据 name 生成的文案，例如 `HTTP_NOT_FOUND` → `Http Not Found`。

### 替换翻译来源

不再有全局 provider 注册表；不同作用域使用不同的解析器实例即可天然隔离：

```php
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;

$provider = new class () implements TranslationProvider {
    public function translate(string $key): ?string
    {
        return null;
    }

    public function cacheKey(): string
    {
        return 'my-source';
    }

    public function identity(): string
    {
        return self::class;
    }
};

$scoped = new EnumDescriptionResolver($provider, new DescriptionCache());
$enum->describe($scoped); // 不会影响其他解析器
```

`cacheKey()` 变化时缓存自动隔离；同一解析器内可调用 `forgetEnum(UserType::class)` 或 `clear()` 主动失效。

## 高级查询

```php
use Initearth\ThinkEnum\Support\Enums\ResolveMode;

UserType::resolve('ADMINISTRATOR');                  // 自动：先 name，再 value
UserType::resolve(1, ResolveMode::VALUE);            // 仅按 value
UserType::tryResolve(1, ResolveMode::NAME);          // null
UserType::fromValues([0, 1]);                        // [case, case]
UserType::map();                                     // [0 => case, 1 => case, ...]
UserType::labels($descriptions);                     // ['ADMINISTRATOR' => '管理员', ...]
```

`resolve()` 无效输入抛 `\ValueError`，歧义值抛 `DuplicateValueException`；`tryResolve()` 返回 `null`。

## 导出

```php
UserType::toArray($descriptions);
/*
[
    ['name' => 'ADMINISTRATOR', 'value' => 0, 'description' => '管理员'],
    ...
]
*/

UserType::options($descriptions);
/*
[
    ['label' => '管理员', 'value' => 0],
    ...
]
*/

UserType::toSelectArray($descriptions);
/*
[0 => '管理员', 1 => '主持人', 2 => '订阅用户']
*/
```

`options()` 保留字符串值的原始类型；`toSelectArray()` 的纯数字字符串键会被 PHP 转成整数。

## 重复值与自检

```php
UserType::assertUniqueValues(); // 有重复值时抛出 DuplicateValueException
```

重复 backing value 时：`fromValue()`/`guess()` 抛异常，`tryFromValue()`/`tryGuess()` 返回 `null`，`hasValue()` 返回 `false`，`hasAmbiguousValue()` 返回 `true`，`toSelectArray()` 抛异常。

## ThinkPHP 集成

### 模型字段

模型必须实现 `enumDescriptionResolver()`，由构造器注入解析器：

```php
use Initearth\ThinkEnum\Support\Integration\EnumModelCast;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use think\Model;

class User extends Model
{
    use EnumModelCast;

    public function __construct(
        private readonly EnumDescriptionResolver $descriptions,
        array|object $data = [],
    ) {
        parent::__construct($data);
    }

    protected function enumDescriptionResolver(): EnumDescriptionResolver
    {
        return $this->descriptions;
    }

    protected function getOptions(): array
    {
        return [
            'schema' => ['status' => UserType::class],
            'type'   => ['status' => UserType::class],
        ];
    }
}
```

`initializeEnumCast()` 已标记 `#[\Deprecated]`，无需再调用。

### 验证规则

```php
use Initearth\ThinkEnum\Support\Integration\EnumValidation;
use think\Validate;

$validate = new Validate();
(new EnumValidation())->register($validate);
// 规则：'status' => 'require|enhanced_enum:' . UserType::class
```

### 语言包加载

`EnumLangLoader` 同样通过构造器注入 `Lang` 与解析器：

```php
use Initearth\ThinkEnum\Support\Integration\EnumLangLoader;

$loader = new EnumLangLoader($lang, $descriptions);
$loader->load($file);
$loader->discover([$langPath]);
```

加载成功后清理注入解析器的缓存；仍需在 ThinkPHP 中开启 `allow_group`。

## PHP 8.4 设计要点

- `DescriptionCache::$maxEntries` 使用属性钩子做写入校验，配合 `public private(set)` 防止外部改写。
- `EnumDescriptionResolver::$namespace` 是派生属性钩子，替代 `getNamespace()` 样板代码。
- `EnumIndex` 以不对称可见性暴露只读元数据属性，替代一组 getter。
- `describe()`/`cacheKey()` 参数是 `BackedEnum&DescribableEnum` 交集类型。
- `ResolveMode` 与 `match` 统一解析策略；`#[\Deprecated]` 标记遗留空方法。
- 源码不使用 `config()`、`app()`、`cache()`、`request()`、`Facade` 或 `Container::getInstance()`。

## 开发

```shell
composer install
composer validate --strict
composer test          # Pest 3 / PHPUnit 11
composer phpstan       # PHPStan Level 9 + strict rules
composer cs-check
```

CI 配置位于 `.github/workflows/ci.yml`，在 PHP 8.4 环境执行 Composer 校验、PHPStan Level 9 与 Pest 测试。

License: MIT

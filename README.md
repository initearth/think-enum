# think-enum

基于 ThinkPHP 8.1+ / PHP 8.4+ 的枚举增强工具。原生 `BackedEnum` 负责取值，本包提供统一的描述、实例化、比较与批量导出 API。

## 概览

- 扩展原生 `BackedEnum`，提供实例化、校验、比较与导出方法
- 描述来自 ThinkPHP 语言包，通过 `TranslationProvider` 解耦，可替换
- 重复 backing value 有统一的异常策略与自检入口
- 面向前端组件的 `options()`、`map()`、`labels()`，以及按语言集失效的描述缓存
- `ResolveMode` 显式控制按名称/值/自动解析；`fromValues()` 批量实例化
- ThinkPHP 模型字段转换与严格枚举验证规则集成

## 安装

```shell
composer require initearth/think-enum
```

环境要求：PHP 8.4+，ThinkPHP 8.1+。作为库项目，本仓库不提交 `composer.lock`；CI 分别验证依赖的最高版本与最低版本。

## 定义枚举

枚举必须实现 `EnhancedEnum` 并使用 `EnumEnhance` trait；必须是 `int` 或 `string` backed，unit enum 不受支持。

```php
<?php

namespace app\enums;

use Initearth\enum\think\support\contracts\EnhancedEnum;
use Initearth\enum\think\support\traits\EnumEnhance;

enum UserType: int implements EnhancedEnum
{
    use EnumEnhance;

    case ADMINISTRATOR = 0;
    case MODERATOR = 1;
    case SUBSCRIBER = 2;
}
```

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
$enum = UserType::fromName('MODERATOR');  // 按 name 实例化
$enum = UserType::fromValue(1);           // 按 value 实例化
$enum = UserType::guess('ADMINISTRATOR'); // 先按 name、再按 value

// 无需异常时使用 try* 系列，未匹配返回 null
UserType::tryFromValue('1'); // null
UserType::tryGuess('NOT_EXIST'); // null

$enum->description();                        // '主持人'
$enum->is(UserType::MODERATOR);              // true
$enum->isNot(UserType::ADMINISTRATOR);       // true
$enum->isAny([UserType::MODERATOR, UserType::SUBSCRIBER]); // true
```

`guess()` / `tryGuess()` 优先按 name 匹配，因此若某字符串值恰好等于另一个 case 的 name，name 优先。`is()` / `isAny()` 接受任意 `BackedEnum`；与不同枚举比较时返回 `false`，不会抛异常。

非法的 name 或 value 会抛出 `\ValueError`。

## 描述与多语言

先开启 ThinkPHP 的语言分组支持：

```php
// config/lang.php
return [
    'allow_group' => true,
];
```

然后在语言目录（如 `lang/zh-cn/`）创建 `enums.php`，以分组名为第一层键，以「枚举类名.值类型前缀:枚举值」为第二层键。`i:` 表示整数、`s:` 表示字符串，用于区分 `1` 与 `'1'`，同时保留原始大小写：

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

调用 `description()`、`toArray()`、`options()` 或 `toSelectArray()` 时按当前语言集读取；未配置时回退为根据 name 生成的文案，例如 `HTTP_NOT_FOUND` → `Http Not Found`。可通过第二个参数指定分组：

```php
UserType::description('custom');
UserType::toSelectArray('custom');
```

### 替换翻译来源

枚举描述通过 `TranslationProvider` 获取，默认实现是 `ThinkLangProvider`。可全局替换：

```php
use Initearth\enum\think\support\contracts\TranslationProvider;
use Initearth\enum\think\support\i18n\TranslationProviderRegistry;

TranslationProviderRegistry::set(new class implements TranslationProvider {
    public function translate(string $key): ?string
    {
        return /* 从任意来源读取文案 */ null;
    }

    public function cacheKey(): string
    {
        return 'my-source'; // 语言切换时必须变化
    }
});
```

也可只覆盖单个枚举的 `protected translationProvider()` 方法。`ThinkLangProvider` 在 ThinkPHP 容器未初始化时返回 `null`，描述自动回退，不会报错。

## 高级查询

```php
use Initearth\enum\think\support\enums\ResolveMode;

UserType::resolve('ADMINISTRATOR');                  // 自动：先 name，再 value
UserType::resolve(1, ResolveMode::VALUE);            // 仅按 value
UserType::tryResolve(1, ResolveMode::NAME);          // null

UserType::fromValues([0, 1]);                        // [UserType::ADMINISTRATOR, UserType::MODERATOR]
UserType::map();                                     // [0 => case, 1 => case, ...]
UserType::labels();                                  // ['ADMINISTRATOR' => '管理员', ...]
```

`resolve()` 在无效输入时抛出 `\ValueError`；`tryResolve()` 返回 `null`。`fromValues()` 会聚合所有非法值后一次性报告。

## 导出

```php
UserType::toArray();
/*
[
    ['name' => 'ADMINISTRATOR', 'value' => 0, 'description' => '管理员'],
    ...
]
*/

UserType::options();
/*
[
    ['label' => '管理员', 'value' => 0],
    ...
]
*/

UserType::toSelectArray();
/*
[0 => '管理员', 1 => '主持人', 2 => '订阅用户']
*/
```

`options()` 保留字符串值的原始类型，适合直接传给前端组件；`toSelectArray()` 返回键值映射，但 PHP 会把纯数字字符串键转换成整数，例如 `'1'` 会变成 `1`。

## 重复值与自检

PHP 允许枚举存在重复 backing value，但这会让按值查找产生歧义。本包统一处理如下：

- `fromValue()` / `guess()` 遇到歧义值抛出 `DuplicateValueException`
- `tryFromValue()` / `tryGuess()` 返回 `null`
- `hasValue()` 返回 `false`，`hasAmbiguousValue()` 返回 `true`
- `toSelectArray()` 抛出 `DuplicateValueException`
- `assertUniqueValues()` 可用于测试或启动自检

```php
use Initearth\enum\think\support\exception\DuplicateValueException;

UserType::assertUniqueValues(); // 有重复值时抛出 DuplicateValueException
```

## 描述缓存

描述按「枚举类 + 值 + 语言分组 + 翻译来源的 cacheKey」缓存，批量导出时不会重复查询语言包。语言切换后 `ThinkLangProvider::cacheKey()` 随语言集变化，缓存自动隔离；自定义来源需自行保证 `cacheKey()` 正确。需要主动失效时可调用：

```php
UserType::clearDescriptionCache();
```

## 内置枚举

```php
use Initearth\enum\think\support\enums\HttpStatusCode;

HttpStatusCode::HTTP_OK;        // value 200
HttpStatusCode::HTTP_NOT_FOUND; // value 404
```

## ThinkPHP 集成

ThinkORM 原生支持 `BackedEnum` 类型转换。本包提供 `EnumModelCast`，让枚举字段读取时输出描述：

```php
use Initearth\enum\think\support\integration\EnumModelCast;
use Initearth\enum\think\support\integration\EnumValidation;
use think\Model;
use think\Validate;

class User extends Model
{
    use EnumModelCast;

    protected function getOptions(): array
    {
        return [
            'schema' => ['status' => UserType::class],
            'type'   => ['status' => UserType::class],
        ];
    }

    protected function initialize(): void
    {
        $this->initializeEnumCast();
    }
}

$validate = new Validate();
EnumValidation::register($validate);
// 规则：'status' => 'require|enhanced_enum:' . UserType::class
```

`enhanced_enum` 规则使用本包的严格类型匹配（`'1'` 不会匹配整数枚举）。若语言包未由应用自动加载，可用 `EnumLangLoader::load($file)` 显式加载；仍需在 ThinkPHP 中开启 `allow_group`。

## 设计决策

- **严格类型**：`1` 与 `'1'` 互不匹配，避免隐式转换带来的错配。
- **`i:` / `s:` 键前缀**：语言包键必须能区分类型不同的 backing value，同时保留大小写。
- **name 优先**：`guess()` 在字符串值撞上其他 case 名称时优先按 name 解析，规则单一可预测。
- **统一异常**：重复值相关错误统一使用 `DuplicateValueException`，非法 name/value 使用 `\ValueError`。
- **分层**：trait 只负责枚举语义，翻译来源、索引缓存分别由 `TranslationProvider` 与 `EnumIndex` 承担。

## 开发

```shell
composer install
composer validate --strict
composer test
composer phpstan          # 含 PHPStan strict rules
composer cs-check         # PSR-12 代码风格
composer cs-fix
composer coverage-check   # 覆盖率低于 80% 时失败
composer infection        # 变异测试，需要 pcov/xdebug
```

CI 在 PHP 8.4 / 8.5 与最高 / 最低依赖版本组合下运行测试、严格静态分析与代码风格检查。变更记录见 `CHANGELOG.md`。

### API 文档

API 文档由源码 PHPDoc 经 phpDocumentor 生成；推送到 `main` 后由 GitHub Actions 自动发布到 GitHub Pages。本地生成：

```shell
curl -fsSL https://github.com/phpDocumentor/phpDocumentor/releases/download/v3.10.0/phpDocumentor.phar -o tools/phpDocumentor.phar
composer docs
# 打开 .phpdoc/build/index.html
```

PHAR 与构建产物均已加入 `.gitignore`，无需提交到仓库。

本地实时预览需要两个终端：一个监听源码变化并自动重建，另一个提供带自动刷新的静态服务。

```shell
# 终端 1：src/ 或 phpdoc.dist.xml 变化后自动重建
composer docs-watch

# 终端 2：任选一个空闲端口启动预览（路由脚本会注入 1 秒轮询的自动刷新）
php -S 127.0.0.1:4511 -t .phpdoc/build tools/docs-server.php
```

打开 `http://127.0.0.1:4511/`；修改任意 `src/**/*.php` 的 PHPDoc 后，文档会自动重建并刷新页面。项目的 `process-timeout` 已设为 `0`，避免 Composer 在默认 300 秒后终止长驻的监听进程。

## License

MIT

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

`EnhancedEnum` 是纯组合契约，由 `DescribableEnum`、`ComparableEnum`、`ResolvableEnum` 与 `ExportableEnum` 组成。只需要其中一部分能力的外部包可以单独依赖细粒度契约，实现仍由 `EnumEnhance` trait 提供。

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
$enum = UserType::guess(1);               // 先按 name、再按 value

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
$enum->description('custom');
UserType::toSelectArray('custom');
```

### 替换翻译来源

枚举描述通过 `TranslationProvider` 获取，默认实现是 `ThinkLangProvider`。可全局替换：

```php
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\TranslationProviderRegistry;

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
use Initearth\ThinkEnum\Support\Enums\ResolveMode;

UserType::resolve('ADMINISTRATOR');                  // 自动：先 name，再 value
UserType::resolve(1, ResolveMode::VALUE);            // 仅按 value
UserType::tryResolve(1, ResolveMode::NAME);          // null

UserType::fromValues([0, 1]);                        // [UserType::ADMINISTRATOR, UserType::MODERATOR]
UserType::map();                                     // [0 => case, 1 => case, ...]
UserType::labels();                                  // ['ADMINISTRATOR' => '管理员', ...]
```

`resolve()` 在无效输入时抛出 `\ValueError`，遇到歧义值时抛出 `DuplicateValueException`；`tryResolve()` 返回 `null`。`fromValues()` 会聚合普通非法值后一次性报告，歧义值则立即抛出 `DuplicateValueException`。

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

PHP 允许枚举存在重复 backing value，但这会让按值查找产生歧义。需要注意：PHP 8.4 在通过 `E::CASE` 常量或 `E::from()` 访问这些 case 时会直接抛出 `Duplicate value in enum` 错误；本包的能力仅能保证通过 `cases()`、`fromName()` / `tryFromName()` 等入口正常使用。本包统一处理如下：

- `fromValue()` / `guess()` 遇到歧义值抛出 `DuplicateValueException`
- `tryFromValue()` / `tryGuess()` 返回 `null`
- `hasValue()` 返回 `false`，`hasAmbiguousValue()` 返回 `true`
- `toSelectArray()` 抛出 `DuplicateValueException`
- `assertUniqueValues()` 可用于测试或启动自检

```php
use Initearth\ThinkEnum\Support\Exception\DuplicateValueException;

UserType::assertUniqueValues(); // 有重复值时抛出 DuplicateValueException
```

## 描述缓存

描述按「枚举类 + 翻译键 + 翻译来源的 cacheKey」缓存，批量导出时不会重复查询语言包；歧义枚举的翻译键会追加 case 名称以区分同值 case。语言切换后 `ThinkLangProvider::cacheKey()` 随语言集变化，缓存自动隔离；自定义来源需自行保证 `cacheKey()` 正确。

需要主动失效或调整容量时：

```php
use Initearth\ThinkEnum\Support\I18n\TranslationProviderRegistry;
use Initearth\ThinkEnum\Support\Internal\DescriptionCache;

UserType::clearDescriptionCache();                 // 清空单个枚举类
TranslationProviderRegistry::reset();             // 清空全部缓存并恢复默认 provider
DescriptionCache::configure(512);                 // 默认容量 256，缩小容量会立即淘汰最旧条目
```

`TranslationProviderRegistry::withProvider($provider, $callback)` 可在作用域内临时替换 provider，结束时自动恢复，适合长驻进程与多租户隔离。

## 内置枚举

```php
use Initearth\ThinkEnum\Support\Enums\HttpStatusCode;

HttpStatusCode::HTTP_OK;        // value 200
HttpStatusCode::HTTP_NOT_FOUND; // value 404
```

## ThinkPHP 集成

ThinkORM 原生支持 `BackedEnum` 类型转换。本包提供 `EnumModelCast`：读取字段时仅把 `EnhancedEnum` 字段转换为描述，原生 `BackedEnum` 字段保持枚举实例，不会因混用而报错：

```php
use Initearth\ThinkEnum\Support\Integration\EnumModelCast;
use Initearth\ThinkEnum\Support\Integration\EnumValidation;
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

`enhanced_enum` 规则使用本包的严格类型匹配（`'1'` 不会匹配整数枚举）。若语言包未由应用自动加载，可显式加载单个文件或发现指定目录下的 `enums.php`：

```php
use Initearth\ThinkEnum\Support\Integration\EnumLangLoader;

EnumLangLoader::load($file);              // 单个语言包文件
EnumLangLoader::discover([$langPath]);    // 扫描目录下的 enums.php，不会默认自动发现
```

两种加载方式都会在成功后清空描述缓存；仍需在 ThinkPHP 中开启 `allow_group`。

## 设计决策

- **严格类型**：`1` 与 `'1'` 互不匹配，避免隐式转换带来的错配。
- **`i:` / `s:` 键前缀**：语言包键必须能区分类型不同的 backing value，同时保留大小写。
- **name 优先**：`guess()` 在字符串值撞上其他 case 名称时优先按 name 解析，规则单一可预测。
- **统一异常**：包括 `resolve()` 在内的重复值相关错误统一使用 `DuplicateValueException`，非法 name/value 使用 `\ValueError`。
- **公共键**：翻译键由 `EnumTranslationKey` 统一构造，可供依赖包复用，避免多处拼接。
- **分层**：`EnhancedEnum` 只做能力组合，trait 负责枚举语义，翻译来源、索引缓存分别由 `TranslationProvider` 与 `EnumIndex` 承担。
- **命名空间**：统一使用 `Initearth\ThinkEnum\`，v3 起不再保留旧命名空间别名。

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

## License

MIT

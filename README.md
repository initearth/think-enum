# think-enum

PHP 枚举增强工具，通过合理地定义枚举使代码更加规范、易读、易维护；默认提供 ThinkPHP 8 语言包适配器。

本项目要求 PHP 8.4+：原生枚举自 PHP 8.1 起提供，而本项目使用了 `array_find()` / `array_any()` 与 `#[\Deprecated]` 等 PHP 8.4 特性。更多信息可参考：[PHP 枚举文档](https://www.php.net/manual/zh/language.enumerations.php)。

## 概览

- 扩展原生 `BackedEnum`，提供实用的实例化、取值与比较方法
- `EnumEnhance`：ThinkPHP 环境下自动读取语言包，框架缺失或未初始化时优雅退化
- `EnumEnhanceCore`：无框架依赖的核心 trait，可接入任意多语言实现
- 支持 PHP 8.4+，ThinkPHP 8.1+ 为可选项

## 安装

环境要求：PHP 8.4+；ThinkPHP 8.1+ 仅在使用语言包适配器时需要。

```shell
composer require initearth/think-enum
```

非 ThinkPHP 项目可直接使用 `EnumEnhanceCore`，并通过覆写 `translate()` 接入自己的多语言实现：

```php
use Initearth\enum\think\support\traits\EnumEnhanceCore;

enum Status: string
{
    use EnumEnhanceCore;

    case ACTIVE = 'active';

    protected function translate(string $key): ?string
    {
        return str_ends_with($key, ':active') ? '启用' : null;
    }
}

Status::ACTIVE->description(); // '启用'
```

## 常规使用

### 定义枚举

```php
<?php

namespace app\enums;

use Initearth\enum\think\support\traits\EnumEnhance;

enum UserType: int
{
    use EnumEnhance;

    case ADMINISTRATOR = 0;
    case MODERATOR = 1;
    case SUBSCRIBER = 2;
}
```

枚举必须是 `int` 或 `string` backed（`enum X: int|string`）；unit enum 不受支持。枚举值应保持唯一；重复值会在 `fromValue()`、`guess()` 与 `toSelectArray()` 中抛出明确异常。ThinkPHP 项目使用 `EnumEnhance`，其他项目使用 `EnumEnhanceCore`。

### 基础取值

```php
// 获取枚举的值
UserType::ADMINISTRATOR->value; // 0

// 获取所有已定义枚举的名称
$names = UserType::names(); // ['ADMINISTRATOR', 'MODERATOR', 'SUBSCRIBER']

// 获取所有已定义枚举的值
$values = UserType::values(); // [0, 1, 2]
```

### 枚举校验

```php
UserType::hasValue(1);          // true
UserType::hasValue(-1);         // false
UserType::hasName('MODERATOR'); // true
UserType::hasName('ADMIN');     // false
```

`hasValue()` 默认严格匹配类型；`hasName()` 的两种模式都区分大小写，`$strict=false` 仅保留历史实现。`hasValue($value, false)` 使用宽松比较，但取值 API（`fromValue()` / `tryFromValue()` / `guess()`）始终严格匹配类型，因此宽松校验通过的值未必能实例化。当前模式下的歧义值返回 `false`；`hasAmbiguousValue($value, $strict = true)` 可分别检查严格重复值与宽松比较命中多个 case。

### 枚举实例化

```php
$enum = UserType::fromName('MODERATOR');  // 根据名称实例化
$enum = UserType::fromValue(1);           // 根据值实例化
$enum = UserType::guess('ADMINISTRATOR'); // 自动根据名称或值实例化

$enum->name;          // 'MODERATOR'（原生只读属性，推荐）
$enum->value;         // 1（原生只读属性，推荐）
$enum->description(); // '主持人'（根据语言包返回描述）
```

若传入非法的名称或值，将抛出 `\ValueError` 异常。

不需要异常时，可使用 `tryFromName()` / `tryFromValue()` / `tryGuess()`，未匹配返回 `null`：

```php
UserType::tryFromName('MODERATOR'); // UserType::MODERATOR
UserType::tryFromValue('1');        // null（int 枚举不匹配字符串）
UserType::tryGuess('NOT_EXIST');    // null
```

`guess()` / `tryGuess()` 优先按 name 匹配，再按 value 匹配；若某个字符串值恰好等于另一个 case 的 name，name 优先。

为兼容旧版本，trait 仍保留 `name()` 与 `value()` 方法，并已使用 PHP 8.4 原生 `#[\Deprecated]` 属性标记，调用时会触发 `E_USER_DEPRECATED`；建议使用原生属性。

### 枚举比较

```php
$enum = UserType::ADMINISTRATOR;

$enum->is(UserType::ADMINISTRATOR);                            // true
$enum->isNot(UserType::MODERATOR);                             // true
$enum->isAny([UserType::ADMINISTRATOR, UserType::SUBSCRIBER]); // true
```

### toArray

```php
$array = UserType::toArray();
/*
[
    ['name' => 'ADMINISTRATOR', 'value' => 0, 'description' => '管理员'],
    ['name' => 'MODERATOR',     'value' => 1, 'description' => '主持人'],
    ['name' => 'SUBSCRIBER',    'value' => 2, 'description' => '订阅用户'],
]
*/
```

### toSelectArray

```php
$array = UserType::toSelectArray(); // 支持多语言配置
/*
[
    0 => '管理员',
    1 => '主持人',
    2 => '订阅用户',
]
*/
```

注意：PHP 数组会把纯数字字符串键转成整数，因此字符串枚举值为 `'1'` 时，返回数组的键会是整数 `1`，而非字符串 `'1'`。

## 多语言描述

先开启 ThinkPHP 的语言分组支持：

```php
// config/lang.php
return [
    'allow_group' => true,
];
```

然后在应用语言目录（如 `lang/zh-cn/`）下创建 `enums.php` 文件，以分组名作为第一层键，以「枚举类名.值类型前缀:枚举值」作为第二层键。值类型前缀为 `i:`（整数）或 `s:`（字符串），用于区分 `1` 与 `'1'`，同时保留大小写：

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

调用 `description()`、`toArray()` 或 `toSelectArray()` 时，会依据当前语言集自动读取对应语言包中的描述；未配置时返回根据枚举 name 生成的默认描述，例如 `HTTP_NOT_FOUND` 回退为 `Http Not Found`。注意：v1.x 早期默认回退文案是 `Httpok`，现已改为保留词边界的 `Http Not Found`，依赖旧输出的代码需要调整。v1.0 全小写的旧键仍会作为兜底读取，但建议迁移到新格式。`EnumEnhance` 在 ThinkPHP 未安装或容器未初始化时不会报错，而是直接使用默认描述。

可通过 `$localizationGroup` 参数指定语言分组，默认为 `enums`：

```php
UserType::toSelectArray('enums');   // 读取 lang/{langset}/enums.php 中的 enums 分组
UserType::toSelectArray('custom');  // 读取 lang/{langset}/custom.php 中的 custom 分组
```

## 内置枚举

包内提供常用枚举，可直接使用：

```php
use Initearth\enum\think\support\enums\HttpStatusCode;

HttpStatusCode::HTTP_OK;        // 枚举实例，value 为 200
HttpStatusCode::HTTP_NOT_FOUND; // 枚举实例，value 为 404
```

## 开发

```shell
composer install
composer validate --strict
composer test
composer phpstan
```

测试覆盖核心 trait、`EnumEnhance` 的 ThinkPHP 语言包路径，以及移除 `lang` 容器实例后的退化路径；CI 还会以 `--no-dev` 安装后运行 `php tests/no-framework.php`，验证完全不安装 ThinkPHP 时的路径。`composer.lock` 已纳入版本管理，提交依赖调整时请一并提交锁文件。

## License

MIT

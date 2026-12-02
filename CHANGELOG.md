# Changelog

本项目按全新开发方式维护，不保留历史兼容分支。版本号遵循语义化版本规范。

## [4.0.0] - 2026-12-03

### Added

- ThinkPHP 8.1 原生 `EnumService`：`register()` 绑定翻译提供器、描述缓存与解析器别名，`boot()` 监听 `HttpEnd` 清理缓存
- 可发布的默认配置 `config/think_enum.php`，通过 `extra.think.config` 注册
- IDE 友好门面 `Initearth\ThinkEnum\Facade\EnumDescription`，提供完整 `@method` PHPDoc
- PHPStan Level 9 配置 `phpstan.neon` 与 ThinkPHP 容器/模型 stub
- Pest 3 / PHPUnit 11 测试栈及核心类单元测试
- `.github/workflows/ci.yml`：PHP 8.4 下运行 Composer 校验、PHPStan 与 Pest

### Changed

- 全面改为构造器依赖注入：移除 `Container::getInstance()`、`TranslationProviderRegistry` 与全局描述缓存
- 描述 API 改为显式注入 `EnumDescriptionResolver`：`describe()`、`labels()`、`toArray()`、`options()`、`toSelectArray()`
- `ThinkLangProvider`、`EnumLangLoader`、`EnumValidation` 改为实例服务；模型 trait 要求实现 `enumDescriptionResolver()`
- 描述缓存迁移到 `Initearth\ThinkEnum\Support\I18n\DescriptionCache` 实例，可通过属性钩子配置容量
- `EnumIndex` 用不对称可见性暴露不可变元数据，移除一组 getter
- `EnumModelCast::initializeEnumCast()` 标记 `#[\Deprecated]`

### Removed

- `TranslationProviderRegistry` 与 `Initearth\ThinkEnum\Support\Internal\DescriptionCache`
- 枚举上的 `translationProvider()`、`description()`、`clearDescriptionCache()` 覆写入口
- 覆盖率与变异测试配置：`infection.json5`、`tools/check-coverage.php`、相关 Composer 脚本与 CI 步骤

## [3.1.0] - 2026-12-02

### Fixed

- `EnumModelCast` 同时覆盖 `get()`、`__get()`、`getAttr()` 与 `toArray()` / JSON 序列化路径，原生 `BackedEnum` 字段仍保持原值
- `resolve()` 在 AUTO 模式下恢复 name 优先语义，只有名称未命中时才报告歧义值
- `EnumTranslationKey::forCase()` 自动识别歧义枚举并追加 case name，避免依赖包生成无法命中的键

### Documentation

- 明确 PHP 8.4 中重复 backing value 枚举不能通过 `E::CASE` / `E::from()` 常规引用

## [3.0.0] - 2026-12-02

### Added

- 细粒度契约 `DescribableEnum`、`ComparableEnum`、`ResolvableEnum`、`ExportableEnum`；`EnhancedEnum` 改为纯组合
- 公共翻译键值对象 `EnumTranslationKey`，供本包及依赖包统一构造语言包键
- `TranslationProviderRegistry::withProvider()` 提供作用域 provider 与自动恢复
- `DescriptionCache::configure()` / `maxEntries()` 支持容量配置
- `EnumLangLoader::discover()` 支持显式发现目录下的 `enums.php`

### Changed

- 命名空间统一为 `Initearth\ThinkEnum\`，子命名空间与目录统一为 PascalCase；旧命名空间与别名全部移除
- `EnhancedEnum` 不再直接声明方法；实现仍由 `EnumEnhance` trait 提供
- `EnumModelCast` 仅转换 `EnhancedEnum` 字段，原生 `BackedEnum` 保持原值；显式设置的增强枚举实例也输出描述
- `resolve()` 遇到歧义值改为抛出 `DuplicateValueException`，与其余 API 统一
- 歧义枚举的翻译键与缓存键追加 case 名称，避免同值 case 共用描述
- CI 移除 `continue-on-error`，变异测试成为真实门禁

### Fixed

- `EnumLangLoader::load()` 成功后清空描述缓存，延迟加载语言包立即生效
- `DuplicateValueException::forEnum()` 异常消息保留 `i:` / `s:` 类型前缀
- README 示例与 PHPDoc 边界行为描述修正

## [1.0.0] - 2026-12-01

- 首个正式版本，包含枚举增强 API、翻译缓存与 ThinkPHP 集成能力。

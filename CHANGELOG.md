# Changelog

本项目按全新开发方式维护，不保留历史兼容分支。版本号遵循语义化版本规范。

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

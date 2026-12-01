# Changelog

本项目按全新开发方式维护，不保留历史兼容分支。版本号遵循语义化版本规范。

## [Unreleased]

### Added

- `EnhancedEnum` 契约与 `EnumEnhance` trait，提供实例化、校验、比较与批量导出 API
- `TranslationProvider` 抽象、`ThinkLangProvider` 实现与全局注册表
- `DescriptionCache`（LRU，容量上限 256）与语言集感知的缓存键
- `EnumIndex` 索引缓存与 `DuplicateValueException` 统一异常
- `options()`、`map()`、`labels()`、`fromValues()`、`ResolveMode` / `resolve()`
- ThinkPHP 集成：`EnumModelCast`、`EnumValidation`、`EnumLangLoader`
- CI：PHP 8.4 / 8.5 × 最高 / 最低依赖矩阵、覆盖率门禁、代码风格、严格 PHPStan 与变异测试配置

### Changed

- 类型匹配始终严格，`1` 与 `'1'` 互不匹配
- 重复 backing value 相关错误统一使用 `DuplicateValueException`
- `is()` / `isAny()` 接受任意 `BackedEnum`，跨枚举比较返回 `false`
- 库项目不提交 `composer.lock`，由 CI 验证依赖上下界

## [1.0.0] - 2026-12-01

- 首个正式版本，包含上述全部能力。

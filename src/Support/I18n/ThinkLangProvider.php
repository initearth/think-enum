<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\I18n;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use think\Lang;

/**
 * 从注入的 ThinkPHP 语言包读取枚举描述。
 */
final class ThinkLangProvider implements TranslationProvider
{
    public function __construct(private readonly Lang $lang)
    {
    }

    public function translate(string $key): ?string
    {
        $value = $this->lang->get($key);

        return is_string($value) && $value !== '' && $value !== $key ? $value : null;
    }

    public function cacheKey(): string
    {
        return $this->lang->getLangSet();
    }

    public function identity(): string
    {
        return self::class;
    }
}

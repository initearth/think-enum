<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Support\I18n\ThinkLangProvider;

return [
    /**
     * 翻译提供器实现，必须实现 TranslationProvider。
     */
    'translation_provider' => ThinkLangProvider::class,

    'description_cache' => [
        /**
         * 单个解析器实例保留的最大描述缓存条目数。
         */
        'max_entries' => 256,

        /**
         * 每次 HTTP 请求结束时清理当前解析器的描述缓存，
         * 避免 Think-Swoole 常驻进程跨请求保留翻译结果。
         */
        'clear_on_http_end' => true,
    ],
];

<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;

final class CallbackTranslationProvider implements TranslationProvider
{
    /**
     * @param \Closure(string): ?string $callback
     */
    public function __construct(private readonly \Closure $callback)
    {
    }

    public function translate(string $key): ?string
    {
        return ($this->callback)($key);
    }

    public function cacheKey(): string
    {
        return '';
    }

    public function identity(): string
    {
        return self::class;
    }
}

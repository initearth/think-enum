<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Service;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use think\event\HttpEnd;
use think\Service;

/**
 * ThinkPHP 8.1 自动注册服务。
 */
final class EnumService extends Service
{
    public const string ACCESSOR = 'think-enum';

    public const string CONFIG_KEY = 'think_enum';

    private bool $clearOnHttpEnd = true;

    public function register(): void
    {
        $config = $this->loadConfig();

        $providerClass = $config['translation_provider'] ?? null;
        if (!is_string($providerClass) || !is_a($providerClass, TranslationProvider::class, true)) {
            throw new \InvalidArgumentException(
                'think_enum.translation_provider must implement ' . TranslationProvider::class
            );
        }

        $cacheConfig = $config['description_cache'] ?? [];
        if (!is_array($cacheConfig)) {
            throw new \InvalidArgumentException('think_enum.description_cache must be an array');
        }

        $maxEntries = $cacheConfig['max_entries'] ?? 256;
        if (!is_int($maxEntries) || $maxEntries < 1) {
            throw new \InvalidArgumentException('think_enum.description_cache.max_entries must be a positive integer');
        }

        $clearOnHttpEnd = $cacheConfig['clear_on_http_end'] ?? true;
        if (!is_bool($clearOnHttpEnd)) {
            throw new \InvalidArgumentException('think_enum.description_cache.clear_on_http_end must be a boolean');
        }

        $this->clearOnHttpEnd = $clearOnHttpEnd;

        $this->app->bind(TranslationProvider::class, $providerClass);
        $this->app->bind(
            DescriptionCache::class,
            static fn (): DescriptionCache => new DescriptionCache($maxEntries)
        );
        $this->app->bind(self::ACCESSOR, EnumDescriptionResolver::class);
    }

    public function boot(): void
    {
        if (!$this->clearOnHttpEnd) {
            return;
        }

        $this->app->event->listen(HttpEnd::class, function (): void {
            $resolver = $this->app->make(EnumDescriptionResolver::class);
            if ($resolver instanceof EnumDescriptionResolver) {
                $resolver->clear();
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function loadConfig(): array
    {
        $defaults = require dirname(__DIR__, 2) . '/config/think_enum.php';
        if (!is_array($defaults)) {
            throw new \LogicException('config/think_enum.php must return an array');
        }

        $published = $this->app->config->get(self::CONFIG_KEY, []);
        if (!is_array($published)) {
            throw new \LogicException(self::CONFIG_KEY . ' config must be an array');
        }

        /** @var array<string, mixed> $defaults */
        return array_replace_recursive($defaults, $published);
    }
}

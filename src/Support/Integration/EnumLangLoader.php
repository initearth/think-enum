<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Integration;

use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use think\Lang;

/**
 * 显式加载枚举语言包文件；仍需在 ThinkPHP 中开启 allow_group。
 */
final class EnumLangLoader
{
    public function __construct(
        private readonly Lang $lang,
        private readonly EnumDescriptionResolver $descriptions,
    ) {
    }

    /**
     * 加载枚举语言包文件，并清理对应解析器缓存。
     */
    public function load(string $file, ?string $langset = null): void
    {
        $this->lang->load($file, $langset ?? '');
        $this->descriptions->clear();
    }

    /**
     * 显式发现并加载目录下的 enums.php；不做默认自动扫描。
     *
     * @param list<string>|string $paths 目录或语言包文件路径
     */
    public function discover(string|array $paths, ?string $langset = null): void
    {
        foreach ((array) $paths as $path) {
            if (is_file($path)) {
                $this->load($path, $langset);
                continue;
            }

            if (!is_dir($path)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo) {
                    continue;
                }

                if ($file->isFile() && $file->getFilename() === 'enums.php') {
                    $this->load($file->getPathname(), $langset);
                }
            }
        }
    }
}

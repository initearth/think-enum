<?php

declare(strict_types=1);

/**
 * 监听 src/ 与 phpdoc.dist.xml 的变化，自动重新生成 API 文档。
 * 用法：composer docs-watch
 */

$root = dirname(__DIR__);
$phar = $root . '/tools/phpDocumentor.phar';
$config = $root . '/phpdoc.dist.xml';

if (!is_file($phar)) {
    fwrite(STDERR, "Missing tools/phpDocumentor.phar. Download it first (see README).\n");
    exit(1);
}

/**
 * @param list<string> $paths
 *
 * @return array<string, int>
 */
function collectSnapshot(array $paths): array
{
    $snapshot = [];

    foreach ($paths as $path) {
        if (is_dir($path)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
                    $snapshot[$file->getPathname()] = $file->getMTime();
                }
            }

            continue;
        }

        if (is_file($path)) {
            $snapshot[$path] = filemtime($path) ?: 0;
        }
    }

    ksort($snapshot);

    return $snapshot;
}

/**
 * @param list<string> $command
 */
function buildDocs(array $command): bool
{
    $process = proc_open($command, [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);

    if (!is_resource($process)) {
        fwrite(STDERR, "Failed to start the documentation build.\n");

        return false;
    }

    fclose($pipes[0]);

    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $status = proc_close($process);

    if (is_string($stdout) && $stdout !== '') {
        fwrite(STDOUT, $stdout);
    }

    if (is_string($stderr) && $stderr !== '') {
        fwrite(STDERR, $stderr);
    }

    return $status === 0;
}

$command = [PHP_BINARY, $phar, 'run', '-c', $config];
$watchPaths = [$root . '/src', $config];

fwrite(STDOUT, "Building initial documentation...\n");
if (!buildDocs($command)) {
    exit(1);
}

$snapshot = collectSnapshot($watchPaths);
fwrite(STDOUT, "Watching src/ and phpdoc.dist.xml. Press Ctrl+C to stop.\n");

while (true) {
    sleep(1);

    $next = collectSnapshot($watchPaths);
    if ($next === $snapshot) {
        continue;
    }

    fwrite(STDOUT, '[' . date('H:i:s') . "] Change detected, rebuilding...\n");
    if (buildDocs($command)) {
        $snapshot = $next;
        continue;
    }

    fwrite(STDERR, "Build failed; retrying until the source changes again.\n");
}

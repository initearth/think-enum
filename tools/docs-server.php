<?php

declare(strict_types=1);

/**
 * API 文档预览服务器路由：提供静态文件，并在 HTML 页面中注入自动刷新脚本。
 * 用法：php -S 127.0.0.1:端口 -t .phpdoc/build tools/docs-server.php
 */

$root = realpath(__DIR__ . '/../.phpdoc/build');
if ($root === false || !is_dir($root)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Documentation build not found. Run `composer docs` first.\n");
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);

if ($path === '/__docs_version') {
    $index = $root . DIRECTORY_SEPARATOR . 'index.html';
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'version' => is_file($index) ? (string) filemtime($index) : '0',
    ], JSON_THROW_ON_ERROR);

    return true;
}

$relative = ltrim($path, '/');
if ($relative === '') {
    $relative = 'index.html';
}

$file = realpath($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
if ($file === false || !is_file($file) || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Not found\n");
}

$mimeTypes = [
    'css'   => 'text/css; charset=utf-8',
    'gif'   => 'image/gif',
    'htm'   => 'text/html; charset=utf-8',
    'html'  => 'text/html; charset=utf-8',
    'ico'   => 'image/x-icon',
    'jpeg'  => 'image/jpeg',
    'jpg'   => 'image/jpeg',
    'js'    => 'application/javascript; charset=utf-8',
    'json'  => 'application/json; charset=utf-8',
    'png'   => 'image/png',
    'svg'   => 'image/svg+xml',
    'txt'   => 'text/plain; charset=utf-8',
    'woff'  => 'font/woff',
    'woff2' => 'font/woff2',
    'xml'   => 'application/xml; charset=utf-8',
];

$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
header('Cache-Control: no-store');

if ($extension === 'html') {
    $reloadScript = <<<'HTML'
<script data-docs-live-reload>
(function () {
    let version = null;
    async function check() {
        try {
            const response = await fetch('/__docs_version', { cache: 'no-store' });
            if (!response.ok) {
                return;
            }
            const data = await response.json();
            if (version === null) {
                version = data.version;
                return;
            }
            if (data.version !== version) {
                window.location.reload();
            }
        } catch (error) {
            // Preview server is unavailable; keep the current page.
        }
    }
    setInterval(check, 1000);
})();
</script>
HTML;

    $html = (string) file_get_contents($file);
    $position = stripos($html, '</body>');
    if ($position === false) {
        $html .= $reloadScript;
    } else {
        $html = substr($html, 0, $position) . $reloadScript . substr($html, $position);
    }
    echo $html;

    return true;
}

readfile($file);

return true;

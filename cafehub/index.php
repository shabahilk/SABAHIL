<?php

declare(strict_types=1);

// Root entrypoint for both `php -S localhost:8000` and Apache `/cafehub/`
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

// Strip base directory only when invoked via Apache in a subdirectory (e.g. /cafehub/index.php)
$rel = $uri;
if (PHP_SAPI !== 'cli-server' && str_ends_with($scriptName, '/index.php')) {
    $scriptDir = rtrim(dirname($scriptName), '/');
    if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($uri, $scriptDir)) {
        $rel = substr($uri, strlen($scriptDir)) ?: '/';
    }
}
$rel = '/' . ltrim((string) $rel, '/');

$publicAsset = __DIR__ . '/public' . $rel;
if ($rel !== '/' && (str_starts_with($rel, '/assets/') || str_starts_with($rel, '/uploads/')) && is_file($publicAsset)) {
    $ext = strtolower(pathinfo($publicAsset, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        default => 'application/octet-stream',
    };
    header('Content-Type: ' . $mime);
    header('Cache-Control: no-cache, must-revalidate');
    readfile($publicAsset);
    exit;
}

require __DIR__ . '/public/index.php';

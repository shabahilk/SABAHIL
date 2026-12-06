<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function basePath(): string
    {
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server') {
            return '';
        }
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if (!str_ends_with($scriptName, '/index.php')) {
            return '';
        }
        $dir = rtrim(dirname($scriptName), '/');
        if ($dir === '' || $dir === '.') {
            return '';
        }
        return $dir;
    }

    public static function url(string $path = '/'): string
    {
        $path = '/' . ltrim($path, '/');
        $base = self::basePath();
        if ($path === '/') {
            return $base !== '' ? $base . '/' : '/';
        }
        return $base . $path;
    }

    public static function view(string $template, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $data['currentUser'] = $data['currentUser'] ?? Auth::user();
        $data['flashSuccess'] = self::getFlash('success');
        $data['flashError'] = self::getFlash('error');
        $data['csrfToken'] = Auth::csrfToken();
        $data['currentPath'] = $data['currentPath'] ?? self::resolvedPath();
        $data['basePath'] = self::basePath();

        extract($data, EXTR_SKIP);
        $viewFile = dirname(__DIR__, 2) . '/views/' . $template . '.php';
        if (!file_exists($viewFile)) {
            http_response_code(500);
            echo 'View not found: ' . htmlspecialchars($template);
            exit;
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $layout = $data['layout'] ?? 'layouts/main';
        if ($layout === null) {
            echo $content;
            exit;
        }
        require dirname(__DIR__, 2) . '/views/' . $layout . '.php';
        exit;
    }

    public static function resolvedPath(): string
    {
        $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = self::basePath();
        if ($base !== '' && str_starts_with($rawPath, $base)) {
            $rawPath = substr($rawPath, strlen($base)) ?: '/';
        }
        $path = '/' . trim($rawPath, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function redirect(string $path): never
    {
        if (str_starts_with($path, '/') && !str_starts_with($path, '//')) {
            $path = self::url($path);
        }
        header('Location: ' . $path);
        exit;
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function flash(string $key, string $message): void
    {
        Auth::startSession();
        $_SESSION['_flash'][$key] = $message;
    }

    public static function getFlash(string $key): ?string
    {
        Auth::startSession();
        if (!isset($_SESSION['_flash'][$key])) {
            return null;
        }
        $msg = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $msg;
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function rupiah(int|float $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

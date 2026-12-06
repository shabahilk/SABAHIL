<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_name('CAFEHUB_SESS');
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
            ]);
        }
    }

    public static function user(): ?array
    {
        self::startSession();
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $stmt = Database::pdo()->prepare('SELECT id, name, email, phone, address, role, created_at FROM users WHERE id = ?');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        return $user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function hasRole(string|array $roles): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        $roles = (array) $roles;
        return in_array($user['role'], $roles, true);
    }

    public static function requireAuth(?string $redirectTo = '/login'): array
    {
        $user = self::user();
        if (!$user) {
            Response::flash('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
            Response::redirect($redirectTo ?? '/login');
        }
        return $user;
    }

    public static function requireRole(string|array $roles): array
    {
        $user = self::requireAuth('/login');
        $roles = (array) $roles;
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            Response::flash('error', 'Akses ditolak: Anda tidak memiliki izin untuk membuka halaman tersebut.');
            Response::redirect(self::homeRouteForRole($user['role']));
        }
        return $user;
    }

    public static function attempt(string $email, string $password): array
    {
        self::startSession();
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'message' => 'Email atau kata sandi tidak sesuai.'];
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];

        return ['ok' => true, 'user' => $user];
    }

    public static function register(string $name, string $email, string $phone, string $address, string $password): array
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        $phone = trim($phone);
        $address = trim($address);

        if ($name === '' || $email === '' || $password === '') {
            return ['ok' => false, 'message' => 'Nama, email, dan kata sandi wajib diisi.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Format alamat email tidak valid.'];
        }
        if (strlen($password) < 6) {
            return ['ok' => false, 'message' => 'Kata sandi minimal 6 karakter.'];
        }

        $pdo = Database::pdo();
        $exists = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?)');
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            return ['ok' => false, 'message' => 'Email sudah terdaftar. Silakan gunakan email lain atau login.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, phone, address, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $email, $phone, $address, $hash, 'customer']);
        $userId = (int) $pdo->lastInsertId();

        self::startSession();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $userId;
        $_SESSION['user_role'] = 'customer';

        return ['ok' => true, 'user_id' => $userId];
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        if (empty($_SESSION['_csrf_token']) || !$token) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    public static function homeRouteForRole(string $role): string
    {
        return match ($role) {
            'admin' => '/admin',
            'owner' => '/owner',
            default => '/',
        };
    }
}

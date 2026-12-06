<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;

final class AuthController
{
    public static function showLogin(): void
    {
        $user = Auth::user();
        if ($user) {
            Response::redirect(Auth::homeRouteForRole($user['role']));
        }
        Response::view('auth/login', [
            'pageTitle' => 'Masuk — CAFÉ HUB',
            'layout' => 'layouts/main',
        ]);
    }

    public static function login(): void
    {
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman.');
            Response::redirect('/login');
        }

        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $res = Auth::attempt($email, $password);
        if (!$res['ok']) {
            Response::flash('error', $res['message']);
            Response::redirect('/login');
        }

        $user = $res['user'];
        Response::flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
        Response::redirect(Auth::homeRouteForRole($user['role']));
    }

    public static function showRegister(): void
    {
        $user = Auth::user();
        if ($user) {
            Response::redirect(Auth::homeRouteForRole($user['role']));
        }
        Response::view('auth/register', [
            'pageTitle' => 'Daftar Akun — CAFÉ HUB',
            'layout' => 'layouts/main',
        ]);
    }

    public static function register(): void
    {
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Sesi formulir tidak valid.');
            Response::redirect('/register');
        }

        $name = (string) ($_POST['name'] ?? '');
        $email = (string) ($_POST['email'] ?? '');
        $phone = (string) ($_POST['phone'] ?? '');
        $address = (string) ($_POST['address'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        if ($password !== $confirm) {
            Response::flash('error', 'Konfirmasi kata sandi tidak cocok.');
            Response::redirect('/register');
        }

        $res = Auth::register($name, $email, $phone, $address, $password);
        if (!$res['ok']) {
            Response::flash('error', $res['message']);
            Response::redirect('/register');
        }

        Response::flash('success', 'Registrasi berhasil! Akun pelanggan Anda siap digunakan untuk reservasi meja.');
        Response::redirect('/reservasi');
    }

    public static function logout(): void
    {
        Auth::logout();
        Response::flash('success', 'Anda telah berhasil keluar dari sistem CAFÉ HUB.');
        Response::redirect('/login');
    }
}

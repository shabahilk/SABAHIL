<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\OwnerController;
use App\Controllers\ReservationController;
use App\Core\Auth;
use App\Core\Response;

Auth::startSession();

// Prevent stale browser cache on dynamic HTML/JSON responses
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = Response::resolvedPath();

// Public & Customer routes
if ($method === 'GET' && $path === '/') {
    HomeController::index();
} elseif ($method === 'GET' && $path === '/menu') {
    HomeController::menuCatalog();
} elseif ($method === 'GET' && $path === '/login') {
    AuthController::showLogin();
} elseif ($method === 'POST' && $path === '/login') {
    AuthController::login();
} elseif ($method === 'GET' && $path === '/register') {
    AuthController::showRegister();
} elseif ($method === 'POST' && $path === '/register') {
    AuthController::register();
} elseif ($method === 'POST' && $path === '/logout') {
    AuthController::logout();
} elseif ($method === 'GET' && $path === '/logout') {
    AuthController::logout();
} elseif ($method === 'GET' && $path === '/reservasi') {
    ReservationController::showForm();
} elseif ($method === 'POST' && $path === '/reservasi') {
    ReservationController::store();
} elseif ($method === 'GET' && $path === '/riwayat') {
    ReservationController::history();
} elseif ($method === 'GET' && preg_match('#^/riwayat/(\d+)/struk$#', $path, $m)) {
    ReservationController::receipt((int) $m[1]);
} elseif ($method === 'POST' && preg_match('#^/riwayat/(\d+)/bukti$#', $path, $m)) {
    ReservationController::reuploadProof((int) $m[1]);
} elseif ($method === 'POST' && preg_match('#^/riwayat/(\d+)/batal$#', $path, $m)) {
    ReservationController::submitCancellation((int) $m[1]);
}

// Admin routes
elseif ($method === 'GET' && $path === '/admin') {
    AdminController::dashboard();
} elseif ($method === 'GET' && $path === '/admin/reservasi') {
    AdminController::reservations();
} elseif ($method === 'POST' && preg_match('#^/admin/reservasi/(\d+)/status$#', $path, $m)) {
    AdminController::updateReservationStatus((int) $m[1]);
} elseif ($method === 'POST' && preg_match('#^/admin/pembatalan/(\d+)/proses$#', $path, $m)) {
    AdminController::processCancellation((int) $m[1]);
} elseif ($method === 'GET' && $path === '/admin/pembayaran') {
    AdminController::payments();
} elseif ($method === 'POST' && preg_match('#^/admin/pembayaran/(\d+)/verifikasi$#', $path, $m)) {
    AdminController::verifyPayment((int) $m[1]);
} elseif ($method === 'GET' && $path === '/admin/ruangan') {
    AdminController::spaces();
} elseif ($method === 'POST' && $path === '/admin/ruangan') {
    AdminController::storeRoom();
} elseif ($method === 'POST' && preg_match('#^/admin/ruangan/(\d+)/hapus$#', $path, $m)) {
    AdminController::deleteRoom((int) $m[1]);
} elseif ($method === 'POST' && $path === '/admin/meja') {
    AdminController::storeTable();
} elseif ($method === 'POST' && preg_match('#^/admin/meja/(\d+)/update$#', $path, $m)) {
    AdminController::updateTable((int) $m[1]);
} elseif ($method === 'POST' && preg_match('#^/admin/meja/(\d+)/hapus$#', $path, $m)) {
    AdminController::deleteTable((int) $m[1]);
} elseif ($method === 'GET' && $path === '/admin/menu') {
    AdminController::menus();
} elseif ($method === 'POST' && $path === '/admin/menu') {
    AdminController::storeMenu();
} elseif ($method === 'POST' && preg_match('#^/admin/menu/(\d+)/update$#', $path, $m)) {
    AdminController::updateMenu((int) $m[1]);
} elseif ($method === 'POST' && preg_match('#^/admin/menu/(\d+)/hapus$#', $path, $m)) {
    AdminController::deleteMenu((int) $m[1]);
} elseif ($method === 'GET' && $path === '/admin/audit') {
    AdminController::audit();
}

// Owner routes
elseif ($method === 'GET' && $path === '/owner') {
    OwnerController::dashboard();
} elseif ($method === 'GET' && $path === '/owner/export/pdf') {
    OwnerController::exportPdf();
} elseif ($method === 'GET' && $path === '/owner/export/excel') {
    OwnerController::exportExcel();
}

// REST API routes
elseif ($method === 'GET' && $path === '/api/rooms') {
    ApiController::rooms();
} elseif ($method === 'GET' && $path === '/api/tables') {
    ApiController::tables();
} elseif ($method === 'GET' && $path === '/api/menus') {
    ApiController::menus();
} elseif ($method === 'GET' && $path === '/api/reservations') {
    ApiController::listReservations();
} elseif ($method === 'POST' && $path === '/api/reservations') {
    ApiController::createReservation();
} elseif ($method === 'POST' && $path === '/api/cancellations') {
    ApiController::requestCancellation();
} elseif ($method === 'PATCH' && preg_match('#^/api/admin/reservations/(\d+)/status$#', $path, $m)) {
    ApiController::updateReservationStatus((int) $m[1]);
} elseif ($method === 'PATCH' && preg_match('#^/api/admin/payments/(\d+)/verify$#', $path, $m)) {
    ApiController::verifyPayment((int) $m[1]);
} elseif ($method === 'PATCH' && preg_match('#^/api/admin/cancellations/(\d+)$#', $path, $m)) {
    ApiController::processCancellation((int) $m[1]);
} else {
    http_response_code(404);
    Response::view('layouts/404', [
        'pageTitle' => 'Halaman Tidak Ditemukan — CAFÉ HUB',
    ], 404);
}

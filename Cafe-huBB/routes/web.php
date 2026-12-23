<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\ReservationController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CAFÉ HUB - routes
|--------------------------------------------------------------------------
| Peran: customer (Pelanggan), admin (Admin/Kasir), owner (Pemilik).
*/

// Beranda (Pelanggan / tamu). Admin & pemilik otomatis dialihkan ke dasbornya.
Route::get('/', [HomeController::class, 'index'])->name('home');

// ---- Autentikasi ----
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---- Sisi Pelanggan ----
Route::middleware(['auth', EnsureRole::class . ':customer'])->group(function () {
    Route::get('/reservasi', [ReservationController::class, 'create'])->name('reservation.create');
    Route::post('/reservasi/jadwal', [ReservationController::class, 'schedule'])->name('reservation.schedule');
    Route::get('/reservasi/denah', [ReservationController::class, 'denah'])->name('reservation.denah');
    Route::post('/reservasi/meja', [ReservationController::class, 'selectTable'])->name('reservation.table');
    Route::get('/reservasi/menu', [ReservationController::class, 'menu'])->name('reservation.menu');
    Route::post('/reservasi/menu', [ReservationController::class, 'saveCart'])->name('reservation.cart');
    Route::get('/reservasi/pembayaran', [ReservationController::class, 'payment'])->name('reservation.payment');
    Route::post('/reservasi', [ReservationController::class, 'store'])->name('reservation.store');

    Route::get('/riwayat', [ReservationController::class, 'history'])->name('reservation.history');
    Route::get('/riwayat/{reservation}', [ReservationController::class, 'show'])->name('reservation.show');
    Route::get('/reservasi/{reservation}/selesai', [ReservationController::class, 'success'])->name('reservation.success');
    Route::post('/riwayat/{reservation}/batal', [ReservationController::class, 'submitCancellation'])->name('reservation.cancel');
    Route::post('/riwayat/{reservation}/bukti', [ReservationController::class, 'reuploadProof'])->name('reservation.proof');
});

// Status meja real-time (JSON) untuk denah interaktif
Route::get('/api/tables', [ApiController::class, 'tables'])
    ->middleware(['auth', EnsureRole::class . ':customer,admin'])
    ->name('api.tables');

// ---- Sisi Admin/Kasir ----
Route::prefix('admin')->name('admin.')
    ->middleware(['auth', EnsureRole::class . ':admin'])
    ->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        // Ruangan & meja
        Route::get('/ruangan', [AdminController::class, 'spaces'])->name('spaces');
        Route::post('/ruangan', [AdminController::class, 'storeRoom'])->name('rooms.store');
        Route::put('/ruangan/{room}', [AdminController::class, 'updateRoom'])->name('rooms.update');
        Route::delete('/ruangan/{room}', [AdminController::class, 'deleteRoom'])->name('rooms.delete');
        Route::post('/meja', [AdminController::class, 'storeTable'])->name('tables.store');
        Route::put('/meja/{table}', [AdminController::class, 'updateTable'])->name('tables.update');
        Route::delete('/meja/{table}', [AdminController::class, 'deleteTable'])->name('tables.delete');

        // Menu
        Route::get('/menu', [AdminController::class, 'menus'])->name('menus');
        Route::post('/menu', [AdminController::class, 'storeMenu'])->name('menus.store');
        Route::put('/menu/{menu}', [AdminController::class, 'updateMenu'])->name('menus.update');
        Route::delete('/menu/{menu}', [AdminController::class, 'deleteMenu'])->name('menus.delete');

        // Reservasi, pembayaran, pembatalan
        Route::get('/reservasi', [AdminController::class, 'reservations'])->name('reservations');
        Route::get('/reservasi/{reservation}', [AdminController::class, 'reservationShow'])->name('reservations.show');
        Route::post('/reservasi/{reservation}/status', [AdminController::class, 'updateReservationStatus'])->name('reservations.status');
        Route::post('/reservasi/{reservation}/pembayaran', [AdminController::class, 'verifyPayment'])->name('reservations.payment');
        Route::post('/pembatalan/{cancellation}', [AdminController::class, 'processCancellation'])->name('cancellations.process');

        Route::get('/audit', [AdminController::class, 'auditLogs'])->name('audit');
    });

// ---- Sisi Pemilik (baca-saja) ----
Route::prefix('owner')->name('owner.')
    ->middleware(['auth', EnsureRole::class . ':owner'])
    ->group(function () {
        Route::get('/', [OwnerController::class, 'dashboard'])->name('dashboard');
        Route::get('/export/pdf', [OwnerController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/excel', [OwnerController::class, 'exportExcel'])->name('export.excel');
    });

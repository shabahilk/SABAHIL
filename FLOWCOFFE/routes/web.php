<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MejaController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\Reservasi_mejaController;
use Illuminate\Support\Facades\Route;

// Route::get('/login', [LoginController::class, 'index'])->name('login.index');
// Route::get('/register', [RegisterController::class, 'index'])->name('register.index');

Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');

// route menu
Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/tambah', [MenuController::class, 'tambah'])->name('menu.tambah');
Route::post('/menu/simpan', [MenuController::class, 'simpan'])->name('menu.simpan');
Route::get('/menu/edit/{id}', [MenuController::class, 'edit'])->name('menu.edit');
Route::put('/menu/update/{id}', [MenuController::class, 'update'])->name('menu.update');
Route::delete('/menu/delete/{id}', [MenuController::class, 'delete'])->name('menu.delete');

// route meja
Route::get('/meja', [MejaController::class, 'index'])->name('meja.index');
Route::get('/meja/tambah', [MejaController::class, 'tambah'])->name('meja.tambah');
Route::post('/meja/simpan', [MejaController::class, 'simpan'])->name('meja.simpan');
Route::get('/meja/edit/{id}', [MejaController::class, 'edit'])->name('meja.edit');
Route::put('/meja/update/{id}', [MejaController::class, 'update'])->name('meja.update');
Route::delete('/meja/delete/{id}', [MejaController::class, 'delete'])->name('meja.delete');

// route reservasi
Route::get('/reservasi', [Reservasi_mejaController::class, 'index'])->name('reservasi.index');
Route::get('/reservasi/tambah', [Reservasi_mejaController::class, 'tambah'])->name('reservasi.tambah');
Route::post('/reservasi/simpan', [Reservasi_mejaController::class, 'simpan'])->name('reservasi.simpan');
Route::get('/reservasi/edit/{id}', [Reservasi_mejaController::class, 'edit'])->name('reservasi.edit');
Route::put('/reservasi/update/{id}', [Reservasi_mejaController::class, 'update'])->name('reservasi.update');
Route::delete('/reservasi/delete/{id}', [Reservasi_mejaController::class, 'delete'])->name('reservasi.delete');

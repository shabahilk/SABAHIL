<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\CafeRepository;

final class HomeController
{
    public static function index(): void
    {
        $rooms = CafeRepository::getRooms(true);
        $menus = CafeRepository::getMenus(true);
        $tables = CafeRepository::getTablesWithAvailability(date('Y-m-d'), '13:00');

        Response::view('customer/home', [
            'pageTitle' => 'CAFÉ HUB — Reservasi Meja & Pemesanan Menu Café',
            'rooms' => $rooms,
            'menus' => array_slice($menus, 0, 6),
            'tables' => $tables,
            'defaultDate' => date('Y-m-d'),
            'timeSlots' => CafeRepository::TIME_SLOTS,
        ]);
    }

    public static function menuCatalog(): void
    {
        $category = $_GET['kategori'] ?? 'Semua';
        $search = $_GET['q'] ?? '';
        $menus = CafeRepository::getMenus(true, $category, $search);

        Response::view('customer/menus', [
            'pageTitle' => 'Katalog Menu — CAFÉ HUB',
            'menus' => $menus,
            'activeCategory' => $category,
            'search' => $search,
        ]);
    }
}

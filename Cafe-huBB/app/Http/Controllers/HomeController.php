<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Room;
use App\Repositories\CafeRepository;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        // Admin & pemilik langsung ke dasbor masing-masing
        if (Auth::check() && ! Auth::user()->isCustomer()) {
            return redirect(Auth::user()->homeRoute());
        }

        return view('home', [
            'slots' => CafeRepository::TIME_SLOTS,
            'rooms' => Room::where('is_active', true)->withCount('tables')->get(),
            'menus' => Menu::where('is_active', true)->where('status', 'Tersedia')->orderByRaw("FIELD(category, 'Makanan', 'Minuman', 'Dessert')")->orderBy('name')->limit(12)->get(),
        ]);
    }
}

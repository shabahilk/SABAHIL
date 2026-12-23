<?php

namespace Database\Seeders;

use App\Models\CafeTable;
use App\Models\Menu;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun contoh (password semuanya: password123)
        User::updateOrCreate(['email' => 'admin@cafehub.test'], [
            'name' => 'Admin CAFÉ HUB', 'role' => 'admin', 'password' => Hash::make('password123'),
        ]);
        User::updateOrCreate(['email' => 'owner@cafehub.test'], [
            'name' => 'Pemilik CAFÉ HUB', 'role' => 'owner', 'password' => Hash::make('password123'),
        ]);
        User::updateOrCreate(['email' => 'pelanggan@cafehub.test'], [
            'name' => 'Pelanggan Contoh', 'role' => 'customer', 'password' => Hash::make('password123'),
        ]);

        // Ruangan
        $indoor = Room::firstOrCreate(['name' => 'Indoor Lounge'], ['category' => 'Indoor']);
        $outdoor = Room::firstOrCreate(['name' => 'Outdoor Garden'], ['category' => 'Outdoor']);
        $private = Room::firstOrCreate(['name' => 'Private Room A'], ['category' => 'Private Room']);

        // Meja: [room, kode, kapasitas, x, y, bentuk, biaya]
        $tables = [
            [$indoor, 'IN-01', 2, 20, 25, 'round', 0],
            [$indoor, 'IN-02', 2, 45, 25, 'round', 0],
            [$indoor, 'IN-03', 4, 70, 25, 'rect', 0],
            [$indoor, 'IN-04', 4, 25, 60, 'rect', 0],
            [$indoor, 'IN-05', 6, 60, 65, 'rect', 10000],
            [$outdoor, 'OUT-01', 2, 20, 30, 'round', 0],
            [$outdoor, 'OUT-02', 4, 50, 30, 'rect', 0],
            [$outdoor, 'OUT-03', 4, 78, 30, 'rect', 0],
            [$outdoor, 'OUT-04', 6, 35, 70, 'rect', 10000],
            [$private, 'PRV-01', 8, 35, 50, 'vip', 50000],
            [$private, 'PRV-02', 12, 70, 50, 'vip', 100000],
        ];
        foreach ($tables as [$room, $code, $cap, $x, $y, $shape, $fee]) {
            CafeTable::firstOrCreate(['table_code' => $code], [
                'room_id' => $room->id, 'capacity' => $cap, 'pos_x' => $x, 'pos_y' => $y,
                'shape' => $shape, 'reservation_fee' => $fee, 'status' => 'Tersedia',
            ]);
        }

        // Menu: [nama, kategori, deskripsi, harga, stok]
        $menus = [
            ['Nasi Goreng Special', 'Makanan', 'Nasi goreng dengan telur, ayam, dan acar.', 28000, 30],
            ['Mie Goreng Seafood', 'Makanan', 'Mie goreng dengan udang dan cumi.', 32000, 25],
            ['Chicken Katsu Rice', 'Makanan', 'Nasi dengan ayam katsu dan saus spesial.', 35000, 20],
            ['Kentang Goreng', 'Makanan', 'Kentang goreng renyah dengan saus.', 18000, 40],
            ['Kopi Susu Gula Aren', 'Minuman', 'Espresso, susu segar, dan gula aren.', 22000, 50],
            ['Americano', 'Minuman', 'Espresso dengan air panas/dingin.', 18000, 50],
            ['Matcha Latte', 'Minuman', 'Matcha dengan susu segar.', 26000, 30],
            ['Es Teh Lemon', 'Minuman', 'Teh dingin dengan perasan lemon.', 14000, 60],
            ['Tiramisu Cake', 'Dessert', 'Kue tiramisu lembut dengan kopi.', 30000, 15],
            ['Banana Pancake', 'Dessert', 'Pancake pisang dengan madu.', 24000, 20],
        ];
        foreach ($menus as [$name, $cat, $desc, $price, $stock]) {
            Menu::firstOrCreate(['name' => $name], [
                'category' => $cat, 'description' => $desc, 'price' => $price,
                'stock' => $stock, 'status' => 'Tersedia', 'is_active' => true,
            ]);
        }
    }
}

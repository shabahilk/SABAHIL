<?php

declare(strict_types=1);

function seedDatabase(PDO $pdo): void
{
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount > 0) {
        return;
    }

    // Demo accounts for all 3 stakeholder roles (password: password123)
    $users = [
        [
            'name' => 'Pemilik Café Hub',
            'email' => 'owner@cafehub.test',
            'phone' => '081200000001',
            'address' => 'Jl. Coffee Roastery No. 1',
            'password' => password_hash('owner123', PASSWORD_DEFAULT),
            'role' => 'owner',
        ],
        [
            'name' => 'Admin Kasir Café',
            'email' => 'admin@cafehub.test',
            'phone' => '081200000002',
            'address' => 'Jl. Coffee Roastery No. 1',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'role' => 'admin',
        ],
        [
            'name' => 'Dhiya Asyifa Putri',
            'email' => 'pelanggan@cafehub.test',
            'phone' => '081234567890',
            'address' => 'Jl. Melati Indah No. 14',
            'password' => password_hash('user123', PASSWORD_DEFAULT),
            'role' => 'customer',
        ],
        [
            'name' => 'Deatris Rosena Silva',
            'email' => 'deatris@cafehub.test',
            'phone' => '081298765432',
            'address' => 'Jl. Kenanga No. 8',
            'password' => password_hash('user123', PASSWORD_DEFAULT),
            'role' => 'customer',
        ],
    ];

    $stmtUser = $pdo->prepare(
        'INSERT INTO users (name, email, phone, address, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($users as $u) {
        $stmtUser->execute([$u['name'], $u['email'], $u['phone'], $u['address'], $u['password'], $u['role']]);
    }

    // 3 Cafe Spaces: Indoor, Outdoor, Private Room
    $rooms = [
        [
            'name' => 'Indoor Lounge',
            'category' => 'Indoor',
            'description' => 'Area ber-AC dengan sofa nyaman, colokan listrik di setiap meja, dan aroma espresso langsung dari barista bar.',
            'image_url' => '/assets/img/room-indoor.svg',
        ],
        [
            'name' => 'Outdoor Garden',
            'category' => 'Outdoor',
            'description' => 'Teras terbuka asri dengan pencahayaan lampu gantung hangat dan sirkulasi udara alami, cocok untuk sore hingga malam.',
            'image_url' => '/assets/img/room-outdoor.svg',
        ],
        [
            'name' => 'Private Room',
            'category' => 'Private Room',
            'description' => 'Ruangan privat kedap suara lengkap dengan smart TV dan meja rapat untuk diskusi tim, arisan, atau perayaan spesial.',
            'image_url' => '/assets/img/room-private.svg',
        ],
    ];

    $stmtRoom = $pdo->prepare(
        'INSERT INTO rooms (name, category, description, image_url, is_active) VALUES (?, ?, ?, ?, 1)'
    );
    foreach ($rooms as $r) {
        $stmtRoom->execute([$r['name'], $r['category'], $r['description'], $r['image_url']]);
    }

    // Tables laid out on interactive 2D coordinates (pos_x, pos_y in %)
    $tables = [
        // Room 1: Indoor Lounge
        [1, 'IN-01', 2, 18, 28, 'round', 0, 'Tersedia'],
        [1, 'IN-02', 2, 42, 28, 'round', 0, 'Tersedia'],
        [1, 'IN-03', 4, 70, 28, 'rect', 10000, 'Tersedia'],
        [1, 'IN-04', 4, 22, 68, 'rect', 10000, 'Tersedia'],
        [1, 'IN-05', 6, 54, 68, 'rect', 15000, 'Tersedia'],
        [1, 'IN-06', 2, 82, 68, 'round', 0, 'Tersedia'],

        // Room 2: Outdoor Garden
        [2, 'OUT-01', 2, 20, 30, 'round', 0, 'Tersedia'],
        [2, 'OUT-02', 4, 50, 30, 'rect', 10000, 'Tersedia'],
        [2, 'OUT-03', 4, 80, 30, 'rect', 10000, 'Tersedia'],
        [2, 'OUT-04', 6, 35, 70, 'rect', 15000, 'Tersedia'],
        [2, 'OUT-05', 2, 72, 70, 'round', 0, 'Tersedia'],

        // Room 3: Private Room
        [3, 'PRV-01', 8, 30, 48, 'vip', 50000, 'Tersedia'],
        [3, 'PRV-02', 12, 72, 48, 'vip', 85000, 'Tersedia'],
    ];

    $stmtTable = $pdo->prepare(
        'INSERT INTO cafe_tables (room_id, table_code, capacity, pos_x, pos_y, shape, reservation_fee, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($tables as $t) {
        $stmtTable->execute($t);
    }

    // Menu Catalog: Makanan, Minuman, Dessert
    $menus = [
        ['Signature Caramel Macchiato', 'Minuman', 'Espresso double shot dengan susu segar dan saus karamel panggang.', 34000, 40, 'Tersedia', '/assets/img/menu-coffee.svg'],
        ['Matcha Ceremonial Latte', 'Minuman', 'Bubuk matcha Uji Jepang autentik berpadu susu oat/dairy creamy.', 38000, 25, 'Tersedia', '/assets/img/menu-matcha.svg'],
        ['Artisan Cold Brew Citrus', 'Minuman', 'Kopi seduh dingin 16 jam dengan sentuhan irisan jeruk sunkist segar.', 32000, 30, 'Tersedia', '/assets/img/menu-coffee.svg'],
        ['Lychee Rose Sparkling', 'Minuman', 'Minuman soda segar dengan ekstrak mawar dan buah leci utuh.', 29000, 35, 'Tersedia', '/assets/img/menu-sparkling.svg'],
        ['Truffle Cream Pasta', 'Makanan', 'Fettuccine al dente dengan saus krim jamur truffle dan parmesan.', 58000, 20, 'Tersedia', '/assets/img/menu-food.svg'],
        ['Chicken Katsu Curry Rice', 'Makanan', 'Nasi hangat dengan ayam katsu renyah dan kuah kari Jepang gurih.', 54000, 22, 'Tersedia', '/assets/img/menu-food.svg'],
        ['Smoked Beef Croissant Sandwich', 'Makanan', 'Croissant butter panggang berisi smoked beef, keju cheddar, dan telur.', 46000, 18, 'Tersedia', '/assets/img/menu-food.svg'],
        ['Café Hub Sharing Platter', 'Makanan', 'Kentang goreng truffle, chicken wings madu, onion ring, dan saus tartare.', 65000, 15, 'Tersedia', '/assets/img/menu-food.svg'],
        ['Burnt Basque Cheesecake', 'Dessert', 'Cheesecake panggang lembut bagian dalam dengan karamelisasi klasik.', 42000, 16, 'Tersedia', '/assets/img/menu-dessert.svg'],
        ['Classic Tiramisu Jar', 'Dessert', 'Lapisan ladyfinger espresso dengan krim mascarpone dan bubuk kakao.', 39000, 14, 'Tersedia', '/assets/img/menu-dessert.svg'],
        ['Belgian Chocolate Lava Cake', 'Dessert', 'Kue cokelat hangat meleleh disajikan bersama es krim vanila.', 44000, 0, 'Habis', '/assets/img/menu-dessert.svg'],
    ];

    $stmtMenu = $pdo->prepare(
        'INSERT INTO menus (name, category, description, price, stock, status, image_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
    );
    foreach ($menus as $m) {
        $stmtMenu->execute($m);
    }

    // Seed sample historical & today reservations so Owner Reports & Admin Dashboard have rich realistic data immediately
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $twoDaysAgo = date('Y-m-d', strtotime('-2 days'));
    $tomorrow = date('Y-m-d', strtotime('+1 day'));

    // 1) Completed reservation 2 days ago
    $pdo->prepare(
        "INSERT INTO reservations (booking_code, user_id, table_id, visit_date, visit_time, duration_hours, guest_count, notes, reservation_fee, menu_subtotal, total_amount, status, processed_by, created_at)
         VALUES (?, ?, ?, ?, ?, 2, 4, ?, ?, ?, ?, 'Selesai', 2, ?)"
    )->execute(['CH-2026001', 3, 3, $twoDaysAgo, '15:00', 'Meja dekat jendela', 10000, 126000, 136000, $twoDaysAgo . ' 10:15:00']);
    $res1 = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res1, 1, 'Signature Caramel Macchiato', 34000, 2, 68000]);
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res1, 5, 'Truffle Cream Pasta', 58000, 1, 58000]);
    $pdo->prepare("INSERT INTO payments (reservation_id, method, amount, proof_file, status, verified_by, verified_at, created_at) VALUES (?, 'Transfer Bank', 136000, '', 'Terkonfirmasi', 2, ?, ?)")
        ->execute([$res1, $twoDaysAgo . ' 10:30:00', $twoDaysAgo . ' 10:15:00']);

    // 2) Completed Private Room reservation yesterday
    $pdo->prepare(
        "INSERT INTO reservations (booking_code, user_id, table_id, visit_date, visit_time, duration_hours, guest_count, notes, reservation_fee, menu_subtotal, total_amount, status, processed_by, created_at)
         VALUES (?, ?, ?, ?, ?, 2, 7, ?, ?, ?, ?, 'Selesai', 2, ?)"
    )->execute(['CH-2026002', 4, 12, $yesterday, '13:00', 'Meeting tim project', 50000, 206000, 256000, $yesterday . ' 09:00:00']);
    $res2 = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res2, 8, 'Café Hub Sharing Platter', 65000, 2, 130000]);
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res2, 2, 'Matcha Ceremonial Latte', 38000, 2, 76000]);
    $pdo->prepare("INSERT INTO payments (reservation_id, method, amount, proof_file, status, verified_by, verified_at, created_at) VALUES (?, 'Cash On Site', 256000, '', 'Terkonfirmasi', 2, ?, ?)")
        ->execute([$res2, $yesterday . ' 13:10:00', $yesterday . ' 09:00:00']);

    // 3) Cancelled reservation yesterday
    $pdo->prepare(
        "INSERT INTO reservations (booking_code, user_id, table_id, visit_date, visit_time, duration_hours, guest_count, notes, reservation_fee, menu_subtotal, total_amount, status, processed_by, created_at)
         VALUES (?, ?, ?, ?, ?, 2, 2, ?, ?, ?, ?, 'Dibatalkan', 2, ?)"
    )->execute(['CH-2026003', 3, 7, $yesterday, '19:00', '', 0, 68000, 68000, $yesterday . ' 11:00:00']);
    $res3 = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res3, 1, 'Signature Caramel Macchiato', 34000, 2, 68000]);
    $pdo->prepare("INSERT INTO payments (reservation_id, method, amount, proof_file, status, created_at) VALUES (?, 'Cash On Site', 68000, '', 'Belum Dibayar', ?)")
        ->execute([$res3, $yesterday . ' 11:00:00']);
    $pdo->prepare("INSERT INTO cancellations (reservation_id, user_id, reason, status, admin_note, processed_by, processed_at, created_at) VALUES (?, 3, 'Agenda mendadak di luar kota', 'Disetujui', 'Disetujui sesuai kebijakan pembatalan H-2 jam.', 2, ?, ?)")
        ->execute([$res3, $yesterday . ' 14:00:00', $yesterday . ' 13:45:00']);

    // 4) Today's active confirmed reservation
    $pdo->prepare(
        "INSERT INTO reservations (booking_code, user_id, table_id, visit_date, visit_time, duration_hours, guest_count, notes, reservation_fee, menu_subtotal, total_amount, status, processed_by, created_at)
         VALUES (?, ?, ?, ?, ?, 2, 4, ?, ?, ?, ?, 'Tereservasi', 2, ?)"
    )->execute(['CH-2026004', 4, 8, $today, '17:00', 'Area taman dekat lampu hias', 10000, 96000, 106000, $today . ' 08:30:00']);
    $res4 = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res4, 6, 'Chicken Katsu Curry Rice', 54000, 1, 54000]);
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res4, 9, 'Burnt Basque Cheesecake', 42000, 1, 42000]);
    $pdo->prepare("INSERT INTO payments (reservation_id, method, amount, proof_file, status, verified_by, verified_at, created_at) VALUES (?, 'Transfer Bank', 106000, '', 'Terkonfirmasi', 2, ?, ?)")
        ->execute([$res4, $today . ' 09:00:00', $today . ' 08:30:00']);

    // 5) Pending reservation for tomorrow (needs admin attention)
    $pdo->prepare(
        "INSERT INTO reservations (booking_code, user_id, table_id, visit_date, visit_time, duration_hours, guest_count, notes, reservation_fee, menu_subtotal, total_amount, status, created_at)
         VALUES (?, ?, ?, ?, ?, 2, 2, ?, ?, ?, ?, 'Menunggu Konfirmasi', ?)"
    )->execute(['CH-2026005', 3, 1, $tomorrow, '11:00', 'Dekat colokan listrik', 0, 73000, 73000, $today . ' 10:00:00']);
    $res5 = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res5, 1, 'Signature Caramel Macchiato', 34000, 1, 34000]);
    $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$res5, 10, 'Classic Tiramisu Jar', 39000, 1, 39000]);
    $pdo->prepare("INSERT INTO payments (reservation_id, method, amount, proof_file, status, created_at) VALUES (?, 'Cash On Site', 73000, '', 'Belum Dibayar', ?)")
        ->execute([$res5, $today . ' 10:00:00']);

    // Audit log samples
    $stmtAudit = $pdo->prepare(
        'INSERT INTO audit_logs (actor_id, actor_name, entity_type, entity_id, action, old_status, new_status, details, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtAudit->execute([2, 'Admin Kasir Café', 'payment', $res4, 'Verifikasi Pembayaran Transfer', 'Menunggu Verifikasi', 'Terkonfirmasi', 'Pembayaran reservasi CH-2026004 terverifikasi.', $today . ' 09:00:00']);
    $stmtAudit->execute([2, 'Admin Kasir Café', 'reservation', $res4, 'Konfirmasi Reservasi', 'Menunggu Konfirmasi', 'Tereservasi', 'Reservasi meja OUT-02 dikonfirmasi.', $today . ' 09:00:05']);
}

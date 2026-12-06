PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    phone TEXT DEFAULT '',
    address TEXT DEFAULT '',
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('customer', 'admin', 'owner')) DEFAULT 'customer',
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS rooms (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    category TEXT NOT NULL CHECK (category IN ('Indoor', 'Outdoor', 'Private Room')),
    description TEXT DEFAULT '',
    image_url TEXT DEFAULT '',
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS cafe_tables (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    room_id INTEGER NOT NULL,
    table_code TEXT NOT NULL UNIQUE,
    capacity INTEGER NOT NULL DEFAULT 2,
    pos_x INTEGER NOT NULL DEFAULT 20,
    pos_y INTEGER NOT NULL DEFAULT 20,
    shape TEXT NOT NULL CHECK (shape IN ('round', 'rect', 'vip')) DEFAULT 'rect',
    reservation_fee INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL CHECK (status IN ('Tersedia', 'Tereservasi', 'Terisi', 'Nonaktif')) DEFAULT 'Tersedia',
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS menus (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    category TEXT NOT NULL CHECK (category IN ('Makanan', 'Minuman', 'Dessert')),
    description TEXT DEFAULT '',
    price INTEGER NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL CHECK (status IN ('Tersedia', 'Habis')) DEFAULT 'Tersedia',
    image_url TEXT DEFAULT '',
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    booking_code TEXT NOT NULL UNIQUE,
    user_id INTEGER NOT NULL,
    table_id INTEGER NOT NULL,
    visit_date TEXT NOT NULL,
    visit_time TEXT NOT NULL,
    duration_hours INTEGER NOT NULL DEFAULT 2,
    guest_count INTEGER NOT NULL DEFAULT 2,
    notes TEXT DEFAULT '',
    reservation_fee INTEGER NOT NULL DEFAULT 0,
    menu_subtotal INTEGER NOT NULL DEFAULT 0,
    total_amount INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL CHECK (status IN (
        'Menunggu Konfirmasi',
        'Dikonfirmasi',
        'Tereservasi',
        'Terisi',
        'Selesai',
        'Ditolak',
        'Dibatalkan'
    )) DEFAULT 'Menunggu Konfirmasi',
    processed_by INTEGER NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (table_id) REFERENCES cafe_tables(id) ON DELETE RESTRICT,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_reservations_slot ON reservations(table_id, visit_date, visit_time, status);
CREATE INDEX IF NOT EXISTS idx_reservations_user ON reservations(user_id, created_at);

CREATE TABLE IF NOT EXISTS reservation_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    menu_id INTEGER NOT NULL,
    menu_name TEXT NOT NULL,
    unit_price INTEGER NOT NULL,
    quantity INTEGER NOT NULL,
    subtotal INTEGER NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL UNIQUE,
    method TEXT NOT NULL CHECK (method IN ('Transfer Bank', 'Cash On Site')),
    amount INTEGER NOT NULL,
    proof_file TEXT DEFAULT '',
    status TEXT NOT NULL CHECK (status IN ('Menunggu Verifikasi', 'Belum Dibayar', 'Terkonfirmasi', 'Ditolak')) DEFAULT 'Belum Dibayar',
    rejection_reason TEXT DEFAULT '',
    verified_by INTEGER NULL,
    verified_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cancellations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    reason TEXT NOT NULL,
    status TEXT NOT NULL CHECK (status IN ('Menunggu', 'Disetujui', 'Ditolak')) DEFAULT 'Menunggu',
    admin_note TEXT DEFAULT '',
    processed_by INTEGER NULL,
    processed_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_id INTEGER NULL,
    actor_name TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    entity_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    old_status TEXT DEFAULT '',
    new_status TEXT DEFAULT '',
    details TEXT DEFAULT '',
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

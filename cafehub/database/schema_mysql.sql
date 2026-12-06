-- CAFÉ HUB MySQL Schema (compatible with XAMPP MariaDB / MySQL 8)
CREATE DATABASE IF NOT EXISTS cafehub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafehub;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    phone VARCHAR(40) DEFAULT '',
    address VARCHAR(255) DEFAULT '',
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin', 'owner') NOT NULL DEFAULT 'customer',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    category ENUM('Indoor', 'Outdoor', 'Private Room') NOT NULL,
    description TEXT,
    image_url VARCHAR(255) DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cafe_tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    table_code VARCHAR(32) NOT NULL UNIQUE,
    capacity INT NOT NULL DEFAULT 2,
    pos_x INT NOT NULL DEFAULT 20,
    pos_y INT NOT NULL DEFAULT 20,
    shape ENUM('round', 'rect', 'vip') NOT NULL DEFAULT 'rect',
    reservation_fee INT NOT NULL DEFAULT 0,
    status ENUM('Tersedia', 'Tereservasi', 'Terisi', 'Nonaktif') NOT NULL DEFAULT 'Tersedia',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_table_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(140) NOT NULL,
    category ENUM('Makanan', 'Minuman', 'Dessert') NOT NULL,
    description TEXT,
    price INT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    status ENUM('Tersedia', 'Habis') NOT NULL DEFAULT 'Tersedia',
    image_url VARCHAR(255) DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(40) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    table_id INT NOT NULL,
    visit_date DATE NOT NULL,
    visit_time VARCHAR(10) NOT NULL,
    duration_hours INT NOT NULL DEFAULT 2,
    guest_count INT NOT NULL DEFAULT 2,
    notes TEXT,
    reservation_fee INT NOT NULL DEFAULT 0,
    menu_subtotal INT NOT NULL DEFAULT 0,
    total_amount INT NOT NULL DEFAULT 0,
    status ENUM(
        'Menunggu Konfirmasi',
        'Dikonfirmasi',
        'Tereservasi',
        'Terisi',
        'Selesai',
        'Ditolak',
        'Dibatalkan'
    ) NOT NULL DEFAULT 'Menunggu Konfirmasi',
    processed_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_reservations_slot (table_id, visit_date, visit_time, status),
    CONSTRAINT fk_res_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_res_table FOREIGN KEY (table_id) REFERENCES cafe_tables(id) ON DELETE RESTRICT,
    CONSTRAINT fk_res_admin FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservation_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    menu_id INT NOT NULL,
    menu_name VARCHAR(140) NOT NULL,
    unit_price INT NOT NULL,
    quantity INT NOT NULL,
    subtotal INT NOT NULL,
    CONSTRAINT fk_item_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_item_menu FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL UNIQUE,
    method ENUM('Transfer Bank', 'Cash On Site') NOT NULL,
    amount INT NOT NULL,
    proof_file VARCHAR(255) DEFAULT '',
    status ENUM('Menunggu Verifikasi', 'Belum Dibayar', 'Terkonfirmasi', 'Ditolak') NOT NULL DEFAULT 'Belum Dibayar',
    rejection_reason TEXT,
    verified_by INT NULL,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pay_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_admin FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cancellations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    user_id INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('Menunggu', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
    admin_note TEXT,
    processed_by INT NULL,
    processed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cancel_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_cancel_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_cancel_admin FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NULL,
    actor_name VARCHAR(120) NOT NULL,
    entity_type VARCHAR(40) NOT NULL,
    entity_id INT NOT NULL,
    action VARCHAR(80) NOT NULL,
    old_status VARCHAR(60) DEFAULT '',
    new_status VARCHAR(60) DEFAULT '',
    details TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

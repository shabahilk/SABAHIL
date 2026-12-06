# CAFÉ HUB — Sistem Informasi Reservasi Cafe & Manajemen Layout Meja

Aplikasi web terintegrasi untuk manajemen reservasi meja dengan denah ruangan interaktif, katalog & pemesanan menu makanan/minuman, verifikasi pembayaran, pengajuan pembatalan, serta pelaporan operasional pemilik café.

## Struktur Peran (Stakeholder) & Akun Demo

| Peran | Email | Password | Akses |
|---|---|---|---|
| **Pelanggan (S3)** | `pelanggan@cafehub.test` | `user123` | Reservasi meja via denah interaktif, pesan menu, pembayaran Transfer/Cash On Site, riwayat, cetak struk, ajukan pembatalan |
| **Admin / Kasir (S2)** | `admin@cafehub.test` | `admin123` | Konfirmasi/check-in/tolak reservasi, proses pembatalan, verifikasi bukti transfer & catat pembayaran kasir, CRUD ruangan/meja/menu, log audit |
| **Pemilik Café (S1)** | `owner@cafehub.test` | `owner123` | Laporan statistik harian/mingguan/bulanan, okupansi ruangan, pantau transaksi (read-only), ekspor PDF & Excel |

## Cara Menjalankan

### 1. Melalui PHP Built-in Server (Langsung Jalan)
```bash
cd "c:\xampp 1\cafehub"
php -S localhost:8000 router.php
```
Lalu buka `http://localhost:8000` di browser. Database SQLite (`database/cafehub.sqlite`) akan otomatis dibuat dan diisi data awal saat pertama kali diakses.

### 2. Melalui XAMPP Apache + MySQL (Opsional)
1. Impor skema `database/schema_mysql.sql` ke phpMyAdmin.
2. Ubah `'driver' => 'mysql'` pada `config/database.php`.
3. Arahkan DocumentRoot atau akses melalui `http://localhost/cafehub/public/`.

## Endpoint REST API

- `GET /api/rooms` — Daftar ruangan aktif (`Indoor`, `Outdoor`, `Private Room`)
- `GET /api/tables?date=YYYY-MM-DD&time=HH:MM&room_id=...` — Status ketersediaan meja real-time pada denah
- `GET /api/menus?category=...&q=...` — Daftar menu & stok ketersediaan
- `GET /api/reservations` — Daftar reservasi (sesuai hak akses login)
- `POST /api/reservations` — Buat reservasi meja + pesanan menu (validasi anti double-booking)
- `POST /api/cancellations` — Ajukan pembatalan reservasi
- `PATCH /api/admin/reservations/{id}/status` — Admin memperbarui status reservasi
- `PATCH /api/admin/payments/{reservationId}/verify` — Admin verifikasi/catat pembayaran
- `PATCH /api/admin/cancellations/{id}` — Admin memproses permohonan pembatalan

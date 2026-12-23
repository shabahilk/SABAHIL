# CAFÉ HUB — Aplikasi Reservasi Cafe (Laravel + XAMPP)

Paket ini berisi **kode aplikasi** yang mengikuti laporan Anda (Fase A: Analisis Manajemen + Desain Sistem):
tiga peran (Pelanggan, Admin/Kasir, Pemilik), denah meja interaktif, pemesanan menu, pembayaran
(transfer + bukti / bayar di café), pembatalan, audit perubahan, dan laporan (cetak PDF & Excel).

Paket ini **bukan** proyek Laravel utuh. Anda membuat proyek Laravel baru, lalu menimpa dengan isi paket ini.

> Catatan jujur: kode ini sudah diperiksa sintaksnya (PHP lint, keseimbangan Blade, nama route),
> tetapi **belum dijalankan** di server karena Laravel tidak dapat diinstal di lingkungan penulisan.
> Kalau ada error saat dijalankan, kirimkan pesan error-nya ke Claude.

---

## 1. Prasyarat

| Kebutuhan | Keterangan |
|---|---|
| XAMPP | PHP **8.2 atau lebih baru** + MySQL/MariaDB. Cek: buka CMD, ketik `php -v` |
| Composer | https://getcomposer.org/download/ (Windows installer) |
| Browser | Chrome/Edge/Firefox |

Jika `php` tidak dikenali di CMD, tambahkan `C:\xampp\php` ke *Environment Variables → Path*.

> Disk C Anda sempat hampir penuh. Simpan proyek di **drive D** (misal `D:\cafe-hub`). Laravel + vendor membutuhkan sekitar 150–250 MB.

## 2. Langkah instalasi (Windows / CMD)

```bat
:: 1) Buat proyek Laravel baru di drive D
D:
cd \
composer create-project laravel/laravel cafe-hub

:: 2) Salin isi paket ini ke proyek (timpa file yang sama: routes, User.php, DatabaseSeeder.php)
::    Ganti PATH_PAKET dengan folder tempat Anda mengekstrak paket ini
xcopy /E /Y /I "PATH_PAKET\*" "D:\cafe-hub\"
```

3. Nyalakan **MySQL** di XAMPP Control Panel, buka http://localhost/phpmyadmin, buat database
   bernama **`cafe_hub`** (collation `utf8mb4_unicode_ci`).

4. Edit file **`D:\cafe-hub\.env`**, ubah bagian ini:

```env
APP_NAME="CAFÉ HUB"
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cafe_hub
DB_USERNAME=root
DB_PASSWORD=
```

5. Edit **`config/app.php`**, ubah zona waktu (penting untuk validasi jam & slot):

```php
'timezone' => 'Asia/Makassar',   // sebelumnya 'UTC'
```

6. Jalankan perintah ini di CMD (di dalam `D:\cafe-hub`):

```bat
cd D:\cafe-hub
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

7. Buka **http://127.0.0.1:8000**

`storage:link` membuat tautan agar foto menu & bukti transfer bisa tampil. Jika gagal di Windows,
jalankan CMD sebagai Administrator lalu ulangi.

## 3. Akun contoh (setelah `db:seed`)

| Peran | Email | Kata sandi | Setelah login ke |
|---|---|---|---|
| Admin/Kasir | admin@cafehub.test | password123 | `/admin` |
| Pemilik | owner@cafehub.test | password123 | `/owner` |
| Pelanggan | pelanggan@cafehub.test | password123 | `/` |

Pendaftaran mandiri (`/register`) **hanya** membuat akun Pelanggan. Akun admin/pemilik dibuat lewat seeder
atau langsung di database (kolom `role`: `admin`, `owner`, `customer`).

## 4. Alur yang bisa dicoba

1. Login **pelanggan** → Beranda → pilih tanggal, jam, jumlah tamu → denah → pilih meja hijau →
   pilih menu (opsional) → Booking Summary → pilih Transfer (unggah bukti) atau Cash → kode booking `CH-yymmdd-XXXX`.
2. Login **admin** → *Reservasi* → buka reservasi → *Verifikasi pembayaran* (status reservasi otomatis
   menjadi *Tereservasi*) → *Pelanggan tiba (Terisi)* → *Selesai*.
3. Pelanggan → *Riwayat* → *Ajukan Pembatalan* → admin menyetujui/menolak → meja & stok menu pulih.
4. Login **pemilik** → *Laporan*: statistik, tren, okupansi, histori, tombol Cetak/PDF & Excel.

## 5. Pemetaan ke laporan

| Use case / proses | Lokasi kode |
|---|---|
| Login, registrasi, logout | `AuthController` |
| Pembatas peran | `app/Http/Middleware/EnsureRole.php`, `routes/web.php` |
| S2-1-a/b/c Ruangan & meja | `AdminController::spaces/storeRoom/storeTable/updateTable/deleteRoom/deleteTable`, `view admin/spaces` |
| S2-2-a/b/c Menu | `AdminController::menus/storeMenu/updateMenu/deleteMenu` |
| S3-2-a Pilih tanggal & jam | `ReservationController::create/schedule` |
| S3-2-b Denah interaktif | `ReservationController::denah/selectTable`, `ApiController::tables`, `CafeRepository::getTablesWithAvailability` |
| S3-2-c / S2-3-a Konfirmasi admin | `AdminController::updateReservationStatus` → `CafeRepository::updateReservationStatus` |
| S3-3-a Booking Summary | `ReservationController::saveCart/payment`, `CafeRepository::buildCartSummary` |
| S3-4-a Metode bayar & bukti | `ReservationController::store` → `CafeRepository::createReservation` |
| S2-5-a Verifikasi/catat bayar | `AdminController::verifyPayment` → `CafeRepository::verifyOrRecordPayment` |
| S3-5-a/b/c Pembatalan | `ReservationController::submitCancellation`, `AdminController::processCancellation`, `CafeRepository::requestCancellation/processCancellation` |
| S1-1-a/b, S1-2-a, S1-3-a Laporan | `OwnerController`, `CafeRepository::getOwnerReport` |
| Audit perubahan | tabel `audit_logs`, `CafeRepository::audit`, halaman `/admin/audit` |

Aturan penting yang sudah diterapkan: bentrok meja dicek ulang saat simpan (transaksi DB + kunci baris, durasi 120 menit),
kapasitas meja vs jumlah tamu, stok menu dikurangi saat pesan dan dikembalikan saat ditolak/dibatalkan,
meja/menu yang punya riwayat tidak dihapus (dinonaktifkan), peran tidak bisa diubah lewat form registrasi,
login dibatasi 6 percobaan per menit.

## 6. Hal yang perlu Anda sesuaikan / perhatikan

- **Nomor rekening** contoh ada di `resources/views/reservation/payment.blade.php` (cari "BCA 1234567890"). Ganti dengan rekening café.
- **Slot jam**: kode memakai 7 slot (`09:00 … 21:00`, konstanta `CafeRepository::TIME_SLOTS`). Laporan Anda menulis
  "5 slot/hari" pada rumus okupansi — samakan salah satunya (kode memakai jumlah slot sebenarnya).
- **Pesan login**: laporan membedakan "Akun tidak ditemukan" dan "kata sandi tidak sesuai". Kode memakai satu pesan
  generik agar tidak membocorkan email mana yang terdaftar.
- **PDF**: tombol *Cetak / PDF* membuka halaman siap cetak; pilih *Save as PDF* di dialog cetak browser (tanpa paket tambahan).
  Jika ingin file PDF langsung, pasang `barryvdh/laravel-dompdf` dan ganti isi `OwnerController::exportPdf`.
- **Excel**: berupa tabel HTML `.xls` (sesuai pseudo code laporan). Excel akan menampilkan peringatan format, pilih *Yes/Open*.
- Nama kelas di laporan (`CafeRepository`, `AdminController::spaces`, dst.) sudah dipakai di kode agar sinkron.

## 7. Masalah umum

| Gejala | Solusi |
|---|---|
| `could not find driver` | Di `C:\xampp\php\php.ini` aktifkan `extension=pdo_mysql`, restart terminal |
| `Access denied for user 'root'` / `Unknown database` | Periksa `.env` & pastikan database `cafe_hub` sudah dibuat dan MySQL menyala |
| Foto/bukti tidak tampil | Jalankan `php artisan storage:link` |
| `419 Page Expired` | Muat ulang halaman; pastikan cookie browser aktif |
| Perubahan `.env`/config tidak terbaca | `php artisan optimize:clear` |
| Ingin mengulang database | `php artisan migrate:fresh --seed` (**menghapus semua data**) |

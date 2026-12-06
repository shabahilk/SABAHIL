<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Response;
use App\Models\CafeRepository;
use RuntimeException;
use Throwable;

final class AdminController
{
    public static function dashboard(): void
    {
        $admin = Auth::requireRole('admin');
        $pdo = Database::pdo();
        $today = date('Y-m-d');

        $stats = [
            'today_reservations' => (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE visit_date = '{$today}' AND status NOT IN ('Dibatalkan','Ditolak')")->fetchColumn(),
            'pending_confirmations' => (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'Menunggu Konfirmasi'")->fetchColumn(),
            'pending_payments' => (int) $pdo->query("SELECT COUNT(*) FROM payments p JOIN reservations r ON r.id = p.reservation_id WHERE p.status = 'Menunggu Verifikasi' AND r.status NOT IN ('Dibatalkan','Ditolak')")->fetchColumn(),
            'pending_cancellations' => (int) $pdo->query("SELECT COUNT(*) FROM cancellations WHERE status = 'Menunggu'")->fetchColumn(),
            'today_revenue' => (int) $pdo->query("SELECT COALESCE(SUM(p.amount), 0) FROM payments p JOIN reservations r ON r.id = p.reservation_id WHERE p.status = 'Terkonfirmasi' AND r.visit_date = '{$today}'")->fetchColumn(),
            'available_tables' => (int) $pdo->query("SELECT COUNT(*) FROM cafe_tables WHERE status = 'Tersedia'")->fetchColumn(),
            'total_tables' => (int) $pdo->query("SELECT COUNT(*) FROM cafe_tables WHERE status != 'Nonaktif'")->fetchColumn(),
        ];

        $recentReservations = array_slice(CafeRepository::getReservationsList([]), 0, 8);
        $pendingCancels = $pdo->query(
            "SELECT c.*, r.booking_code, r.visit_date, r.visit_time, u.name AS customer_name, t.table_code
             FROM cancellations c
             JOIN reservations r ON r.id = c.reservation_id
             JOIN users u ON u.id = c.user_id
             JOIN cafe_tables t ON t.id = r.table_id
             WHERE c.status = 'Menunggu'
             ORDER BY c.id DESC"
        )->fetchAll();

        Response::view('admin/dashboard', [
            'pageTitle' => 'Dasbor Operasional Admin — CAFÉ HUB',
            'admin' => $admin,
            'stats' => $stats,
            'recentReservations' => $recentReservations,
            'pendingCancels' => $pendingCancels,
        ]);
    }

    public static function reservations(): void
    {
        $admin = Auth::requireRole('admin');
        $statusFilter = (string) ($_GET['status'] ?? 'Semua');
        $search = (string) ($_GET['q'] ?? '');

        $reservations = CafeRepository::getReservationsList([
            'status' => $statusFilter,
            'search' => $search,
        ]);

        $cancellations = Database::pdo()->query(
            "SELECT c.*, r.booking_code, r.visit_date, r.visit_time, r.total_amount, u.name AS customer_name, t.table_code, pa.name AS processed_by_name
             FROM cancellations c
             JOIN reservations r ON r.id = c.reservation_id
             JOIN users u ON u.id = c.user_id
             JOIN cafe_tables t ON t.id = r.table_id
             LEFT JOIN users pa ON pa.id = c.processed_by
             ORDER BY CASE WHEN c.status = 'Menunggu' THEN 0 ELSE 1 END, c.id DESC"
        )->fetchAll();

        Response::view('admin/reservations', [
            'pageTitle' => 'Kelola Reservasi & Pembatalan — Admin CAFÉ HUB',
            'admin' => $admin,
            'reservations' => $reservations,
            'cancellations' => $cancellations,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    public static function updateReservationStatus(int $id): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/reservasi');
        }

        try {
            $newStatus = (string) ($_POST['status'] ?? '');
            CafeRepository::updateReservationStatus($id, $newStatus, $admin);
            Response::flash('success', "Status reservasi berhasil diperbarui menjadi \"{$newStatus}\".");
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect($_POST['redirect_to'] ?? '/admin/reservasi');
    }

    public static function processCancellation(int $id): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/reservasi');
        }

        try {
            $decision = (string) ($_POST['decision'] ?? '');
            $note = (string) ($_POST['admin_note'] ?? '');
            CafeRepository::processCancellation($id, $decision, $admin, $note);
            Response::flash('success', "Permohonan pembatalan telah {$decision}.");
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/reservasi#pembatalan');
    }

    public static function payments(): void
    {
        $admin = Auth::requireRole('admin');
        $filter = (string) ($_GET['status'] ?? 'Semua');

        $sql = "SELECT p.*, r.booking_code, r.visit_date, r.visit_time, r.status AS reservation_status,
                       u.name AS customer_name, u.phone AS customer_phone, t.table_code,
                       va.name AS verified_by_name
                FROM payments p
                JOIN reservations r ON r.id = p.reservation_id
                JOIN users u ON u.id = r.user_id
                JOIN cafe_tables t ON t.id = r.table_id
                LEFT JOIN users va ON va.id = p.verified_by
                WHERE 1=1";
        $params = [];
        if ($filter !== 'Semua') {
            $sql .= ' AND p.status = ?';
            $params[] = $filter;
        }
        $sql .= " ORDER BY CASE WHEN p.status IN ('Menunggu Verifikasi', 'Belum Dibayar') THEN 0 ELSE 1 END, p.id DESC";

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);

        Response::view('admin/payments', [
            'pageTitle' => 'Verifikasi Pembayaran — Admin CAFÉ HUB',
            'admin' => $admin,
            'payments' => $stmt->fetchAll(),
            'filter' => $filter,
        ]);
    }

    public static function verifyPayment(int $reservationId): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/pembayaran');
        }

        try {
            $decision = (string) ($_POST['decision'] ?? '');
            $reason = (string) ($_POST['reason'] ?? '');
            CafeRepository::verifyOrRecordPayment($reservationId, $decision, $admin, $reason);
            Response::flash('success', "Status pembayaran berhasil diperbarui menjadi \"{$decision}\".");
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/pembayaran');
    }

    public static function spaces(): void
    {
        $admin = Auth::requireRole('admin');
        $rooms = CafeRepository::getRooms(false);
        $tables = Database::pdo()->query(
            'SELECT t.*, r.name AS room_name, r.category AS room_category
             FROM cafe_tables t
             JOIN rooms r ON r.id = t.room_id
             ORDER BY t.room_id ASC, t.table_code ASC'
        )->fetchAll();

        $suggestedCodes = [];
        foreach ($rooms as $r) {
            $suggestedCodes[(int) $r['id']] = CafeRepository::suggestNextTableCode((int) $r['id']);
        }

        Response::view('admin/spaces', [
            'pageTitle' => 'Kelola Ruangan & Denah Meja — Admin CAFÉ HUB',
            'admin' => $admin,
            'rooms' => $rooms,
            'tables' => $tables,
            'suggestedCodes' => $suggestedCodes,
        ]);
    }

    public static function storeRoom(): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/ruangan');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Indoor'));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '' || !in_array($category, ['Indoor', 'Outdoor', 'Private Room'], true)) {
            Response::flash('error', 'Nama ruangan dan kategori (Indoor/Outdoor/Private Room) wajib diisi.');
            Response::redirect('/admin/ruangan');
        }

        $defaultImg = match ($category) {
            'Outdoor' => '/assets/img/room-outdoor.svg',
            'Private Room' => '/assets/img/room-private.svg',
            default => '/assets/img/room-indoor.svg',
        };

        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO rooms (name, category, description, image_url, is_active) VALUES (?, ?, ?, ?, 1)')
            ->execute([$name, $category, $description, $defaultImg]);
        $id = (int) $pdo->lastInsertId();
        CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'room', $id, 'Tambah Ruangan', '', 'Aktif', "Ruangan {$name} ({$category}) ditambahkan.");

        Response::flash('success', "Ruangan \"{$name}\" berhasil ditambahkan.");
        Response::redirect('/admin/ruangan');
    }

    public static function deleteRoom(int $id): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/ruangan');
        }

        $pdo = Database::pdo();
        $tableCount = (int) $pdo->prepare('SELECT COUNT(*) FROM cafe_tables WHERE room_id = ?')->execute([$id]) ? 0 : 0;
        $chk = $pdo->prepare('SELECT COUNT(*) FROM cafe_tables WHERE room_id = ?');
        $chk->execute([$id]);
        if ((int) $chk->fetchColumn() > 0) {
            Response::flash('error', 'Ruangan tidak dapat dihapus karena masih memiliki meja terdaftar. Hapus atau pindahkan meja terlebih dahulu.');
            Response::redirect('/admin/ruangan');
        }

        $pdo->prepare('DELETE FROM rooms WHERE id = ?')->execute([$id]);
        CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'room', $id, 'Hapus Ruangan', 'Aktif', 'Dihapus', "Ruangan ID {$id} dihapus.");
        Response::flash('success', 'Ruangan berhasil dihapus.');
        Response::redirect('/admin/ruangan');
    }

    public static function storeTable(): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/ruangan');
        }

        try {
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $tableCode = strtoupper(trim((string) ($_POST['table_code'] ?? '')));
            if ($tableCode === '' && $roomId > 0) {
                $tableCode = CafeRepository::suggestNextTableCode($roomId);
            }
            $capacity = (int) ($_POST['capacity'] ?? 0);
            $posX = max(8, min(92, (int) ($_POST['pos_x'] ?? 50)));
            $posY = max(12, min(88, (int) ($_POST['pos_y'] ?? 50)));
            $shape = (string) ($_POST['shape'] ?? 'rect');
            $fee = max(0, (int) ($_POST['reservation_fee'] ?? 0));
            $status = (string) ($_POST['status'] ?? 'Tersedia');

            if ($roomId <= 0 || $tableCode === '' || $capacity <= 0) {
                throw new RuntimeException('Ruangan, kode meja, dan kapasitas (> 0) wajib diisi.');
            }
            if (!in_array($shape, ['round', 'rect', 'vip'], true)) {
                $shape = 'rect';
            }
            if (!in_array($status, ['Tersedia', 'Tereservasi', 'Terisi', 'Nonaktif'], true)) {
                $status = 'Tersedia';
            }

            $pdo = Database::pdo();
            $dup = $pdo->prepare('SELECT id FROM cafe_tables WHERE UPPER(table_code) = UPPER(?)');
            $dup->execute([$tableCode]);
            if ($dup->fetchColumn()) {
                throw new RuntimeException("Kode meja \"{$tableCode}\" sudah digunakan.");
            }

            $pdo->prepare(
                'INSERT INTO cafe_tables (room_id, table_code, capacity, pos_x, pos_y, shape, reservation_fee, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$roomId, $tableCode, $capacity, $posX, $posY, $shape, $fee, $status]);

            $tid = (int) $pdo->lastInsertId();
            CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'table', $tid, 'Tambah Meja', '', $status, "Meja {$tableCode} kapasitas {$capacity} kursi ditambahkan.");
            Response::flash('success', "Meja {$tableCode} berhasil ditambahkan ke denah.");
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/ruangan');
    }

    public static function updateTable(int $id): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/ruangan');
        }

        try {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare('SELECT * FROM cafe_tables WHERE id = ?');
            $stmt->execute([$id]);
            $table = $stmt->fetch();
            if (!$table) {
                throw new RuntimeException('Data meja tidak ditemukan.');
            }

            $capacity = max(1, (int) ($_POST['capacity'] ?? $table['capacity']));
            $posX = max(8, min(92, (int) ($_POST['pos_x'] ?? $table['pos_x'])));
            $posY = max(12, min(88, (int) ($_POST['pos_y'] ?? $table['pos_y'])));
            $fee = max(0, (int) ($_POST['reservation_fee'] ?? $table['reservation_fee']));
            $newStatus = (string) ($_POST['status'] ?? $table['status']);
            if (!in_array($newStatus, ['Tersedia', 'Tereservasi', 'Terisi', 'Nonaktif'], true)) {
                throw new RuntimeException('Status meja tidak valid.');
            }

            // S2-1-b alternate check: protect active reservations when disabling
            if ($newStatus === 'Nonaktif') {
                $activePlaceholders = implode(',', array_fill(0, count(CafeRepository::ACTIVE_BOOKING_STATUSES), '?'));
                $chk = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE table_id = ? AND status IN ({$activePlaceholders})");
                $chk->execute(array_merge([$id], CafeRepository::ACTIVE_BOOKING_STATUSES));
                if ((int) $chk->fetchColumn() > 0) {
                    throw new RuntimeException("Meja {$table['table_code']} masih terikat reservasi aktif. Selesaikan atau batalkan reservasi terlebih dahulu sebelum menonaktifkan.");
                }
            }

            $pdo->prepare('UPDATE cafe_tables SET capacity = ?, pos_x = ?, pos_y = ?, reservation_fee = ?, status = ? WHERE id = ?')
                ->execute([$capacity, $posX, $posY, $fee, $newStatus, $id]);

            CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'table', $id, 'Update Meja', $table['status'], $newStatus, "Meja {$table['table_code']} diperbarui.");
            Response::flash('success', "Data meja {$table['table_code']} berhasil diperbarui.");
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/ruangan');
    }

    public static function deleteTable(int $id): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/ruangan');
        }

        try {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare('SELECT * FROM cafe_tables WHERE id = ?');
            $stmt->execute([$id]);
            $table = $stmt->fetch();
            if (!$table) {
                throw new RuntimeException('Data meja tidak ditemukan.');
            }

            // S2-1-c alternate check: if referenced by any reservation/history, block hard delete
            $chk = $pdo->prepare('SELECT COUNT(*) FROM reservations WHERE table_id = ?');
            $chk->execute([$id]);
            if ((int) $chk->fetchColumn() > 0) {
                throw new RuntimeException("Meja {$table['table_code']} memiliki riwayat transaksi atau reservasi aktif. Ubah status menjadi \"Nonaktif\" alih-alih menghapus permanen.");
            }

            $pdo->prepare('DELETE FROM cafe_tables WHERE id = ?')->execute([$id]);
            CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'table', $id, 'Hapus Meja', $table['status'], 'Dihapus', "Meja {$table['table_code']} dihapus.");
            Response::flash('success', "Meja {$table['table_code']} berhasil dihapus.");
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/ruangan');
    }

    public static function menus(): void
    {
        $admin = Auth::requireRole('admin');
        $menus = CafeRepository::getMenus(false);

        Response::view('admin/menus', [
            'pageTitle' => 'Kelola Katalog Menu — Admin CAFÉ HUB',
            'admin' => $admin,
            'menus' => $menus,
        ]);
    }

    public static function storeMenu(): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/menu');
        }

        try {
            $name = trim((string) ($_POST['name'] ?? ''));
            $category = (string) ($_POST['category'] ?? 'Minuman');
            $description = trim((string) ($_POST['description'] ?? ''));
            $price = (int) ($_POST['price'] ?? 0);
            $stock = max(0, (int) ($_POST['stock'] ?? 0));
            $status = $stock > 0 ? (string) ($_POST['status'] ?? 'Tersedia') : 'Habis';

            if ($name === '' || $price <= 0) {
                throw new RuntimeException('Nama menu dan harga (> 0) wajib diisi.');
            }
            if (!in_array($category, ['Makanan', 'Minuman', 'Dessert'], true)) {
                throw new RuntimeException('Kategori menu harus Makanan, Minuman, atau Dessert.');
            }

            $imageUrl = self::handleMenuImageUpload('image_file');
            if ($imageUrl === '') {
                $imageUrl = match ($category) {
                    'Makanan' => '/assets/img/menu-food.svg',
                    'Dessert' => '/assets/img/menu-dessert.svg',
                    default => '/assets/img/menu-coffee.svg',
                };
            }

            $pdo = Database::pdo();
            $pdo->prepare(
                'INSERT INTO menus (name, category, description, price, stock, status, image_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
            )->execute([$name, $category, $description, $price, $stock, $status, $imageUrl]);
            $mid = (int) $pdo->lastInsertId();
            CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'menu', $mid, 'Tambah Menu', '', $status, "Menu {$name} (Rp {$price}) ditambahkan.");

            Response::flash('success', "Menu \"{$name}\" berhasil ditambahkan.");
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/menu');
    }

    public static function updateMenu(int $id): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/menu');
        }

        try {
            $menu = CafeRepository::getMenuById($id);
            if (!$menu) {
                throw new RuntimeException('Item menu tidak ditemukan.');
            }

            $name = trim((string) ($_POST['name'] ?? $menu['name']));
            $category = (string) ($_POST['category'] ?? $menu['category']);
            $description = trim((string) ($_POST['description'] ?? $menu['description']));
            $price = (int) ($_POST['price'] ?? $menu['price']);
            $stock = max(0, (int) ($_POST['stock'] ?? $menu['stock']));
            $status = (string) ($_POST['status'] ?? ($stock > 0 ? 'Tersedia' : 'Habis'));
            if ($stock === 0) {
                $status = 'Habis';
            }
            $isActive = isset($_POST['is_active']) ? (int) $_POST['is_active'] : (int) $menu['is_active'];

            if ($name === '' || $price <= 0) {
                throw new RuntimeException('Nama menu dan harga valid (> 0) wajib diisi.');
            }

            $uploadedImg = self::handleMenuImageUpload('image_file');
            $imageUrl = $uploadedImg !== '' ? $uploadedImg : $menu['image_url'];

            Database::pdo()->prepare(
                'UPDATE menus SET name = ?, category = ?, description = ?, price = ?, stock = ?, status = ?, image_url = ?, is_active = ? WHERE id = ?'
            )->execute([$name, $category, $description, $price, $stock, $status, $imageUrl, $isActive, $id]);

            CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'menu', $id, 'Update Menu', $menu['status'], $status, "Menu {$name} harga Rp {$price}, stok {$stock}.");
            Response::flash('success', "Menu \"{$name}\" berhasil diperbarui.");
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/menu');
    }

    public static function deleteMenu(int $id): void
    {
        $admin = Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/admin/menu');
        }

        try {
            $pdo = Database::pdo();
            $menu = CafeRepository::getMenuById($id);
            if (!$menu) {
                throw new RuntimeException('Item menu tidak ditemukan.');
            }

            // S2-2-c: if used in historical transactions, deactivate instead of deleting history
            $chk = $pdo->prepare('SELECT COUNT(*) FROM reservation_items WHERE menu_id = ?');
            $chk->execute([$id]);
            if ((int) $chk->fetchColumn() > 0) {
                $pdo->prepare("UPDATE menus SET is_active = 0, status = 'Habis' WHERE id = ?")->execute([$id]);
                CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'menu', $id, 'Nonaktifkan Menu', 'Aktif', 'Nonaktif', "Menu {$menu['name']} dinonaktifkan (terkait riwayat transaksi).");
                Response::flash('success', "Menu \"{$menu['name']}\" dinonaktifkan dari katalog agar riwayat transaksi lama tetap terjaga.");
            } else {
                $pdo->prepare('DELETE FROM menus WHERE id = ?')->execute([$id]);
                CafeRepository::logAudit((int) $admin['id'], $admin['name'], 'menu', $id, 'Hapus Menu', $menu['status'], 'Dihapus', "Menu {$menu['name']} dihapus permanen.");
                Response::flash('success', "Menu \"{$menu['name']}\" berhasil dihapus.");
            }
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/menu');
    }

    public static function audit(): void
    {
        $admin = Auth::requireRole('admin');
        $logs = Database::pdo()->query('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 100')->fetchAll();

        Response::view('admin/audit', [
            'pageTitle' => 'Log Audit Perubahan — Admin CAFÉ HUB',
            'admin' => $admin,
            'logs' => $logs,
        ]);
    }

    private static function handleMenuImageUpload(string $fieldName): string
    {
        if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        $file = $_FILES[$fieldName];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Gagal mengunggah foto menu.');
        }
        if ($file['size'] > 3 * 1024 * 1024) {
            throw new RuntimeException('Ukuran foto menu maksimal 3 MB.');
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new RuntimeException('Format foto menu harus JPG, PNG, atau WEBP.');
        }

        $dir = dirname(__DIR__, 2) . '/public/uploads/menus';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = 'menu_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Gagal menyimpan foto menu.');
        }
        return '/uploads/menus/' . $name;
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;

final class CafeRepository
{
    public const ACTIVE_BOOKING_STATUSES = [
        'Menunggu Konfirmasi',
        'Dikonfirmasi',
        'Tereservasi',
        'Terisi',
    ];

    public const TIME_SLOTS = [
        '09:00',
        '11:00',
        '13:00',
        '15:00',
        '17:00',
        '19:00',
        '21:00',
    ];

    public static function logAudit(?int $actorId, string $actorName, string $entityType, int $entityId, string $action, string $oldStatus = '', string $newStatus = '', string $details = ''): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO audit_logs (actor_id, actor_name, entity_type, entity_id, action, old_status, new_status, details)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$actorId, $actorName, $entityType, $entityId, $action, $oldStatus, $newStatus, $details]);
    }

    public static function getRooms(bool $onlyActive = true): array
    {
        $sql = 'SELECT r.*,
                       (SELECT COUNT(*) FROM cafe_tables t WHERE t.room_id = r.id) AS total_tables,
                       (SELECT COUNT(*) FROM cafe_tables t WHERE t.room_id = r.id AND t.status = "Tersedia") AS available_tables
                FROM rooms r';
        if ($onlyActive) {
            $sql .= ' WHERE r.is_active = 1';
        }
        $sql .= ' ORDER BY r.id ASC';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function getRoomById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM rooms WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function getTablesWithAvailability(?string $visitDate = null, ?string $visitTime = null, ?int $roomId = null): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT t.*, r.name AS room_name, r.category AS room_category
                FROM cafe_tables t
                JOIN rooms r ON r.id = t.room_id
                WHERE r.is_active = 1';
        $params = [];
        if ($roomId !== null && $roomId > 0) {
            $sql .= ' AND t.room_id = ?';
            $params[] = $roomId;
        }
        $sql .= ' ORDER BY t.room_id ASC, t.table_code ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $tables = $stmt->fetchAll();

        $busyTableMap = [];
        if ($visitDate !== null && $visitDate !== '' && $visitTime !== null && $visitTime !== '') {
            $slotMinutes = self::timeToMinutes($visitTime);
            $activePlaceholders = implode(',', array_fill(0, count(self::ACTIVE_BOOKING_STATUSES), '?'));
            $resStmt = $pdo->prepare(
                "SELECT table_id, visit_time, duration_hours, status, booking_code
                 FROM reservations
                 WHERE visit_date = ? AND status IN ({$activePlaceholders})"
            );
            $resStmt->execute(array_merge([$visitDate], self::ACTIVE_BOOKING_STATUSES));
            foreach ($resStmt->fetchAll() as $res) {
                $resStart = self::timeToMinutes((string) $res['visit_time']);
                $resEnd = $resStart + ((int) $res['duration_hours'] * 60);
                $reqEnd = $slotMinutes + 120;
                // Overlap check: [slotMinutes, reqEnd) overlaps [resStart, resEnd)
                if ($slotMinutes < $resEnd && $reqEnd > $resStart) {
                    $busyTableMap[(int) $res['table_id']] = [
                        'status' => $res['status'] === 'Terisi' ? 'Terisi' : 'Tereservasi',
                        'booking_code' => $res['booking_code'],
                    ];
                }
            }
        }

        $today = date('Y-m-d');
        foreach ($tables as &$table) {
            $tid = (int) $table['id'];
            $effectiveStatus = $table['status'];

            if ($table['status'] === 'Nonaktif') {
                $effectiveStatus = 'Nonaktif';
            } elseif (isset($busyTableMap[$tid])) {
                $effectiveStatus = $busyTableMap[$tid]['status'];
            } elseif ($visitDate !== null && $visitDate !== '' && $visitDate !== $today) {
                // On future dates without a slot conflict, table is available even if currently occupied today
                $effectiveStatus = 'Tersedia';
            }

            $table['effective_status'] = $effectiveStatus;
            $table['is_available'] = $effectiveStatus === 'Tersedia';
        }

        return $tables;
    }

    public static function suggestNextTableCode(int $roomId): string
    {
        $room = self::getRoomById($roomId);
        $prefix = match ($room['category'] ?? 'Indoor') {
            'Outdoor' => 'OUT',
            'Private Room' => 'PRV',
            default => 'IN',
        };
        $stmt = Database::pdo()->prepare('SELECT table_code FROM cafe_tables WHERE table_code LIKE ?');
        $stmt->execute([$prefix . '-%']);
        $max = 0;
        foreach ($stmt->fetchAll() as $row) {
            if (preg_match('/-(\d+)$/', (string) $row['table_code'], $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return sprintf('%s-%02d', $prefix, $max + 1);
    }

    public static function getMenus(bool $onlyActive = true, ?string $category = null, ?string $search = null): array
    {
        $sql = 'SELECT * FROM menus WHERE 1=1';
        $params = [];
        if ($onlyActive) {
            $sql .= ' AND is_active = 1';
        }
        if ($category !== null && $category !== '' && $category !== 'Semua') {
            $sql .= ' AND category = ?';
            $params[] = $category;
        }
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (LOWER(name) LIKE ? OR LOWER(description) LIKE ?)';
            $q = '%' . strtolower(trim($search)) . '%';
            $params[] = $q;
            $params[] = $q;
        }
        $sql .= ' ORDER BY is_active DESC, category ASC, name ASC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getMenuById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM menus WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function createReservation(array $data): array
    {
        $userId = (int) ($data['user_id'] ?? 0);
        $tableId = (int) ($data['table_id'] ?? 0);
        $visitDate = trim((string) ($data['visit_date'] ?? ''));
        $visitTime = trim((string) ($data['visit_time'] ?? ''));
        $guestCount = max(1, (int) ($data['guest_count'] ?? 2));
        $notes = trim((string) ($data['notes'] ?? ''));
        $paymentMethod = trim((string) ($data['payment_method'] ?? 'Cash On Site'));
        $proofFile = trim((string) ($data['proof_file'] ?? ''));
        $itemsInput = is_array($data['items'] ?? null) ? $data['items'] : [];

        if ($userId <= 0 || $tableId <= 0) {
            throw new RuntimeException('Pelanggan dan meja wajib dipilih.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
            throw new RuntimeException('Format tanggal kunjungan tidak valid.');
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $visitTime)) {
            throw new RuntimeException('Format jam kunjungan tidak valid.');
        }

        // Prevent past date/time booking
        $visitTimestamp = strtotime($visitDate . ' ' . $visitTime);
        if ($visitTimestamp === false || $visitTimestamp < (time() - 900)) {
            throw new RuntimeException('Tanggal dan jam kunjungan sudah terlewati. Silakan pilih jadwal lain.');
        }

        $hour = (int) substr($visitTime, 0, 2);
        if ($hour < 8 || $hour > 22) {
            throw new RuntimeException('Jam operasional reservasi Café Hub adalah 08:00 - 22:00.');
        }

        if (!in_array($paymentMethod, ['Transfer Bank', 'Cash On Site'], true)) {
            throw new RuntimeException('Metode pembayaran tidak valid.');
        }
        if ($paymentMethod === 'Transfer Bank' && $proofFile === '') {
            throw new RuntimeException('Untuk metode Transfer Bank, silakan unggah bukti transfer terlebih dahulu.');
        }

        return Database::transaction(function (PDO $pdo) use (
            $userId,
            $tableId,
            $visitDate,
            $visitTime,
            $guestCount,
            $notes,
            $paymentMethod,
            $proofFile,
            $itemsInput
        ): array {
            // 1. Validate table exists & active
            $tStmt = $pdo->prepare('SELECT t.*, r.name AS room_name, r.is_active AS room_active FROM cafe_tables t JOIN rooms r ON r.id = t.room_id WHERE t.id = ?');
            $tStmt->execute([$tableId]);
            $table = $tStmt->fetch();
            if (!$table || (int) $table['room_active'] !== 1 || $table['status'] === 'Nonaktif') {
                throw new RuntimeException('Meja yang dipilih tidak aktif atau tidak tersedia.');
            }
            if ($guestCount > (int) $table['capacity']) {
                throw new RuntimeException("Jumlah tamu ({$guestCount} orang) melebihi kapasitas meja {$table['table_code']} (maks. {$table['capacity']} orang).");
            }

            // 2. Re-check slot availability atomically to prevent double booking
            $slotMinutes = self::timeToMinutes($visitTime);
            $activePlaceholders = implode(',', array_fill(0, count(self::ACTIVE_BOOKING_STATUSES), '?'));
            $conflictStmt = $pdo->prepare(
                "SELECT id, booking_code, visit_time, duration_hours FROM reservations
                 WHERE table_id = ? AND visit_date = ? AND status IN ({$activePlaceholders})"
            );
            $conflictStmt->execute(array_merge([$tableId, $visitDate], self::ACTIVE_BOOKING_STATUSES));
            foreach ($conflictStmt->fetchAll() as $existing) {
                $eStart = self::timeToMinutes((string) $existing['visit_time']);
                $eEnd = $eStart + ((int) $existing['duration_hours'] * 60);
                if ($slotMinutes < $eEnd && ($slotMinutes + 120) > $eStart) {
                    throw new RuntimeException("Maaf, meja {$table['table_code']} pada tanggal {$visitDate} jam {$visitTime} baru saja dipesan pelanggan lain. Silakan pilih meja atau jam lain.");
                }
            }

            // 3. Validate menu items & stock
            $orderItems = [];
            $menuSubtotal = 0;
            $menuSelect = $pdo->prepare('SELECT * FROM menus WHERE id = ? AND is_active = 1');
            $menuUpdate = $pdo->prepare('UPDATE menus SET stock = ?, status = ? WHERE id = ?');

            foreach ($itemsInput as $menuId => $qty) {
                $mid = (int) $menuId;
                $q = (int) $qty;
                if ($mid <= 0 || $q <= 0) {
                    continue;
                }
                $menuSelect->execute([$mid]);
                $menu = $menuSelect->fetch();
                if (!$menu) {
                    throw new RuntimeException('Salah satu menu yang dipilih sudah tidak tersedia.');
                }
                if ($menu['status'] !== 'Tersedia' || (int) $menu['stock'] < $q) {
                    throw new RuntimeException("Stok menu \"{$menu['name']}\" tidak mencukupi (tersisa {$menu['stock']}).");
                }
                $lineSubtotal = (int) $menu['price'] * $q;
                $menuSubtotal += $lineSubtotal;
                $orderItems[] = [
                    'menu_id' => $mid,
                    'menu_name' => $menu['name'],
                    'unit_price' => (int) $menu['price'],
                    'quantity' => $q,
                    'subtotal' => $lineSubtotal,
                ];

                $newStock = (int) $menu['stock'] - $q;
                $newStatus = $newStock <= 0 ? 'Habis' : 'Tersedia';
                $menuUpdate->execute([$newStock, $newStatus, $mid]);
            }

            $reservationFee = (int) $table['reservation_fee'];
            $totalAmount = $reservationFee + $menuSubtotal;
            $bookingCode = 'CH-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            // 4. Insert reservation
            $resInsert = $pdo->prepare(
                "INSERT INTO reservations (booking_code, user_id, table_id, visit_date, visit_time, duration_hours, guest_count, notes, reservation_fee, menu_subtotal, total_amount, status)
                 VALUES (?, ?, ?, ?, ?, 2, ?, ?, ?, ?, ?, 'Menunggu Konfirmasi')"
            );
            $resInsert->execute([
                $bookingCode,
                $userId,
                $tableId,
                $visitDate,
                $visitTime,
                $guestCount,
                $notes,
                $reservationFee,
                $menuSubtotal,
                $totalAmount,
            ]);
            $reservationId = (int) $pdo->lastInsertId();

            // 5. Insert reservation items
            $itemInsert = $pdo->prepare(
                'INSERT INTO reservation_items (reservation_id, menu_id, menu_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($orderItems as $item) {
                $itemInsert->execute([
                    $reservationId,
                    $item['menu_id'],
                    $item['menu_name'],
                    $item['unit_price'],
                    $item['quantity'],
                    $item['subtotal'],
                ]);
            }

            // 6. Insert payment record
            $payStatus = $paymentMethod === 'Transfer Bank' ? 'Menunggu Verifikasi' : 'Belum Dibayar';
            $payInsert = $pdo->prepare(
                'INSERT INTO payments (reservation_id, method, amount, proof_file, status) VALUES (?, ?, ?, ?, ?)'
            );
            $payInsert->execute([$reservationId, $paymentMethod, $totalAmount, $proofFile, $payStatus]);

            // 7. If visit is today, mark table as Tereservasi
            if ($visitDate === date('Y-m-d')) {
                $pdo->prepare("UPDATE cafe_tables SET status = 'Tereservasi' WHERE id = ? AND status = 'Tersedia'")->execute([$tableId]);
            }

            return [
                'id' => $reservationId,
                'booking_code' => $bookingCode,
                'total_amount' => $totalAmount,
                'payment_status' => $payStatus,
            ];
        });
    }

    public static function getReservationDetail(int $reservationId): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'SELECT r.*,
                    u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                    t.table_code, t.capacity AS table_capacity, t.shape AS table_shape,
                    rm.name AS room_name, rm.category AS room_category,
                    p.id AS payment_id, p.method AS payment_method, p.amount AS payment_amount,
                    p.proof_file, p.status AS payment_status, p.rejection_reason, p.verified_at,
                    va.name AS verified_by_name,
                    pa.name AS processed_by_name
             FROM reservations r
             JOIN users u ON u.id = r.user_id
             JOIN cafe_tables t ON t.id = r.table_id
             JOIN rooms rm ON rm.id = t.room_id
             LEFT JOIN payments p ON p.reservation_id = r.id
             LEFT JOIN users va ON va.id = p.verified_by
             LEFT JOIN users pa ON pa.id = r.processed_by
             WHERE r.id = ?'
        );
        $stmt->execute([$reservationId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $itemsStmt = $pdo->prepare('SELECT * FROM reservation_items WHERE reservation_id = ?');
        $itemsStmt->execute([$reservationId]);
        $row['items'] = $itemsStmt->fetchAll();

        $cancelStmt = $pdo->prepare('SELECT c.*, u.name AS processed_by_name FROM cancellations c LEFT JOIN users u ON u.id = c.processed_by WHERE c.reservation_id = ? ORDER BY c.id DESC LIMIT 1');
        $cancelStmt->execute([$reservationId]);
        $row['cancellation'] = $cancelStmt->fetch() ?: null;

        return $row;
    }

    public static function getReservationsList(array $filters = []): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT r.*,
                       u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                       t.table_code, t.capacity AS table_capacity,
                       rm.name AS room_name, rm.category AS room_category,
                       p.id AS payment_id, p.method AS payment_method, p.status AS payment_status, p.proof_file, p.rejection_reason,
                       (SELECT c.status FROM cancellations c WHERE c.reservation_id = r.id ORDER BY c.id DESC LIMIT 1) AS cancellation_status,
                       (SELECT c.reason FROM cancellations c WHERE c.reservation_id = r.id ORDER BY c.id DESC LIMIT 1) AS cancellation_reason,
                       (SELECT c.admin_note FROM cancellations c WHERE c.reservation_id = r.id ORDER BY c.id DESC LIMIT 1) AS cancellation_admin_note
                FROM reservations r
                JOIN users u ON u.id = r.user_id
                JOIN cafe_tables t ON t.id = r.table_id
                JOIN rooms rm ON rm.id = t.room_id
                LEFT JOIN payments p ON p.reservation_id = r.id
                WHERE 1=1';
        $params = [];

        if (!empty($filters['user_id'])) {
            $sql .= ' AND r.user_id = ?';
            $params[] = (int) $filters['user_id'];
        }
        if (!empty($filters['status']) && $filters['status'] !== 'Semua') {
            if ($filters['status'] === 'Berlangsung') {
                $sql .= " AND r.status IN ('Menunggu Konfirmasi', 'Dikonfirmasi', 'Tereservasi', 'Terisi')";
            } else {
                $sql .= ' AND r.status = ?';
                $params[] = $filters['status'];
            }
        }
        if (!empty($filters['room_category']) && $filters['room_category'] !== 'Semua') {
            $sql .= ' AND rm.category = ?';
            $params[] = $filters['room_category'];
        }
        if (!empty($filters['start_date'])) {
            $sql .= ' AND r.visit_date >= ?';
            $params[] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $sql .= ' AND r.visit_date <= ?';
            $params[] = $filters['end_date'];
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (LOWER(r.booking_code) LIKE ? OR LOWER(u.name) LIKE ? OR LOWER(t.table_code) LIKE ?)';
            $q = '%' . strtolower(trim((string) $filters['search'])) . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $sql .= ' ORDER BY r.visit_date DESC, r.visit_time DESC, r.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Attach items
        $itemStmt = $pdo->prepare('SELECT * FROM reservation_items WHERE reservation_id = ?');
        foreach ($rows as &$row) {
            $itemStmt->execute([(int) $row['id']]);
            $row['items'] = $itemStmt->fetchAll();
        }

        return $rows;
    }

    public static function updateReservationStatus(int $reservationId, string $newStatus, array $actor): void
    {
        $allowed = ['Dikonfirmasi', 'Tereservasi', 'Terisi', 'Selesai', 'Ditolak', 'Dibatalkan'];
        if (!in_array($newStatus, $allowed, true)) {
            throw new RuntimeException('Status reservasi tidak valid.');
        }

        Database::transaction(function (PDO $pdo) use ($reservationId, $newStatus, $actor): void {
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = ?');
            $stmt->execute([$reservationId]);
            $res = $stmt->fetch();
            if (!$res) {
                throw new RuntimeException('Data reservasi tidak ditemukan.');
            }
            $oldStatus = $res['status'];

            $pdo->prepare("UPDATE reservations SET status = ?, processed_by = ?, updated_at = datetime('now', 'localtime') WHERE id = ?")
                ->execute([$newStatus, (int) $actor['id'], $reservationId]);

            // Sync table status
            $tableId = (int) $res['table_id'];
            if (in_array($newStatus, ['Dikonfirmasi', 'Tereservasi'], true)) {
                if ($res['visit_date'] === date('Y-m-d')) {
                    $pdo->prepare("UPDATE cafe_tables SET status = 'Tereservasi' WHERE id = ? AND status != 'Nonaktif'")->execute([$tableId]);
                }
            } elseif ($newStatus === 'Terisi') {
                $pdo->prepare("UPDATE cafe_tables SET status = 'Terisi' WHERE id = ? AND status != 'Nonaktif'")->execute([$tableId]);
            } elseif (in_array($newStatus, ['Selesai', 'Ditolak', 'Dibatalkan'], true)) {
                self::restoreTableIfNoActiveToday($pdo, $tableId);
                if (in_array($newStatus, ['Ditolak', 'Dibatalkan'], true) && !in_array($oldStatus, ['Ditolak', 'Dibatalkan'], true)) {
                    self::restoreMenuStock($pdo, $reservationId);
                }
            }

            self::logAudit(
                (int) $actor['id'],
                $actor['name'],
                'reservation',
                $reservationId,
                'Perubahan Status Reservasi',
                $oldStatus,
                $newStatus,
                "Kode {$res['booking_code']} diubah oleh {$actor['name']}."
            );
        });
    }

    public static function verifyOrRecordPayment(int $reservationId, string $decision, array $actor, string $reason = ''): void
    {
        if (!in_array($decision, ['Terkonfirmasi', 'Ditolak'], true)) {
            throw new RuntimeException('Keputusan verifikasi pembayaran tidak valid.');
        }

        Database::transaction(function (PDO $pdo) use ($reservationId, $decision, $actor, $reason): void {
            $stmt = $pdo->prepare('SELECT p.*, r.booking_code, r.status AS reservation_status, r.table_id, r.visit_date FROM payments p JOIN reservations r ON r.id = p.reservation_id WHERE p.reservation_id = ?');
            $stmt->execute([$reservationId]);
            $pay = $stmt->fetch();
            if (!$pay) {
                throw new RuntimeException('Data pembayaran tidak ditemukan.');
            }
            $oldPayStatus = $pay['status'];
            if ($decision === 'Ditolak' && trim($reason) === '') {
                $reason = 'Bukti pembayaran tidak valid atau nominal tidak sesuai.';
            }

            $now = date('Y-m-d H:i:s');
            $pdo->prepare(
                "UPDATE payments SET status = ?, rejection_reason = ?, verified_by = ?, verified_at = ?, updated_at = ? WHERE reservation_id = ?"
            )->execute([$decision, $decision === 'Ditolak' ? $reason : '', (int) $actor['id'], $now, $now, $reservationId]);

            // Auto-confirm reservation if it was waiting confirmation and payment is confirmed
            if ($decision === 'Terkonfirmasi' && $pay['reservation_status'] === 'Menunggu Konfirmasi') {
                $pdo->prepare("UPDATE reservations SET status = 'Tereservasi', processed_by = ?, updated_at = ? WHERE id = ?")
                    ->execute([(int) $actor['id'], $now, $reservationId]);
                if ($pay['visit_date'] === date('Y-m-d')) {
                    $pdo->prepare("UPDATE cafe_tables SET status = 'Tereservasi' WHERE id = ? AND status = 'Tersedia'")->execute([(int) $pay['table_id']]);
                }
                self::logAudit((int) $actor['id'], $actor['name'], 'reservation', $reservationId, 'Auto Konfirmasi Reservasi', 'Menunggu Konfirmasi', 'Tereservasi', "Reservasi {$pay['booking_code']} aktif setelah pembayaran terkonfirmasi.");
            }

            self::logAudit(
                (int) $actor['id'],
                $actor['name'],
                'payment',
                (int) $pay['id'],
                $pay['method'] === 'Cash On Site' ? 'Catat Pembayaran Langsung' : 'Verifikasi Pembayaran Transfer',
                $oldPayStatus,
                $decision,
                "Pembayaran {$pay['booking_code']} ({$pay['method']})" . ($reason !== '' ? " - Catatan: {$reason}" : '')
            );
        });
    }

    public static function requestCancellation(int $reservationId, int $userId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Alasan pembatalan wajib diisi.');
        }

        Database::transaction(function (PDO $pdo) use ($reservationId, $userId, $reason): void {
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = ? AND user_id = ?');
            $stmt->execute([$reservationId, $userId]);
            $res = $stmt->fetch();
            if (!$res) {
                throw new RuntimeException('Reservasi tidak ditemukan.');
            }
            if (in_array($res['status'], ['Selesai', 'Dibatalkan', 'Ditolak', 'Terisi'], true)) {
                throw new RuntimeException("Reservasi berstatus \"{$res['status']}\" tidak dapat diajukan pembatalan.");
            }

            // Policy check: at least 2 hours before visit time if already confirmed, or allow if still pending
            $visitTs = strtotime($res['visit_date'] . ' ' . $res['visit_time']);
            if ($visitTs !== false && ($visitTs - time()) < 0) {
                throw new RuntimeException('Jadwal kunjungan sudah terlewat, pengajuan pembatalan tidak dapat diproses.');
            }

            $existing = $pdo->prepare("SELECT id FROM cancellations WHERE reservation_id = ? AND status = 'Menunggu'");
            $existing->execute([$reservationId]);
            if ($existing->fetchColumn()) {
                throw new RuntimeException('Permohonan pembatalan untuk reservasi ini sudah dikirim dan sedang menunggu persetujuan Admin.');
            }

            $pdo->prepare('INSERT INTO cancellations (reservation_id, user_id, reason, status) VALUES (?, ?, ?, "Menunggu")')
                ->execute([$reservationId, $userId, $reason]);
        });
    }

    public static function processCancellation(int $cancellationId, string $decision, array $actor, string $adminNote = ''): void
    {
        if (!in_array($decision, ['Disetujui', 'Ditolak'], true)) {
            throw new RuntimeException('Keputusan pembatalan tidak valid.');
        }

        Database::transaction(function (PDO $pdo) use ($cancellationId, $decision, $actor, $adminNote): void {
            $stmt = $pdo->prepare('SELECT c.*, r.booking_code, r.table_id, r.status AS res_status FROM cancellations c JOIN reservations r ON r.id = c.reservation_id WHERE c.id = ?');
            $stmt->execute([$cancellationId]);
            $cancel = $stmt->fetch();
            if (!$cancel) {
                throw new RuntimeException('Permohonan pembatalan tidak ditemukan.');
            }
            if ($cancel['status'] !== 'Menunggu') {
                throw new RuntimeException('Permohonan pembatalan sudah diproses sebelumnya.');
            }

            $now = date('Y-m-d H:i:s');
            $pdo->prepare('UPDATE cancellations SET status = ?, admin_note = ?, processed_by = ?, processed_at = ? WHERE id = ?')
                ->execute([$decision, trim($adminNote), (int) $actor['id'], $now, $cancellationId]);

            if ($decision === 'Disetujui') {
                $pdo->prepare('UPDATE reservations SET status = "Dibatalkan", processed_by = ?, updated_at = ? WHERE id = ?')
                    ->execute([(int) $actor['id'], $now, (int) $cancel['reservation_id']]);
                self::restoreTableIfNoActiveToday($pdo, (int) $cancel['table_id']);
                self::restoreMenuStock($pdo, (int) $cancel['reservation_id']);
            }

            self::logAudit(
                (int) $actor['id'],
                $actor['name'],
                'cancellation',
                $cancellationId,
                'Proses Pembatalan Reservasi',
                'Menunggu',
                $decision,
                "Pembatalan {$cancel['booking_code']} -> {$decision}" . ($adminNote !== '' ? " ({$adminNote})" : '')
            );
        });
    }

    public static function getOwnerReport(string $period = 'monthly', ?string $startDate = null, ?string $endDate = null, string $statusFilter = 'Semua', string $roomFilter = 'Semua'): array
    {
        $pdo = Database::pdo();
        $today = date('Y-m-d');

        if ($period === 'daily') {
            $start = $today;
            $end = $today;
        } elseif ($period === 'weekly') {
            $start = date('Y-m-d', strtotime('-6 days'));
            $end = $today;
        } elseif ($period === 'custom' && $startDate && $endDate) {
            $start = $startDate;
            $end = $endDate;
        } else {
            $period = 'monthly';
            $start = date('Y-m-01');
            $end = date('Y-m-t');
        }

        // Extend end to include seeded tomorrow or future bookings when viewing monthly
        if ($period === 'monthly' && $end < date('Y-m-d', strtotime('+7 days'))) {
            $end = date('Y-m-t');
        }

        $reservations = self::getReservationsList([
            'start_date' => $start,
            'end_date' => $end,
            'status' => $statusFilter,
            'room_category' => $roomFilter,
        ]);

        // Unfiltered in period for KPI accuracy
        $allInPeriod = self::getReservationsList([
            'start_date' => $start,
            'end_date' => $end,
        ]);

        $confirmedRevenue = 0;
        $pendingRevenue = 0;
        $totalReservations = count($allInPeriod);
        $completedCount = 0;
        $cancelledCount = 0;
        $activeCount = 0;
        $dailyBuckets = [];

        foreach ($allInPeriod as $r) {
            $d = $r['visit_date'];
            if (!isset($dailyBuckets[$d])) {
                $dailyBuckets[$d] = ['date' => $d, 'revenue' => 0, 'count' => 0];
            }
            $dailyBuckets[$d]['count']++;

            if ($r['status'] === 'Selesai') {
                $completedCount++;
            } elseif (in_array($r['status'], ['Dibatalkan', 'Ditolak'], true)) {
                $cancelledCount++;
            } else {
                $activeCount++;
            }

            if ($r['payment_status'] === 'Terkonfirmasi' && !in_array($r['status'], ['Dibatalkan', 'Ditolak'], true)) {
                $confirmedRevenue += (int) $r['total_amount'];
                $dailyBuckets[$d]['revenue'] += (int) $r['total_amount'];
            } elseif (!in_array($r['status'], ['Dibatalkan', 'Ditolak'], true)) {
                $pendingRevenue += (int) $r['total_amount'];
            }
        }
        ksort($dailyBuckets);

        // Room occupancy calculation
        $rooms = self::getRooms(true);
        $occupancyByRoom = [];
        $daysCount = max(1, (int) floor((strtotime($end) - strtotime($start)) / 86400) + 1);
        $slotsPerDay = 5; // practical daily capacity benchmark per table
        foreach ($rooms as $room) {
            $roomBookings = array_filter($allInPeriod, static function (array $r) use ($room): bool {
                return $r['room_category'] === $room['category']
                    && !in_array($r['status'], ['Dibatalkan', 'Ditolak'], true);
            });
            $totalTables = max(1, (int) $room['total_tables']);
            $maxCapacitySlots = $totalTables * $daysCount * $slotsPerDay;
            $rate = min(100, round((count($roomBookings) / max(1, $maxCapacitySlots)) * 100, 1));
            // Also calculate current snapshot occupancy (tables currently Tereservasi/Terisi today)
            $busyNowStmt = $pdo->prepare("SELECT COUNT(*) FROM cafe_tables WHERE room_id = ? AND status IN ('Tereservasi', 'Terisi')");
            $busyNowStmt->execute([(int) $room['id']]);
            $busyNow = (int) $busyNowStmt->fetchColumn();

            $occupancyByRoom[] = [
                'room_name' => $room['name'],
                'category' => $room['category'],
                'total_tables' => (int) $room['total_tables'],
                'busy_now' => $busyNow,
                'booking_count' => count($roomBookings),
                'occupancy_rate' => $rate,
            ];
        }

        // Top menus in period
        $topStmt = $pdo->prepare(
            "SELECT ri.menu_name, SUM(ri.quantity) AS total_qty, SUM(ri.subtotal) AS total_sales
             FROM reservation_items ri
             JOIN reservations r ON r.id = ri.reservation_id
             WHERE r.visit_date BETWEEN ? AND ? AND r.status NOT IN ('Dibatalkan', 'Ditolak')
             GROUP BY ri.menu_name
             ORDER BY total_qty DESC
             LIMIT 6"
        );
        $topStmt->execute([$start, $end]);
        $topMenus = $topStmt->fetchAll();

        // Top tables
        $tableStmt = $pdo->prepare(
            "SELECT t.table_code, rm.name AS room_name, COUNT(r.id) AS booking_count, COALESCE(SUM(r.total_amount), 0) AS revenue
             FROM cafe_tables t
             JOIN rooms rm ON rm.id = t.room_id
             LEFT JOIN reservations r ON r.table_id = t.id AND r.visit_date BETWEEN ? AND ? AND r.status NOT IN ('Dibatalkan', 'Ditolak')
             GROUP BY t.id
             ORDER BY booking_count DESC, revenue DESC
             LIMIT 6"
        );
        $tableStmt->execute([$start, $end]);
        $topTables = $tableStmt->fetchAll();

        return [
            'period' => $period,
            'start_date' => $start,
            'end_date' => $end,
            'status_filter' => $statusFilter,
            'room_filter' => $roomFilter,
            'kpi' => [
                'confirmed_revenue' => $confirmedRevenue,
                'pending_revenue' => $pendingRevenue,
                'total_reservations' => $totalReservations,
                'completed_count' => $completedCount,
                'cancelled_count' => $cancelledCount,
                'active_count' => $activeCount,
            ],
            'daily_series' => array_values($dailyBuckets),
            'occupancy_by_room' => $occupancyByRoom,
            'top_menus' => $topMenus,
            'top_tables' => $topTables,
            'reservations' => $reservations,
        ];
    }

    private static function restoreTableIfNoActiveToday(PDO $pdo, int $tableId): void
    {
        $today = date('Y-m-d');
        $check = $pdo->prepare(
            "SELECT status FROM reservations WHERE table_id = ? AND visit_date = ? AND status IN ('Menunggu Konfirmasi', 'Dikonfirmasi', 'Tereservasi', 'Terisi') LIMIT 1"
        );
        $check->execute([$tableId, $today]);
        $nextActive = $check->fetchColumn();
        if ($nextActive) {
            $newTableStatus = $nextActive === 'Terisi' ? 'Terisi' : 'Tereservasi';
            $pdo->prepare("UPDATE cafe_tables SET status = ? WHERE id = ? AND status != 'Nonaktif'")->execute([$newTableStatus, $tableId]);
        } else {
            $pdo->prepare("UPDATE cafe_tables SET status = 'Tersedia' WHERE id = ? AND status != 'Nonaktif'")->execute([$tableId]);
        }
    }

    private static function restoreMenuStock(PDO $pdo, int $reservationId): void
    {
        $items = $pdo->prepare('SELECT menu_id, quantity FROM reservation_items WHERE reservation_id = ?');
        $items->execute([$reservationId]);
        $upd = $pdo->prepare("UPDATE menus SET stock = stock + ?, status = 'Tersedia' WHERE id = ?");
        foreach ($items->fetchAll() as $item) {
            $upd->execute([(int) $item['quantity'], (int) $item['menu_id']]);
        }
    }

    private static function timeToMinutes(string $hhmm): int
    {
        $parts = explode(':', $hhmm);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        return ($h * 60) + $m;
    }
}

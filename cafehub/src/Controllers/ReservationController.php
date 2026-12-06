<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Response;
use App\Models\CafeRepository;
use RuntimeException;
use Throwable;

final class ReservationController
{
    public static function showForm(): void
    {
        $user = Auth::user();
        $date = (string) ($_GET['tanggal'] ?? date('Y-m-d'));
        $time = (string) ($_GET['jam'] ?? '13:00');
        $guests = max(1, (int) ($_GET['tamu'] ?? 2));
        $roomId = isset($_GET['ruangan']) ? (int) $_GET['ruangan'] : 0;

        $rooms = CafeRepository::getRooms(true);
        $tables = CafeRepository::getTablesWithAvailability($date, $time, $roomId > 0 ? $roomId : null);
        $menus = CafeRepository::getMenus(true);

        Response::view('customer/reserve', [
            'pageTitle' => 'Reservasi Meja & Menu — CAFÉ HUB',
            'rooms' => $rooms,
            'tables' => $tables,
            'menus' => $menus,
            'selectedDate' => $date,
            'selectedTime' => $time,
            'selectedGuests' => $guests,
            'selectedRoomId' => $roomId,
            'timeSlots' => CafeRepository::TIME_SLOTS,
            'user' => $user,
        ]);
    }

    public static function store(): void
    {
        $user = Auth::requireAuth('/login');
        if ($user['role'] !== 'customer') {
            Response::flash('error', 'Reservasi hanya dapat dibuat menggunakan akun Pelanggan.');
            Response::redirect('/reservasi');
        }
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan formulir tidak valid. Silakan coba lagi.');
            Response::redirect('/reservasi');
        }

        try {
            $paymentMethod = (string) ($_POST['payment_method'] ?? 'Cash On Site');
            $proofPath = '';
            if ($paymentMethod === 'Transfer Bank') {
                $proofPath = self::handlePaymentProofUpload('proof_file', true);
            }

            // Collect selected menu quantities
            $itemsRaw = $_POST['items'] ?? [];
            $items = [];
            if (is_array($itemsRaw)) {
                foreach ($itemsRaw as $menuId => $qty) {
                    $q = (int) $qty;
                    if ($q > 0) {
                        $items[(int) $menuId] = $q;
                    }
                }
            }

            $created = CafeRepository::createReservation([
                'user_id' => (int) $user['id'],
                'table_id' => (int) ($_POST['table_id'] ?? 0),
                'visit_date' => (string) ($_POST['visit_date'] ?? ''),
                'visit_time' => (string) ($_POST['visit_time'] ?? ''),
                'guest_count' => (int) ($_POST['guest_count'] ?? 2),
                'notes' => (string) ($_POST['notes'] ?? ''),
                'payment_method' => $paymentMethod,
                'proof_file' => $proofPath,
                'items' => $items,
            ]);

            Response::flash('success', "Reservasi {$created['booking_code']} berhasil dibuat! Status pembayaran: {$created['payment_status']}.");
            Response::redirect('/riwayat/' . $created['id'] . '/struk');
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
            $q = http_build_query([
                'tanggal' => $_POST['visit_date'] ?? date('Y-m-d'),
                'jam' => $_POST['visit_time'] ?? '13:00',
                'tamu' => $_POST['guest_count'] ?? 2,
            ]);
            Response::redirect('/reservasi?' . $q);
        }
    }

    public static function history(): void
    {
        $user = Auth::requireRole('customer');
        $statusFilter = (string) ($_GET['status'] ?? 'Semua');
        $reservations = CafeRepository::getReservationsList([
            'user_id' => (int) $user['id'],
            'status' => $statusFilter,
        ]);

        Response::view('customer/history', [
            'pageTitle' => 'Riwayat Reservasi & Pembatalan — CAFÉ HUB',
            'reservations' => $reservations,
            'statusFilter' => $statusFilter,
        ]);
    }

    public static function receipt(int $id): void
    {
        $user = Auth::requireAuth('/login');
        $detail = CafeRepository::getReservationDetail($id);
        if (!$detail) {
            Response::flash('error', 'Data reservasi tidak ditemukan.');
            Response::redirect('/');
        }
        if ($user['role'] === 'customer' && (int) $detail['user_id'] !== (int) $user['id']) {
            Response::flash('error', 'Anda tidak memiliki akses ke struk reservasi tersebut.');
            Response::redirect('/riwayat');
        }

        Response::view('customer/receipt', [
            'pageTitle' => 'Struk Pemesanan ' . $detail['booking_code'] . ' — CAFÉ HUB',
            'reservation' => $detail,
        ]);
    }

    public static function reuploadProof(int $id): void
    {
        $user = Auth::requireRole('customer');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/riwayat');
        }

        try {
            $detail = CafeRepository::getReservationDetail($id);
            if (!$detail || (int) $detail['user_id'] !== (int) $user['id']) {
                throw new RuntimeException('Reservasi tidak ditemukan.');
            }
            $proofPath = self::handlePaymentProofUpload('proof_file', true);
            Database::pdo()->prepare(
                "UPDATE payments SET method = 'Transfer Bank', proof_file = ?, status = 'Menunggu Verifikasi', rejection_reason = '', updated_at = datetime('now', 'localtime') WHERE reservation_id = ?"
            )->execute([$proofPath, $id]);

            Response::flash('success', 'Bukti transfer berhasil diunggah ulang dan sedang menunggu verifikasi Admin.');
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/riwayat');
    }

    public static function submitCancellation(int $id): void
    {
        $user = Auth::requireRole('customer');
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/riwayat');
        }

        try {
            $reason = (string) ($_POST['reason'] ?? '');
            CafeRepository::requestCancellation($id, (int) $user['id'], $reason);
            Response::flash('success', 'Permohonan pembatalan reservasi berhasil dikirim dan diteruskan ke Admin Café.');
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }
        Response::redirect('/riwayat');
    }

    private static function handlePaymentProofUpload(string $fieldName, bool $required): string
    {
        if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new RuntimeException('Silakan pilih file bukti transfer (JPG, PNG, WEBP, atau PDF maks. 3 MB).');
            }
            return '';
        }

        $file = $_FILES[$fieldName];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Gagal mengunggah bukti pembayaran.');
        }
        if ($file['size'] > 3 * 1024 * 1024) {
            throw new RuntimeException('Ukuran file bukti transfer maksimal 3 MB.');
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        if (!in_array($ext, $allowed, true)) {
            throw new RuntimeException('Format file tidak didukung. Gunakan JPG, PNG, WEBP, atau PDF.');
        }

        $targetDir = dirname(__DIR__, 2) . '/public/uploads/payments';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $safeName = 'proof_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $targetDir . '/' . $safeName;
        if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
            throw new RuntimeException('Gagal menyimpan file bukti pembayaran.');
        }

        return '/uploads/payments/' . $safeName;
    }
}

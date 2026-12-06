<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\CafeRepository;
use Throwable;

final class ApiController
{
    public static function rooms(): void
    {
        Response::json([
            'ok' => true,
            'data' => CafeRepository::getRooms(true),
        ]);
    }

    public static function tables(): void
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $time = $_GET['time'] ?? '13:00';
        $roomId = isset($_GET['room_id']) ? (int) $_GET['room_id'] : null;

        Response::json([
            'ok' => true,
            'date' => $date,
            'time' => $time,
            'data' => CafeRepository::getTablesWithAvailability($date, $time, $roomId),
        ]);
    }

    public static function menus(): void
    {
        $category = $_GET['category'] ?? null;
        $search = $_GET['q'] ?? null;

        Response::json([
            'ok' => true,
            'data' => CafeRepository::getMenus(true, $category, $search),
        ]);
    }

    public static function listReservations(): void
    {
        $user = Auth::user();
        if (!$user) {
            Response::json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $filters = [];
        if ($user['role'] === 'customer') {
            $filters['user_id'] = (int) $user['id'];
        }
        if (!empty($_GET['status'])) {
            $filters['status'] = $_GET['status'];
        }

        Response::json([
            'ok' => true,
            'data' => CafeRepository::getReservationsList($filters),
        ]);
    }

    public static function createReservation(): void
    {
        $user = Auth::user();
        if (!$user) {
            Response::json(['ok' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        }
        if ($user['role'] !== 'customer') {
            Response::json(['ok' => false, 'message' => 'Hanya akun pelanggan yang dapat membuat reservasi.'], 403);
        }

        $body = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = $_POST;
        }

        try {
            $result = CafeRepository::createReservation([
                'user_id' => (int) $user['id'],
                'table_id' => (int) ($body['table_id'] ?? 0),
                'visit_date' => (string) ($body['visit_date'] ?? ''),
                'visit_time' => (string) ($body['visit_time'] ?? ''),
                'guest_count' => (int) ($body['guest_count'] ?? 2),
                'notes' => (string) ($body['notes'] ?? ''),
                'payment_method' => (string) ($body['payment_method'] ?? 'Cash On Site'),
                'proof_file' => (string) ($body['proof_file'] ?? ''),
                'items' => is_array($body['items'] ?? null) ? $body['items'] : [],
            ]);
            Response::json(['ok' => true, 'data' => $result], 201);
        } catch (Throwable $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public static function requestCancellation(): void
    {
        $user = Auth::user();
        if (!$user) {
            Response::json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        try {
            CafeRepository::requestCancellation(
                (int) ($body['reservation_id'] ?? 0),
                (int) $user['id'],
                (string) ($body['reason'] ?? '')
            );
            Response::json(['ok' => true, 'message' => 'Permohonan pembatalan berhasil dikirim ke Admin.']);
        } catch (Throwable $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public static function updateReservationStatus(int $id): void
    {
        $user = Auth::user();
        if (!$user || $user['role'] !== 'admin') {
            Response::json(['ok' => false, 'message' => 'Forbidden: Admin only'], 403);
        }
        $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        try {
            CafeRepository::updateReservationStatus($id, (string) ($body['status'] ?? ''), $user);
            Response::json(['ok' => true, 'message' => 'Status reservasi diperbarui.']);
        } catch (Throwable $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public static function verifyPayment(int $reservationId): void
    {
        $user = Auth::user();
        if (!$user || $user['role'] !== 'admin') {
            Response::json(['ok' => false, 'message' => 'Forbidden: Admin only'], 403);
        }
        $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        try {
            CafeRepository::verifyOrRecordPayment(
                $reservationId,
                (string) ($body['decision'] ?? ''),
                $user,
                (string) ($body['reason'] ?? '')
            );
            Response::json(['ok' => true, 'message' => 'Status pembayaran diperbarui.']);
        } catch (Throwable $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public static function processCancellation(int $id): void
    {
        $user = Auth::user();
        if (!$user || $user['role'] !== 'admin') {
            Response::json(['ok' => false, 'message' => 'Forbidden: Admin only'], 403);
        }
        $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        try {
            CafeRepository::processCancellation(
                $id,
                (string) ($body['decision'] ?? ''),
                $user,
                (string) ($body['admin_note'] ?? '')
            );
            Response::json(['ok' => true, 'message' => 'Permohonan pembatalan diproses.']);
        } catch (Throwable $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}

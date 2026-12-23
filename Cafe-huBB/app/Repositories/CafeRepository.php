<?php

namespace App\Repositories;

use App\Models\AuditLog;
use App\Models\CafeTable;
use App\Models\Cancellation;
use App\Models\Menu;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Seluruh aturan bisnis CAFÉ HUB dikumpulkan di sini
 * (sesuai nama method pada pseudo code laporan).
 */
class CafeRepository
{
    /** Slot jam kunjungan. */
    public const TIME_SLOTS = ['09:00', '11:00', '13:00', '15:00', '17:00', '19:00', '21:00'];

    /** Durasi satu reservasi (menit). */
    public const DURATION_MINUTES = 120;

    public const ROOM_PREFIX = ['Indoor' => 'IN-', 'Outdoor' => 'OUT-', 'Private Room' => 'PRV-'];

    /* ------------------------------------------------------------------ */
    /*  Ruangan & meja                                                     */
    /* ------------------------------------------------------------------ */

    public function suggestNextTableCode(int $roomId): string
    {
        $room = Room::find($roomId);
        $prefix = self::ROOM_PREFIX[$room->category ?? 'Indoor'] ?? 'TB-';

        $max = 0;
        foreach (CafeTable::where('table_code', 'like', $prefix . '%')->pluck('table_code') as $code) {
            $num = (int) substr($code, strlen($prefix));
            $max = max($max, $num);
        }

        return $prefix . str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Daftar meja beserta status ketersediaan pada tanggal & jam tertentu.
     */
    public function getTablesWithAvailability(string $date, string $time, ?int $roomId = null, ?int $guests = null): Collection
    {
        $tables = CafeTable::with('room')
            ->whereHas('room', fn ($q) => $q->where('is_active', true))
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->orderBy('room_id')->orderBy('table_code')
            ->get();

        $booked = Reservation::whereDate('visit_date', $date)
            ->whereIn('status', Reservation::ACTIVE_STATUSES)
            ->whereIn('table_id', $tables->pluck('id'))
            ->get(['table_id', 'visit_time', 'status'])
            ->groupBy('table_id');

        $start = $this->toMinutes($time);
        $isToday = $date === now()->toDateString();
        $nowMinutes = $this->toMinutes(now()->format('H:i'));

        return $tables->map(function (CafeTable $t) use ($booked, $start, $isToday, $nowMinutes, $guests) {
            $status = 'Tersedia';

            if ($t->status === 'Nonaktif') {
                $status = 'Nonaktif';
            } else {
                $overlap = ($booked[$t->id] ?? collect())
                    ->filter(fn ($r) => abs($this->toMinutes($r->visit_time) - $start) < self::DURATION_MINUTES);

                if ($overlap->isNotEmpty()) {
                    $status = $overlap->contains('status', 'Terisi') ? 'Terisi' : 'Tereservasi';
                } elseif ($isToday && in_array($t->status, ['Terisi', 'Tereservasi'], true)
                    && abs($nowMinutes - $start) < self::DURATION_MINUTES) {
                    // meja ditandai manual oleh admin (misal tamu walk-in)
                    $status = $t->status;
                }
            }

            $tooSmall = $guests !== null && $guests > $t->capacity;

            return [
                'id' => $t->id,
                'room_id' => $t->room_id,
                'room_name' => $t->room->name,
                'room_category' => $t->room->category,
                'code' => $t->table_code,
                'capacity' => $t->capacity,
                'pos_x' => $t->pos_x,
                'pos_y' => $t->pos_y,
                'shape' => $t->shape,
                'fee' => $t->reservation_fee,
                'status' => $status,
                'too_small' => $tooSmall,
                'available' => $status === 'Tersedia' && ! $tooSmall,
            ];
        })->values();
    }

    /** Apakah meja bebas pada slot tersebut (tanpa bentrok 120 menit)? */
    public function isTableFree(int $tableId, string $date, string $time, ?int $ignoreReservationId = null): bool
    {
        $start = $this->toMinutes($time);

        return ! Reservation::where('table_id', $tableId)
            ->whereDate('visit_date', $date)
            ->whereIn('status', Reservation::ACTIVE_STATUSES)
            ->when($ignoreReservationId, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->get(['visit_time'])
            ->contains(fn ($r) => abs($this->toMinutes($r->visit_time) - $start) < self::DURATION_MINUTES);
    }

    public function activeReservationCountForTable(int $tableId): int
    {
        return Reservation::where('table_id', $tableId)
            ->whereIn('status', Reservation::ACTIVE_STATUSES)
            ->count();
    }

    public function restoreTableIfNoActiveToday(int $tableId): void
    {
        $table = CafeTable::find($tableId);
        if (! $table || $table->status === 'Nonaktif') {
            return;
        }

        $active = Reservation::where('table_id', $tableId)
            ->whereDate('visit_date', now()->toDateString())
            ->whereIn('status', Reservation::ACTIVE_STATUSES)
            ->exists();

        $table->update(['status' => $active ? 'Tereservasi' : 'Tersedia']);
    }

    /* ------------------------------------------------------------------ */
    /*  Menu                                                               */
    /* ------------------------------------------------------------------ */

    public function getMenus(): Collection
    {
        return Menu::where('is_active', true)->orderBy('category')->orderBy('name')->get();
    }

    public function saveMenuImage(UploadedFile $file): string
    {
        return $file->store('menus', 'public');
    }

    public function saveRoomImage(UploadedFile $file): string
    {
        return $file->store('rooms', 'public');
    }

    public function deleteStoredFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public function restoreMenuStock(Reservation $reservation): void
    {
        foreach ($reservation->items()->get() as $item) {
            $menu = Menu::lockForUpdate()->find($item->menu_id);
            if ($menu) {
                $menu->stock += $item->quantity;
                $menu->status = $menu->stock > 0 ? 'Tersedia' : 'Habis';
                $menu->save();
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Reservasi & pembayaran                                             */
    /* ------------------------------------------------------------------ */

    public function handlePaymentProofUpload(UploadedFile $file): string
    {
        return $file->store('payment-proofs', 'public');
    }

    /**
     * Hitung ringkasan pesanan (Booking Summary) dari keranjang [menu_id => qty].
     *
     * @return array{items: array, subtotal: int}
     */
    public function buildCartSummary(array $cart): array
    {
        $items = [];
        $subtotal = 0;

        foreach ($cart as $menuId => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) {
                continue;
            }

            $menu = Menu::where('id', $menuId)->where('is_active', true)->first();
            if (! $menu || $menu->status !== 'Tersedia' || $menu->stock < $qty) {
                throw ValidationException::withMessages([
                    'cart' => 'Stok menu tidak mencukupi atau menu habis: ' . ($menu->name ?? "ID {$menuId}") . '.',
                ]);
            }

            $line = $menu->price * $qty;
            $subtotal += $line;
            $items[] = ['menu' => $menu, 'qty' => $qty, 'subtotal' => $line];
        }

        return ['items' => $items, 'subtotal' => $subtotal];
    }

    /**
     * Simpan reservasi + item menu + pembayaran secara atomik.
     */
    public function createReservation(User $user, array $draft, array $cart, string $method, ?UploadedFile $proof): Reservation
    {
        $proofPath = null;
        if ($method === 'Transfer Bank') {
            if (! $proof) {
                throw ValidationException::withMessages(['proof_file' => 'Unggah bukti transfer terlebih dahulu.']);
            }
            $proofPath = $this->handlePaymentProofUpload($proof);
        }

        try {
            return DB::transaction(function () use ($user, $draft, $cart, $method, $proofPath) {
                // kunci baris meja agar dua pelanggan tidak mendapat slot yang sama
                $table = CafeTable::lockForUpdate()->findOrFail($draft['table_id']);

                if ($table->status === 'Nonaktif') {
                    throw ValidationException::withMessages(['table' => 'Meja sedang tidak aktif.']);
                }
                if ($draft['guests'] > $table->capacity) {
                    throw ValidationException::withMessages(['table' => 'Jumlah tamu melebihi kapasitas meja.']);
                }
                if (! $this->isTableFree($table->id, $draft['date'], $draft['time'])) {
                    throw ValidationException::withMessages([
                        'table' => 'Meja tidak tersedia atau bentrok pada slot waktu tersebut. Pilih meja lain.',
                    ]);
                }

                // stok menu: kunci, periksa, kurangi
                $subtotal = 0;
                $lines = [];
                foreach ($cart as $menuId => $qty) {
                    $qty = (int) $qty;
                    if ($qty <= 0) {
                        continue;
                    }
                    $menu = Menu::lockForUpdate()->find($menuId);
                    if (! $menu || ! $menu->is_active || $menu->status !== 'Tersedia' || $menu->stock < $qty) {
                        throw ValidationException::withMessages([
                            'cart' => 'Stok menu tidak mencukupi atau menu habis: ' . ($menu->name ?? "ID {$menuId}") . '.',
                        ]);
                    }
                    $menu->stock -= $qty;
                    $menu->status = $menu->stock > 0 ? 'Tersedia' : 'Habis';
                    $menu->save();

                    $line = $menu->price * $qty;
                    $subtotal += $line;
                    $lines[] = [$menu, $qty, $line];
                }

                $total = $table->reservation_fee + $subtotal;

                $reservation = Reservation::create([
                    'booking_code' => $this->newBookingCode(),
                    'user_id' => $user->id,
                    'table_id' => $table->id,
                    'visit_date' => $draft['date'],
                    'visit_time' => $draft['time'] . ':00',
                    'guests' => $draft['guests'],
                    'reservation_fee' => $table->reservation_fee,
                    'menu_subtotal' => $subtotal,
                    'total_amount' => $total,
                    'status' => 'Menunggu Konfirmasi',
                ]);

                foreach ($lines as [$menu, $qty, $line]) {
                    ReservationItem::create([
                        'reservation_id' => $reservation->id,
                        'menu_id' => $menu->id,
                        'quantity' => $qty,
                        'unit_price' => $menu->price,
                        'subtotal' => $line,
                    ]);
                }

                Payment::create([
                    'reservation_id' => $reservation->id,
                    'method' => $method,
                    'amount' => $total,
                    'proof_file' => $proofPath,
                    'status' => $method === 'Transfer Bank' ? 'Menunggu Verifikasi' : 'Belum Dibayar',
                ]);

                $this->audit($user, 'reservation', $reservation->id, 'create', 'Menunggu Konfirmasi');

                return $reservation;
            });
        } catch (\Throwable $e) {
            $this->deleteStoredFile($proofPath);
            throw $e;
        }
    }

    private function newBookingCode(): string
    {
        do {
            $code = 'CH-' . now()->format('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        } while (Reservation::where('booking_code', $code)->exists());

        return $code;
    }

    /** Pelanggan mengunggah ulang bukti transfer yang ditolak. */
    public function reuploadProof(Reservation $reservation, UploadedFile $file): void
    {
        $payment = $reservation->payment;
        if (! $payment || $payment->method !== 'Transfer Bank' || $payment->status !== 'Ditolak') {
            throw ValidationException::withMessages(['proof_file' => 'Bukti pembayaran tidak dapat diunggah ulang.']);
        }

        $old = $payment->proof_file;
        $payment->update([
            'proof_file' => $this->handlePaymentProofUpload($file),
            'status' => 'Menunggu Verifikasi',
            'rejection_reason' => null,
        ]);
        $this->deleteStoredFile($old);
        $this->audit($reservation->user, 'payment', $reservation->id, 'reupload_proof', 'Menunggu Verifikasi');
    }

    /**
     * Admin mengonfirmasi / menolak / memproses status reservasi.
     */
    public function updateReservationStatus(Reservation $reservation, User $admin, string $decision): void
    {
        if (! in_array($decision, ['Dikonfirmasi', 'Tereservasi', 'Ditolak', 'Terisi', 'Selesai'], true)) {
            throw ValidationException::withMessages(['status' => 'Keputusan tidak valid.']);
        }
        if (in_array($reservation->status, ['Selesai', 'Dibatalkan', 'Ditolak'], true)) {
            throw ValidationException::withMessages(['status' => 'Reservasi ini sudah final dan tidak dapat diubah.']);
        }

        DB::transaction(function () use ($reservation, $admin, $decision) {
            $reservation->update(['status' => $decision, 'processed_by' => $admin->id]);
            $isToday = $reservation->visit_date->isToday();

            if (in_array($decision, ['Dikonfirmasi', 'Tereservasi'], true)) {
                if ($isToday) {
                    CafeTable::where('id', $reservation->table_id)->where('status', '!=', 'Nonaktif')
                        ->update(['status' => 'Tereservasi']);
                }
            } elseif ($decision === 'Terisi') {
                CafeTable::where('id', $reservation->table_id)->where('status', '!=', 'Nonaktif')
                    ->update(['status' => 'Terisi']);
            } else { // Ditolak / Selesai
                if ($decision === 'Ditolak') {
                    $this->restoreMenuStock($reservation);
                }
                $this->restoreTableIfNoActiveToday($reservation->table_id);
            }

            $this->audit($admin, 'reservation', $reservation->id, 'update_status', $decision);
        });
    }

    /**
     * Admin memverifikasi bukti transfer atau mencatat pembayaran di café.
     */
    public function verifyOrRecordPayment(Reservation $reservation, User $admin, string $decision, ?string $reason = null): void
    {
        $payment = $reservation->payment;
        if (! $payment) {
            throw ValidationException::withMessages(['payment' => 'Data pembayaran tidak ditemukan.']);
        }
        if (! in_array($decision, ['Terkonfirmasi', 'Ditolak'], true)) {
            throw ValidationException::withMessages(['payment' => 'Keputusan pembayaran tidak valid.']);
        }
        if (in_array($reservation->status, ['Dibatalkan', 'Ditolak'], true)) {
            throw ValidationException::withMessages(['payment' => 'Reservasi sudah dibatalkan/ditolak.']);
        }
        if ($decision === 'Ditolak' && ($payment->method !== 'Transfer Bank' || blank($reason))) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Penolakan hanya untuk transfer bank dan wajib disertai alasan.',
            ]);
        }

        DB::transaction(function () use ($reservation, $payment, $admin, $decision, $reason) {
            if ($decision === 'Terkonfirmasi') {
                $payment->update([
                    'status' => 'Terkonfirmasi',
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                    'rejection_reason' => null,
                ]);
                if ($reservation->status === 'Menunggu Konfirmasi') {
                    $reservation->update(['status' => 'Tereservasi', 'processed_by' => $admin->id]);
                    if ($reservation->visit_date->isToday()) {
                        CafeTable::where('id', $reservation->table_id)->where('status', '!=', 'Nonaktif')
                            ->update(['status' => 'Tereservasi']);
                    }
                }
            } else {
                $payment->update([
                    'status' => 'Ditolak',
                    'rejection_reason' => $reason,
                    'verified_by' => $admin->id,
                ]);
            }

            $this->audit($admin, 'payment', $reservation->id, 'verify_payment', $decision);
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Pembatalan                                                         */
    /* ------------------------------------------------------------------ */

    public function requestCancellation(Reservation $reservation, User $user, string $reason): Cancellation
    {
        if (in_array($reservation->status, ['Selesai', 'Dibatalkan', 'Ditolak', 'Terisi'], true)
            || $reservation->visitAt()->isPast()) {
            throw ValidationException::withMessages([
                'reason' => 'Reservasi ini tidak memenuhi syarat pembatalan.',
            ]);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }
        if (Cancellation::where('reservation_id', $reservation->id)->where('status', 'Menunggu')->exists()) {
            throw ValidationException::withMessages(['reason' => 'Permohonan pembatalan sudah diajukan.']);
        }

        return DB::transaction(function () use ($reservation, $user, $reason) {
            $cancel = Cancellation::create([
                'reservation_id' => $reservation->id,
                'user_id' => $user->id,
                'reason' => $reason,
                'status' => 'Menunggu',
            ]);
            $this->audit($user, 'cancellation', $cancel->id, 'request_cancel', 'Menunggu');

            return $cancel;
        });
    }

    public function processCancellation(Cancellation $cancel, User $admin, string $decision, ?string $note = null): void
    {
        if (! in_array($decision, ['Disetujui', 'Ditolak'], true)) {
            throw ValidationException::withMessages(['decision' => 'Pilihan keputusan tidak valid.']);
        }
        if ($cancel->status !== 'Menunggu') {
            throw ValidationException::withMessages(['decision' => 'Permohonan ini sudah diproses.']);
        }

        DB::transaction(function () use ($cancel, $admin, $decision, $note) {
            $cancel->update([
                'status' => $decision,
                'admin_note' => $note,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            $reservation = $cancel->reservation;

            if ($decision === 'Disetujui') {
                $reservation->update(['status' => 'Dibatalkan']);
                $this->restoreMenuStock($reservation);
                $this->restoreTableIfNoActiveToday($reservation->table_id);
                $this->audit($admin, 'reservation', $reservation->id, 'cancel_approved', 'Dibatalkan');
            } else {
                $this->audit($admin, 'cancellation', $cancel->id, 'cancel_rejected', 'Ditolak');
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Laporan pemilik                                                    */
    /* ------------------------------------------------------------------ */

    /** @return array{0: Carbon, 1: Carbon} */
    public function resolvePeriod(string $period, ?string $from, ?string $to): array
    {
        $today = now();

        return match ($period) {
            'weekly' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
            'monthly' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'custom' => [
                Carbon::parse($from ?: $today->toDateString())->startOfDay(),
                Carbon::parse($to ?: $today->toDateString())->endOfDay(),
            ],
            default => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
        };
    }

    public function getOwnerReport(string $period, ?string $from, ?string $to, ?string $status = null, ?int $roomId = null): array
    {
        [$start, $end] = $this->resolvePeriod($period, $from, $to);
        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }
        $s = $start->toDateString();
        $e = $end->toDateString();

        $base = Reservation::query()->whereBetween('visit_date', [$s, $e]);

        $revenue = (int) Payment::whereHas('reservation', function ($q) use ($s, $e) {
            $q->whereBetween('visit_date', [$s, $e])->whereNotIn('status', ['Dibatalkan', 'Ditolak']);
        })->where('status', 'Terkonfirmasi')->sum('amount');

        $pending = (int) Payment::whereHas('reservation', function ($q) use ($s, $e) {
            $q->whereBetween('visit_date', [$s, $e])->whereNotIn('status', ['Dibatalkan', 'Ditolak']);
        })->whereIn('status', ['Menunggu Verifikasi', 'Belum Dibayar'])->sum('amount');

        $count = (clone $base)->count();

        // tren pendapatan harian
        $byDay = Payment::query()
            ->join('reservations', 'reservations.id', '=', 'payments.reservation_id')
            ->whereBetween('reservations.visit_date', [$s, $e])
            ->whereNotIn('reservations.status', ['Dibatalkan', 'Ditolak'])
            ->where('payments.status', 'Terkonfirmasi')
            ->selectRaw('reservations.visit_date as d, SUM(payments.amount) as total')
            ->groupBy('reservations.visit_date')
            ->pluck('total', 'd');

        $trend = [];
        for ($d = $start->copy()->startOfDay(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            $trend[] = ['date' => $key, 'total' => (int) ($byDay[$key] ?? 0)];
            if (count($trend) >= 62) { // batasi agar grafik tetap terbaca
                break;
            }
        }

        // histori (dengan filter status & ruangan)
        $history = Reservation::with(['user', 'table.room', 'payment'])
            ->whereBetween('visit_date', [$s, $e])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($roomId, fn ($q) => $q->whereHas('table', fn ($t) => $t->where('room_id', $roomId)))
            ->orderByDesc('visit_date')->orderByDesc('visit_time')
            ->get();

        // okupansi per ruangan
        $days = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
        $slots = count(self::TIME_SLOTS);
        $occupancy = [];
        foreach (Room::with('tables')->get() as $room) {
            if ($roomId && $room->id !== $roomId) {
                continue;
            }
            $capacitySlots = $room->tables->count() * $days * $slots;
            $booked = Reservation::whereBetween('visit_date', [$s, $e])
                ->whereNotIn('status', ['Dibatalkan', 'Ditolak'])
                ->whereHas('table', fn ($t) => $t->where('room_id', $room->id))
                ->count();
            $occupancy[] = [
                'room' => $room->name,
                'category' => $room->category,
                'tables' => $room->tables->count(),
                'booked' => $booked,
                'percent' => $capacitySlots > 0 ? min(100, round($booked / $capacitySlots * 100, 1)) : 0,
            ];
        }

        return [
            'start' => $start,
            'end' => $end,
            'total_revenue' => $revenue,
            'pending_amount' => $pending,
            'reservation_count' => $count,
            'trend' => $trend,
            'history' => $history,
            'occupancy' => $occupancy,
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Util                                                               */
    /* ------------------------------------------------------------------ */

    public function audit(?User $actor, string $entityType, int $entityId, string $action, ?string $newStatus = null): void
    {
        AuditLog::create([
            'actor_id' => $actor?->id,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'new_status' => $newStatus,
        ]);
    }

    private function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $h * 60 + $m;
    }
}

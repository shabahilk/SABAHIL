<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CafeTable;
use App\Models\Cancellation;
use App\Models\Menu;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Repositories\CafeRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sisi Admin/Kasir: ruangan & meja, menu, reservasi, pembayaran, pembatalan.
 */
class AdminController extends Controller
{
    public function __construct(private CafeRepository $repo)
    {
    }

    /* ------------------------------------------------------------------ */
    /*  Dasbor                                                             */
    /* ------------------------------------------------------------------ */

    public function dashboard()
    {
        $today = now()->toDateString();

        return view('admin.dashboard', [
            'stats' => [
                'today' => Reservation::whereDate('visit_date', $today)->whereNotIn('status', ['Dibatalkan', 'Ditolak'])->count(),
                'waiting' => Reservation::where('status', 'Menunggu Konfirmasi')->count(),
                'pay_pending' => Payment::where('status', 'Menunggu Verifikasi')->count(),
                'cancel_pending' => Cancellation::where('status', 'Menunggu')->count(),
                'revenue_today' => (int) Payment::where('status', 'Terkonfirmasi')
                    ->whereHas('reservation', fn ($q) => $q->whereDate('visit_date', $today)->whereNotIn('status', ['Dibatalkan', 'Ditolak']))
                    ->sum('amount'),
                'tables_free' => CafeTable::where('status', 'Tersedia')->count(),
                'menus_low' => Menu::where('is_active', true)->where('stock', '<=', 5)->count(),
            ],
            'todayList' => Reservation::with(['user', 'table.room', 'payment'])
                ->whereDate('visit_date', $today)
                ->orderBy('visit_time')->get(),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  S2-1: ruangan & meja                                               */
    /* ------------------------------------------------------------------ */

    public function spaces(Request $request)
    {
        $rooms = Room::with(['tables' => fn ($q) => $q->orderBy('table_code')])->orderBy('id')->get();

        return view('admin.spaces', [
            'rooms' => $rooms,
            'activeRoomId' => (int) $request->query('room', $rooms->first()->id ?? 0),
            'suggest' => $rooms->mapWithKeys(fn ($r) => [$r->id => $this->repo->suggestNextTableCode($r->id)]),
            'categories' => Room::CATEGORIES,
            'shapes' => CafeTable::SHAPES,
            'statuses' => CafeTable::STATUSES,
        ]);
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(Room::CATEGORIES)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'name.required' => 'Nama ruangan dan kategori wajib valid!',
            'category.in' => 'Nama ruangan dan kategori wajib valid!',
            'photo.image' => 'Format foto tidak didukung (gunakan JPG/PNG/WEBP).',
            'photo.mimes' => 'Format foto tidak didukung (gunakan JPG/PNG/WEBP).',
        ]);

        $room = Room::create([
            'name' => $data['name'],
            'category' => $data['category'],
            'image_url' => $request->hasFile('photo') ? $this->repo->saveRoomImage($request->file('photo')) : null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.spaces', ['room' => $room->id])
            ->with('success', 'Data ruangan berhasil ditambahkan.');
    }

    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(Room::CATEGORIES)],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'photo.image' => 'Format foto tidak didukung (gunakan JPG/PNG/WEBP).',
            'photo.mimes' => 'Format foto tidak didukung (gunakan JPG/PNG/WEBP).',
        ]);

        $update = [
            'name' => $data['name'],
            'category' => $data['category'],
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('photo')) {
            $this->repo->deleteStoredFile($room->image_url);
            $update['image_url'] = $this->repo->saveRoomImage($request->file('photo'));
        } elseif ($request->boolean('remove_photo')) {
            $this->repo->deleteStoredFile($room->image_url);
            $update['image_url'] = null;
        }

        $room->update($update);

        return redirect()->route('admin.spaces', ['room' => $room->id])
            ->with('success', 'Data ruangan berhasil diperbarui.');
    }

    public function storeTable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'table_code' => ['required', 'string', 'max:20', 'unique:cafe_tables,table_code'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'pos_x' => ['required', 'integer', 'between:8,92'],
            'pos_y' => ['required', 'integer', 'between:12,88'],
            'shape' => ['required', Rule::in(CafeTable::SHAPES)],
            'reservation_fee' => ['required', 'integer', 'min:0'],
        ], [
            'pos_x.between' => 'Koordinat X harus antara 8 dan 92.',
            'pos_y.between' => 'Koordinat Y harus antara 12 dan 88.',
            'table_code.unique' => 'Kode meja sudah dipakai.',
        ]);

        CafeTable::create($data + ['status' => 'Tersedia']);

        return redirect()->route('admin.spaces', ['room' => $data['room_id']])
            ->with('success', 'Data meja baru berhasil disimpan ke denah.');
    }

    public function updateTable(Request $request, CafeTable $table): RedirectResponse
    {
        $data = $request->validate([
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'status' => ['required', Rule::in(CafeTable::STATUSES)],
            'reservation_fee' => ['required', 'integer', 'min:0'],
            'pos_x' => ['required', 'integer', 'between:8,92'],
            'pos_y' => ['required', 'integer', 'between:12,88'],
        ], [
            'status.in' => 'Status meja tidak valid!',
        ]);

        if ($data['status'] === 'Nonaktif' && $this->repo->activeReservationCountForTable($table->id) > 0) {
            throw ValidationException::withMessages([
                'status' => 'Meja sedang terikat reservasi aktif, perubahan dibatasi.',
            ]);
        }

        $table->update($data);

        return redirect()->route('admin.spaces', ['room' => $table->room_id])
            ->with('success', 'Status dan data meja berhasil diperbarui.');
    }

    public function deleteRoom(Room $room): RedirectResponse
    {
        if ($room->tables()->exists()) {
            return back()->withErrors(['room' => 'Ruangan tidak dapat dihapus karena masih memiliki meja.']);
        }

        $this->repo->deleteStoredFile($room->image_url);
        $room->delete();

        return redirect()->route('admin.spaces')->with('success', 'Data ruangan berhasil dihapus.');
    }

    public function deleteTable(CafeTable $table): RedirectResponse
    {
        if ($this->repo->activeReservationCountForTable($table->id) > 0) {
            return back()->withErrors(['table' => 'Meja masih terkait reservasi aktif, nonaktifkan meja terlebih dahulu.']);
        }
        if ($table->reservations()->exists()) {
            return back()->withErrors(['table' => 'Meja memiliki riwayat reservasi, sebaiknya dinonaktifkan (bukan dihapus).']);
        }

        $roomId = $table->room_id;
        $table->delete();

        return redirect()->route('admin.spaces', ['room' => $roomId])
            ->with('success', 'Data meja berhasil dihapus.');
    }

    /* ------------------------------------------------------------------ */
    /*  S2-2: menu                                                         */
    /* ------------------------------------------------------------------ */

    public function menus()
    {
        return view('admin.menus', [
            'menus' => Menu::orderBy('category')->orderBy('name')->get(),
            'categories' => Menu::CATEGORIES,
        ]);
    }

    private function menuRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Menu::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    private function menuMessages(): array
    {
        return [
            'name.required' => 'Atribut wajib kosong atau harga/stok tidak valid!',
            'price.min' => 'Harga harus lebih dari 0 dan stok tidak boleh negatif!',
            'stock.min' => 'Harga harus lebih dari 0 dan stok tidak boleh negatif!',
            'photo.image' => 'Format foto tidak didukung (gunakan JPG/PNG/WEBP).',
            'photo.mimes' => 'Format foto tidak didukung (gunakan JPG/PNG/WEBP).',
        ];
    }

    public function storeMenu(Request $request): RedirectResponse
    {
        $data = $request->validate($this->menuRules(), $this->menuMessages());

        $imageUrl = $request->hasFile('photo') ? $this->repo->saveMenuImage($request->file('photo')) : null;

        Menu::create([
            'name' => $data['name'],
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock' => $data['stock'],
            'status' => $data['stock'] > 0 ? 'Tersedia' : 'Habis',
            'image_url' => $imageUrl,
            'is_active' => true,
        ]);

        return redirect()->route('admin.menus')->with('success', 'Menu baru berhasil disimpan ke katalog.');
    }

    public function updateMenu(Request $request, Menu $menu): RedirectResponse
    {
        $rules = $this->menuRules() + [
            'status' => ['required', Rule::in(['Tersedia', 'Habis'])],
        ];
        $data = $request->validate($rules, $this->menuMessages());

        $status = $data['stock'] == 0 ? 'Habis' : $data['status'];

        $update = [
            'name' => $data['name'],
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock' => $data['stock'],
            'status' => $status,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('photo')) {
            $this->repo->deleteStoredFile($menu->image_url);
            $update['image_url'] = $this->repo->saveMenuImage($request->file('photo'));
        }

        $menu->update($update);

        return redirect()->route('admin.menus')->with('success', 'Menu berhasil diperbarui.');
    }

    /** Hapus menu; bila sudah pernah dipesan, cukup dinonaktifkan agar riwayat transaksi aman. */
    public function deleteMenu(Menu $menu): RedirectResponse
    {
        if ($menu->items()->exists()) {
            $menu->update(['is_active' => false]);

            return redirect()->route('admin.menus')
                ->with('success', 'Menu sudah terkait riwayat transaksi, jadi dinonaktifkan (riwayat tetap terjaga).');
        }

        $this->repo->deleteStoredFile($menu->image_url);
        $menu->delete();

        return redirect()->route('admin.menus')->with('success', 'Menu berhasil dihapus.');
    }

    /* ------------------------------------------------------------------ */
    /*  S2-3 / S2-5 / S3-5: reservasi, pembayaran, pembatalan              */
    /* ------------------------------------------------------------------ */

    public function reservations(Request $request)
    {
        $reservations = Reservation::with(['user', 'table.room', 'payment', 'pendingCancellation'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('visit_date', $request->date))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('booking_code', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reservations', [
            'reservations' => $reservations,
            'statuses' => Reservation::STATUSES,
            'pendingCancellations' => Cancellation::with(['reservation.table', 'user'])
                ->where('status', 'Menunggu')->latest()->get(),
        ]);
    }

    public function reservationShow(Reservation $reservation)
    {
        return view('admin.reservation_show', [
            'reservation' => $reservation->load(['user', 'table.room', 'items.menu', 'payment.verifier', 'cancellations.processor', 'processor']),
        ]);
    }

    public function updateReservationStatus(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['Dikonfirmasi', 'Tereservasi', 'Ditolak', 'Terisi', 'Selesai'])],
        ]);

        $this->repo->updateReservationStatus($reservation, $request->user(), $data['status']);

        return back()->with('success', $data['status'] === 'Ditolak'
            ? 'Reservasi ditolak dan stok menu dikembalikan.'
            : 'Status reservasi berhasil diperbarui menjadi ' . $data['status'] . '.');
    }

    public function verifyPayment(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['Terkonfirmasi', 'Ditolak'])],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->repo->verifyOrRecordPayment($reservation, $request->user(), $data['decision'], $data['rejection_reason'] ?? null);

        return back()->with('success', $data['decision'] === 'Terkonfirmasi'
            ? 'Pembayaran berhasil diverifikasi/dicatat.'
            : 'Bukti pembayaran ditolak, pelanggan diminta mengunggah ulang.');
    }

    public function processCancellation(Request $request, Cancellation $cancellation): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['Disetujui', 'Ditolak'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], ['decision.in' => 'Pilihan keputusan tidak valid.']);

        $this->repo->processCancellation($cancellation, $request->user(), $data['decision'], $data['admin_note'] ?? null);

        return back()->with('success', 'Keputusan pembatalan berhasil disimpan.');
    }

    public function auditLogs()
    {
        return view('admin.audit', [
            'logs' => AuditLog::with('actor')->latest('id')->paginate(25),
        ]);
    }
}

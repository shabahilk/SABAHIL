<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Repositories\CafeRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sisi Pelanggan: jadwal -> denah -> menu -> pembayaran -> riwayat/pembatalan.
 */
class ReservationController extends Controller
{
    public function __construct(private CafeRepository $repo)
    {
    }

    /** Draft reservasi tersimpan di session sampai pelanggan menekan "Kirim". */
    private function draft(): ?array
    {
        $d = session('booking');

        return is_array($d) && isset($d['date'], $d['time'], $d['guests']) ? $d : null;
    }

    private function ownReservation(Reservation $reservation): Reservation
    {
        abort_unless($reservation->user_id === auth()->id(), 404);

        return $reservation;
    }

    /* ---- S3-2-a: pilih tanggal & jam ---- */

    public function create()
    {
        return view('reservation.schedule', [
            'slots' => CafeRepository::TIME_SLOTS,
            'draft' => $this->draft(),
        ]);
    }

    public function schedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . now()->addDays(60)->toDateString()],
            'time' => ['required', Rule::in(CafeRepository::TIME_SLOTS)],
            'guests' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'date.after_or_equal' => 'Tanggal kunjungan tidak boleh sebelum hari ini.',
            'date.before_or_equal' => 'Reservasi maksimal 60 hari ke depan.',
            'time.in' => 'Pilih jam kunjungan dari slot yang tersedia.',
        ]);

        if (Carbon::parse($data['date'] . ' ' . $data['time'])->lt(now()->subMinutes(15))) {
            throw ValidationException::withMessages([
                'time' => 'Tanggal/jam kunjungan tidak valid atau sudah melewati jam layanan!',
            ]);
        }

        session(['booking' => $data]); // pilihan meja sebelumnya direset
        session()->forget('cart');

        return redirect()->route('reservation.denah');
    }

    /* ---- S3-2-b: denah interaktif ---- */

    public function denah()
    {
        $draft = $this->draft();
        if (! $draft) {
            return redirect()->route('reservation.create');
        }

        return view('reservation.denah', [
            'draft' => $draft,
            'rooms' => Room::where('is_active', true)->orderBy('id')->get(),
            'tables' => $this->repo->getTablesWithAvailability($draft['date'], $draft['time'], null, (int) $draft['guests']),
        ]);
    }

    public function selectTable(Request $request): RedirectResponse
    {
        $draft = $this->draft();
        if (! $draft) {
            return redirect()->route('reservation.create');
        }

        $request->validate(['table_id' => ['required', 'integer', 'exists:cafe_tables,id']]);

        $table = $this->repo
            ->getTablesWithAvailability($draft['date'], $draft['time'], null, (int) $draft['guests'])
            ->firstWhere('id', (int) $request->table_id);

        if (! $table || ! $table['available']) {
            throw ValidationException::withMessages([
                'table_id' => $table && $table['too_small']
                    ? 'Kapasitas meja kurang untuk jumlah tamu Anda. Pilih meja lain.'
                    : 'Meja tidak tersedia atau bentrok pada slot waktu tersebut. Pilih meja lain.',
            ]);
        }

        session(['booking' => array_merge($draft, ['table_id' => $table['id']])]);

        return redirect()->route('reservation.menu');
    }

    /* ---- S3-3-a: pilih menu ---- */

    private function needsTable(): ?array
    {
        $draft = $this->draft();

        return ($draft && isset($draft['table_id'])) ? $draft : null;
    }

    public function menu()
    {
        if (! $this->needsTable()) {
            return redirect()->route('reservation.denah');
        }

        return view('reservation.menu', [
            'menus' => $this->repo->getMenus()->groupBy('category'),
            'cart' => session('cart', []),
        ]);
    }

    public function saveCart(Request $request): RedirectResponse
    {
        if (! $this->needsTable()) {
            return redirect()->route('reservation.denah');
        }

        $request->validate([
            'qty' => ['nullable', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $cart = collect($request->input('qty', []))
            ->map(fn ($q) => (int) $q)
            ->filter(fn ($q) => $q > 0)
            ->all();

        $this->repo->buildCartSummary($cart); // validasi stok (melempar ValidationException bila gagal)
        session(['cart' => $cart]);

        return redirect()->route('reservation.payment');
    }

    /* ---- S3-3-a (ringkasan) & S3-4-a (pembayaran) ---- */

    public function payment()
    {
        $draft = $this->needsTable();
        if (! $draft) {
            return redirect()->route('reservation.denah');
        }

        $table = $this->repo
            ->getTablesWithAvailability($draft['date'], $draft['time'], null, (int) $draft['guests'])
            ->firstWhere('id', (int) $draft['table_id']);

        if (! $table || ! $table['available']) {
            return redirect()->route('reservation.denah')
                ->withErrors(['table_id' => 'Meja yang Anda pilih sudah tidak tersedia. Pilih meja lain.']);
        }

        $summary = $this->repo->buildCartSummary(session('cart', []));

        return view('reservation.payment', [
            'draft' => $draft,
            'table' => $table,
            'summary' => $summary,
            'fee' => (int) $table['fee'],
            'total' => (int) $table['fee'] + $summary['subtotal'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $draft = $this->needsTable();
        if (! $draft) {
            return redirect()->route('reservation.denah');
        }

        $data = $request->validate([
            'method' => ['required', Rule::in(Payment::METHODS)],
            'proof_file' => ['nullable', 'required_if:method,Transfer Bank', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
        ], [
            'proof_file.required_if' => 'Unggah bukti transfer untuk metode Transfer Bank.',
            'proof_file.mimes' => 'Format atau ukuran file bukti transfer tidak sesuai!',
            'proof_file.max' => 'Format atau ukuran file bukti transfer tidak sesuai! (maks. 3 MB)',
        ]);

        $reservation = $this->repo->createReservation(
            $request->user(),
            $draft,
            session('cart', []),
            $data['method'],
            $request->file('proof_file'),
        );

        session()->forget(['booking', 'cart']);

        return redirect()->route('reservation.success', $reservation);
    }

    public function success(Reservation $reservation)
    {
        $this->ownReservation($reservation);

        return view('reservation.success', [
            'reservation' => $reservation->load(['table.room', 'items.menu', 'payment']),
        ]);
    }

    /* ---- S3-5-a: riwayat & pembatalan ---- */

    public function history()
    {
        return view('reservation.history', [
            'reservations' => Reservation::with(['table.room', 'payment', 'pendingCancellation'])
                ->where('user_id', auth()->id())
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function show(Reservation $reservation)
    {
        $this->ownReservation($reservation);

        $reservation->load(['table.room', 'items.menu', 'payment', 'cancellations']);

        return view('reservation.show', [
            'reservation' => $reservation,
            'canCancel' => ! in_array($reservation->status, ['Selesai', 'Dibatalkan', 'Ditolak', 'Terisi'], true)
                && $reservation->visitAt()->isFuture()
                && ! $reservation->cancellations->contains('status', 'Menunggu'),
        ]);
    }

    public function submitCancellation(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->ownReservation($reservation);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], ['reason.required' => 'Alasan pembatalan wajib diisi.']);

        $this->repo->requestCancellation($reservation, $request->user(), $data['reason']);

        return redirect()->route('reservation.show', $reservation)
            ->with('success', 'Permohonan pembatalan berhasil dikirim dan menunggu pemeriksaan Admin.');
    }

    public function reuploadProof(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->ownReservation($reservation);

        $request->validate([
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
        ], ['proof_file.mimes' => 'Format atau ukuran file bukti transfer tidak sesuai!']);

        $this->repo->reuploadProof($reservation, $request->file('proof_file'));

        return redirect()->route('reservation.show', $reservation)
            ->with('success', 'Bukti pembayaran berhasil diunggah ulang dan menunggu verifikasi.');
    }
}

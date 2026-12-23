<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Repositories\CafeRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Sisi Pemilik/Manajemen: laporan baca-saja.
 */
class OwnerController extends Controller
{
    public function __construct(private CafeRepository $repo)
    {
    }

    private function filters(Request $request): array
    {
        $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly,custom'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'max:30'],
            'room_id' => ['nullable', 'integer'],
        ]);

        return [
            'period' => $request->input('period', 'daily'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'status' => $request->input('status') ?: null,
            'room_id' => $request->filled('room_id') ? (int) $request->input('room_id') : null,
        ];
    }

    private function report(array $f): array
    {
        return $this->repo->getOwnerReport($f['period'], $f['from'], $f['to'], $f['status'], $f['room_id']);
    }

    public function dashboard(Request $request)
    {
        $f = $this->filters($request);

        return view('owner.dashboard', [
            'f' => $f,
            'report' => $this->report($f),
            'rooms' => Room::orderBy('id')->get(),
            'statuses' => \App\Models\Reservation::STATUSES,
        ]);
    }

    /** "PDF": halaman siap cetak; gunakan Cetak -> Simpan sebagai PDF di browser. */
    public function exportPdf(Request $request)
    {
        $f = $this->filters($request);
        $report = $this->report($f);

        if ($report['history']->isEmpty()) {
            return back()->with('error', 'Data laporan kosong, silakan pilih periode lain.');
        }

        return view('owner.print', ['f' => $f, 'report' => $report]);
    }

    /** Excel: tabel HTML yang dikenali Excel (.xls). */
    public function exportExcel(Request $request)
    {
        $f = $this->filters($request);
        $report = $this->report($f);

        if ($report['history']->isEmpty()) {
            return back()->with('error', 'Data laporan kosong, silakan pilih periode lain.');
        }

        $html = view('owner.excel', ['report' => $report])->render();
        $name = 'laporan-cafehub-' . $report['start']->format('Ymd') . '-' . $report['end']->format('Ymd') . '.xls';

        return new Response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }
}

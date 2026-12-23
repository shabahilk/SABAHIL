<?php

namespace App\Http\Controllers;

use App\Models\Reservasi_meja;
use Illuminate\Http\Request;

class Reservasi_mejaController extends Controller
{
    public function index()
    {
        $reservasi = Reservasi_meja::all();

        return view('reservasi.index', compact('reservasi'));
    }

    public function tambah()
    {
        return view('reservasi.tambah');
    }

    public function simpan(Request $request)
    {
        Reservasi_meja::create([
            'user_id' => $request->user_id,
            'meja_id' => $request->meja_id,
            'tanggal_reservasi' => $request->tanggal_reservasi,
            'jam_reservasi' => $request->jam_reservasi,
            'okupasi' => $request->okupasi,
        ]);

        return redirect()->route('reservasi.index');
    }

    public function edit($id)
    {
        $reservasi = Reservasi_meja::find($id);

        return view('reservasi.edit', compact('reservasi'));
    }

    public function update(Request $request, $id)
    {
        $reservasi = Reservasi_meja::find($id);
        $reservasi->update([
            'user_id' => $request->user_id,
            'meja_id' => $request->meja_id,
            'tanggal_reservasi' => $request->tanggal_reservasi,
            'jam_reservasi' => $request->jam_reservasi,
            'okupasi' => $request->okupasi,
        ]);

        return redirect()->route('reservasi.index');
    }

    public function delete($id)
    {
        $reservasi = Reservasi_meja::find($id);
        $reservasi->delete();

        return redirect()->route('reservasi.index');
    }
}

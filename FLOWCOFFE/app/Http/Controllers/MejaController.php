<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use Illuminate\Http\Request;

class MejaController extends Controller
{
    public function index()
    {
        $meja = Meja::all();
        return view('meja.index', compact('meja'));
    }

    public function tambah()
    {
        return view('meja.tambah');
    }

    public function simpan(Request $request)
    {
        Meja::create([
            'nomor_meja' => $request->nomor_meja,
            'okupasi' => $request->okupasi,
            'tipe' => $request->tipe,
        ]);

        return redirect()->route('meja.index');
    }

    public function edit($id)
    {
        $meja = Meja::find($id);
        return view('meja.edit', compact('meja'));
    }

    public function update(Request $request, $id)
    {
        $meja = Meja::find($id);
        $meja->update([
            'nomor_meja' => $request->nomor_meja,
            'okupasi' => $request->okupasi,
            'tipe' => $request->tipe,
        ]);

        return redirect()->route('meja.index');
    }

    public function delete($id)
    {
        $meja = Meja::find($id);
        $meja->delete();
        return redirect()->route('meja.index');
    }
}

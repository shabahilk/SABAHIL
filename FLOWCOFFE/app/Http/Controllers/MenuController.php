<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $menu = Menu::all();
        return view('menu.index', compact('menu'));
    }

    public function tambah()
    {
        return view('menu.tambah');
    }

    public function simpan(Request $request)
    {
        Menu::create([
            'nama_menu' => $request->nama_menu,
            'harga' => $request->harga,
            'tipe' => $request->tipe,
        ]);

        return redirect()->route('menu.index');
    }  

    public function edit($id)
    {
        $menu = Menu::find($id);
        return view('menu.edit', compact('menu'));
    }

    public function update(Request $request, $id)
    {
        $menu = Menu::find($id);
        $menu->update([
            'nama_menu' => $request->nama_menu,
            'harga' => $request->harga,
            'tipe' => $request->tipe,
        ]);

        return redirect()->route('menu.index');
    }

    public function delete($id)
    {
        $menu = Menu::find($id);
        $menu->delete();
        return redirect()->route('menu.index');
    }
}

@extends('layouts.app')
@section('title', 'Kelola Menu')
@section('content')
<h1>Menu makanan &amp; minuman</h1>

<div class="card">
    <h3>Tambah menu baru</h3>
    <form method="POST" action="{{ route('admin.menus.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div style="flex:2"><label>Nama menu</label><input name="name" value="{{ old('name') }}" required></div>
            <div><label>Kategori</label><select name="category">@foreach($categories as $c)<option {{ old('category') === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach</select></div>
            <div><label>Harga (Rp)</label><input type="number" name="price" min="1" value="{{ old('price') }}" required></div>
            <div><label>Stok</label><input type="number" name="stock" min="0" value="{{ old('stock', 10) }}" required></div>
        </div>
        <div class="row">
            <div style="flex:2"><label>Deskripsi</label><input name="description" value="{{ old('description') }}"></div>
            <div><label>Foto (JPG/PNG/WEBP)</label><input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp"></div>
        </div>
        <p><button class="btn">Simpan menu baru</button></p>
    </form>
</div>

<div class="card">
    <h3>Katalog</h3>
    <div class="table-wrap">
    <table>
        <tr><th></th><th>Menu</th><th>Kategori</th><th class="right">Harga</th><th class="right">Stok</th><th>Status</th><th></th></tr>
        @forelse($menus as $m)
            <tr style="{{ $m->is_active ? '' : 'opacity:.55' }}">
                <td>@if($m->imageSrc())<img class="thumb" src="{{ $m->imageSrc() }}" alt="">@else<div class="thumb ph">🍽️</div>@endif</td>
                <td><b>{{ $m->name }}</b><br><span class="muted">{{ $m->description }}</span></td>
                <td>{{ $m->category }}</td>
                <td class="right">Rp {{ number_format($m->price, 0, ',', '.') }}</td>
                <td class="right">{{ $m->stock }}</td>
                <td>
                    <span class="badge {{ $m->status === 'Tersedia' ? 'ok' : 'bad' }}">{{ $m->status }}</span>
                    @unless($m->is_active)<br><span class="badge muted">Nonaktif</span>@endunless
                </td>
                <td style="min-width:140px">
                    <details>
                        <summary>Ubah / hapus</summary>
                        <form method="POST" action="{{ route('admin.menus.update', $m) }}" enctype="multipart/form-data">
                            @csrf @method('PUT')
                            <label>Nama</label><input name="name" value="{{ $m->name }}" required>
                            <label>Kategori</label><select name="category">@foreach($categories as $c)<option {{ $m->category === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach</select>
                            <label>Deskripsi</label><input name="description" value="{{ $m->description }}">
                            <div class="row">
                                <div><label>Harga</label><input type="number" name="price" min="1" value="{{ $m->price }}" required></div>
                                <div><label>Stok</label><input type="number" name="stock" min="0" value="{{ $m->stock }}" required></div>
                            </div>
                            <label>Status</label>
                            <select name="status"><option {{ $m->status === 'Tersedia' ? 'selected' : '' }}>Tersedia</option><option {{ $m->status === 'Habis' ? 'selected' : '' }}>Habis</option></select>
                            <label>Ganti foto</label><input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
                            <label class="check" style="margin-top:8px"><input type="checkbox" name="is_active" value="1" {{ $m->is_active ? 'checked' : '' }}> Tampilkan di katalog pelanggan</label>
                            <p><button class="btn sm">Simpan</button></p>
                        </form>
                        <form method="POST" action="{{ route('admin.menus.delete', $m) }}" onsubmit="return confirm('Hapus menu {{ $m->name }}? Jika sudah pernah dipesan, menu hanya dinonaktifkan.')">
                            @csrf @method('DELETE')
                            <button class="btn sm danger">Hapus</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="center muted">Belum ada menu.</td></tr>
        @endforelse
    </table>
    </div>
</div>
@endsection

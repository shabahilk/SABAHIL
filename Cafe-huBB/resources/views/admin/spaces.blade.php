@extends('layouts.app')
@section('title', 'Ruangan & Meja')
@section('content')
<h1>Ruangan &amp; Meja</h1>

<div class="tabs">
    @foreach($rooms as $room)
        <a href="{{ route('admin.spaces', ['room' => $room->id]) }}" class="{{ $room->id === $activeRoomId ? 'on' : '' }}">
            {{ $room->name }} <small>({{ $room->category }}{{ $room->is_active ? '' : ', nonaktif' }})</small>
        </a>
    @endforeach
</div>

@php($room = $rooms->firstWhere('id', $activeRoomId))

<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
    <div>
        @if($room)
        <div class="card">
            <h3>Denah: {{ $room->name }}</h3>
            <div class="floor" id="floor" title="Klik pada denah untuk mengisi koordinat meja baru">
                @foreach($room->tables as $t)
                    <div class="tbl {{ $t->shape }} s-{{ $t->status }}" style="left:{{ $t->pos_x }}%;top:{{ $t->pos_y }}%;cursor:default">
                        {{ $t->table_code }}<small>{{ $t->capacity }} kursi</small>
                    </div>
                @endforeach
            </div>
            <p class="muted" style="font-size:.8rem;margin-bottom:0">Tip: klik di denah untuk mengisi koordinat X/Y pada form "Tambah meja".</p>
        </div>

        <div class="card">
            <h3>Daftar meja</h3>
            <div class="table-wrap">
            <table>
                <tr><th>Kode</th><th>Kapasitas</th><th>Biaya</th><th>Status</th><th></th></tr>
                @forelse($room->tables as $t)
                    <tr>
                        <td><b>{{ $t->table_code }}</b> <span class="muted">({{ $t->shape }})</span></td>
                        <td>{{ $t->capacity }}</td>
                        <td>Rp {{ number_format($t->reservation_fee, 0, ',', '.') }}</td>
                        <td><span class="badge {{ ['Tersedia'=>'ok','Tereservasi'=>'warn','Terisi'=>'bad','Nonaktif'=>'muted'][$t->status] }}">{{ $t->status }}</span></td>
                        <td>
                            <details>
                                <summary>Ubah / hapus</summary>
                                <form method="POST" action="{{ route('admin.tables.update', $t) }}">
                                    @csrf @method('PUT')
                                    <div class="row">
                                        <div><label>Kapasitas</label><input type="number" name="capacity" min="1" value="{{ $t->capacity }}" required></div>
                                        <div><label>Status</label>
                                            <select name="status">@foreach($statuses as $s)<option {{ $t->status === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach</select></div>
                                        <div><label>Biaya (Rp)</label><input type="number" name="reservation_fee" min="0" value="{{ $t->reservation_fee }}" required></div>
                                        <div><label>X (8–92)</label><input type="number" name="pos_x" min="8" max="92" value="{{ $t->pos_x }}" required></div>
                                        <div><label>Y (12–88)</label><input type="number" name="pos_y" min="12" max="88" value="{{ $t->pos_y }}" required></div>
                                    </div>
                                    <p><button class="btn sm">Simpan</button></p>
                                </form>
                                <form method="POST" action="{{ route('admin.tables.delete', $t) }}" onsubmit="return confirm('Yakin menghapus meja {{ $t->table_code }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn sm danger">Hapus meja</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="center muted">Belum ada meja di ruangan ini.</td></tr>
                @endforelse
            </table>
            </div>
        </div>
        @else
            <div class="card muted">Belum ada ruangan. Tambahkan ruangan pertama di samping.</div>
        @endif
    </div>

    <div>
        @if($room)
        <div class="card">
            <h3>Tambah meja</h3>
            <form method="POST" action="{{ route('admin.tables.store') }}">
                @csrf
                <input type="hidden" name="room_id" value="{{ $room->id }}">
                <label>Kode meja</label>
                <input name="table_code" value="{{ old('table_code', $suggest[$room->id]) }}" required>
                <div class="row">
                    <div><label>Kapasitas</label><input type="number" name="capacity" min="1" value="{{ old('capacity', 4) }}" required></div>
                    <div><label>Bentuk</label><select name="shape">@foreach($shapes as $s)<option {{ old('shape') === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach</select></div>
                </div>
                <div class="row">
                    <div><label>X (8–92)</label><input type="number" id="posx" name="pos_x" min="8" max="92" value="{{ old('pos_x', 50) }}" required></div>
                    <div><label>Y (12–88)</label><input type="number" id="posy" name="pos_y" min="12" max="88" value="{{ old('pos_y', 50) }}" required></div>
                </div>
                <label>Biaya reservasi (Rp)</label>
                <input type="number" name="reservation_fee" min="0" value="{{ old('reservation_fee', 0) }}" required>
                <p><button class="btn">Simpan meja</button></p>
            </form>
        </div>

        <div class="card">
            <h3>Ubah ruangan</h3>
            <form method="POST" action="{{ route('admin.rooms.update', $room) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <label>Nama</label><input name="name" value="{{ $room->name }}" required>
                <label>Kategori</label>
                <select name="category">@foreach($categories as $c)<option {{ $room->category === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach</select>
                @if($room->imageSrc())
                    <img src="{{ $room->imageSrc() }}" alt="" style="width:100%;max-height:140px;object-fit:cover;border-radius:10px;margin-top:10px">
                    <label class="check"><input type="checkbox" name="remove_photo" value="1"> Hapus foto</label>
                @endif
                <label>{{ $room->imageSrc() ? 'Ganti foto' : 'Foto ruangan' }} (JPG/PNG/WEBP)</label>
                <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
                <label class="check" style="margin-top:10px"><input type="checkbox" name="is_active" value="1" {{ $room->is_active ? 'checked' : '' }}> Ruangan aktif</label>
                <p><button class="btn sm">Simpan</button></p>
            </form>
            <form method="POST" action="{{ route('admin.rooms.delete', $room) }}" onsubmit="return confirm('Yakin menghapus ruangan ini?')">
                @csrf @method('DELETE')
                <button class="btn sm danger">Hapus ruangan</button>
            </form>
        </div>
        @endif

        <div class="card">
            <h3>Tambah ruangan</h3>
            <form method="POST" action="{{ route('admin.rooms.store') }}" enctype="multipart/form-data">
                @csrf
                <label>Nama ruangan</label><input name="name" required>
                <label>Kategori</label>
                <select name="category">@foreach($categories as $c)<option>{{ $c }}</option>@endforeach</select>
                <label>Foto ruangan (opsional)</label>
                <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
                <p><button class="btn">Simpan ruangan</button></p>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const f = document.getElementById('floor'), x = document.getElementById('posx'), y = document.getElementById('posy');
    if (!f || !x) return;
    f.addEventListener('click', e => {
        const r = f.getBoundingClientRect();
        const px = Math.round((e.clientX - r.left) / r.width * 100), py = Math.round((e.clientY - r.top) / r.height * 100);
        x.value = Math.min(92, Math.max(8, px)); y.value = Math.min(88, Math.max(12, py));
    });
})();
</script>
@endpush

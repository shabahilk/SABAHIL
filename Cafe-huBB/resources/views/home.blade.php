@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<div class="hero">
    <h1>Pesan meja favoritmu, pilih menunya, selesai.</h1>
    <p>Lihat denah, pilih meja yang tersedia secara real-time, lalu pesan makanan &amp; minuman dalam satu alur.</p>

    <div class="card" style="max-width:760px;margin:0">
        @auth
            <h3>Cek ketersediaan meja</h3>
            <form method="POST" action="{{ route('reservation.schedule') }}">
                @csrf
                <div class="row">
                    <div><label>Tanggal kunjungan</label>
                        <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required></div>
                    <div><label>Jumlah tamu</label>
                        <input type="number" name="guests" min="1" max="20" value="{{ old('guests', 2) }}" required></div>
                </div>
                <label>Jam kunjungan</label>
                <div class="slots">
                    @foreach($slots as $i => $s)
                        <label><input type="radio" name="time" value="{{ $s }}" {{ old('time', $slots[0]) === $s ? 'checked' : '' }}><span>{{ $s }}</span></label>
                    @endforeach
                </div>
                <p style="margin-bottom:0"><button class="btn alt">Lanjutkan ke denah meja →</button></p>
            </form>
        @else
            <h3>Mulai reservasi</h3>
            <p class="muted">Masuk atau daftar akun pelanggan untuk memesan meja.</p>
            <a class="btn" href="{{ route('login') }}">Masuk</a>
            <a class="btn ghost" href="{{ route('register') }}">Daftar</a>
        @endauth
    </div>
</div>

<div class="grid g3">
    @foreach($rooms as $room)
        <div class="card">
            @if($room->imageSrc())
                <img src="{{ $room->imageSrc() }}" alt="{{ $room->name }}" style="width:100%;height:150px;object-fit:cover;border-radius:10px;margin-bottom:10px">
            @endif
            <span class="badge info">{{ $room->category }}</span>
            <h3>{{ $room->name }}</h3>
            <p class="muted" style="margin:0">{{ $room->tables_count }} meja</p>
        </div>
    @endforeach
</div>

@if($menus->isNotEmpty())
<div class="card">
    <h2>Menu pilihan</h2>
    <div class="grid g2">
        @foreach($menus as $m)
            <div class="menu-card">
                @if($m->imageSrc())<img src="{{ $m->imageSrc() }}" alt="{{ $m->name }}">@else<div class="thumb ph">🍽️</div>@endif
                <div>
                    <b>{{ $m->name }}</b> <span class="badge muted">{{ $m->category }}</span><br>
                    <span class="muted" style="font-size:.85rem">{{ $m->description }}</span><br>
                    <b>Rp {{ number_format($m->price, 0, ',', '.') }}</b>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif
@endsection

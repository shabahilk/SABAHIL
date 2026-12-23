@extends('layouts.app')
@section('title', 'Reservasi - Jadwal')
@section('content')
<h1>Reservasi meja</h1>
<p class="muted">Langkah 1 dari 4 · Pilih tanggal, jam, dan jumlah tamu.</p>

<div class="card" style="max-width:640px">
    <form method="POST" action="{{ route('reservation.schedule') }}">
        @csrf
        <div class="row">
            <div><label>Tanggal kunjungan</label>
                <input type="date" name="date" value="{{ old('date', $draft['date'] ?? now()->toDateString()) }}" min="{{ now()->toDateString() }}" required></div>
            <div><label>Jumlah tamu</label>
                <input type="number" name="guests" min="1" max="20" value="{{ old('guests', $draft['guests'] ?? 2) }}" required></div>
        </div>
        <label>Jam kunjungan</label>
        <div class="slots">
            @foreach($slots as $s)
                <label><input type="radio" name="time" value="{{ $s }}" {{ old('time', $draft['time'] ?? $slots[0]) === $s ? 'checked' : '' }}><span>{{ $s }}</span></label>
            @endforeach
        </div>
        <p class="muted" style="font-size:.85rem">Setiap reservasi berlaku 2 jam sejak jam kunjungan.</p>
        <button class="btn alt">Lanjutkan ke denah meja →</button>
    </form>
</div>
@endsection

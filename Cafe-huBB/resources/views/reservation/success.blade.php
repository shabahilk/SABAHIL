@extends('layouts.app')
@section('title', 'Reservasi terkirim')
@section('content')
<div class="card" style="max-width:680px;margin:0 auto">
    <div class="center">
        <div style="font-size:2.6rem">✅</div>
        <h1 style="margin:0">Reservasi terkirim</h1>
        <p class="muted">Kode booking Anda</p>
        <p style="font-size:1.8rem;font-weight:800;letter-spacing:2px;margin:0;color:var(--brown-d)">{{ $reservation->booking_code }}</p>
    </div>
    <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
    <p>
        <b>{{ $reservation->visit_date->translatedFormat('l, d F Y') }}</b> · {{ $reservation->timeLabel() }}<br>
        Meja <b>{{ $reservation->table->table_code }}</b> ({{ $reservation->table->room->name }}) · {{ $reservation->guests }} tamu
    </p>
    <p>Status reservasi: <span class="badge {{ $reservation->badgeClass() }}">{{ $reservation->status }}</span><br>
       Pembayaran ({{ $reservation->payment->method }}): <span class="badge {{ $reservation->payment->badgeClass() }}">{{ $reservation->payment->status }}</span><br>
       Total tagihan: <b>Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}</b></p>
    <p class="muted">Admin akan memeriksa pesanan Anda. Pantau statusnya di halaman Riwayat.</p>
    <a class="btn" href="{{ route('reservation.show', $reservation) }}">Lihat detail</a>
    <a class="btn ghost" href="{{ route('reservation.history') }}">Riwayat reservasi</a>
</div>
@endsection

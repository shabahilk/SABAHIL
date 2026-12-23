@extends('layouts.app')
@section('title', 'Dasbor Admin')
@section('content')
<h1>Dasbor Admin/Kasir</h1>
<div class="grid g4" style="margin-bottom:18px">
    <div class="stat"><b>{{ $stats['today'] }}</b><small>Reservasi hari ini</small></div>
    <div class="stat"><b>{{ $stats['waiting'] }}</b><small>Menunggu konfirmasi</small></div>
    <div class="stat"><b>{{ $stats['pay_pending'] }}</b><small>Bukti bayar perlu diverifikasi</small></div>
    <div class="stat"><b>{{ $stats['cancel_pending'] }}</b><small>Permohonan pembatalan</small></div>
    <div class="stat"><b>Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}</b><small>Pendapatan terkonfirmasi hari ini</small></div>
    <div class="stat"><b>{{ $stats['tables_free'] }}</b><small>Meja berstatus Tersedia</small></div>
    <div class="stat"><b>{{ $stats['menus_low'] }}</b><small>Menu stok ≤ 5</small></div>
    <div class="stat"><a class="btn sm" href="{{ route('admin.reservations', ['status' => 'Menunggu Konfirmasi']) }}">Proses antrean →</a></div>
</div>

<div class="card">
    <h2>Jadwal hari ini</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Jam</th><th>Kode</th><th>Pelanggan</th><th>Meja</th><th>Status</th><th>Pembayaran</th><th></th></tr>
        @forelse($todayList as $r)
            <tr>
                <td>{{ $r->timeLabel() }}</td>
                <td>{{ $r->booking_code }}</td>
                <td>{{ $r->user->name }}</td>
                <td>{{ $r->table->table_code }} <span class="muted">({{ $r->table->room->name }})</span></td>
                <td><span class="badge {{ $r->badgeClass() }}">{{ $r->status }}</span></td>
                <td>@if($r->payment)<span class="badge {{ $r->payment->badgeClass() }}">{{ $r->payment->status }}</span>@endif</td>
                <td><a class="btn sm ghost" href="{{ route('admin.reservations.show', $r) }}">Proses</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="center muted">Tidak ada reservasi hari ini.</td></tr>
        @endforelse
    </table>
    </div>
</div>
@endsection

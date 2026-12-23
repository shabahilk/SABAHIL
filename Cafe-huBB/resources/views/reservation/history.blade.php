@extends('layouts.app')
@section('title', 'Riwayat Reservasi')
@section('content')
<h1>Riwayat reservasi</h1>
<div class="card">
    <div class="table-wrap">
    <table>
        <tr><th>Kode</th><th>Jadwal</th><th>Meja</th><th class="right">Total</th><th>Status</th><th>Pembayaran</th><th></th></tr>
        @forelse($reservations as $r)
            <tr>
                <td><b>{{ $r->booking_code }}</b></td>
                <td>{{ $r->visit_date->format('d M Y') }}<br><span class="muted">{{ $r->timeLabel() }}</span></td>
                <td>{{ $r->table->table_code }}<br><span class="muted">{{ $r->table->room->name }}</span></td>
                <td class="right">Rp {{ number_format($r->total_amount, 0, ',', '.') }}</td>
                <td><span class="badge {{ $r->badgeClass() }}">{{ $r->status }}</span>
                    @if($r->pendingCancellation)<br><span class="badge warn">Pembatalan diproses</span>@endif</td>
                <td>@if($r->payment)<span class="badge {{ $r->payment->badgeClass() }}">{{ $r->payment->status }}</span>@endif</td>
                <td><a class="btn sm ghost" href="{{ route('reservation.show', $r) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="center muted">Belum ada reservasi. <a href="{{ route('reservation.create') }}">Buat reservasi pertama</a></td></tr>
        @endforelse
    </table>
    </div>
    <div style="margin-top:12px">{{ $reservations->links('partials.pagination') }}</div>
</div>
@endsection

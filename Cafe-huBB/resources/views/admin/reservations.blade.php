@extends('layouts.app')
@section('title', 'Reservasi')
@section('content')
<h1>Reservasi masuk</h1>

@if($pendingCancellations->isNotEmpty())
<div class="card" style="border-color:#f1c27d">
    <h3>Permohonan pembatalan menunggu ({{ $pendingCancellations->count() }})</h3>
    @foreach($pendingCancellations as $c)
        <form method="POST" action="{{ route('admin.cancellations.process', $c) }}" style="padding:10px 0;border-bottom:1px solid var(--line)">
            @csrf
            <b>{{ $c->reservation->booking_code }}</b> · {{ $c->user->name }} · meja {{ $c->reservation->table->table_code }}
            · {{ $c->reservation->visit_date->format('d M Y') }} {{ $c->reservation->timeLabel() }}<br>
            <span class="muted">Alasan: {{ $c->reason }}</span>
            <div class="row" style="margin-top:6px">
                <div style="flex:3"><input name="admin_note" placeholder="Catatan admin (opsional)"></div>
                <div style="flex:none"><button name="decision" value="Disetujui" class="btn sm ok">Setujui</button>
                    <button name="decision" value="Ditolak" class="btn sm danger">Tolak</button></div>
            </div>
        </form>
    @endforeach
</div>
@endif

<div class="card">
    <form method="GET" class="row">
        <div><label>Cari kode / nama</label><input name="q" value="{{ request('q') }}"></div>
        <div><label>Status</label>
            <select name="status"><option value="">Semua</option>@foreach($statuses as $s)<option {{ request('status') === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach</select></div>
        <div><label>Tanggal kunjungan</label><input type="date" name="date" value="{{ request('date') }}"></div>
        <div style="flex:none"><button class="btn">Filter</button> <a class="btn ghost" href="{{ route('admin.reservations') }}">Reset</a></div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
    <table>
        <tr><th>Kode</th><th>Pelanggan</th><th>Jadwal</th><th>Meja</th><th class="right">Total</th><th>Status</th><th>Pembayaran</th><th></th></tr>
        @forelse($reservations as $r)
            <tr>
                <td><b>{{ $r->booking_code }}</b></td>
                <td>{{ $r->user->name }}</td>
                <td>{{ $r->visit_date->format('d M Y') }} · {{ $r->timeLabel() }}</td>
                <td>{{ $r->table->table_code }}</td>
                <td class="right">Rp {{ number_format($r->total_amount, 0, ',', '.') }}</td>
                <td><span class="badge {{ $r->badgeClass() }}">{{ $r->status }}</span>@if($r->pendingCancellation) <span class="badge warn">Batal?</span>@endif</td>
                <td>@if($r->payment)<span class="badge {{ $r->payment->badgeClass() }}">{{ $r->payment->status }}</span>@endif</td>
                <td><a class="btn sm" href="{{ route('admin.reservations.show', $r) }}">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="center muted">Tidak ada data.</td></tr>
        @endforelse
    </table>
    </div>
    <div style="margin-top:12px">{{ $reservations->links('partials.pagination') }}</div>
</div>
@endsection

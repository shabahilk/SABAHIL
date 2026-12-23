@extends('layouts.app')
@section('title', 'Laporan Pemilik')
@section('content')
@php($q = array_filter($f, fn ($v) => $v !== null && $v !== ''))
<h1>Laporan operasional</h1>
<p class="muted">Periode: <b>{{ $report['start']->translatedFormat('d M Y') }}</b> – <b>{{ $report['end']->translatedFormat('d M Y') }}</b> · tampilan baca-saja</p>

<div class="card no-print">
    <form method="GET" class="row">
        <div><label>Periode</label>
            <select name="period">
                @foreach(['daily' => 'Harian (hari ini)', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'custom' => 'Kustom'] as $k => $v)
                    <option value="{{ $k }}" {{ $f['period'] === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select></div>
        <div><label>Dari (kustom)</label><input type="date" name="from" value="{{ $f['from'] }}"></div>
        <div><label>Sampai (kustom)</label><input type="date" name="to" value="{{ $f['to'] }}"></div>
        <div><label>Status reservasi</label>
            <select name="status"><option value="">Semua</option>@foreach($statuses as $s)<option {{ $f['status'] === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach</select></div>
        <div><label>Ruangan</label>
            <select name="room_id"><option value="">Semua</option>@foreach($rooms as $r)<option value="{{ $r->id }}" {{ $f['room_id'] === $r->id ? 'selected' : '' }}>{{ $r->name }}</option>@endforeach</select></div>
        <div style="flex:none"><button class="btn">Terapkan</button></div>
    </form>
    <p style="margin:12px 0 0">
        <a class="btn sm alt" href="{{ route('owner.export.pdf', $q) }}" target="_blank">Cetak / PDF</a>
        <a class="btn sm ghost" href="{{ route('owner.export.excel', $q) }}">Unduh Excel</a>
    </p>
</div>

<div class="grid g3" style="margin-bottom:18px">
    <div class="stat"><b>Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</b><small>Total pendapatan (terkonfirmasi)</small></div>
    <div class="stat"><b>Rp {{ number_format($report['pending_amount'], 0, ',', '.') }}</b><small>Tagihan pending</small></div>
    <div class="stat"><b>{{ $report['reservation_count'] }}</b><small>Jumlah reservasi</small></div>
</div>

@if($report['reservation_count'] === 0)
    <div class="card muted">Belum terdapat data transaksi untuk periode yang dipilih.</div>
@else
<div class="grid g2" style="align-items:start">
    <div class="card">
        <h3>Tren pendapatan harian</h3>
        @php($max = max(1, collect($report['trend'])->max('total')))
        <div class="trend">
            @foreach($report['trend'] as $t)
                <div style="height:{{ max(3, $t['total'] / $max * 100) }}%" title="{{ $t['date'] }}: Rp {{ number_format($t['total'], 0, ',', '.') }}"></div>
            @endforeach
        </div>
        <p class="muted" style="font-size:.8rem;margin:0">Arahkan kursor ke batang untuk melihat nominal per hari.</p>
    </div>
    <div class="card">
        <h3>Tingkat okupansi ruangan</h3>
        @foreach($report['occupancy'] as $o)
            <p style="margin:.4em 0 .15em"><b>{{ $o['room'] }}</b> <span class="muted">({{ $o['category'] }} · {{ $o['tables'] }} meja)</span>
                <span style="float:right"><b>{{ $o['percent'] }}%</b> · {{ $o['booked'] }} booking</span></p>
            <div class="bar"><i style="width:{{ $o['percent'] }}%"></i></div>
        @endforeach
        <p class="muted" style="font-size:.8rem;margin-bottom:0">Okupansi = reservasi aktif ÷ (jumlah meja × hari × {{ count(\App\Repositories\CafeRepository::TIME_SLOTS) }} slot/hari).</p>
    </div>
</div>

<div class="card">
    <h3>Histori reservasi, pesanan &amp; pembayaran</h3>
    <div class="table-wrap">
    <table>
        <tr><th>Kode</th><th>Pelanggan</th><th>Jadwal</th><th>Ruangan / Meja</th><th class="right">Total</th><th>Status</th><th>Metode</th><th>Pembayaran</th></tr>
        @foreach($report['history'] as $r)
            <tr>
                <td>{{ $r->booking_code }}</td>
                <td>{{ $r->user->name }}</td>
                <td>{{ $r->visit_date->format('d M Y') }} {{ $r->timeLabel() }}</td>
                <td>{{ $r->table->room->name }} / {{ $r->table->table_code }}</td>
                <td class="right">Rp {{ number_format($r->total_amount, 0, ',', '.') }}</td>
                <td><span class="badge {{ $r->badgeClass() }}">{{ $r->status }}</span></td>
                <td>{{ $r->payment->method ?? '-' }}</td>
                <td>@if($r->payment)<span class="badge {{ $r->payment->badgeClass() }}">{{ $r->payment->status }}</span>@endif</td>
            </tr>
        @endforeach
    </table>
    </div>
</div>
@endif
@endsection

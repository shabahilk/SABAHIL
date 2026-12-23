<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan CAFÉ HUB</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>body{background:#fff;padding:24px} .card{box-shadow:none}</style>
</head>
<body onload="window.print()">
    <h1>Laporan Operasional CAFÉ HUB</h1>
    <p>Periode {{ $report['start']->translatedFormat('d M Y') }} – {{ $report['end']->translatedFormat('d M Y') }} · dicetak {{ now()->translatedFormat('d M Y H:i') }}</p>

    <table style="margin-bottom:18px">
        <tr><th>Total pendapatan (terkonfirmasi)</th><td>Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</td></tr>
        <tr><th>Tagihan pending</th><td>Rp {{ number_format($report['pending_amount'], 0, ',', '.') }}</td></tr>
        <tr><th>Jumlah reservasi</th><td>{{ $report['reservation_count'] }}</td></tr>
    </table>

    <h3>Okupansi ruangan</h3>
    <table style="margin-bottom:18px">
        <tr><th>Ruangan</th><th>Kategori</th><th>Jumlah meja</th><th>Booking aktif</th><th>Okupansi</th></tr>
        @foreach($report['occupancy'] as $o)
            <tr><td>{{ $o['room'] }}</td><td>{{ $o['category'] }}</td><td>{{ $o['tables'] }}</td><td>{{ $o['booked'] }}</td><td>{{ $o['percent'] }}%</td></tr>
        @endforeach
    </table>

    <h3>Histori reservasi</h3>
    <table>
        <tr><th>Kode</th><th>Pelanggan</th><th>Jadwal</th><th>Meja</th><th>Total</th><th>Status</th><th>Metode</th><th>Pembayaran</th></tr>
        @foreach($report['history'] as $r)
            <tr>
                <td>{{ $r->booking_code }}</td><td>{{ $r->user->name }}</td>
                <td>{{ $r->visit_date->format('d/m/Y') }} {{ $r->timeLabel() }}</td>
                <td>{{ $r->table->room->name }} / {{ $r->table->table_code }}</td>
                <td>Rp {{ number_format($r->total_amount, 0, ',', '.') }}</td>
                <td>{{ $r->status }}</td><td>{{ $r->payment->method ?? '-' }}</td><td>{{ $r->payment->status ?? '-' }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>

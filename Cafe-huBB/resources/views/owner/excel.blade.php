<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head><meta charset="UTF-8"></head>
<body>
<table border="1">
    <tr><td colspan="8"><b>Laporan Operasional CAFÉ HUB</b></td></tr>
    <tr><td colspan="8">Periode {{ $report['start']->format('d/m/Y') }} - {{ $report['end']->format('d/m/Y') }}</td></tr>
    <tr><td colspan="3">Total pendapatan (terkonfirmasi)</td><td colspan="5">{{ $report['total_revenue'] }}</td></tr>
    <tr><td colspan="3">Tagihan pending</td><td colspan="5">{{ $report['pending_amount'] }}</td></tr>
    <tr><td colspan="3">Jumlah reservasi</td><td colspan="5">{{ $report['reservation_count'] }}</td></tr>
    <tr><td colspan="8"></td></tr>
    <tr><td colspan="8"><b>Okupansi ruangan</b></td></tr>
    <tr><th>Ruangan</th><th>Kategori</th><th>Jumlah meja</th><th>Booking aktif</th><th>Okupansi (%)</th><th colspan="3"></th></tr>
    @foreach($report['occupancy'] as $o)
        <tr><td>{{ $o['room'] }}</td><td>{{ $o['category'] }}</td><td>{{ $o['tables'] }}</td><td>{{ $o['booked'] }}</td><td>{{ $o['percent'] }}</td><td colspan="3"></td></tr>
    @endforeach
    <tr><td colspan="8"></td></tr>
    <tr><td colspan="8"><b>Histori reservasi</b></td></tr>
    <tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Jam</th><th>Ruangan/Meja</th><th>Total (Rp)</th><th>Status</th><th>Pembayaran</th></tr>
    @foreach($report['history'] as $r)
        <tr>
            <td>{{ $r->booking_code }}</td><td>{{ $r->user->name }}</td>
            <td>{{ $r->visit_date->format('d/m/Y') }}</td><td>{{ $r->timeLabel() }}</td>
            <td>{{ $r->table->room->name }} / {{ $r->table->table_code }}</td>
            <td>{{ $r->total_amount }}</td><td>{{ $r->status }}</td>
            <td>{{ ($r->payment->method ?? '-') . ' - ' . ($r->payment->status ?? '-') }}</td>
        </tr>
    @endforeach
</table>
</body>
</html>

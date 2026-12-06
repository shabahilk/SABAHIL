<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\PdfExporter;
use App\Core\Response;
use App\Models\CafeRepository;

final class OwnerController
{
    public static function dashboard(): void
    {
        $owner = Auth::requireRole('owner');
        $period = (string) ($_GET['periode'] ?? 'monthly');
        $startDate = $_GET['dari'] ?? null;
        $endDate = $_GET['sampai'] ?? null;
        $statusFilter = (string) ($_GET['status'] ?? 'Semua');
        $roomFilter = (string) ($_GET['ruangan'] ?? 'Semua');

        $report = CafeRepository::getOwnerReport($period, $startDate, $endDate, $statusFilter, $roomFilter);

        Response::view('owner/dashboard', [
            'pageTitle' => 'Pelaporan Operasional Pemilik — CAFÉ HUB',
            'owner' => $owner,
            'report' => $report,
        ]);
    }

    public static function exportPdf(): void
    {
        Auth::requireRole('owner');
        $period = (string) ($_GET['periode'] ?? 'monthly');
        $startDate = $_GET['dari'] ?? null;
        $endDate = $_GET['sampai'] ?? null;
        $statusFilter = (string) ($_GET['status'] ?? 'Semua');
        $roomFilter = (string) ($_GET['ruangan'] ?? 'Semua');

        $report = CafeRepository::getOwnerReport($period, $startDate, $endDate, $statusFilter, $roomFilter);
        if (empty($report['reservations'])) {
            Response::flash('error', 'Belum terdapat data transaksi/reservasi pada periode yang dipilih untuk diekspor.');
            Response::redirect('/owner?' . http_build_query($_GET));
        }

        $kpi = $report['kpi'];
        $summaryLines = [
            "Periode Laporan : {$report['start_date']} s/d {$report['end_date']} (Filter Status: {$statusFilter}, Ruangan: {$roomFilter})",
            "Total Pendapatan Terkonfirmasi : Rp " . number_format($kpi['confirmed_revenue'], 0, ',', '.'),
            "Pendapatan Menunggu Verifikasi : Rp " . number_format($kpi['pending_revenue'], 0, ',', '.'),
            "Jumlah Reservasi : {$kpi['total_reservations']} (Selesai: {$kpi['completed_count']}, Berlangsung: {$kpi['active_count']}, Dibatalkan/Ditolak: {$kpi['cancelled_count']})",
        ];
        foreach ($report['occupancy_by_room'] as $occ) {
            $summaryLines[] = "Okupansi {$occ['room_name']} ({$occ['category']}): {$occ['booking_count']} reservasi ({$occ['occupancy_rate']}%)";
        }

        $headers = ['Kode', 'Tanggal', 'Pelanggan', 'Meja', 'Status Res.', 'Pembayaran', 'Total (Rp)'];
        $rows = [];
        foreach ($report['reservations'] as $r) {
            $rows[] = [
                $r['booking_code'],
                $r['visit_date'] . ' ' . $r['visit_time'],
                $r['customer_name'],
                $r['table_code'],
                $r['status'],
                ($r['payment_status'] ?? '-') . ' (' . ($r['payment_method'] ?? '-') . ')',
                number_format((int) $r['total_amount'], 0, ',', '.'),
            ];
        }

        $filename = 'laporan-cafehub-' . $report['start_date'] . '-sd-' . $report['end_date'] . '.pdf';
        PdfExporter::downloadReport(
            $filename,
            'LAPORAN OPERASIONAL & PENDAPATAN',
            'Platform Reservasi Cafe & Manajemen Layout Ruangan',
            $summaryLines,
            $headers,
            $rows
        );
    }

    public static function exportExcel(): void
    {
        Auth::requireRole('owner');
        $period = (string) ($_GET['periode'] ?? 'monthly');
        $startDate = $_GET['dari'] ?? null;
        $endDate = $_GET['sampai'] ?? null;
        $statusFilter = (string) ($_GET['status'] ?? 'Semua');
        $roomFilter = (string) ($_GET['ruangan'] ?? 'Semua');

        $report = CafeRepository::getOwnerReport($period, $startDate, $endDate, $statusFilter, $roomFilter);
        if (empty($report['reservations'])) {
            Response::flash('error', 'Belum terdapat data transaksi/reservasi pada periode yang dipilih untuk diekspor.');
            Response::redirect('/owner?' . http_build_query($_GET));
        }

        $filename = 'laporan-cafehub-' . $report['start_date'] . '-sd-' . $report['end_date'] . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $kpi = $report['kpi'];
        echo "\xEF\xBB\xBF";
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head><meta charset="UTF-8"></head>
        <body>
            <h2>LAPORAN OPERASIONAL CAFÉ HUB</h2>
            <p>Periode: <?= Response::e($report['start_date']) ?> s/d <?= Response::e($report['end_date']) ?> | Filter Status: <?= Response::e($statusFilter) ?> | Ruangan: <?= Response::e($roomFilter) ?></p>
            <table border="1" cellpadding="6" cellspacing="0">
                <tr><th colspan="2" style="background:#2C1E16;color:#FFFFFF;">Ringkasan KPI</th></tr>
                <tr><td>Total Pendapatan Terkonfirmasi</td><td><?= (int) $kpi['confirmed_revenue'] ?></td></tr>
                <tr><td>Pendapatan Menunggu Pembayaran</td><td><?= (int) $kpi['pending_revenue'] ?></td></tr>
                <tr><td>Total Reservasi</td><td><?= (int) $kpi['total_reservations'] ?></td></tr>
                <tr><td>Selesai / Berlangsung / Dibatalkan</td><td><?= (int) $kpi['completed_count'] ?> / <?= (int) $kpi['active_count'] ?> / <?= (int) $kpi['cancelled_count'] ?></td></tr>
            </table>
            <br>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr style="background:#F3E9DF;font-weight:bold;">
                        <th>Kode Booking</th>
                        <th>Tanggal Kunjungan</th>
                        <th>Jam</th>
                        <th>Pelanggan</th>
                        <th>Ruangan</th>
                        <th>Meja</th>
                        <th>Jumlah Tamu</th>
                        <th>Status Reservasi</th>
                        <th>Metode Pembayaran</th>
                        <th>Status Pembayaran</th>
                        <th>Biaya Meja (Rp)</th>
                        <th>Subtotal Menu (Rp)</th>
                        <th>Total Tagihan (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['reservations'] as $r): ?>
                        <tr>
                            <td><?= Response::e($r['booking_code']) ?></td>
                            <td><?= Response::e($r['visit_date']) ?></td>
                            <td><?= Response::e($r['visit_time']) ?></td>
                            <td><?= Response::e($r['customer_name']) ?></td>
                            <td><?= Response::e($r['room_name']) ?></td>
                            <td><?= Response::e($r['table_code']) ?></td>
                            <td><?= (int) $r['guest_count'] ?></td>
                            <td><?= Response::e($r['status']) ?></td>
                            <td><?= Response::e($r['payment_method'] ?? '-') ?></td>
                            <td><?= Response::e($r['payment_status'] ?? '-') ?></td>
                            <td><?= (int) $r['reservation_fee'] ?></td>
                            <td><?= (int) $r['menu_subtotal'] ?></td>
                            <td><?= (int) $r['total_amount'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }
}

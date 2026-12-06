<?php

use App\Core\Response;

$kpi = $report['kpi'];
$exportQuery = http_build_query([
    'periode' => $report['period'],
    'dari' => $report['start_date'],
    'sampai' => $report['end_date'],
    'status' => $report['status_filter'],
    'ruangan' => $report['room_filter'],
]);
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Pelaporan Operasional Pemilik (S1)</h1>
        <p class="page-subtitle">Pantau statistik pendapatan, histori reservasi, tingkat okupansi ruangan, serta status pembayaran (akses pemantauan read-only).</p>
    </div>
    <div class="no-print" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <a href="<?= Response::e(Response::url('/owner/export/pdf?' . $exportQuery)) ?>" class="btn btn-danger">Unduh Laporan PDF</a>
        <a href="<?= Response::e(Response::url('/owner/export/excel?' . $exportQuery)) ?>" class="btn btn-success">Unduh Laporan Excel</a>
        <button type="button" onclick="window.print()" class="btn btn-outline">Cetak</button>
    </div>
</div>

<!-- Filter Periode & Status -->
<div class="card no-print" style="margin-bottom:1.25rem;">
    <form action="<?= Response::e(Response::url('/owner')) ?>" method="GET" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:flex-end;">
        <div>
            <label class="form-label">Periode Laporan</label>
            <select name="periode" id="periodeSelect" class="form-control">
                <option value="daily" <?= $report['period'] === 'daily' ? 'selected' : '' ?>>Harian (Hari Ini)</option>
                <option value="weekly" <?= $report['period'] === 'weekly' ? 'selected' : '' ?>>Mingguan (7 Hari Terakhir)</option>
                <option value="monthly" <?= $report['period'] === 'monthly' ? 'selected' : '' ?>>Bulanan (Bulan Ini)</option>
                <option value="custom" <?= $report['period'] === 'custom' ? 'selected' : '' ?>>Rentang Tanggal Custom</option>
            </select>
        </div>
        <div>
            <label class="form-label">Dari Tanggal</label>
            <input type="date" name="dari" class="form-control" value="<?= Response::e($report['start_date']) ?>">
        </div>
        <div>
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" name="sampai" class="form-control" value="<?= Response::e($report['end_date']) ?>">
        </div>
        <div>
            <label class="form-label">Filter Status</label>
            <select name="status" class="form-control">
                <?php foreach (['Semua', 'Selesai', 'Berlangsung', 'Dibatalkan', 'Ditolak'] as $st): ?>
                    <option value="<?= Response::e($st) ?>" <?= $report['status_filter'] === $st ? 'selected' : '' ?>><?= Response::e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Filter Ruangan</label>
            <select name="ruangan" class="form-control">
                <?php foreach (['Semua', 'Indoor', 'Outdoor', 'Private Room'] as $rm): ?>
                    <option value="<?= Response::e($rm) ?>" <?= $report['room_filter'] === $rm ? 'selected' : '' ?>><?= Response::e($rm) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-dark">Terapkan Filter</button>
    </form>
</div>

<!-- KPI Summary Cards (S1-1-a) -->
<div class="grid grid-4" style="margin-bottom:1.5rem;">
    <div class="kpi-card">
        <div class="kpi-label">Pendapatan Terkonfirmasi</div>
        <div class="kpi-value" style="color:var(--success-fg);"><?= Response::rupiah((int) $kpi['confirmed_revenue']) ?></div>
        <div class="kpi-sub">Periode <?= Response::e($report['start_date']) ?> s/d <?= Response::e($report['end_date']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Tagihan Menunggu Pelunasan</div>
        <div class="kpi-value" style="color:var(--warn-fg);"><?= Response::rupiah((int) $kpi['pending_revenue']) ?></div>
        <div class="kpi-sub">Menunggu verifikasi transfer / bayar di tempat</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Reservasi</div>
        <div class="kpi-value"><?= (int) $kpi['total_reservations'] ?></div>
        <div class="kpi-sub">Selesai: <?= (int) $kpi['completed_count'] ?> • Berlangsung: <?= (int) $kpi['active_count'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Dibatalkan / Ditolak</div>
        <div class="kpi-value" style="color:var(--danger-fg);"><?= (int) $kpi['cancelled_count'] ?></div>
        <div class="kpi-sub">Rasio batal: <?= $kpi['total_reservations'] > 0 ? round(($kpi['cancelled_count'] / $kpi['total_reservations']) * 100, 1) : 0 ?>%</div>
    </div>
</div>

<!-- Grafik Pendapatan & Okupansi Ruangan (S1-2-a) -->
<div class="grid grid-2" style="margin-bottom:1.5rem;">
    <div class="card">
        <h2 class="card-title">Tren Pendapatan Harian</h2>
        <?php if (empty($report['daily_series'])): ?>
            <p style="color:var(--muted);font-size:0.9rem;">Belum terdapat data transaksi pada periode yang dipilih.</p>
        <?php else: ?>
            <?php
            $maxRev = max(1, ...array_map(static fn ($d) => (int) $d['revenue'], $report['daily_series']));
            ?>
            <div style="display:flex;align-items:flex-end;gap:0.75rem;height:185px;padding:1rem 0.5rem 0;border-bottom:1px solid var(--border);">
                <?php foreach ($report['daily_series'] as $pt): ?>
                    <?php $pct = max(6, (int) round(((int) $pt['revenue'] / $maxRev) * 140)); ?>
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:0.35rem;min-width:44px;">
                        <span style="font-size:0.7rem;color:var(--muted);font-weight:700;"><?= (int) round($pt['revenue'] / 1000) ?>k</span>
                        <div title="<?= Response::e($pt['date']) ?>: <?= Response::rupiah((int) $pt['revenue']) ?>"
                             style="width:100%;max-width:42px;height:<?= $pct ?>px;background:var(--caramel);border-radius:8px 8px 0 0;"></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex;gap:0.75rem;padding:0.4rem 0.5rem 0;">
                <?php foreach ($report['daily_series'] as $pt): ?>
                    <div style="flex:1;text-align:center;font-size:0.72rem;color:var(--muted);min-width:44px;">
                        <?= Response::e(substr($pt['date'], 5)) ?><br>(<?= (int) $pt['count'] ?>)
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 class="card-title">Tingkat Okupansi Ruangan (S1-2-a)</h2>
        <div style="display:grid;gap:1rem;">
            <?php foreach ($report['occupancy_by_room'] as $occ): ?>
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:0.3rem;">
                        <strong><?= Response::e($occ['room_name']) ?> <span class="badge badge-neutral"><?= Response::e($occ['category']) ?></span></strong>
                        <span><strong><?= $occ['occupancy_rate'] ?>%</strong> (<?= (int) $occ['booking_count'] ?> booking • <?= (int) $occ['busy_now'] ?>/<?= (int) $occ['total_tables'] ?> meja aktif)</span>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width:<?= min(100, max(3, $occ['occupancy_rate'])) ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Statistik Menu & Meja -->
<div class="grid grid-2" style="margin-bottom:1.5rem;">
    <div class="card">
        <h2 class="card-title">Statistik Menu Terlaris</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Terjual</th>
                        <th>Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report['top_menus'])): ?>
                        <tr><td colspan="3" style="color:var(--muted);text-align:center;">Belum ada penjualan menu pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($report['top_menus'] as $tm): ?>
                            <tr>
                                <td><strong><?= Response::e($tm['menu_name']) ?></strong></td>
                                <td><?= (int) $tm['total_qty'] ?> porsi</td>
                                <td><?= Response::rupiah((int) $tm['total_sales']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">Statistik Meja Populer</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Meja</th>
                        <th>Ruangan</th>
                        <th>Jumlah Reservasi</th>
                        <th>Kontribusi Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['top_tables'] as $tt): ?>
                        <tr>
                            <td><strong><?= Response::e($tt['table_code']) ?></strong></td>
                            <td><?= Response::e($tt['room_name']) ?></td>
                            <td><?= (int) $tt['booking_count'] ?></td>
                            <td><?= Response::rupiah((int) $tt['revenue']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Histori Reservasi & Pemantauan Pembayaran (S1-2 & S1-3) -->
<div class="card">
    <h2 class="card-title">Histori Reservasi &amp; Status Pembayaran Pelanggan (S1-2 / S1-3)</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal &amp; Jam</th>
                    <th>Pelanggan</th>
                    <th>Ruangan / Meja</th>
                    <th>Status Reservasi</th>
                    <th>Metode &amp; Status Bayar</th>
                    <th style="text-align:right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($report['reservations'])): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--muted);">Belum terdapat data untuk filter periode/status ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($report['reservations'] as $r): ?>
                        <tr>
                            <td><strong><?= Response::e($r['booking_code']) ?></strong></td>
                            <td><?= Response::e($r['visit_date']) ?> <?= Response::e($r['visit_time']) ?></td>
                            <td><?= Response::e($r['customer_name']) ?></td>
                            <td><?= Response::e($r['room_category']) ?> • <?= Response::e($r['table_code']) ?></td>
                            <td><span class="badge badge-info"><?= Response::e($r['status']) ?></span></td>
                            <td>
                                <?= Response::e($r['payment_method'] ?? '-') ?> —
                                <span class="badge <?= ($r['payment_status'] ?? '') === 'Terkonfirmasi' ? 'badge-success' : 'badge-warn' ?>"><?= Response::e($r['payment_status'] ?? '-') ?></span>
                            </td>
                            <td style="text-align:right;"><strong><?= Response::rupiah((int) $r['total_amount']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const pSelect = document.getElementById('periodeSelect');
if (pSelect) {
    pSelect.addEventListener('change', () => {
        if (pSelect.value !== 'custom') {
            pSelect.form.submit();
        }
    });
}
</script>

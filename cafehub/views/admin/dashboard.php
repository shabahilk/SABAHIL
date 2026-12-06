<?php

use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Dasbor Operasional Admin &amp; Kasir</h1>
        <p class="page-subtitle">Pantau reservasi masuk, verifikasi pembayaran, permohonan pembatalan, dan status meja secara real-time.</p>
    </div>
    <div style="display:flex;gap:0.5rem;">
        <a href="<?= Response::e(Response::url('/admin/reservasi')) ?>" class="btn btn-primary">Kelola Reservasi</a>
        <a href="<?= Response::e(Response::url('/admin/pembayaran')) ?>" class="btn btn-dark">Verifikasi Pembayaran</a>
    </div>
</div>

<div class="grid grid-4" style="margin-bottom:1.5rem;">
    <div class="kpi-card">
        <div class="kpi-label">Reservasi Hari Ini</div>
        <div class="kpi-value"><?= (int) $stats['today_reservations'] ?></div>
        <div class="kpi-sub">Total booking aktif tanggal <?= Response::e(date('d/m/Y')) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Menunggu Konfirmasi</div>
        <div class="kpi-value" style="color:var(--warn-fg);"><?= (int) $stats['pending_confirmations'] ?></div>
        <div class="kpi-sub">Permohonan pembatalan: <?= (int) $stats['pending_cancellations'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Verifikasi Pembayaran</div>
        <div class="kpi-value" style="color:var(--info-fg);"><?= (int) $stats['pending_payments'] ?></div>
        <div class="kpi-sub">Transfer menunggu cek kasir</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Meja Tersedia Saat Ini</div>
        <div class="kpi-value" style="color:var(--success-fg);"><?= (int) $stats['available_tables'] ?> / <?= (int) $stats['total_tables'] ?></div>
        <div class="kpi-sub">Pendapatan hari ini: <?= Response::rupiah((int) $stats['today_revenue']) ?></div>
    </div>
</div>

<?php if (!empty($pendingCancels)): ?>
    <div class="card" style="margin-bottom:1.5rem;border-color:#F59E0B;">
        <h2 class="card-title" style="color:var(--warn-fg);">Permohonan Pembatalan Menunggu Persetujuan</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Jadwal &amp; Meja</th>
                        <th>Alasan Pembatalan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingCancels as $c): ?>
                        <tr>
                            <td><strong><?= Response::e($c['booking_code']) ?></strong></td>
                            <td><?= Response::e($c['customer_name']) ?></td>
                            <td><?= Response::e($c['visit_date']) ?> <?= Response::e($c['visit_time']) ?> (<?= Response::e($c['table_code']) ?>)</td>
                            <td><?= Response::e($c['reason']) ?></td>
                            <td style="white-space:nowrap;">
                                <form action="<?= Response::e(Response::url('/admin/pembatalan/' . (int) $c['id'] . '/proses')) ?>" method="POST" style="display:inline-flex;gap:0.35rem;">
                                    <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                                    <button type="submit" name="decision" value="Disetujui" class="btn btn-sm btn-success">Setujui</button>
                                    <button type="submit" name="decision" value="Ditolak" class="btn btn-sm btn-danger">Tolak</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
        <h2 class="card-title" style="margin:0;">Reservasi Terbaru</h2>
        <a href="<?= Response::e(Response::url('/admin/reservasi')) ?>" class="btn btn-sm btn-outline">Lihat Semua →</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Jadwal</th>
                    <th>Meja</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentReservations as $r): ?>
                    <tr>
                        <td><strong><?= Response::e($r['booking_code']) ?></strong></td>
                        <td><?= Response::e($r['customer_name']) ?></td>
                        <td><?= Response::e($r['visit_date']) ?> <?= Response::e($r['visit_time']) ?></td>
                        <td><?= Response::e($r['table_code']) ?> (<?= Response::e($r['room_category']) ?>)</td>
                        <td><?= Response::rupiah((int) $r['total_amount']) ?></td>
                        <td><span class="badge badge-neutral"><?= Response::e($r['payment_status'] ?? '-') ?></span></td>
                        <td><span class="badge badge-info"><?= Response::e($r['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php

use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Reservasi &amp; Pembatalan</h1>
        <p class="page-subtitle">Konfirmasi pesanan masuk, verifikasi kedatangan pelanggan (Terisi/Selesai), dan proses pengajuan pembatalan.</p>
    </div>
</div>

<div class="card" style="margin-bottom:1.25rem;">
    <form action="<?= Response::e(Response::url('/admin/reservasi')) ?>" method="GET" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <div class="floor-tabs" style="margin:0;">
            <?php foreach (['Semua', 'Menunggu Konfirmasi', 'Tereservasi', 'Terisi', 'Selesai', 'Dibatalkan', 'Ditolak'] as $st): ?>
                <a href="<?= Response::e(Response::url('/admin/reservasi?status=' . urlencode($st) . '&q=' . urlencode($search))) ?>"
                   class="floor-tab <?= $statusFilter === $st ? 'active' : '' ?>"><?= Response::e($st) ?></a>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:0.5rem;">
            <input type="hidden" name="status" value="<?= Response::e($statusFilter) ?>">
            <input type="text" name="q" value="<?= Response::e($search) ?>" class="form-control" placeholder="Cari kode / nama / meja...">
            <button type="submit" class="btn btn-dark">Cari</button>
        </div>
    </form>
</div>

<div class="card" style="margin-bottom:1.5rem;">
    <h2 class="card-title">Daftar Reservasi Pelanggan</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Jadwal &amp; Meja</th>
                    <th>Menu &amp; Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Tindakan Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reservations)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--muted);">Belum ada data reservasi untuk filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($reservations as $r): ?>
                        <tr>
                            <td>
                                <strong><?= Response::e($r['booking_code']) ?></strong><br>
                                <a href="<?= Response::e(Response::url('/riwayat/' . (int) $r['id'] . '/struk')) ?>" style="font-size:0.78rem;color:var(--caramel);font-weight:600;">Struk →</a>
                            </td>
                            <td>
                                <strong><?= Response::e($r['customer_name']) ?></strong><br>
                                <span style="font-size:0.78rem;color:var(--muted);"><?= Response::e($r['customer_phone']) ?></span>
                            </td>
                            <td>
                                <strong><?= Response::e($r['visit_date']) ?> • <?= Response::e($r['visit_time']) ?></strong><br>
                                <span>Meja <?= Response::e($r['table_code']) ?> (<?= (int) $r['guest_count'] ?> tamu)</span>
                            </td>
                            <td>
                                <strong><?= Response::rupiah((int) $r['total_amount']) ?></strong><br>
                                <span style="font-size:0.76rem;color:var(--muted);"><?= count($r['items']) ?> item menu</span>
                            </td>
                            <td>
                                <span style="font-size:0.8rem;"><?= Response::e($r['payment_method'] ?? '-') ?></span><br>
                                <span class="badge <?= ($r['payment_status'] ?? '') === 'Terkonfirmasi' ? 'badge-success' : 'badge-warn' ?>"><?= Response::e($r['payment_status'] ?? '-') ?></span>
                            </td>
                            <td><span class="badge badge-info"><?= Response::e($r['status']) ?></span></td>
                            <td>
                                <form action="<?= Response::e(Response::url('/admin/reservasi/' . (int) $r['id'] . '/status')) ?>" method="POST" style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                                    <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                                    <?php if ($r['status'] === 'Menunggu Konfirmasi'): ?>
                                        <button type="submit" name="status" value="Tereservasi" class="btn btn-sm btn-success">Konfirmasi</button>
                                        <button type="submit" name="status" value="Ditolak" class="btn btn-sm btn-danger">Tolak</button>
                                    <?php elseif (in_array($r['status'], ['Dikonfirmasi', 'Tereservasi'], true)): ?>
                                        <button type="submit" name="status" value="Terisi" class="btn btn-sm btn-dark">Check-in (Terisi)</button>
                                        <button type="submit" name="status" value="Dibatalkan" class="btn btn-sm btn-outline">Batalkan</button>
                                    <?php elseif ($r['status'] === 'Terisi'): ?>
                                        <button type="submit" name="status" value="Selesai" class="btn btn-sm btn-success">Selesaikan</button>
                                    <?php else: ?>
                                        <span style="font-size:0.78rem;color:var(--muted);">Selesai diproses</span>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="pembatalan">
    <h2 class="card-title">Daftar Permohonan Pembatalan (S3-5-a)</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Booking</th>
                    <th>Pelanggan</th>
                    <th>Jadwal &amp; Meja</th>
                    <th>Alasan Pelanggan</th>
                    <th>Status</th>
                    <th>Proses Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cancellations)): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--muted);">Belum ada pengajuan pembatalan.</td></tr>
                <?php else: ?>
                    <?php foreach ($cancellations as $c): ?>
                        <tr>
                            <td><strong><?= Response::e($c['booking_code']) ?></strong></td>
                            <td><?= Response::e($c['customer_name']) ?></td>
                            <td><?= Response::e($c['visit_date']) ?> <?= Response::e($c['visit_time']) ?> (<?= Response::e($c['table_code']) ?>)</td>
                            <td><?= Response::e($c['reason']) ?></td>
                            <td>
                                <span class="badge <?= $c['status'] === 'Disetujui' ? 'badge-success' : ($c['status'] === 'Ditolak' ? 'badge-danger' : 'badge-warn') ?>">
                                    <?= Response::e($c['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($c['status'] === 'Menunggu'): ?>
                                    <form action="<?= Response::e(Response::url('/admin/pembatalan/' . (int) $c['id'] . '/proses')) ?>" method="POST" style="display:flex;gap:0.35rem;flex-wrap:wrap;align-items:center;">
                                        <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                                        <input type="text" name="admin_note" class="form-control" style="max-width:170px;padding:0.32rem 0.5rem;font-size:0.8rem;" placeholder="Catatan admin (opsional)">
                                        <button type="submit" name="decision" value="Disetujui" class="btn btn-sm btn-success">Setujui</button>
                                        <button type="submit" name="decision" value="Ditolak" class="btn btn-sm btn-danger">Tolak</button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size:0.8rem;color:var(--muted);">
                                        Oleh <?= Response::e($c['processed_by_name'] ?? 'Admin') ?>
                                        <?= $c['admin_note'] ? '— ' . Response::e($c['admin_note']) : '' ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

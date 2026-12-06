<?php

use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Verifikasi &amp; Pencatatan Pembayaran (S2-5-a)</h1>
        <p class="page-subtitle">Periksa bukti transfer bank dari pelanggan atau catat pelunasan Cash On Site di kasir café.</p>
    </div>
</div>

<div class="card" style="margin-bottom:1.25rem;">
    <div class="floor-tabs" style="margin:0;">
        <?php foreach (['Semua', 'Menunggu Verifikasi', 'Belum Dibayar', 'Terkonfirmasi', 'Ditolak'] as $st): ?>
            <a href="<?= Response::e(Response::url('/admin/pembayaran?status=' . urlencode($st))) ?>" class="floor-tab <?= $filter === $st ? 'active' : '' ?>"><?= Response::e($st) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Booking</th>
                    <th>Pelanggan</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Bukti Bayar</th>
                    <th>Status</th>
                    <th>Verifikasi / Catat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--muted);">Tidak ada data pembayaran pada filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td>
                                <strong><?= Response::e($p['booking_code']) ?></strong><br>
                                <span style="font-size:0.78rem;color:var(--muted);"><?= Response::e($p['visit_date']) ?> <?= Response::e($p['visit_time']) ?> (<?= Response::e($p['table_code']) ?>)</span>
                            </td>
                            <td>
                                <strong><?= Response::e($p['customer_name']) ?></strong><br>
                                <span style="font-size:0.78rem;color:var(--muted);"><?= Response::e($p['customer_phone']) ?></span>
                            </td>
                            <td><?= Response::e($p['method']) ?></td>
                            <td><strong><?= Response::rupiah((int) $p['amount']) ?></strong></td>
                            <td>
                                <?php if (!empty($p['proof_file'])): ?>
                                    <button type="button" class="btn btn-sm btn-outline"
                                            onclick="openProofModal('<?= Response::e(Response::url($p['proof_file'])) ?>', '<?= Response::e($p['booking_code']) ?>')">
                                        Pratinjau Bukti
                                    </button>
                                <?php else: ?>
                                    <span style="font-size:0.8rem;color:var(--muted);"><?= $p['method'] === 'Cash On Site' ? 'Bayar di Kasir' : 'Belum diunggah' ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $p['status'] === 'Terkonfirmasi' ? 'badge-success' : ($p['status'] === 'Ditolak' ? 'badge-danger' : 'badge-warn') ?>">
                                    <?= Response::e($p['status']) ?>
                                </span>
                                <?php if (!empty($p['verified_by_name'])): ?>
                                    <div style="font-size:0.74rem;color:var(--muted);margin-top:0.2rem;">Oleh <?= Response::e($p['verified_by_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['reservation_status'] === 'Dibatalkan'): ?>
                                    <span style="font-size:0.8rem;color:var(--muted);">Reservasi Dibatalkan</span>
                                <?php elseif ($p['status'] !== 'Terkonfirmasi'): ?>
                                    <form action="<?= Response::e(Response::url('/admin/pembayaran/' . (int) $p['reservation_id'] . '/verifikasi')) ?>" method="POST" style="display:flex;gap:0.35rem;flex-wrap:wrap;align-items:center;">
                                        <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                                        <button type="submit" name="decision" value="Terkonfirmasi" class="btn btn-sm btn-success">
                                            <?= $p['method'] === 'Cash On Site' ? 'Catat Lunas' : 'Setujui Transfer' ?>
                                        </button>
                                        <?php if ($p['method'] === 'Transfer Bank'): ?>
                                            <input type="text" name="reason" class="form-control" style="max-width:150px;padding:0.3rem 0.5rem;font-size:0.78rem;" placeholder="Alasan jika ditolak">
                                            <button type="submit" name="decision" value="Ditolak" class="btn btn-sm btn-danger">Tolak</button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size:0.8rem;color:var(--success-fg);font-weight:700;">✓ Terkonfirmasi</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-backdrop" id="proofPreviewModal">
    <div class="modal-card" style="max-width:640px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
            <h3 id="proofPreviewTitle" style="margin:0;color:var(--espresso);">Bukti Pembayaran</h3>
            <button type="button" class="btn btn-sm btn-outline" data-close-modal="proofPreviewModal">Tutup ✕</button>
        </div>
        <div id="proofPreviewBody"></div>
    </div>
</div>

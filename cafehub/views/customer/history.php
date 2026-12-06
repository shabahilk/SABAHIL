<?php

use App\Core\Response;

$statusBadge = static function (string $status): string {
    return match ($status) {
        'Tereservasi', 'Dikonfirmasi', 'Terkonfirmasi', 'Disetujui', 'Selesai' => 'badge-success',
        'Menunggu Konfirmasi', 'Menunggu Verifikasi', 'Menunggu' => 'badge-warn',
        'Terisi', 'Belum Dibayar' => 'badge-info',
        default => 'badge-danger',
    };
};
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Riwayat Reservasi &amp; Pembatalan</h1>
        <p class="page-subtitle">Pantau status konfirmasi reservasi, status pembayaran, cetak struk, atau ajukan pembatalan sesuai ketentuan café.</p>
    </div>
    <a href="<?= Response::e(Response::url('/reservasi')) ?>" class="btn btn-primary">+ Buat Reservasi Baru</a>
</div>

<div class="card" style="margin-bottom:1.25rem;">
    <div class="floor-tabs" style="margin:0;">
        <?php foreach (['Semua', 'Berlangsung', 'Selesai', 'Dibatalkan', 'Ditolak'] as $st): ?>
            <a href="<?= Response::e(Response::url('/riwayat?status=' . urlencode($st))) ?>" class="floor-tab <?= $statusFilter === $st ? 'active' : '' ?>"><?= Response::e($st) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (empty($reservations)): ?>
    <div class="card" style="text-align:center;padding:2.5rem;color:var(--muted);">
        Belum ada riwayat reservasi pada filter ini. <a href="<?= Response::e(Response::url('/reservasi')) ?>" style="color:var(--caramel);font-weight:700;">Mulai reservasi meja sekarang</a>.
    </div>
<?php else: ?>
    <div class="grid" style="gap:1rem;">
        <?php foreach ($reservations as $res): ?>
            <div class="card">
                <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;padding-bottom:0.8rem;border-bottom:1px solid var(--border);">
                    <div>
                        <span style="font-size:0.78rem;color:var(--muted);font-weight:600;">KODE BOOKING</span>
                        <div style="font-size:1.12rem;font-weight:800;color:var(--espresso);"><?= Response::e($res['booking_code']) ?></div>
                    </div>
                    <div style="display:flex;gap:0.45rem;flex-wrap:wrap;align-items:center;">
                        <span class="badge <?= $statusBadge($res['status']) ?>">Reservasi: <?= Response::e($res['status']) ?></span>
                        <span class="badge <?= $statusBadge($res['payment_status'] ?? 'Belum Dibayar') ?>">
                            Bayar (<?= Response::e($res['payment_method'] ?? '-') ?>): <?= Response::e($res['payment_status'] ?? '-') ?>
                        </span>
                    </div>
                </div>

                <div class="grid grid-3" style="margin-top:0.85rem;font-size:0.88rem;">
                    <div>
                        <div style="color:var(--muted);font-size:0.78rem;">Jadwal &amp; Tamu</div>
                        <strong><?= Response::e($res['visit_date']) ?> • <?= Response::e($res['visit_time']) ?> WIB</strong><br>
                        <span><?= (int) $res['guest_count'] ?> Tamu (durasi <?= (int) $res['duration_hours'] ?> jam)</span>
                    </div>
                    <div>
                        <div style="color:var(--muted);font-size:0.78rem;">Ruangan &amp; Meja</div>
                        <strong>Meja <?= Response::e($res['table_code']) ?></strong><br>
                        <span><?= Response::e($res['room_name']) ?> (<?= Response::e($res['room_category']) ?>)</span>
                    </div>
                    <div>
                        <div style="color:var(--muted);font-size:0.78rem;">Total Tagihan</div>
                        <strong style="font-size:1.05rem;color:var(--caramel);"><?= Response::rupiah((int) $res['total_amount']) ?></strong><br>
                        <span style="font-size:0.78rem;color:var(--muted);">Meja <?= Response::rupiah((int) $res['reservation_fee']) ?> + Menu <?= Response::rupiah((int) $res['menu_subtotal']) ?></span>
                    </div>
                </div>

                <?php if (!empty($res['items'])): ?>
                    <div style="margin-top:0.75rem;padding:0.65rem 0.85rem;background:var(--surface-alt);border-radius:10px;font-size:0.84rem;">
                        <strong>Menu Dipesan:</strong>
                        <?= implode(', ', array_map(static fn ($i) => Response::e($i['menu_name']) . ' ×' . (int) $i['quantity'], $res['items'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (($res['payment_status'] ?? '') === 'Ditolak'): ?>
                    <div class="alert alert-error" style="margin-top:0.75rem;margin-bottom:0;display:block;">
                        <strong>Bukti Pembayaran Ditolak:</strong> <?= Response::e($res['rejection_reason'] ?: 'Silakan unggah ulang bukti transfer yang valid.') ?>
                        <form action="<?= Response::e(Response::url('/riwayat/' . (int) $res['id'] . '/bukti')) ?>" method="POST" enctype="multipart/form-data" style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.5rem;">
                            <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                            <input type="file" name="proof_file" class="form-control" style="max-width:280px;" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                            <button type="submit" class="btn btn-sm btn-primary">Unggah Ulang Bukti</button>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if (!empty($res['cancellation_status'])): ?>
                    <div class="alert <?= $res['cancellation_status'] === 'Disetujui' ? 'alert-success' : ($res['cancellation_status'] === 'Ditolak' ? 'alert-error' : 'alert-info') ?>" style="margin-top:0.75rem;margin-bottom:0;display:block;">
                        <strong>Status Permohonan Pembatalan: <?= Response::e($res['cancellation_status']) ?></strong><br>
                        Alasan Anda: <?= Response::e($res['cancellation_reason']) ?>
                        <?php if (!empty($res['cancellation_admin_note'])): ?>
                            <br>Catatan Admin: <?= Response::e($res['cancellation_admin_note']) ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.9rem;justify-content:flex-end;">
                    <a href="<?= Response::e(Response::url('/riwayat/' . (int) $res['id'] . '/struk')) ?>" class="btn btn-sm btn-outline">Lihat Struk Pemesanan</a>
                    <?php
                    $canCancel = !in_array($res['status'], ['Selesai', 'Dibatalkan', 'Ditolak', 'Terisi'], true)
                        && ($res['cancellation_status'] ?? '') !== 'Menunggu';
                    ?>
                    <?php if ($canCancel): ?>
                        <button type="button" class="btn btn-sm btn-danger"
                                onclick="openCancelModal(<?= (int) $res['id'] ?>, '<?= Response::e($res['booking_code']) ?>')">
                            Ajukan Pembatalan
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal-backdrop" id="cancelModal">
    <div class="modal-card">
        <h3 style="margin:0 0 0.4rem;color:var(--espresso);">Ajukan Pembatalan Reservasi</h3>
        <p style="margin:0 0 0.9rem;font-size:0.86rem;color:var(--muted);">
            Kode Booking: <strong id="cancelBookingCode"></strong><br>
            Ketentuan Café Hub: Pengajuan pembatalan diproses melalui aplikasi sebelum jadwal kunjungan berakhir dan akan diverifikasi Admin Café.
        </p>
        <form id="cancelForm" method="POST" action="">
            <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
            <div class="form-group">
                <label class="form-label" for="cancelReason">Alasan Pembatalan</label>
                <textarea id="cancelReason" name="reason" class="form-control" rows="3" placeholder="Tuliskan alasan pembatalan Anda secara jelas..." required></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:0.5rem;">
                <button type="button" class="btn btn-outline" data-close-modal="cancelModal">Batal</button>
                <button type="submit" class="btn btn-danger">Kirim Permohonan Pembatalan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCancelModal(resId, code) {
    document.getElementById('cancelBookingCode').textContent = code;
    document.getElementById('cancelForm').action = (window.CAFEHUB_BASE || '').replace(/\/$/, '') + '/riwayat/' + resId + '/batal';
    document.getElementById('cancelModal').classList.add('open');
}
</script>

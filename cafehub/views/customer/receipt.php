<?php

use App\Core\Response;

$r = $reservation;
?>
<div style="max-width:680px;margin:0 auto;">
    <div class="page-header no-print">
        <div>
            <h1 class="page-title">Struk Pemesanan CAFÉ HUB</h1>
            <p class="page-subtitle">Ringkasan resmi reservasi meja, pesanan menu, dan status pembayaran.</p>
        </div>
        <div style="display:flex;gap:0.5rem;">
            <button type="button" onclick="window.print()" class="btn btn-dark">Cetak Struk</button>
            <a href="<?= Response::e(Response::url(($currentUser['role'] ?? '') === 'admin' ? '/admin/reservasi' : '/riwayat')) ?>" class="btn btn-outline">Kembali</a>
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:start;border-bottom:2px solid var(--espresso);padding-bottom:1rem;margin-bottom:1rem;">
            <div>
                <h2 style="margin:0;color:var(--espresso);font-size:1.35rem;">CAFÉ HUB</h2>
                <div style="font-size:0.84rem;color:var(--muted);">Platform Reservasi &amp; Pemesanan Café</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:0.78rem;color:var(--muted);">KODE BOOKING</div>
                <strong style="font-size:1.2rem;color:var(--caramel);"><?= Response::e($r['booking_code']) ?></strong>
            </div>
        </div>

        <div class="grid grid-2" style="font-size:0.9rem;margin-bottom:1rem;">
            <div>
                <div style="color:var(--muted);font-size:0.78rem;">Data Pelanggan</div>
                <strong><?= Response::e($r['customer_name']) ?></strong><br>
                <span><?= Response::e($r['customer_email']) ?></span><br>
                <span><?= Response::e($r['customer_phone']) ?></span>
            </div>
            <div>
                <div style="color:var(--muted);font-size:0.78rem;">Detail Jadwal &amp; Meja</div>
                <strong><?= Response::e($r['visit_date']) ?> • <?= Response::e($r['visit_time']) ?> WIB</strong><br>
                <span>Meja <strong><?= Response::e($r['table_code']) ?></strong> — <?= Response::e($r['room_name']) ?> (<?= (int) $r['guest_count'] ?> tamu)</span><br>
                <span>Status Reservasi: <strong><?= Response::e($r['status']) ?></strong></span>
            </div>
        </div>

        <div class="table-wrap" style="margin-bottom:1rem;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item / Layanan</th>
                        <th>Harga Satuan</th>
                        <th>Qty</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Reservasi Meja <?= Response::e($r['table_code']) ?> (<?= Response::e($r['room_name']) ?>)</td>
                        <td><?= Response::rupiah((int) $r['reservation_fee']) ?></td>
                        <td>1</td>
                        <td style="text-align:right;"><?= Response::rupiah((int) $r['reservation_fee']) ?></td>
                    </tr>
                    <?php foreach ($r['items'] as $item): ?>
                        <tr>
                            <td><?= Response::e($item['menu_name']) ?></td>
                            <td><?= Response::rupiah((int) $item['unit_price']) ?></td>
                            <td><?= (int) $item['quantity'] ?></td>
                            <td style="text-align:right;"><?= Response::rupiah((int) $item['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" style="text-align:right;">TOTAL TAGIHAN</th>
                        <th style="text-align:right;font-size:1.05rem;color:var(--caramel);"><?= Response::rupiah((int) $r['total_amount']) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div style="background:var(--surface-alt);padding:0.9rem;border-radius:12px;font-size:0.88rem;display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">
            <div>
                <div>Metode Pembayaran: <strong><?= Response::e($r['payment_method'] ?? '-') ?></strong></div>
                <div>Status Pembayaran: <strong><?= Response::e($r['payment_status'] ?? '-') ?></strong></div>
            </div>
            <div style="text-align:right;">
                <?php if (!empty($r['verified_by_name'])): ?>
                    <div>Diverifikasi oleh: <strong><?= Response::e($r['verified_by_name']) ?></strong></div>
                    <div style="font-size:0.78rem;color:var(--muted);"><?= Response::e($r['verified_at']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

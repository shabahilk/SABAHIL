<?php

use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Log Audit Perubahan Sistem</h1>
        <p class="page-subtitle">Catatan kronologis perubahan status reservasi, verifikasi pembayaran, pembatalan, meja, dan menu oleh petugas Admin.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Petugas (Admin)</th>
                    <th>Entitas</th>
                    <th>Aksi</th>
                    <th>Perubahan Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--muted);">Belum ada catatan audit.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td style="white-space:nowrap;font-size:0.82rem;"><?= Response::e($log['created_at']) ?></td>
                            <td><strong><?= Response::e($log['actor_name']) ?></strong></td>
                            <td><span class="badge badge-neutral"><?= Response::e($log['entity_type']) ?> #<?= (int) $log['entity_id'] ?></span></td>
                            <td><?= Response::e($log['action']) ?></td>
                            <td>
                                <?php if ($log['old_status'] !== '' || $log['new_status'] !== ''): ?>
                                    <span style="font-size:0.8rem;color:var(--muted);"><?= Response::e($log['old_status'] ?: '-') ?></span> →
                                    <span class="badge badge-info"><?= Response::e($log['new_status'] ?: '-') ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:0.84rem;"><?= Response::e($log['details']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

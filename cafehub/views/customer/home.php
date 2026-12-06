<?php

use App\Core\Response;
?>
<section class="hero">
    <div>
        <span class="role-pill" style="display:inline-block;margin-bottom:0.65rem;">PLATFORM RESERVASI CAFÉ TERINTEGRASI</span>
        <h1>Pilih Spot Meja Favorit &amp; Pesan Menu dalam Satu Aliran</h1>
        <p>Pantau ketersediaan meja secara real-time di Indoor Lounge, Outdoor Garden, maupun Private Room, lalu gabungkan dengan pesanan makanan dan minuman tanpa antre.</p>
        <div style="display:flex;gap:0.65rem;flex-wrap:wrap;">
            <a href="<?= Response::e(Response::url('/reservasi')) ?>" class="btn btn-primary">Mulai Reservasi Meja</a>
            <a href="<?= Response::e(Response::url('/menu')) ?>" class="btn btn-outline" style="background:transparent;color:#FAF6F1;border-color:rgba(255,255,255,0.35);">Lihat Katalog Menu</a>
        </div>
    </div>

    <div class="hero-box">
        <h3 style="margin:0 0 0.75rem;color:var(--espresso);font-size:1.05rem;">Cek Ketersediaan Meja Cepat</h3>
        <form action="<?= Response::e(Response::url('/reservasi')) ?>" method="GET">
            <div class="form-group">
                <label class="form-label">Tanggal Kunjungan</label>
                <input type="date" name="tanggal" class="form-control" value="<?= Response::e($defaultDate) ?>" min="<?= Response::e($defaultDate) ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Jam Kunjungan</label>
                    <select name="jam" class="form-control">
                        <?php foreach ($timeSlots as $slot): ?>
                            <option value="<?= Response::e($slot) ?>" <?= $slot === '13:00' ? 'selected' : '' ?>><?= Response::e($slot) ?> WIB</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Jumlah Tamu</label>
                    <input type="number" name="tamu" class="form-control" value="2" min="1" max="12" required>
                </div>
            </div>
            <button type="submit" class="btn btn-dark" style="width:100%;">Lihat Denah Meja Tersedia →</button>
        </form>
    </div>
</section>

<section style="margin-bottom:2rem;">
    <div class="page-header">
        <div>
            <h2 class="page-title" style="font-size:1.35rem;">Pilihan Ruangan (Space) CAFÉ HUB</h2>
            <p class="page-subtitle">Pilih suasana ruangan sesuai kebutuhan nongkrong, kerja, atau pertemuan privat Anda.</p>
        </div>
        <a href="<?= Response::e(Response::url('/reservasi')) ?>" class="btn btn-outline btn-sm">Buka Denah Interaktif</a>
    </div>

    <div class="grid grid-3">
        <?php foreach ($rooms as $room): ?>
            <div class="card card-hover" style="padding:0;overflow:hidden;display:flex;flex-direction:column;">
                <img src="<?= Response::e(Response::url($room['image_url'] ?: '/assets/img/room-indoor.svg')) ?>" alt="<?= Response::e($room['name']) ?>" style="width:100%;height:175px;object-fit:cover;">
                <div style="padding:1.15rem;flex:1;display:flex;flex-direction:column;justify-content:space-between;">
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.4rem;">
                            <strong style="font-size:1.05rem;color:var(--espresso);"><?= Response::e($room['name']) ?></strong>
                            <span class="badge badge-info"><?= Response::e($room['category']) ?></span>
                        </div>
                        <p style="margin:0 0 0.85rem;font-size:0.88rem;color:var(--muted);"><?= Response::e($room['description']) ?></p>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-top:0.65rem;border-top:1px solid var(--border);">
                        <span style="font-size:0.82rem;color:var(--success-fg);font-weight:700;"><?= (int) $room['available_tables'] ?> / <?= (int) $room['total_tables'] ?> meja tersedia</span>
                        <a href="<?= Response::e(Response::url('/reservasi?ruangan=' . (int) $room['id'])) ?>" class="btn btn-sm btn-primary">Pilih Ruangan</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <div class="page-header">
        <div>
            <h2 class="page-title" style="font-size:1.35rem;">Menu Pilihan Café</h2>
            <p class="page-subtitle">Pesan menu sekaligus saat reservasi meja agar langsung disajikan saat Anda tiba.</p>
        </div>
        <a href="<?= Response::e(Response::url('/menu')) ?>" class="btn btn-outline btn-sm">Semua Menu</a>
    </div>

    <div class="grid grid-3">
        <?php foreach ($menus as $menu): ?>
            <div class="menu-card">
                <img src="<?= Response::e(Response::url($menu['image_url'] ?: '/assets/img/menu-coffee.svg')) ?>" alt="<?= Response::e($menu['name']) ?>" class="menu-thumb">
                <div style="flex:1;min-width:0;">
                    <div style="display:flex;justify-content:space-between;gap:0.35rem;align-items:start;">
                        <strong style="font-size:0.93rem;color:var(--espresso);"><?= Response::e($menu['name']) ?></strong>
                        <span class="badge <?= $menu['status'] === 'Tersedia' ? 'badge-success' : 'badge-danger' ?>"><?= Response::e($menu['status']) ?></span>
                    </div>
                    <div style="font-size:0.78rem;color:var(--muted);margin:0.2rem 0 0.4rem;"><?= Response::e($menu['category']) ?></div>
                    <div style="font-weight:800;color:var(--caramel);"><?= Response::rupiah((int) $menu['price']) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

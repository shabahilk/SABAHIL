<?php

use App\Core\Response;

$categories = ['Semua', 'Minuman', 'Makanan', 'Dessert'];
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Katalog Menu CAFÉ HUB</h1>
        <p class="page-subtitle">Daftar menu makanan, minuman, dan dessert beserta harga dan stok ketersediaan real-time.</p>
    </div>
    <a href="<?= Response::e(Response::url('/reservasi')) ?>" class="btn btn-primary">Reservasi Meja &amp; Pesan Menu</a>
</div>

<div class="card" style="margin-bottom:1.25rem;">
    <form action="<?= Response::e(Response::url('/menu')) ?>" method="GET" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <div class="floor-tabs" style="margin:0;">
            <?php foreach ($categories as $cat): ?>
                <a href="<?= Response::e(Response::url('/menu?kategori=' . urlencode($cat) . '&q=' . urlencode($search))) ?>"
                   class="floor-tab <?= $activeCategory === $cat ? 'active' : '' ?>"><?= Response::e($cat) ?></a>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:0.5rem;min-width:260px;">
            <input type="hidden" name="kategori" value="<?= Response::e($activeCategory) ?>">
            <input type="text" name="q" value="<?= Response::e($search) ?>" class="form-control" placeholder="Cari menu...">
            <button type="submit" class="btn btn-dark">Cari</button>
        </div>
    </form>
</div>

<?php if (empty($menus)): ?>
    <div class="card" style="text-align:center;color:var(--muted);padding:2.5rem;">
        Tidak ada menu yang cocok dengan pencarian Anda.
    </div>
<?php else: ?>
    <div class="grid grid-3">
        <?php foreach ($menus as $menu): ?>
            <div class="card card-hover" style="display:flex;flex-direction:column;justify-content:space-between;">
                <div>
                    <img src="<?= Response::e(Response::url($menu['image_url'] ?: '/assets/img/menu-coffee.svg')) ?>" alt="<?= Response::e($menu['name']) ?>" style="width:100%;height:155px;object-fit:cover;border-radius:10px;margin-bottom:0.8rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.3rem;">
                        <span class="badge badge-neutral"><?= Response::e($menu['category']) ?></span>
                        <span class="badge <?= $menu['status'] === 'Tersedia' ? 'badge-success' : 'badge-danger' ?>">
                            <?= Response::e($menu['status']) ?><?= $menu['status'] === 'Tersedia' ? ' (Stok ' . (int) $menu['stock'] . ')' : '' ?>
                        </span>
                    </div>
                    <h3 style="margin:0.35rem 0;font-size:1.03rem;color:var(--espresso);"><?= Response::e($menu['name']) ?></h3>
                    <p style="margin:0;font-size:0.86rem;color:var(--muted);"><?= Response::e($menu['description']) ?></p>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0.9rem;padding-top:0.75rem;border-top:1px solid var(--border);">
                    <strong style="font-size:1.08rem;color:var(--caramel);"><?= Response::rupiah((int) $menu['price']) ?></strong>
                    <a href="<?= Response::e(Response::url('/reservasi')) ?>" class="btn btn-sm btn-outline">Pesan dengan Meja</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

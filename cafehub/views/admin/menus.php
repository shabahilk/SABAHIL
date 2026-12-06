<?php

use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Katalog Menu Makanan &amp; Minuman (S2-2)</h1>
        <p class="page-subtitle">Tambahkan item menu baru, perbarui harga dan stok secara real-time, atau nonaktifkan menu yang sudah tidak ditawarkan.</p>
    </div>
</div>

<div class="card" style="margin-bottom:1.5rem;">
    <h2 class="card-title">Entri Data Menu Baru (S2-2-a)</h2>
    <form action="<?= Response::e(Response::url('/admin/menu')) ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
        <div class="grid grid-4" style="gap:0.85rem;">
            <div class="form-group">
                <label class="form-label">Nama Menu</label>
                <input type="text" name="name" class="form-control" placeholder="Contoh: Iced Hazelnut Latte" required>
            </div>
            <div class="form-group">
                <label class="form-label">Kategori</label>
                <select name="category" class="form-control" required>
                    <option value="Minuman">Minuman</option>
                    <option value="Makanan">Makanan</option>
                    <option value="Dessert">Dessert</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Harga (Rp)</label>
                <input type="number" name="price" class="form-control" value="35000" min="1000" step="500" required>
            </div>
            <div class="form-group">
                <label class="form-label">Stok Awal</label>
                <input type="number" name="stock" class="form-control" value="25" min="0" required>
            </div>
        </div>
        <div class="grid grid-3" style="gap:0.85rem;">
            <div class="form-group" style="grid-column:span 2;">
                <label class="form-label">Deskripsi Menu</label>
                <input type="text" name="description" class="form-control" placeholder="Deskripsi singkat cita rasa atau komposisi menu...">
            </div>
            <div class="form-group">
                <label class="form-label">Foto Menu (Opsional, JPG/PNG/WEBP)</label>
                <input type="file" name="image_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Menu Baru</button>
    </form>
</div>

<div class="card">
    <h2 class="card-title">Daftar Katalog Menu (Update Harga, Stok &amp; Status S2-2-b/c)</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Foto &amp; Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga (Rp)</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aktif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($menus as $m): ?>
                    <tr style="<?= (int) $m['is_active'] === 0 ? 'opacity:0.6;' : '' ?>">
                        <td>
                            <div style="display:flex;align-items:center;gap:0.65rem;">
                                <img src="<?= Response::e(Response::url($m['image_url'] ?: '/assets/img/menu-coffee.svg')) ?>" alt="<?= Response::e($m['name']) ?>" style="width:46px;height:38px;border-radius:8px;object-fit:cover;">
                                <div>
                                    <strong><?= Response::e($m['name']) ?></strong>
                                    <div style="font-size:0.75rem;color:var(--muted);max-width:230px;"><?= Response::e($m['description']) ?></div>
                                </div>
                            </div>
                        </td>
                        <form action="<?= Response::e(Response::url('/admin/menu/' . (int) $m['id'] . '/update')) ?>" method="POST">
                            <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                            <input type="hidden" name="name" value="<?= Response::e($m['name']) ?>">
                            <input type="hidden" name="category" value="<?= Response::e($m['category']) ?>">
                            <input type="hidden" name="description" value="<?= Response::e($m['description']) ?>">
                            <td><span class="badge badge-neutral"><?= Response::e($m['category']) ?></span></td>
                            <td><input type="number" name="price" value="<?= (int) $m['price'] ?>" min="1000" step="500" class="form-control" style="width:105px;padding:0.32rem 0.5rem;"></td>
                            <td><input type="number" name="stock" value="<?= (int) $m['stock'] ?>" min="0" class="form-control" style="width:72px;padding:0.32rem 0.5rem;"></td>
                            <td>
                                <select name="status" class="form-control" style="width:110px;padding:0.32rem 0.5rem;">
                                    <option value="Tersedia" <?= $m['status'] === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                    <option value="Habis" <?= $m['status'] === 'Habis' ? 'selected' : '' ?>>Habis</option>
                                </select>
                            </td>
                            <td>
                                <select name="is_active" class="form-control" style="width:95px;padding:0.32rem 0.5rem;">
                                    <option value="1" <?= (int) $m['is_active'] === 1 ? 'selected' : '' ?>>Aktif</option>
                                    <option value="0" <?= (int) $m['is_active'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
                                </select>
                            </td>
                            <td style="white-space:nowrap;">
                                <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                        </form>
                                <form action="<?= Response::e(Response::url('/admin/menu/' . (int) $m['id'] . '/hapus')) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Hapus atau nonaktifkan menu <?= Response::e($m['name']) ?>?');">
                                    <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

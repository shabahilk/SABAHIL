<?php

use App\Core\Response;

$suggestedJson = json_encode($suggestedCodes, JSON_UNESCAPED_UNICODE);
$tablesJson = json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Ruangan &amp; Denah Meja (S2-1)</h1>
        <p class="page-subtitle">Atur ruangan, tempatkan posisi meja secara visual pada denah interaktif, dan kelola status ketersediaan meja secara real-time.</p>
    </div>
</div>

<div id="adminSpacesApp"
     data-tables="<?= Response::e($tablesJson) ?>"
     data-suggested="<?= Response::e($suggestedJson) ?>">

    <!-- Visual Interactive Floor Plan Preview & Click-to-Place -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.65rem;margin-bottom:0.75rem;">
            <h2 class="card-title" style="margin:0;">Pratinjau &amp; Desainer Denah Meja Interaktif</h2>
            <span class="badge badge-info">Klik area kosong untuk isi koordinat X/Y meja baru • Klik meja untuk edit</span>
        </div>

        <div class="floor-tabs">
            <button type="button" class="floor-tab admin-room-tab active" data-room="all">Semua Ruangan</button>
            <?php foreach ($rooms as $r): ?>
                <button type="button" class="floor-tab admin-room-tab" data-room="<?= (int) $r['id'] ?>">
                    <?= Response::e($r['name']) ?> (<?= Response::e($r['category']) ?>)
                </button>
            <?php endforeach; ?>
        </div>

        <div class="floor-legend">
            <span class="legend-item"><span class="dot dot-avail"></span> Tersedia</span>
            <span class="legend-item"><span class="dot dot-res"></span> Tereservasi</span>
            <span class="legend-item"><span class="dot dot-occ"></span> Terisi</span>
            <span class="legend-item"><span class="dot dot-off"></span> Nonaktif</span>
        </div>

        <div id="adminFloorStage" class="floor-stage" style="cursor:crosshair;">
            <span class="floor-landmark" style="top:10px;left:12px;">Pintu Masuk &amp; Kasir</span>
            <span class="floor-landmark" style="top:10px;right:12px;">Barista Espresso Bar</span>
            <span class="floor-landmark" style="bottom:10px;left:12px;">Jendela / Taman</span>
        </div>
    </div>

    <div class="grid grid-2" style="margin-bottom:1.5rem;">
        <!-- Form Tambah Ruangan -->
        <div class="card">
            <h2 class="card-title">Tambah Ruangan (Space) Baru</h2>
            <form action="<?= Response::e(Response::url('/admin/ruangan')) ?>" method="POST">
                <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nama Ruangan</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Rooftop Terrace" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kategori Ruangan</label>
                        <select name="category" class="form-control" required>
                            <option value="Indoor">Indoor</option>
                            <option value="Outdoor">Outdoor</option>
                            <option value="Private Room">Private Room</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi Ruangan</label>
                    <input type="text" name="description" class="form-control" placeholder="Fasilitas dan suasana ruangan...">
                </div>
                <button type="submit" class="btn btn-dark">Simpan Ruangan Baru</button>
            </form>
        </div>

        <!-- Form Tambah Meja (S2-1-a) -->
        <div class="card">
            <h2 class="card-title">Entri Meja Baru pada Denah (S2-1-a)</h2>
            <form action="<?= Response::e(Response::url('/admin/meja')) ?>" method="POST">
                <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Ruangan</label>
                        <select name="room_id" id="newTableRoom" class="form-control" required>
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?= (int) $r['id'] ?>"><?= Response::e($r['name']) ?> (<?= Response::e($r['category']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kode Meja (Otomatis / Custom)</label>
                        <input type="text" name="table_code" id="newTableCode" class="form-control"
                               value="<?= Response::e(reset($suggestedCodes) ?: 'IN-07') ?>" required>
                    </div>
                </div>
                <div class="grid grid-4" style="gap:0.6rem;">
                    <div class="form-group">
                        <label class="form-label">Kapasitas</label>
                        <input type="number" name="capacity" class="form-control" value="4" min="1" max="20" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Posisi X (%)</label>
                        <input type="number" id="newTablePosX" name="pos_x" class="form-control" value="50" min="8" max="92" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Posisi Y (%)</label>
                        <input type="number" id="newTablePosY" name="pos_y" class="form-control" value="50" min="12" max="88" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bentuk</label>
                        <select name="shape" class="form-control">
                            <option value="rect">Persegi</option>
                            <option value="round">Bulat</option>
                            <option value="vip">VIP</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Biaya Reservasi (Rp)</label>
                        <input type="number" name="reservation_fee" class="form-control" value="0" min="0" step="5000">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Awal</label>
                        <select name="status" class="form-control">
                            <option value="Tersedia">Tersedia</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Tambah Meja ke Denah</button>
            </form>
        </div>
    </div>

    <!-- Daftar Ruangan -->
    <div class="card" style="margin-bottom:1.5rem;">
        <h2 class="card-title">Daftar Ruangan Terdaftar</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Ruangan</th>
                        <th>Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jumlah Meja</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $r): ?>
                        <tr>
                            <td><strong><?= Response::e($r['name']) ?></strong></td>
                            <td><span class="badge badge-info"><?= Response::e($r['category']) ?></span></td>
                            <td><?= Response::e($r['description']) ?></td>
                            <td><?= (int) $r['total_tables'] ?> meja</td>
                            <td>
                                <form action="<?= Response::e(Response::url('/admin/ruangan/' . (int) $r['id'] . '/hapus')) ?>" method="POST" onsubmit="return confirm('Yakin ingin menghapus ruangan ini?');">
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

    <!-- Daftar & Update Meja (S2-1-b & S2-1-c) -->
    <div class="card">
        <h2 class="card-title">Daftar Meja &amp; Update Status Real-Time (S2-1-b / S2-1-c)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode Meja</th>
                        <th>Ruangan</th>
                        <th>Kapasitas</th>
                        <th>Koordinat (X, Y)</th>
                        <th>Biaya (Rp)</th>
                        <th>Status Ketersediaan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tables as $t): ?>
                        <tr data-table-row="<?= (int) $t['id'] ?>">
                            <td><strong><?= Response::e($t['table_code']) ?></strong> <span style="font-size:0.75rem;color:var(--muted);">(<?= Response::e($t['shape']) ?>)</span></td>
                            <td><?= Response::e($t['room_name']) ?></td>
                            <form action="<?= Response::e(Response::url('/admin/meja/' . (int) $t['id'] . '/update')) ?>" method="POST">
                                <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
                                <td><input type="number" name="capacity" value="<?= (int) $t['capacity'] ?>" min="1" max="20" class="form-control" style="width:72px;padding:0.32rem 0.5rem;"></td>
                                <td style="white-space:nowrap;">
                                    <input type="number" name="pos_x" value="<?= (int) $t['pos_x'] ?>" min="8" max="92" class="form-control" style="width:62px;display:inline-block;padding:0.32rem 0.4rem;"> ,
                                    <input type="number" name="pos_y" value="<?= (int) $t['pos_y'] ?>" min="12" max="88" class="form-control" style="width:62px;display:inline-block;padding:0.32rem 0.4rem;">
                                </td>
                                <td><input type="number" name="reservation_fee" value="<?= (int) $t['reservation_fee'] ?>" min="0" step="5000" class="form-control" style="width:95px;padding:0.32rem 0.5rem;"></td>
                                <td>
                                    <select name="status" class="form-control" style="width:130px;padding:0.32rem 0.5rem;">
                                        <?php foreach (['Tersedia', 'Tereservasi', 'Terisi', 'Nonaktif'] as $st): ?>
                                            <option value="<?= Response::e($st) ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= Response::e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td style="white-space:nowrap;">
                                    <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                            </form>
                                    <form action="<?= Response::e(Response::url('/admin/meja/' . (int) $t['id'] . '/hapus')) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Hapus meja <?= Response::e($t['table_code']) ?>?');">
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
</div>

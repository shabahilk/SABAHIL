<?php

use App\Core\Response;

$tablesJson = json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Reservasi Meja &amp; Pemesanan Menu</h1>
        <p class="page-subtitle">Tentukan jadwal kunjungan, pilih meja melalui denah interaktif real-time, tambahkan menu, dan selesaikan pembayaran.</p>
    </div>
</div>

<div class="stepper">
    <div class="step-pill active"><span class="step-num">1</span><span>Pilih Jadwal Kunjungan</span></div>
    <div class="step-pill active"><span class="step-num">2</span><span>Pilih Meja di Denah</span></div>
    <div class="step-pill active"><span class="step-num">3</span><span>Pilih Menu Café</span></div>
    <div class="step-pill active"><span class="step-num">4</span><span>Booking Summary &amp; Bayar</span></div>
</div>

<?php if (!$user): ?>
    <div class="alert alert-info">
        Anda sedang melihat pratinjau denah meja. Untuk mengirim reservasi, silakan <a href="<?= Response::e(Response::url('/login')) ?>" style="font-weight:700;text-decoration:underline;">Masuk</a> atau <a href="<?= Response::e(Response::url('/register')) ?>" style="font-weight:700;text-decoration:underline;">Daftar Akun Pelanggan</a> terlebih dahulu.
    </div>
<?php elseif ($user['role'] !== 'customer'): ?>
    <div class="alert alert-info">
        Anda sedang login sebagai <strong><?= Response::e($user['role']) ?></strong>. Hanya akun Pelanggan yang dapat membuat transaksi reservasi.
    </div>
<?php endif; ?>

<form id="bookingForm" action="<?= Response::e(Response::url('/reservasi')) ?>" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
    <input type="hidden" name="table_id" id="selectedTableId" value="">

    <div id="reserveApp"
         class="reserve-layout"
         data-room-id="<?= $selectedRoomId > 0 ? (int) $selectedRoomId : 'all' ?>"
         data-tables="<?= Response::e($tablesJson) ?>">

        <div style="display:grid;gap:1.25rem;">
            <!-- Step 1 -->
            <div class="card">
                <h2 class="card-title">1. Pilih Tanggal, Jam &amp; Jumlah Tamu</h2>
                <div class="grid grid-3">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label" for="visitDateInput">Tanggal Kunjungan</label>
                        <input type="date" id="visitDateInput" name="visit_date" class="form-control"
                               value="<?= Response::e($selectedDate) ?>" min="<?= Response::e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label" for="visitTimeInput">Jam Kunjungan (Durasi 2 Jam)</label>
                        <select id="visitTimeInput" name="visit_time" class="form-control" required>
                            <?php foreach ($timeSlots as $slot): ?>
                                <option value="<?= Response::e($slot) ?>" <?= $selectedTime === $slot ? 'selected' : '' ?>><?= Response::e($slot) ?> WIB</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label" for="guestCountInput">Jumlah Pengunjung</label>
                        <input type="number" id="guestCountInput" name="guest_count" class="form-control"
                               value="<?= (int) $selectedGuests ?>" min="1" max="12" required>
                    </div>
                </div>
            </div>

            <!-- Step 2 -->
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.75rem;">
                    <h2 class="card-title" style="margin:0;">2. Pilih Meja pada Denah Interaktif</h2>
                    <span style="font-size:0.8rem;color:var(--muted);">Status meja otomatis sinkron dengan jadwal pilihan Anda</span>
                </div>

                <div class="floor-tabs">
                    <button type="button" class="floor-tab <?= $selectedRoomId === 0 ? 'active' : '' ?>" data-room="all">Semua Ruangan</button>
                    <?php foreach ($rooms as $room): ?>
                        <button type="button" class="floor-tab <?= $selectedRoomId === (int) $room['id'] ? 'active' : '' ?>" data-room="<?= (int) $room['id'] ?>">
                            <?= Response::e($room['name']) ?> (<?= Response::e($room['category']) ?>)
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="floor-legend">
                    <span class="legend-item"><span class="dot dot-avail"></span> Tersedia</span>
                    <span class="legend-item"><span class="dot dot-sel"></span> Pilihan Anda</span>
                    <span class="legend-item"><span class="dot dot-res"></span> Tereservasi</span>
                    <span class="legend-item"><span class="dot dot-occ"></span> Terisi</span>
                    <span class="legend-item"><span class="dot dot-off"></span> Nonaktif</span>
                </div>

                <div id="floorStage" class="floor-stage">
                    <span class="floor-landmark" style="top:10px;left:12px;">Pintu Masuk &amp; Kasir</span>
                    <span class="floor-landmark" style="top:10px;right:12px;">Barista Espresso Bar</span>
                    <span class="floor-landmark" style="bottom:10px;left:12px;">Jendela / Taman</span>
                </div>
                <p style="font-size:0.8rem;color:var(--muted);margin:0.65rem 0 0;">
                    * Meja Private Room memiliki biaya reservasi ruang privat. Meja reguler gratis atau deposit ringan yang masuk dalam Booking Summary.
                </p>
            </div>

            <!-- Step 3 -->
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.6rem;margin-bottom:0.8rem;">
                    <h2 class="card-title" style="margin:0;">3. Pesan Menu Makanan &amp; Minuman (Opsional)</h2>
                    <input type="text" id="menuLiveSearch" class="form-control" style="max-width:220px;padding:0.42rem 0.75rem;" placeholder="Cari menu cepat...">
                </div>

                <div class="floor-tabs" style="margin-bottom:0.85rem;">
                    <?php foreach (['Semua', 'Minuman', 'Makanan', 'Dessert'] as $cat): ?>
                        <button type="button" class="floor-tab <?= $cat === 'Semua' ? 'active' : '' ?>" data-menu-cat="<?= Response::e($cat) ?>"><?= Response::e($cat) ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="grid grid-2">
                    <?php foreach ($menus as $menu): ?>
                        <?php $avail = $menu['status'] === 'Tersedia' && (int) $menu['stock'] > 0; ?>
                        <div class="menu-card menu-select-card"
                             data-category="<?= Response::e($menu['category']) ?>"
                             data-menu-id="<?= (int) $menu['id'] ?>"
                             data-menu-name="<?= Response::e($menu['name']) ?>"
                             data-menu-price="<?= (int) $menu['price'] ?>"
                             data-menu-stock="<?= (int) $menu['stock'] ?>"
                             style="<?= $avail ? '' : 'opacity:0.55;' ?>">
                            <img src="<?= Response::e(Response::url($menu['image_url'] ?: '/assets/img/menu-coffee.svg')) ?>" alt="<?= Response::e($menu['name']) ?>" class="menu-thumb">
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:700;font-size:0.9rem;color:var(--espresso);"><?= Response::e($menu['name']) ?></div>
                                <div style="font-size:0.75rem;color:var(--muted);"><?= Response::e($menu['category']) ?> • Stok: <?= (int) $menu['stock'] ?></div>
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0.45rem;">
                                    <strong style="color:var(--caramel);font-size:0.9rem;"><?= Response::rupiah((int) $menu['price']) ?></strong>
                                    <?php if ($avail): ?>
                                        <div class="qty-control">
                                            <button type="button" class="qty-btn qty-minus">-</button>
                                            <span class="qty-val">0</span>
                                            <button type="button" class="qty-btn qty-plus">+</button>
                                            <input type="hidden" class="qty-input" name="items[<?= (int) $menu['id'] ?>]" value="0">
                                        </div>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Habis</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Step 4 -->
        <aside class="card sticky-summary">
            <h2 class="card-title">4. Booking Summary &amp; Pembayaran</h2>

            <div style="background:var(--surface-alt);padding:0.85rem;border-radius:12px;margin-bottom:1rem;">
                <div style="font-size:0.78rem;color:var(--muted);font-weight:600;">Meja Terpilih</div>
                <div id="selectedTableSummary" style="margin-top:0.2rem;font-size:0.92rem;">Belum ada meja dipilih</div>
            </div>

            <div style="margin-bottom:1rem;">
                <div style="font-size:0.82rem;font-weight:700;color:var(--espresso);margin-bottom:0.4rem;">Rincian Menu</div>
                <div id="summaryItemsList"></div>
            </div>

            <div style="border-top:1px solid var(--border);padding-top:0.75rem;margin-bottom:1rem;display:grid;gap:0.35rem;font-size:0.9rem;">
                <div style="display:flex;justify-content:space-between;">
                    <span>Biaya Reservasi Meja</span>
                    <strong id="summaryTableFee">Rp 0</strong>
                </div>
                <div style="display:flex;justify-content:space-between;">
                    <span>Subtotal Menu</span>
                    <strong id="summaryMenuSubtotal">Rp 0</strong>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:1.12rem;color:var(--espresso);padding-top:0.45rem;border-top:1px dashed var(--border);">
                    <strong>Total Tagihan</strong>
                    <strong id="summaryTotalAmount" style="color:var(--caramel);">Rp 0</strong>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="notes">Catatan Tambahan (Opsional)</label>
                <textarea id="notes" name="notes" class="form-control" rows="2" placeholder="Contoh: Dekat colokan listrik, tanpa gula, dll."></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Metode Pembayaran</label>
                <div style="display:grid;gap:0.5rem;">
                    <label style="display:flex;align-items:center;gap:0.55rem;padding:0.65rem;border:1px solid var(--border);border-radius:10px;cursor:pointer;">
                        <input type="radio" name="payment_method" value="Transfer Bank" checked>
                        <div>
                            <strong style="font-size:0.88rem;display:block;">Transfer Bank</strong>
                            <span style="font-size:0.76rem;color:var(--muted);">Unggah bukti bayar untuk diverifikasi Admin</span>
                        </div>
                    </label>
                    <label style="display:flex;align-items:center;gap:0.55rem;padding:0.65rem;border:1px solid var(--border);border-radius:10px;cursor:pointer;">
                        <input type="radio" name="payment_method" value="Cash On Site">
                        <div>
                            <strong style="font-size:0.88rem;display:block;">Bayar Langsung di Café (Cash On Site)</strong>
                            <span style="font-size:0.76rem;color:var(--muted);">Dibayar di kasir saat kedatangan</span>
                        </div>
                    </label>
                </div>
            </div>

            <div id="transferProofBox" class="form-group" style="background:var(--surface-alt);padding:0.8rem;border-radius:10px;">
                <div style="font-size:0.8rem;color:var(--espresso);margin-bottom:0.45rem;">
                    <strong>Rekening Tujuan Café Hub:</strong><br>
                    BCA <strong>1234-5678-90</strong> a.n. <strong>PT Café Hub Indonesia</strong>
                </div>
                <label class="form-label" for="proofFileInput">Unggah Bukti Transfer (JPG/PNG/PDF)</label>
                <input type="file" id="proofFileInput" name="proof_file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
            </div>

            <?php if ($user && $user['role'] === 'customer'): ?>
                <button type="submit" class="btn btn-primary" style="width:100%;padding:0.8rem;">Konfirmasi &amp; Kirim Reservasi</button>
            <?php else: ?>
                <a href="<?= Response::e(Response::url('/login')) ?>" class="btn btn-dark" style="width:100%;padding:0.8rem;">Masuk untuk Menyelesaikan Reservasi</a>
            <?php endif; ?>
        </aside>
    </div>
</form>

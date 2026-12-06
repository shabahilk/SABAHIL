<?php

use App\Core\Response;
?>
<div style="max-width:520px;margin:1.5rem auto;">
    <div class="card">
        <div style="text-align:center;margin-bottom:1.25rem;">
            <h1 style="margin:0;font-size:1.45rem;color:var(--espresso);">Daftar Akun Pelanggan</h1>
            <p style="margin:0.25rem 0 0;color:var(--muted);font-size:0.9rem;">Buat akun CAFÉ HUB untuk memesan meja dan menu secara terintegrasi.</p>
        </div>

        <form action="<?= Response::e(Response::url('/register')) ?>" method="POST">
            <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
            <div class="form-group">
                <label class="form-label" for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="Nama lengkap Anda" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Nomor HP / WhatsApp</label>
                    <input type="text" id="phone" name="phone" class="form-control" placeholder="0812xxxxxxxx" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="address">Alamat</label>
                <input type="text" id="address" name="address" class="form-control" placeholder="Alamat domisili">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="password">Kata Sandi (min. 6 karakter)</label>
                    <input type="password" id="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="6" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Daftar &amp; Mulai Reservasi</button>
        </form>

        <p style="text-align:center;font-size:0.88rem;color:var(--muted);margin:1rem 0 0;">
            Sudah memiliki akun? <a href="<?= Response::e(Response::url('/login')) ?>" style="color:var(--caramel);font-weight:700;">Masuk di sini</a>
        </p>
    </div>
</div>

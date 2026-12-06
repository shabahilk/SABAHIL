<?php

use App\Core\Response;
?>
<div class="auth-shell">
    <div class="card">
        <div style="text-align:center;margin-bottom:1.35rem;">
            <div class="brand-badge" style="width:52px;height:52px;margin:0 auto 0.7rem;font-size:1.3rem;">CH</div>
            <h1 style="margin:0;font-size:1.5rem;color:var(--espresso);">Masuk ke CAFÉ HUB</h1>
            <p style="margin:0.25rem 0 0;color:var(--muted);font-size:0.9rem;">Silakan masuk menggunakan akun Pelanggan, Admin/Kasir, atau Pemilik Café.</p>
        </div>

        <form action="<?= Response::e(Response::url('/login')) ?>" method="POST">
            <input type="hidden" name="_csrf" value="<?= Response::e($csrfToken) ?>">
            <div class="form-group">
                <label class="form-label" for="email">Alamat Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="contoh@cafehub.test" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:0.4rem;padding:0.72rem;">Masuk Sekarang</button>
        </form>

        <p style="text-align:center;font-size:0.88rem;color:var(--muted);margin:1.1rem 0 0;">
            Belum punya akun pelanggan? <a href="<?= Response::e(Response::url('/register')) ?>" style="color:var(--caramel);font-weight:700;">Buat Akun Baru</a>
        </p>
    </div>

    <div class="card" style="margin-top:1rem;background:var(--surface-alt);">
        <div style="font-size:0.82rem;font-weight:700;color:var(--espresso);margin-bottom:0.55rem;">Klik untuk Isi Cepat Akun Demo (3 Peran Stakeholder):</div>
        <div style="display:grid;gap:0.45rem;">
            <button type="button" class="demo-btn" onclick="fillDemoLogin('pelanggan@cafehub.test', 'user123')">
                <span><strong>Pelanggan (S3)</strong> — <code>pelanggan@cafehub.test</code></span>
                <span class="badge badge-info">Isi Akun</span>
            </button>
            <button type="button" class="demo-btn" onclick="fillDemoLogin('admin@cafehub.test', 'admin123')">
                <span><strong>Admin / Kasir (S2)</strong> — <code>admin@cafehub.test</code></span>
                <span class="badge badge-warn">Isi Akun</span>
            </button>
            <button type="button" class="demo-btn" onclick="fillDemoLogin('owner@cafehub.test', 'owner123')">
                <span><strong>Pemilik Café (S1)</strong> — <code>owner@cafehub.test</code></span>
                <span class="badge badge-success">Isi Akun</span>
            </button>
        </div>
    </div>
</div>

<?php

use App\Core\Response;
?>
<div class="card" style="text-align:center;padding:3rem 1.5rem;max-width:540px;margin:2rem auto;">
    <h1 style="font-size:2.5rem;margin:0;color:var(--caramel);">404</h1>
    <h2 style="margin:0.5rem 0;">Halaman Tidak Ditemukan</h2>
    <p style="color:var(--muted);margin-bottom:1.5rem;">Maaf, halaman yang Anda tuju tidak tersedia di sistem CAFÉ HUB.</p>
    <a href="<?= Response::e(Response::url('/')) ?>" class="btn btn-primary">Kembali ke Beranda</a>
</div>

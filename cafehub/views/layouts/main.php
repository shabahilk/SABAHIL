<?php

use App\Core\Response;

$user = $currentUser ?? null;
$path = $currentPath ?? '/';
$base = $basePath ?? Response::basePath();
$isBackoffice = $user && in_array($user['role'], ['admin', 'owner'], true);

$cssVer = @filemtime(dirname(__DIR__, 2) . '/public/assets/css/app.css') ?: time();
$jsVer = @filemtime(dirname(__DIR__, 2) . '/public/assets/js/app.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Response::e($pageTitle ?? 'CAFÉ HUB') ?></title>
    <link rel="stylesheet" href="<?= Response::e(Response::url('/assets/css/app.css')) ?>?v=<?= (int) $cssVer ?>">
    <script>window.CAFEHUB_BASE = <?= json_encode($base, JSON_UNESCAPED_SLASHES) ?>;</script>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner" style="<?= $isBackoffice ? 'max-width:100%;padding-left:1.5rem;padding-right:1.5rem;' : '' ?>">
        <a href="<?= Response::e(Response::url($user ? ($user['role'] === 'admin' ? '/admin' : ($user['role'] === 'owner' ? '/owner' : '/')) : '/')) ?>" class="brand">
            <span class="brand-badge">CH</span>
            <span>CAFÉ HUB</span>
        </a>

        <?php if (!$isBackoffice): ?>
            <button type="button" class="mobile-toggle" id="mobileMenuToggle">Menu ☰</button>
            <nav class="nav-links" id="mainNavLinks">
                <a href="<?= Response::e(Response::url('/')) ?>" class="nav-link <?= $path === '/' ? 'active' : '' ?>">Beranda</a>
                <a href="<?= Response::e(Response::url('/reservasi')) ?>" class="nav-link <?= $path === '/reservasi' ? 'active' : '' ?>">Reservasi &amp; Denah</a>
                <a href="<?= Response::e(Response::url('/menu')) ?>" class="nav-link <?= $path === '/menu' ? 'active' : '' ?>">Katalog Menu</a>
                <?php if ($user): ?>
                    <a href="<?= Response::e(Response::url('/riwayat')) ?>" class="nav-link <?= str_starts_with($path, '/riwayat') ? 'active' : '' ?>">Riwayat &amp; Pembatalan</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

        <div class="nav-user">
            <?php if ($user): ?>
                <span class="role-pill"><?= Response::e($user['role'] === 'customer' ? 'Pelanggan' : ($user['role'] === 'admin' ? 'Admin/Kasir' : 'Pemilik')) ?></span>
                <span style="font-size:0.86rem;font-weight:600;"><?= Response::e($user['name']) ?></span>
                <form action="<?= Response::e(Response::url('/logout')) ?>" method="POST" style="margin:0;">
                    <button type="submit" class="btn btn-sm btn-outline" style="background:transparent;color:#FAF6F1;border-color:rgba(255,255,255,0.28);">Keluar</button>
                </form>
            <?php else: ?>
                <a href="<?= Response::e(Response::url('/login')) ?>" class="btn btn-sm btn-outline" style="background:transparent;color:#FAF6F1;border-color:rgba(255,255,255,0.28);">Masuk</a>
                <a href="<?= Response::e(Response::url('/register')) ?>" class="btn btn-sm btn-primary">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if ($isBackoffice): ?>
    <div class="dashboard-shell">
        <aside class="sidebar no-print">
            <div>
                <div class="sidebar-section-label"><?= $user['role'] === 'admin' ? 'Operasional Admin' : 'Portal Pemilik' ?></div>
                <nav class="sidebar-nav">
                    <?php if ($user['role'] === 'admin'): ?>
                        <a href="<?= Response::e(Response::url('/admin')) ?>" class="sidebar-link <?= $path === '/admin' ? 'active' : '' ?>">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span>Dasbor Admin</span>
                        </a>
                        <a href="<?= Response::e(Response::url('/admin/reservasi')) ?>" class="sidebar-link <?= $path === '/admin/reservasi' ? 'active' : '' ?>">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <span>Reservasi &amp; Batal</span>
                        </a>
                        <a href="<?= Response::e(Response::url('/admin/pembayaran')) ?>" class="sidebar-link <?= $path === '/admin/pembayaran' ? 'active' : '' ?>">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                            <span>Pembayaran</span>
                        </a>
                        <a href="<?= Response::e(Response::url('/admin/ruangan')) ?>" class="sidebar-link <?= $path === '/admin/ruangan' ? 'active' : '' ?>">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            <span>Ruangan &amp; Meja</span>
                        </a>
                        <a href="<?= Response::e(Response::url('/admin/menu')) ?>" class="sidebar-link <?= $path === '/admin/menu' ? 'active' : '' ?>">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/></svg>
                            <span>Katalog Menu</span>
                        </a>
                        <a href="<?= Response::e(Response::url('/admin/audit')) ?>" class="sidebar-link <?= $path === '/admin/audit' ? 'active' : '' ?>">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            <span>Audit Log</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= Response::e(Response::url('/owner')) ?>" class="sidebar-link <?= str_starts_with($path, '/owner') ? 'active' : '' ?>">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            <span>Laporan Operasional</span>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
            <div style="font-size:0.75rem;color:#B49A89;padding:0.75rem;border-top:1px solid rgba(255,255,255,0.08);">
                <strong>CAFÉ HUB v1.0</strong><br>
                Mode <?= $user['role'] === 'admin' ? 'Admin &amp; Kasir' : 'Manajemen Pemilik' ?>
            </div>
        </aside>

        <main class="main-panel">
            <?php if (!empty($flashSuccess)): ?>
                <div class="alert alert-success alert-auto-hide">✓ <?= Response::e($flashSuccess) ?></div>
            <?php endif; ?>
            <?php if (!empty($flashError)): ?>
                <div class="alert alert-error">⚠ <?= Response::e($flashError) ?></div>
            <?php endif; ?>

            <?= $content ?? '' ?>
        </main>
    </div>
<?php else: ?>
    <main class="container">
        <?php if (!empty($flashSuccess)): ?>
            <div class="alert alert-success alert-auto-hide">✓ <?= Response::e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if (!empty($flashError)): ?>
            <div class="alert alert-error">⚠ <?= Response::e($flashError) ?></div>
        <?php endif; ?>

        <?= $content ?? '' ?>
    </main>
<?php endif; ?>

<footer class="footer no-print">
    <strong>CAFÉ HUB</strong> — Sistem Informasi Reservasi Meja, Tata Letak Ruangan &amp; Pemesanan Menu Café Terintegrasi.
</footer>

<script src="<?= Response::e(Response::url('/assets/js/app.js')) ?>?v=<?= (int) $jsVer ?>"></script>
</body>
</html>

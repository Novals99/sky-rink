<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Sistem Informasi Manajemen Ice Skating Arena') ?></title>
    <link href="<?= base_url('assets/css/fonts.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/arena.css') ?>" rel="stylesheet">
</head>
<body>
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>
<?php
$currentUser = session('current_user');
$role        = $currentUser['role'] ?? ($guestHeaderRole ?? 'Guest');
$activeTab   = $activeTab ?? '';

$isCustomer = $currentUser && $role === 'Customer';
$isInternal = $currentUser && $role !== 'Customer';

$roleTabs = match ($role) {
    'Customer' => [
        ['key' => 'jadwal',     'label' => 'Jadwal sesi',           'url' => '/customer/jadwal',     'icon' => 'bi-calendar3'],
        ['key' => 'pembayaran', 'label' => 'Pembayaran & e-ticket', 'url' => '/customer/pembayaran', 'icon' => 'bi-ticket-perforated'],
    ],
    'Kasir' => [
        ['key' => 'pembayaran', 'label' => 'Pembayaran & e-ticket', 'url' => '/kasir/pembayaran', 'icon' => 'bi-credit-card'],
        ['key' => 'walkin',     'label' => 'Transaksi walk-in',     'url' => '/kasir/walkin',     'icon' => 'bi-person-plus'],
    ],
    'Rink Operator' => [
        ['key' => 'validasi',   'label' => 'Validasi e-ticket',     'url' => '/rink-operator/validasi', 'icon' => 'bi-qr-code-scan'],
        ['key' => 'sepatu',     'label' => 'Pencatatan sepatu',     'url' => '/rink-operator/sepatu',   'icon' => 'bi-box-seam'],
    ],
    'SPV Operasional' => [
        ['key' => 'rekap',      'label' => 'Rekap transaksi harian', 'url' => '/spv-operasional/rekap', 'icon' => 'bi-clipboard-check'],
    ],
    'Manager' => [
        ['key' => 'jadwal',     'label' => 'Jadwal & kuota',        'url' => '/manager/jadwal',     'icon' => 'bi-calendar-range'],
        ['key' => 'pengguna',   'label' => 'Akun pengguna',         'url' => '/manager/pengguna',   'icon' => 'bi-people'],
        ['key' => 'harga',      'label' => 'Harga tiket',           'url' => '/manager/harga',      'icon' => 'bi-tag'],
        ['key' => 'inventaris', 'label' => 'Inventaris',            'url' => '/manager/inventaris', 'icon' => 'bi-boxes'],
        ['key' => 'laporan',    'label' => 'Laporan',               'url' => '/manager/laporan',    'icon' => 'bi-file-earmark-bar-graph'],
    ],
    'Owner' => [
        ['key' => 'laporan',    'label' => 'Dashboard laporan',     'url' => '/owner/laporan', 'icon' => 'bi-graph-up-arrow'],
    ],
    default => [],
};

$initials = '';
if ($currentUser && ! empty($currentUser['name'])) {
    $parts = explode(' ', trim($currentUser['name']));
    $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}
?>

<?php if ($isInternal): ?>
<!-- =======================================================================
     INTERNAL ENTERPRISE SHELL (Kasir, Rink Operator, SPV, Manager, Owner)
     ======================================================================= -->
<div class="app-shell">
    <!-- Fixed Desktop Sidebar -->
    <aside class="app-sidebar no-print" aria-label="Menu Utama">
        <a href="<?= esc(\App\Libraries\ArenaRepository::roleHomeRoute($role)) ?>" class="sidebar-brand">
            <span class="brand-mark"><i class="bi bi-snow2" aria-hidden="true"></i></span>
            <span class="brand-text-wrap">
                <span class="brand-name">Skyrink Arena</span>
                <span class="brand-sub">Management System</span>
            </span>
        </a>

        <nav class="sidebar-nav" aria-label="Navigasi <?= esc($role) ?>">
            <div class="sidebar-group-label"><?= esc($role) ?></div>
            <?php foreach ($roleTabs as $tab): ?>
                <a href="<?= esc($tab['url']) ?>"
                   class="sidebar-link <?= ($activeTab === $tab['key']) ? 'active' : '' ?>"
                   <?= ($activeTab === $tab['key']) ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= esc($tab['icon']) ?>" aria-hidden="true"></i>
                    <span><?= esc($tab['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user-chip">
                <div class="user-avatar-sm" aria-hidden="true"><?= esc($initials ?: 'ST') ?></div>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="text-white fw-semibold small text-truncate"><?= esc($currentUser['name']) ?></div>
                    <div class="sidebar-user-role"><?= esc($role) ?></div>
                </div>
                <form action="/logout" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-light border-0 px-2" title="Keluar" aria-label="Keluar">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start text-bg-dark mobile-sidebar-drawer no-print" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
            <div class="d-flex align-items-center gap-2">
                <span class="brand-mark"><i class="bi bi-snow2" aria-hidden="true"></i></span>
                <span class="fw-bold" id="mobileSidebarLabel">Skyrink Arena</span>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            <div class="sidebar-group-label mb-2"><?= esc($role) ?></div>
            <nav aria-label="Navigasi Mobile <?= esc($role) ?>">
                <?php foreach ($roleTabs as $tab): ?>
                    <a href="<?= esc($tab['url']) ?>"
                       class="sidebar-link <?= ($activeTab === $tab['key']) ? 'active' : '' ?>"
                       <?= ($activeTab === $tab['key']) ? 'aria-current="page"' : '' ?>>
                        <i class="bi <?= esc($tab['icon']) ?>" aria-hidden="true"></i>
                        <span><?= esc($tab['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="mt-auto pt-3 border-top border-secondary border-opacity-25">
                <div class="small fw-semibold text-white"><?= esc($currentUser['name']) ?></div>
                <div class="sidebar-user-role mb-2"><?= esc($role) ?></div>
                <form action="/logout" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-light w-100">
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="app-main-wrap">
        <header class="app-topbar no-print">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-arena-outline btn-sm d-lg-none" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar"
                        aria-controls="mobileSidebar" aria-expanded="false" aria-label="Buka menu navigasi">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
                <div class="topbar-breadcrumb text-truncate">
                    <span class="fw-semibold text-dark d-none d-sm-inline">Ice Skating Arena</span>
                    <i class="bi bi-chevron-right breadcrumb-sep d-none d-sm-inline" aria-hidden="true"></i>
                    <span class="text-truncate"><?= esc($role) ?></span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <span class="topbar-role-badge d-none d-sm-inline-flex">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                    <span class="tnum"><?= esc(date('d M Y')) ?></span>
                </span>
                <form action="/logout" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-arena-outline btn-sm">
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Keluar</span><span class="visually-hidden d-sm-none">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="container-fluid py-4 px-3 px-md-4 flex-grow-1 w-100">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center border-0 shadow-xs mb-3 no-print" role="status" aria-live="polite">
                    <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>
                    <div><?= esc(session()->getFlashdata('success')) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center border-0 shadow-xs mb-3 no-print" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                    <div><?= esc(session()->getFlashdata('error')) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </main>

        <footer class="arena-footer no-print">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>Sistem Informasi Manajemen Ice Skating Arena &mdash; SKY RINK</span>
                <span class="small">Mode Operasional Database Relasional</span>
            </div>
        </footer>
    </div>
</div>

<?php else: ?>
<!-- =======================================================================
     CUSTOMER & AUTH EXPERIENCE SHELL
     ======================================================================= -->
<header class="customer-topbar no-print">
    <div class="container-fluid px-3 px-md-4 d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <?php if ($isCustomer && ! empty($roleTabs)): ?>
                <button class="btn btn-arena-outline btn-sm d-md-none flex-shrink-0" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#customerMobileNav"
                        aria-controls="customerMobileNav" aria-expanded="false" aria-label="Buka menu navigasi pelanggan">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
            <?php endif; ?>
            <a href="<?= $isCustomer ? '/customer/jadwal' : '/login' ?>" class="customer-brand text-truncate">
                <span class="brand-mark"><i class="bi bi-snow2" aria-hidden="true"></i></span>
                <span class="text-truncate">Ice Skating Arena</span>
            </a>
        </div>

        <?php if ($isCustomer && ! empty($roleTabs)): ?>
            <nav class="d-none d-md-flex align-items-center gap-1" aria-label="Navigasi Pelanggan">
                <?php foreach ($roleTabs as $tab): ?>
                    <a href="<?= esc($tab['url']) ?>"
                       class="customer-nav-link <?= ($activeTab === $tab['key']) ? 'active' : '' ?>"
                       <?= ($activeTab === $tab['key']) ? 'aria-current="page"' : '' ?>>
                        <i class="bi <?= esc($tab['icon']) ?>" aria-hidden="true"></i>
                        <span><?= esc($tab['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <?php if ($isCustomer): ?>
                <span class="topbar-role-badge d-none d-lg-inline-flex">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span><?= esc($currentUser['name']) ?></span>
                </span>
                <form action="/logout" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-arena-outline btn-sm">
                        <i class="bi bi-box-arrow-right me-md-1" aria-hidden="true"></i><span class="d-none d-md-inline">Keluar</span><span class="visually-hidden d-md-none">Keluar</span>
                    </button>
                </form>
            <?php else: ?>
                <span class="small text-secondary d-none d-md-inline">Sistem Informasi Manajemen Ice Skating Arena</span>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if ($isCustomer && ! empty($roleTabs)): ?>
<!-- Customer Mobile Offcanvas Navigation (<768px, F-21) -->
<div class="offcanvas offcanvas-start customer-mobile-drawer no-print" tabindex="-1" id="customerMobileNav" aria-labelledby="customerMobileNavLabel">
    <div class="offcanvas-header border-bottom">
        <div class="d-flex align-items-center gap-2">
            <span class="brand-mark"><i class="bi bi-snow2" aria-hidden="true"></i></span>
            <span class="fw-bold text-dark" id="customerMobileNavLabel">Menu Pelanggan</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-3">
        <div class="mb-3 pb-3 border-bottom d-flex align-items-center gap-2">
            <i class="bi bi-person-circle fs-4 text-primary" aria-hidden="true"></i>
            <div class="overflow-hidden">
                <div class="fw-semibold text-dark text-truncate"><?= esc($currentUser['name']) ?></div>
                <div class="small text-secondary">Pelanggan Arena</div>
            </div>
        </div>
        <nav class="d-grid gap-1" aria-label="Navigasi Mobile Pelanggan">
            <?php foreach ($roleTabs as $tab): ?>
                <a href="<?= esc($tab['url']) ?>"
                   class="customer-nav-link <?= ($activeTab === $tab['key']) ? 'active' : '' ?>"
                   <?= ($activeTab === $tab['key']) ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= esc($tab['icon']) ?>" aria-hidden="true"></i>
                    <span><?= esc($tab['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="mt-auto pt-3 border-top">
            <form action="/logout" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-arena-outline w-100">
                    <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Keluar
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<main id="main-content" tabindex="-1" class="container-fluid py-4 px-3 px-md-4 flex-grow-1 w-100">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center border-0 shadow-xs mb-3 no-print" role="status" aria-live="polite">
            <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>
            <div><?= esc(session()->getFlashdata('success')) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center border-0 shadow-xs mb-3 no-print" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
            <div><?= esc(session()->getFlashdata('error')) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
        </div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<footer class="arena-footer no-print">
    <div class="container-fluid px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Ice Skating Arena &mdash; SKY RINK</span>
        <span class="small">Pembayaran dicatat secara internal (tanpa payment gateway pihak ketiga).</span>
    </div>
</footer>
<?php endif; ?>

<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>

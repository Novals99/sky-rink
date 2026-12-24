<?php
$homeUrl = '/';
try {
    if (function_exists('session')) {
        $user = session('current_user');
        if (is_array($user) && ! empty($user['role']) && class_exists(\App\Libraries\ArenaRepository::class)) {
            $homeUrl = \App\Libraries\ArenaRepository::roleHomeRoute((string) $user['role']);
        }
    }
} catch (\Throwable $e) {
    $homeUrl = '/';
}
$cssUrl = function_exists('base_url') ? base_url('assets/css/error-page.css') : '/assets/css/error-page.css';
$fontUrl = function_exists('base_url') ? base_url('assets/css/fonts.css') : '/assets/css/fonts.css';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>404 — Halaman Tidak Ditemukan | SKY RINK</title>
    <link href="<?= esc($fontUrl) ?>" rel="stylesheet">
    <link href="<?= esc($cssUrl) ?>" rel="stylesheet">
</head>
<body>
    <header class="err-topbar">
        <a href="<?= esc($homeUrl) ?>" class="err-brand">
            <span class="err-mark" aria-hidden="true">SR</span>
            <span>Ice Skating Arena &mdash; SKY RINK</span>
        </a>
    </header>

    <main class="err-main">
        <section class="err-card" aria-labelledby="err-title-404">
            <div class="err-code">Kesalahan 404</div>
            <h1 id="err-title-404" class="err-title">Halaman Tidak Ditemukan</h1>
            <p class="err-desc">
                Maaf, halaman atau alamat yang Anda tuju tidak tersedia, telah dipindahkan, atau sudah tidak berlaku.
            </p>
            <div class="err-actions">
                <a href="<?= esc($homeUrl) ?>" class="err-btn">Kembali ke Beranda</a>
                <a href="/login" class="err-btn err-btn-outline">Portal Login</a>
            </div>
        </section>
    </main>

    <footer class="err-foot">
        Sistem Informasi Manajemen Ice Skating Arena &mdash; SKY RINK
    </footer>
</body>
</html>

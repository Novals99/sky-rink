<?php
$homeUrl = '/';
$cssUrl  = function_exists('base_url') ? base_url('assets/css/error-page.css') : '/assets/css/error-page.css';
$fontUrl = function_exists('base_url') ? base_url('assets/css/fonts.css') : '/assets/css/fonts.css';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>500 — Terjadi Kesalahan Server | SKY RINK</title>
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
        <section class="err-card" aria-labelledby="err-title-500">
            <div class="err-code err-code-danger">Kesalahan 500</div>
            <h1 id="err-title-500" class="err-title">Terjadi Kesalahan pada Server</h1>
            <p class="err-desc">
                Sistem sedang mengalami kendala teknis sementara dan permintaan Anda belum dapat diproses. Silakan coba kembali beberapa saat lagi.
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

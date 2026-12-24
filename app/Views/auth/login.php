<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="auth-shell">
    <div class="auth-split-card row g-0">
        <!-- Editorial Visual Pane -->
        <div class="col-12 col-lg-5 auth-visual-pane">
            <picture>
                <source type="image/webp"
                        srcset="<?= base_url('assets/img/arena-hero-800.webp') ?> 800w, <?= base_url('assets/img/arena-hero.webp') ?> 1344w"
                        sizes="(max-width: 991px) 100vw, 42vw">
                <img src="<?= base_url('assets/img/arena-hero.jpg') ?>" alt="Arena Ice Skating Skyrink" class="auth-visual-bg" width="1344" height="756">
            </picture>
            <div class="auth-visual-overlay"></div>

            <div class="auth-visual-inner">
                <span class="hero-eyebrow"><i class="bi bi-snow2" aria-hidden="true"></i> Pengunjung Arena</span>
                <h2 class="fw-bold fs-4 text-white mb-2">Selamat Datang di Ice Skating Arena</h2>
                <p class="small hero-subcopy mb-0">
                    Pesan tiket sesi skating, pilih ukuran sepatu, alat bantu, dan kelola e-ticket QR Anda dalam satu portal terpadu.
                </p>
            </div>

            <div class="auth-visual-inner pt-4">
                <div class="d-flex flex-wrap align-items-center gap-3 small hero-subcopy">
                    <div><i class="bi bi-clock me-1 text-info" aria-hidden="true"></i> 5 Sesi Harian</div>
                    <div><i class="bi bi-people me-1 text-info" aria-hidden="true"></i> Kapasitas 250 / Sesi</div>
                </div>
            </div>
        </div>

        <!-- Form Pane -->
        <div class="col-12 col-lg-7 p-4 p-md-5 d-flex align-items-center">
            <div class="auth-form-inner">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h1 class="arena-page-title mb-1">Masuk ke Akun Customer</h1>
                        <p class="arena-page-subtitle">Akses jadwal sesi dan pemesanan tiket online.</p>
                    </div>
                    <a href="/login/internal" class="btn btn-arena-outline btn-sm">
                        <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Login Staf Internal
                    </a>
                </div>

                <form action="/login" method="post" class="mb-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="login_type" value="customer">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username atau Email</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= esc(old('username')) ?>" placeholder="Contoh: andi.customer"
                               autocomplete="username" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Masukkan password Anda" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-arena-dark w-100 py-2">Masuk</button>
                </form>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top pt-3">
                    <span class="small text-secondary">Belum memiliki akun pengunjung?</span>
                    <a href="/register" class="btn btn-arena-outline btn-sm">Registrasi Customer</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

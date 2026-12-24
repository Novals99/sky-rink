<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="auth-shell">
    <div class="auth-split-card row g-0">
        <!-- Editorial Visual Pane -->
        <div class="col-12 col-lg-5 auth-visual-pane">
            <picture>
                <source type="image/webp" srcset="<?= base_url('assets/img/arena-skates.webp') ?>">
                <img src="<?= base_url('assets/img/arena-skates.jpg') ?>" alt="Operasional Skyrink" class="auth-visual-bg" width="864" height="1152">
            </picture>
            <div class="auth-visual-overlay"></div>

            <div class="auth-visual-inner">
                <span class="hero-eyebrow"><i class="bi bi-shield-check" aria-hidden="true"></i> Portal Internal Skyrink</span>
                <h2 class="fw-bold fs-4 text-white mb-2">Sistem Operasional &amp; Manajemen Arena</h2>
                <p class="small hero-subcopy mb-0">
                    Akses terotorisasi untuk Kasir, Rink Operator, SPV Operasional, Manager, dan Owner sesuai hak peran masing-masing.
                </p>
            </div>

            <div class="auth-visual-inner pt-4">
                <div class="small hero-subcopy">
                    <i class="bi bi-lock me-1 text-info" aria-hidden="true"></i> Autentikasi Berbasis Peran (RBAC)
                </div>
            </div>
        </div>

        <!-- Form Pane -->
        <div class="col-12 col-lg-7 p-4 p-md-5 d-flex align-items-center">
            <div class="auth-form-inner">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h1 class="arena-page-title mb-1">Masuk ke Sistem Skyrink</h1>
                        <p class="arena-page-subtitle">Login khusus petugas operasional dan manajemen.</p>
                    </div>
                    <a href="/login" class="btn btn-arena-outline btn-sm">
                        <i class="bi bi-person me-1" aria-hidden="true"></i>Login Customer
                    </a>
                </div>

                <form action="/login" method="post" class="mb-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="login_type" value="internal">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= esc(old('username')) ?>" placeholder="Masukkan username staf"
                               autocomplete="username" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Masukkan password" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-arena-dark w-100 py-2">Masuk</button>
                </form>

                <div class="arena-card-muted small text-secondary">
                    <i class="bi bi-shield-lock me-1 text-primary" aria-hidden="true"></i>
                    Gunakan kredensial staf resmi yang diberikan oleh Manager atau administrator sistem. Akses dibatasi sesuai peran pengguna.
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

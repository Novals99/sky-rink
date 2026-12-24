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
                <img src="<?= base_url('assets/img/arena-hero.jpg') ?>" alt="Arena Ice Skating" class="auth-visual-bg" width="1344" height="756">
            </picture>
            <div class="auth-visual-overlay"></div>

            <div class="auth-visual-inner">
                <span class="hero-eyebrow"><i class="bi bi-person-plus" aria-hidden="true"></i> Pendaftaran Akun Baru</span>
                <h2 class="fw-bold fs-4 text-white mb-2">Bergabung &amp; Nikmati Sesi Ice Skating</h2>
                <p class="small hero-subcopy mb-0">
                    Buat akun Customer untuk memantau kuota sesi secara langsung, memesan tiket, dan mengakses e-ticket digital Anda.
                </p>
            </div>

            <div class="auth-visual-inner pt-4">
                <div class="small hero-subcopy">
                    <i class="bi bi-check-circle me-1 text-info" aria-hidden="true"></i> Aktivasi instan setelah registrasi berhasil
                </div>
            </div>
        </div>

        <!-- Form Pane -->
        <div class="col-12 col-lg-7 p-4 p-md-5 d-flex align-items-center">
            <div class="auth-form-inner">
                <div class="mb-4">
                    <h1 class="arena-page-title mb-1">Registrasi Customer</h1>
                    <p class="arena-page-subtitle">Lengkapi data diri untuk membuat akun pengunjung.</p>
                </div>

                <form action="/register" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" id="name" name="name"
                               value="<?= esc(old('name')) ?>" placeholder="Masukkan nama lengkap"
                               autocomplete="name" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= esc(old('email')) ?>" placeholder="nama@email.com"
                                   autocomplete="email" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="phone" class="form-label">Nomor Telepon</label>
                            <input type="tel" class="form-control" id="phone" name="phone"
                                   value="<?= esc(old('phone')) ?>" placeholder="0812xxxxxxxx"
                                   autocomplete="tel" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Min. 8 karakter (huruf & angka)" autocomplete="new-password" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="confirm_password" class="form-label">Ulangi Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   placeholder="Ulangi password" autocomplete="new-password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-arena-dark w-100 py-2 mb-2">Daftar akun</button>
                    <a href="/login" class="btn btn-arena-outline w-100">Kembali ke login</a>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sukses Registrasi -->
<?php if (session()->getFlashdata('register_success')): ?>
<div class="modal fade show d-block modal-backdrop-dim" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="registerSuccessTitle">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-body text-start">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3 modal-icon-circle">
                    <i class="bi bi-check-lg fs-4" aria-hidden="true"></i>
                </div>
                <h2 class="h4 fw-bold mb-2" id="registerSuccessTitle">Akun Customer berhasil dibuat</h2>
                <p class="text-secondary mb-4 small">
                    Akun <strong><?= esc(session()->getFlashdata('registered_email')) ?></strong> (username: <code><?= esc(session()->getFlashdata('registered_username')) ?></code>) siap digunakan untuk masuk ke sistem.
                </p>
                <a href="/login" class="btn btn-arena-dark w-100">Lanjut ke login</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

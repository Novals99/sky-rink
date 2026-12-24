<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <div class="small text-secondary mb-1">
        <a href="/manager/pengguna" class="text-decoration-none text-secondary">Akun pengguna</a>
        <i class="bi bi-chevron-right mx-1 breadcrumb-sep" aria-hidden="true"></i>
        <span class="text-dark fw-semibold">Tambah akun</span>
    </div>
    <h1 class="arena-page-title">Tambah Akun Pengguna</h1>
    <p class="arena-page-subtitle">Lengkapi data pengguna internal dan tentukan peran hak aksesnya.</p>
</div>

<div class="row g-4">
    <!-- Left Card: Informasi akun -->
    <div class="col-12 col-lg-7">
        <div class="arena-card">
            <h2 class="arena-card-title mb-1"><i class="bi bi-person-badge text-primary"></i> Informasi Akun</h2>
            <p class="small text-secondary mb-3">Semua kolom bertanda * wajib diisi.</p>

            <form action="/manager/pengguna/tambah" method="post">
                <?= csrf_field() ?>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label">Nama lengkap *</label>
                        <input type="text" class="form-control" id="name" name="name"
                               value="<?= esc(old('name')) ?>" placeholder="Masukkan nama lengkap" autocomplete="name" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="username" class="form-label">Username *</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= esc(old('username')) ?>" placeholder="Masukkan username unik" autocomplete="username" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= esc(old('email')) ?>" placeholder="nama@arena.id" autocomplete="email" required>
                </div>

                <fieldset class="mb-3">
                    <legend class="form-label d-block">Peran pengguna *</legend>
                    <div class="btn-group w-100 role-btn-group flex-wrap" role="group" aria-label="Pilihan peran pengguna">
                        <?php foreach ($managedRoles as $idx => $r): ?>
                            <input type="radio" class="btn-check" name="role" id="role_<?= $idx ?>"
                                   value="<?= esc($r) ?>" <?= (old('role', $managedRoles[0]) === $r) ? 'checked' : '' ?>>
                            <label class="btn btn-outline-secondary" for="role_<?= $idx ?>"><?= esc($r) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-text" id="roleHint" role="status" aria-live="polite">Peran terpilih: Kasir &mdash; mengelola transaksi dan tiket.</div>
                </fieldset>

                <div class="row g-3 mb-2">
                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label">Kata sandi sementara *</label>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Minimal 8 karakter" autocomplete="new-password" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="confirm_password" class="form-label">Konfirmasi kata sandi *</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                               placeholder="Ulangi kata sandi" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="small text-secondary mb-3">Minimal 8 karakter, kombinasi huruf dan angka.</div>

                <div class="arena-card-muted mb-4 small d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold text-dark">Status Akun Awal: Aktif</div>
                        <div class="text-secondary">Akun baru langsung aktif setelah disimpan.</div>
                    </div>
                    <span class="badge-status badge-aktif">Aktif</span>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <a href="/manager/pengguna" class="btn btn-arena-outline w-100">Batal</a>
                    </div>
                    <div class="col-6">
                        <button type="submit" class="btn btn-arena-dark w-100">Buat akun</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Card: Hak akses per peran -->
    <div class="col-12 col-lg-5">
        <div class="arena-card">
            <h2 class="arena-card-title"><i class="bi bi-shield-lock text-primary"></i> Hak Akses per Peran</h2>
            <div class="mb-3 pb-3 border-bottom">
                <div class="fw-bold small text-dark">Kasir</div>
                <div class="small text-secondary">Memproses pembayaran, transaksi walk-in, dan menerbitkan tiket pengunjung.</div>
            </div>
            <div class="mb-3 pb-3 border-bottom">
                <div class="fw-bold small text-dark">Rink Operator</div>
                <div class="small text-secondary">Memvalidasi e-ticket QR serta mencatat peminjaman dan pengembalian sepatu.</div>
            </div>
            <div class="mb-3 pb-3 border-bottom">
                <div class="fw-bold small text-dark">SPV Operasional</div>
                <div class="small text-secondary">Memantau operasional dan memeriksa serta memverifikasi rekap transaksi harian.</div>
            </div>
            <div class="small text-secondary">
                <i class="bi bi-shield-lock me-1 text-primary"></i>Akun <strong>Owner</strong> tidak dikelola melalui panel Manager demi pemisahan kewenangan.
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/manager-pengguna.js') ?>"></script>
<?= $this->endSection() ?>

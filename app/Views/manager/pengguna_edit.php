<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <div class="small text-secondary mb-1">
        <a href="/manager/pengguna" class="text-decoration-none text-secondary">Akun pengguna</a>
        <i class="bi bi-chevron-right mx-1 breadcrumb-sep" aria-hidden="true"></i>
        <span class="text-dark fw-semibold">Edit akun</span>
    </div>
    <h1 class="arena-page-title">Edit Akun Pengguna</h1>
    <p class="arena-page-subtitle">Perbarui informasi profil, peran, keamanan kata sandi, dan status akses pengguna.</p>
</div>

<div class="row g-4">
    <!-- Left Card: Informasi akun -->
    <div class="col-12 col-lg-7">
        <div class="arena-card">
            <h2 class="arena-card-title mb-1"><i class="bi bi-person-gear text-primary"></i> Informasi Akun</h2>
            <p class="small text-secondary mb-3">Semua kolom bertanda * wajib diisi.</p>

            <form action="/manager/pengguna/edit/<?= urlencode($targetUser['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label">Nama lengkap *</label>
                        <input type="text" class="form-control" id="name" name="name"
                               value="<?= esc($targetUser['name']) ?>" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="username" class="form-label">Username *</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= esc($targetUser['username']) ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= esc($targetUser['email']) ?>" required>
                </div>

                <fieldset class="mb-3">
                    <legend class="form-label d-block">Peran pengguna *</legend>
                    <div class="btn-group w-100 role-btn-group flex-wrap" role="group" aria-label="Pilihan peran pengguna">
                        <?php foreach ($managedRoles as $idx => $r): ?>
                            <input type="radio" class="btn-check" name="role" id="erole_<?= $idx ?>"
                                   value="<?= esc($r) ?>" <?= ($targetUser['role'] === $r) ? 'checked' : '' ?>>
                            <label class="btn btn-outline-secondary" for="erole_<?= $idx ?>"><?= esc($r) ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="arena-card-muted mb-4 small d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold text-dark">Status akun: <?= esc($targetUser['status']) ?></div>
                        <div class="text-secondary">
                            <?= $targetUser['status'] === 'Aktif'
                                ? 'Akun dapat masuk dan mengakses fitur sesuai peran.'
                                : 'Akun dinonaktifkan dan tidak dapat masuk ke sistem.' ?>
                        </div>
                    </div>
                    <span class="badge-status <?= $targetUser['status'] === 'Aktif' ? 'badge-aktif' : 'badge-nonaktif' ?>">
                        <?= esc($targetUser['status']) ?>
                    </span>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <a href="/manager/pengguna" class="btn btn-arena-outline w-100">Batal</a>
                    </div>
                    <div class="col-6">
                        <button type="submit" class="btn btn-arena-dark w-100">Simpan perubahan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Card: Keamanan akun & Nonaktifkan akun -->
    <div class="col-12 col-lg-5">
        <div class="arena-card mb-3">
            <h2 class="arena-card-title"><i class="bi bi-key text-primary"></i> Keamanan Akun</h2>
            <div class="fw-semibold small text-dark mb-1">Reset kata sandi</div>
            <p class="small text-secondary mb-3">
                Kirim tautan reset ke <strong><?= esc($targetUser['email']) ?></strong>. Data akun dan peran tidak berubah.
            </p>
            <form action="/manager/pengguna/reset-password/<?= urlencode($targetUser['id']) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-arena-outline w-100">Kirim tautan reset</button>
            </form>
        </div>

        <div class="arena-card mb-3">
            <h2 class="arena-card-title">
                <i class="bi bi-shield-exclamation text-warning"></i>
                <?= $targetUser['status'] === 'Aktif' ? 'Nonaktifkan Akun' : 'Aktifkan Kembali Akun' ?>
            </h2>
            <p class="small text-secondary mb-2">
                <?= $targetUser['status'] === 'Aktif'
                    ? 'Pengguna tidak dapat login setelah akun dinonaktifkan. Riwayat transaksi tetap tersimpan.'
                    : 'Pengguna dapat kembali login setelah akun diaktifkan.' ?>
            </p>
            <p class="small text-secondary mb-3">Tindakan ini memerlukan konfirmasi.</p>
            <button type="button" class="btn btn-arena-outline w-100" data-bs-toggle="modal" data-bs-target="#toggleStatusModal">
                <?= $targetUser['status'] === 'Aktif' ? 'Nonaktifkan akun' : 'Aktifkan akun' ?>
            </button>
        </div>

        <div class="small text-secondary px-1 tnum">
            <div>Dibuat: <?= esc($targetUser['created_at']) ?> oleh <?= esc($targetUser['created_by']) ?></div>
            <div>Login terakhir: <?= esc($targetUser['last_login']) ?></div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Nonaktifkan / Aktifkan Akun -->
<div class="modal fade" id="toggleStatusModal" tabindex="-1" aria-hidden="true" aria-labelledby="toggleStatusModalLabel">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold" id="toggleStatusModalLabel">Konfirmasi Perubahan Status Akun</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-secondary">
                Apakah Anda yakin ingin <?= $targetUser['status'] === 'Aktif' ? 'menonaktifkan' : 'mengaktifkan kembali' ?> akun
                <strong class="text-dark"><?= esc($targetUser['name']) ?></strong> (<?= esc($targetUser['username']) ?>)?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-arena-outline" data-bs-dismiss="modal">Batal</button>
                <form action="/manager/pengguna/toggle-status/<?= urlencode($targetUser['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-arena-dark">
                        Ya, <?= $targetUser['status'] === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="arena-page-title">Kelola Akun Pengguna</h1>
        <p class="arena-page-subtitle">Kelola akun staf internal dan hak akses sesuai peran pengguna.</p>
    </div>
    <a href="/manager/pengguna/tambah" class="btn btn-arena-dark">
        <i class="bi bi-person-plus me-1"></i>Tambah akun
    </a>
</div>

<div class="arena-card mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="arena-card-title mb-0"><i class="bi bi-people text-primary"></i> Daftar Akun Internal</h2>
        <div class="d-flex align-items-center gap-2 small">
            <span class="badge-status badge-selesai tnum"><?= esc($totalCount) ?> Total</span>
            <span class="badge-status badge-aktif tnum"><?= esc($activeCount) ?> Aktif</span>
            <span class="badge-status badge-nonaktif tnum"><?= esc($inactiveCount) ?> Nonaktif</span>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <form action="/manager/pengguna" method="get" class="row g-2 mb-3">
        <div class="col-12 col-md-5">
            <label for="user_search" class="visually-hidden">Cari nama, username, atau email</label>
            <input type="text" id="user_search" class="form-control" name="q" value="<?= esc($search) ?>"
                   placeholder="Cari nama, username, atau email">
        </div>
        <div class="col-6 col-md-3">
            <label for="user_role_filter" class="visually-hidden">Filter peran</label>
            <select id="user_role_filter" name="role" class="form-select" data-auto-submit="change">
                <option value="Semua peran">Peran: Semua peran</option>
                <?php foreach ($managedRoles as $r): ?>
                    <option value="<?= esc($r) ?>" <?= ($roleFilter === $r) ? 'selected' : '' ?>><?= esc($r) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="user_status_filter" class="visually-hidden">Filter status</label>
            <select id="user_status_filter" name="status" class="form-select" data-auto-submit="change">
                <option value="Semua status">Status: Semua status</option>
                <option value="Aktif" <?= ($statusFilter === 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                <option value="Nonaktif" <?= ($statusFilter === 'Nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-arena-dark flex-fill">Cari</button>
            <a href="/manager/pengguna" class="btn btn-arena-outline" title="Reset Filter">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="arena-kv-table">
            <thead>
                <tr>
                    <th scope="col">Nama Pengguna</th>
                    <th scope="col">Username</th>
                    <th scope="col">Peran</th>
                    <th scope="col">Status</th>
                    <th scope="col">Login Terakhir</th>
                    <th scope="col" class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-4">Tidak ada akun yang sesuai dengan filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($u['name']) ?></div>
                                <div class="small text-secondary"><?= esc($u['email']) ?></div>
                            </td>
                            <td><code class="text-dark"><?= esc($u['username']) ?></code></td>
                            <td class="fw-medium"><?= esc($u['role']) ?></td>
                            <td>
                                <span class="badge-status <?= $u['status'] === 'Aktif' ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                    <?= esc($u['status']) ?>
                                </span>
                            </td>
                            <td class="small text-secondary tnum"><?= esc($u['last_login']) ?></td>
                            <td class="text-end">
                                <a href="/manager/pengguna/edit/<?= urlencode($u['id']) ?>" class="btn btn-arena-outline btn-sm">
                                    Kelola akun
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top small text-secondary tnum">
        <span>Menampilkan 1&ndash;<?= esc(count($users)) ?> dari <?= esc(count($users)) ?> akun</span>
        <span>Halaman 1 dari 1</span>
    </div>
</div>

<!-- Kewenangan Manager -->
<div class="arena-card-muted">
    <div class="fw-bold small text-dark mb-1"><i class="bi bi-shield-check me-1 text-primary" aria-hidden="true"></i>Batasan Kewenangan Manager</div>
    <div class="small text-secondary">Demi pemisahan kewenangan, Manager hanya dapat membuat dan mengelola akun Kasir, Rink Operator, dan SPV Operasional. Akun Owner dilindungi dari modifikasi Manager.</div>
</div>
<?= $this->endSection() ?>

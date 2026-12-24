<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h1 class="arena-page-title">Kelola Harga Tiket</h1>
    <p class="arena-page-subtitle">Pengaturan tarif tiket masuk arena berdasarkan kategori hari Weekday dan Weekend.</p>
</div>

<div class="row g-4">
    <!-- Left Card: Harga per kategori -->
    <div class="col-12 col-lg-5">
        <div class="arena-card">
            <h2 class="arena-card-title"><i class="bi bi-tag text-primary"></i> Harga per Kategori</h2>
            <form action="/manager/harga" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="weekday" class="form-label">Harga Weekday (Rp)</label>
                    <input type="number" class="form-control tnum" id="weekday" name="weekday" min="10000" step="1000"
                           value="<?= esc($prices['Weekday']) ?>" required>
                    <div class="form-text">Berlaku Senin sampai Jumat.</div>
                </div>
                <div class="mb-4">
                    <label for="weekend" class="form-label">Harga Weekend (Rp)</label>
                    <input type="number" class="form-control tnum" id="weekend" name="weekend" min="10000" step="1000"
                           value="<?= esc($prices['Weekend']) ?>" required>
                    <div class="form-text">Berlaku Sabtu dan Minggu.</div>
                </div>
                <button type="submit" class="btn btn-arena-dark w-100 py-2">Simpan harga tiket</button>
            </form>
        </div>
    </div>

    <!-- Right Card: Daftar harga tiket -->
    <div class="col-12 col-lg-7">
        <div class="arena-card">
            <h2 class="arena-card-title"><i class="bi bi-card-list text-primary"></i> Daftar Harga Tiket Berlaku</h2>
            <table class="arena-kv-table">
                <thead>
                    <tr>
                        <th scope="col">Kategori</th>
                        <th scope="col">Hari Berlaku</th>
                        <th scope="col" class="text-end">Harga Berlaku</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold text-dark">Weekday</td>
                        <td class="text-secondary">Senin &ndash; Jumat</td>
                        <td class="text-end fw-bold fs-6 tnum">Rp <?= number_format($prices['Weekday'], 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-dark">Weekend</td>
                        <td class="text-secondary">Sabtu &ndash; Minggu</td>
                        <td class="text-end fw-bold fs-6 tnum">Rp <?= number_format($prices['Weekend'], 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

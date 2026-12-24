<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h1 class="arena-page-title">Kelola Stok &amp; Perlengkapan</h1>
    <p class="arena-page-subtitle">Pengelolaan stok sepatu ice skate, alat bantu skating, loker, dan aksesoris.</p>
</div>

<div class="row g-4">
    <!-- Left Card: Informasi inventaris -->
    <div class="col-12 col-lg-5">
        <div class="arena-card position-sticky sticky-summary">
            <h2 class="arena-card-title"><i class="bi bi-box-seam text-primary"></i> Informasi Inventaris</h2>
            <form action="/manager/inventaris" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="item_type" class="form-label">Item Inventaris</label>
                    <select class="form-select" id="item_type" name="item_type" required>
                        <option value="Sepatu ice skate">Sepatu ice skate</option>
                        <?php foreach (array_merge($inventory['skating_aids'], $inventory['lockers'], $inventory['accessories']) as $item): ?>
                            <option value="<?= esc($item['name']) ?>" data-stock="<?= esc($item['stock']) ?>">
                                <?= esc($item['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3" id="shoeSizeGroup">
                    <label for="shoe_size" class="form-label">Ukuran Sepatu</label>
                    <select class="form-select" id="shoe_size" name="shoe_size">
                        <?php foreach ($inventory['shoes'] as $shoe): ?>
                            <option value="<?= esc($shoe['size']) ?>" data-stock="<?= esc($shoe['stock']) ?>">
                                Ukuran <?= esc($shoe['size']) ?> (Stok saat ini: <?= esc($shoe['stock']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="stock" class="form-label">Jumlah Stok</label>
                    <input type="number" class="form-control tnum" id="stock" name="stock" min="0" value="<?= esc($inventory['shoes'][0]['stock'] ?? 10) ?>" required>
                </div>

                <button type="submit" class="btn btn-arena-dark w-100 py-2">Simpan inventaris</button>
            </form>
        </div>
    </div>

    <!-- Right Card: Inventaris sepatu & perlengkapan -->
    <div class="col-12 col-lg-7">
        <div class="arena-card">
            <h2 class="arena-card-title"><i class="bi bi-boxes text-primary"></i> Inventaris Sepatu &amp; Perlengkapan</h2>
            <div class="table-responsive">
                <table class="arena-kv-table">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Ukuran</th>
                            <th scope="col" class="text-end">Stok Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inventory['shoes'] as $shoe): ?>
                            <tr>
                                <td class="fw-bold text-dark">Sepatu ice skate</td>
                                <td>Ukuran <?= esc($shoe['size']) ?></td>
                                <td class="text-end tnum">
                                    <span class="fw-semibold"><?= esc($shoe['stock']) ?> pasang</span>
                                    <span class="small text-secondary ms-1">(Dipinjam: <?= esc($shoe['borrowed']) ?>)</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach (array_merge($inventory['skating_aids'], $inventory['lockers'], $inventory['accessories']) as $item): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?= esc($item['name']) ?></td>
                                <td class="text-secondary">&mdash;</td>
                                <td class="text-end tnum fw-semibold"><?= esc($item['stock']) ?> unit</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/manager-inventaris.js') ?>"></script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h1 class="arena-page-title">Periksa &amp; Verifikasi Laporan</h1>
    <p class="arena-page-subtitle">Tinjau laporan keuangan serta jumlah pengunjung sebelum verifikasi manajerial.</p>
</div>

<!-- Filter Periode -->
<div class="arena-card mb-4">
    <h2 class="arena-card-title"><i class="bi bi-funnel text-primary"></i> Pilih Informasi Laporan</h2>
    <form action="/manager/laporan" method="get" class="row g-3 align-items-end">
        <div class="col-12 col-md-8">
            <label for="periode" class="form-label">Periode Laporan</label>
            <select class="form-select" id="periode" name="periode">
                <?php foreach (['Hari Ini', 'Bulan Ini', 'Semua Periode'] as $p): ?>
                    <option value="<?= esc($p) ?>" <?= ($period === $p) ? 'selected' : '' ?>><?= esc($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-4">
            <button type="submit" class="btn btn-arena-outline w-100">Tampilkan laporan</button>
        </div>
    </form>
</div>

<!-- Summary + Chart -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-7">
        <div class="arena-card h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="arena-card-title mb-0"><i class="bi bi-file-earmark-check text-primary"></i> Laporan Keuangan &amp; Pengunjung (<?= esc($period) ?>)</h2>
                    <span class="badge-status <?= $verif['status'] === 'Terverifikasi' ? 'badge-terverifikasi' : 'badge-menunggu' ?>">
                        <?= esc($verif['status']) ?>
                    </span>
                </div>

                <div class="table-responsive mb-3">
                    <table class="arena-kv-table">
                        <thead>
                            <tr>
                                <th scope="col">Informasi Laporan</th>
                                <th scope="col">Nilai Tercatat</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold text-dark">Pendapatan Keuangan</td>
                                <td class="fw-bold tnum">Rp <?= number_format($summary['total_revenue'], 0, ',', '.') ?></td>
                                <td><span class="badge-status <?= $verif['status'] === 'Terverifikasi' ? 'badge-terverifikasi' : 'badge-menunggu' ?>"><?= esc($verif['status']) ?></span></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-dark">Jumlah Pengunjung</td>
                                <td class="fw-bold tnum"><?= esc($summary['total_visitors']) ?> pengunjung (<?= esc($summary['paid_transactions']) ?> transaksi lunas)</td>
                                <td>
                                    <span class="badge-status <?= $verif['status'] === 'Terverifikasi' ? 'badge-terverifikasi' : 'badge-menunggu' ?>"><?= esc($verif['status']) ?></span>
                                    <?php if ($verif['verified_by']): ?>
                                        <div class="small text-secondary mt-1">Oleh <?= esc($verif['verified_by']) ?> (<?= esc($verif['verified_at']) ?>)</div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <form action="/manager/laporan/verify" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="periode" value="<?= esc($period) ?>">
                <button type="submit" class="btn btn-arena-dark w-100 py-2">
                    <i class="bi bi-patch-check me-1"></i>Verifikasi laporan
                </button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="arena-card h-100">
            <h2 class="arena-card-title"><i class="bi bi-pie-chart text-primary" aria-hidden="true"></i> Proporsi Sumber Transaksi</h2>
            <div class="chart-box-sm">
                <canvas id="managerChannelChart" role="img" aria-label="Grafik donat proporsi pendapatan online dibandingkan walk-in"></canvas>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="application/json" id="managerChartConfig"><?= json_encode([
    'online' => (int) ($analytics['revenue_by_channel']['Online'] ?? 0),
    'walkin' => (int) ($analytics['revenue_by_channel']['Walk-In'] ?? 0),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
<script src="<?= base_url('assets/js/manager-laporan.js') ?>"></script>
<?= $this->endSection() ?>

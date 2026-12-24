<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$isFinanceFocus = $info === 'Keuangan & Pengunjung';
$isTxFocus      = $info === 'Statistik Transaksi';
$isFullSummary  = $info === 'Ringkasan Lengkap';
$isVerified     = ($verif['status'] ?? '') === 'Terverifikasi';

$chartConfig = [
    'sessionLabels' => $analytics['session_labels'] ?? [],
    'sessionFilled' => $analytics['session_filled'] ?? [],
    'sessionQuota'  => $analytics['session_quota'] ?? [],
    'methodLabels'  => array_keys($analytics['revenue_by_method'] ?? []),
    'methodData'    => array_values($analytics['revenue_by_method'] ?? []),
    'channelOnline' => (int) ($analytics['revenue_by_channel']['Online'] ?? 0),
    'channelWalkin' => (int) ($analytics['revenue_by_channel']['Walk-In'] ?? 0),
    'shiftLabels'   => array_keys($analytics['visitors_by_shift'] ?? []),
    'shiftData'     => array_values($analytics['visitors_by_shift'] ?? []),
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="arena-page-title">Dashboard Laporan</h1>
        <p class="arena-page-subtitle">Fokus saat ini: <strong class="text-dark"><?= esc($info) ?></strong> &mdash; Periode <?= esc($period) ?> (Hanya Baca).</p>
    </div>
    <span class="badge-status badge-selesai"><i class="bi bi-eye" aria-hidden="true"></i> Mode Tinjau Owner</span>
</div>

<!-- Manager Verification Status Banner (Read-Only, F-22) -->
<div class="arena-card mb-4 <?= $isVerified ? 'verif-banner-verified' : 'verif-banner-pending' ?>" role="status" aria-live="polite">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-start gap-3">
            <span class="kpi-icon flex-shrink-0 <?= $isVerified ? 'icon-box-success' : 'icon-box-warning' ?>">
                <i class="bi <?= $isVerified ? 'bi-patch-check-fill' : 'bi-hourglass-split' ?>" aria-hidden="true"></i>
            </span>
            <div>
                <div class="fw-bold text-dark">
                    Status Verifikasi Manager (<?= esc($period) ?>): <?= esc($verif['status']) ?>
                </div>
                <div class="small text-secondary">
                    <?php if ($isVerified && ! empty($verif['verified_by'])): ?>
                        Diverifikasi oleh <strong class="text-dark"><?= esc($verif['verified_by']) ?></strong> pada <span class="tnum"><?= esc($verif['verified_at']) ?></span>.
                    <?php else: ?>
                        Laporan periode ini belum diverifikasi oleh Manager. Angka yang ditampilkan tetap bersumber langsung dari database operasional.
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <span class="badge-status <?= $isVerified ? 'badge-terverifikasi' : 'badge-menunggu' ?>">
            <?= esc($verif['status']) ?>
        </span>
    </div>
</div>

<!-- Filter Periode & Fokus Informasi -->
<div class="arena-card mb-4">
    <form action="/owner/laporan" method="get" class="row g-3 align-items-end">
        <div class="col-12 col-md-5">
            <label for="periode" class="form-label">Periode Laporan</label>
            <select class="form-select" id="periode" name="periode">
                <?php foreach ($allowedPeriods as $p): ?>
                    <option value="<?= esc($p) ?>" <?= ($period === $p) ? 'selected' : '' ?>><?= esc($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label for="info" class="form-label">Fokus Informasi</label>
            <select class="form-select" id="info" name="info">
                <?php foreach ($allowedInfo as $opt): ?>
                    <option value="<?= esc($opt) ?>" <?= ($info === $opt) ? 'selected' : '' ?>><?= esc($opt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-3">
            <button type="submit" class="btn btn-arena-dark w-100">Tampilkan ringkasan</button>
        </div>
    </form>
</div>

<!-- Dynamic KPI Tiles Based on Selected Focus -->
<section class="row g-3 mb-4" aria-label="Indikator Utama Laporan">
    <?php if ($isFinanceFocus || $isFullSummary): ?>
        <div class="col-12 <?= $isFullSummary ? 'col-md-4' : 'col-md-6' ?>">
            <div class="kpi-tile h-100">
                <div class="kpi-label"><span>Pendapatan Keuangan</span><span class="kpi-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span></div>
                <div class="kpi-value tnum">Rp <?= number_format($summary['total_revenue'], 0, ',', '.') ?></div>
                <div class="kpi-meta">Berdasarkan transaksi lunas tersimpan</div>
            </div>
        </div>
        <div class="col-12 <?= $isFullSummary ? 'col-md-4' : 'col-md-6' ?>">
            <div class="kpi-tile h-100">
                <div class="kpi-label"><span>Jumlah Pengunjung</span><span class="kpi-icon"><i class="bi bi-people" aria-hidden="true"></i></span></div>
                <div class="kpi-value tnum"><?= esc($summary['total_visitors']) ?> orang</div>
                <div class="kpi-meta">Berdasarkan data tiket lunas operasional</div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isTxFocus || $isFullSummary): ?>
        <div class="col-12 <?= $isFullSummary ? 'col-md-4' : 'col-md-4' ?>">
            <div class="kpi-tile h-100">
                <div class="kpi-label"><span>Statistik Transaksi</span><span class="kpi-icon"><i class="bi bi-graph-up" aria-hidden="true"></i></span></div>
                <div class="kpi-value tnum"><?= esc($summary['paid_transactions']) ?> lunas</div>
                <div class="kpi-meta tnum">Online: <?= esc($summary['online_count']) ?> &bull; Walk-In: <?= esc($summary['walkin_count']) ?></div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isTxFocus): ?>
        <div class="col-12 col-md-4">
            <div class="kpi-tile h-100">
                <div class="kpi-label"><span>Menunggu Pembayaran</span><span class="kpi-icon icon-box-warning"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span></div>
                <div class="kpi-value tnum"><?= esc($summary['pending_transactions']) ?> pesanan</div>
                <div class="kpi-meta">Belum dihitung sebagai pendapatan lunas</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="kpi-tile h-100">
                <div class="kpi-label"><span>Total Transaksi Tercatat</span><span class="kpi-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span></div>
                <div class="kpi-value tnum"><?= esc($summary['total_transactions']) ?> transaksi</div>
                <div class="kpi-meta">Gabungan transaksi lunas &amp; menunggu</div>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- Focus-Specific Charts -->
<div class="row g-4 mb-4">
    <?php if ($isFinanceFocus || $isFullSummary): ?>
        <div class="col-12 col-lg-7">
            <div class="arena-card h-100">
                <h2 class="arena-card-title"><i class="bi bi-bar-chart text-primary" aria-hidden="true"></i> Okupansi Pengunjung per Sesi (Hari Ini)</h2>
                <div class="chart-box-md">
                    <canvas id="ownerSessionChart" role="img" aria-label="Grafik batang okupansi pengunjung dibandingkan kapasitas maksimal setiap sesi"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="arena-card h-100">
                <h2 class="arena-card-title"><i class="bi bi-bar-chart-line text-primary" aria-hidden="true"></i> Pengunjung Lunas per Shift (<?= esc($period) ?>)</h2>
                <div class="chart-box-md">
                    <canvas id="ownerShiftChart" role="img" aria-label="Grafik batang jumlah pengunjung lunas berdasarkan shift"></canvas>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isTxFocus || $isFullSummary): ?>
        <div class="col-12 col-lg-6">
            <div class="arena-card h-100">
                <h2 class="arena-card-title"><i class="bi bi-pie-chart text-primary" aria-hidden="true"></i> Pendapatan per Metode Pembayaran</h2>
                <div class="chart-box-md">
                    <canvas id="ownerMethodChart" role="img" aria-label="Grafik donat pendapatan berdasarkan metode pembayaran"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="arena-card h-100">
                <h2 class="arena-card-title"><i class="bi bi-diagram-3 text-primary" aria-hidden="true"></i> Pendapatan per Kanal Transaksi</h2>
                <div class="chart-box-md">
                    <canvas id="ownerChannelChart" role="img" aria-label="Grafik donat pendapatan antara pemesanan online dan walk-in"></canvas>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Focus-Specific Detail Breakdown -->
<?php if ($isTxFocus): ?>
    <div class="arena-card mb-4">
        <h2 class="arena-card-title"><i class="bi bi-credit-card text-primary" aria-hidden="true"></i> Rincian Transaksi per Metode &amp; Kanal (<?= esc($period) ?>)</h2>
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <div class="table-responsive">
                    <table class="arena-kv-table">
                        <thead>
                            <tr>
                                <th scope="col">Metode Pembayaran</th>
                                <th scope="col" class="text-end">Pendapatan Lunas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($analytics['revenue_by_method'] ?? []) as $method => $amount): ?>
                                <tr>
                                    <th scope="row" class="fw-medium text-dark"><?= esc($method) ?></th>
                                    <td class="text-end tnum fw-semibold">Rp <?= number_format((int) $amount, 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="table-responsive">
                    <table class="arena-kv-table">
                        <thead>
                            <tr>
                                <th scope="col">Kanal Transaksi</th>
                                <th scope="col" class="text-end">Pendapatan Lunas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($analytics['revenue_by_channel'] ?? []) as $channel => $amount): ?>
                                <tr>
                                    <th scope="row" class="fw-medium text-dark"><?= esc($channel) ?></th>
                                    <td class="text-end tnum fw-semibold">Rp <?= number_format((int) $amount, 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Period Comparison Table (Always includes verification status column in Ringkasan Lengkap & Keuangan) -->
<div class="arena-card">
    <h2 class="arena-card-title"><i class="bi bi-table text-primary" aria-hidden="true"></i> Ringkasan Perbandingan Periode</h2>
    <div class="table-responsive">
        <table class="arena-kv-table">
            <thead>
                <tr>
                    <th scope="col">Periode</th>
                    <?php if ($isFinanceFocus || $isFullSummary): ?>
                        <th scope="col">Keuangan</th>
                        <th scope="col">Pengunjung</th>
                    <?php endif; ?>
                    <?php if ($isTxFocus || $isFullSummary): ?>
                        <th scope="col">Transaksi Lunas</th>
                        <th scope="col">Online / Walk-In</th>
                        <th scope="col">Pending</th>
                    <?php endif; ?>
                    <th scope="col">Verifikasi Manager</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($periodRows as $pName => $pData): ?>
                    <?php
                    $pv        = $verifications[$pName] ?? ['status' => 'Menunggu Verifikasi', 'verified_by' => null, 'verified_at' => null];
                    $pvOk      = $pv['status'] === 'Terverifikasi';
                    ?>
                    <tr class="<?= ($pName === $period) ? 'fw-semibold is-selected-row' : '' ?>">
                        <th scope="row" class="text-dark"><?= esc($pName) ?></th>
                        <?php if ($isFinanceFocus || $isFullSummary): ?>
                            <td class="tnum">Rp <?= number_format($pData['total_revenue'], 0, ',', '.') ?></td>
                            <td class="tnum"><?= esc($pData['total_visitors']) ?> orang</td>
                        <?php endif; ?>
                        <?php if ($isTxFocus || $isFullSummary): ?>
                            <td class="tnum"><?= esc($pData['paid_transactions']) ?> transaksi</td>
                            <td class="tnum"><?= esc($pData['online_count']) ?> / <?= esc($pData['walkin_count']) ?></td>
                            <td class="tnum"><?= esc($pData['pending_transactions']) ?></td>
                        <?php endif; ?>
                        <td>
                            <span class="badge-status <?= $pvOk ? 'badge-terverifikasi' : 'badge-menunggu' ?>">
                                <?= esc($pv['status']) ?>
                            </span>
                            <?php if ($pvOk && ! empty($pv['verified_by'])): ?>
                                <div class="small text-secondary mt-1 tnum">
                                    <?= esc($pv['verified_by']) ?> &bull; <?= esc($pv['verified_at']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="application/json" id="ownerChartConfig"><?= json_encode($chartConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
<script src="<?= base_url('assets/js/owner-laporan.js') ?>"></script>
<?= $this->endSection() ?>

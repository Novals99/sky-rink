<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$totalTx      = 0;
$totalNominal = 0;
$verifiedCnt  = 0;
$pendingSum   = 0;
foreach ($recapRows as $r) {
    $totalTx += (int) $r['tx_count'];
    $totalNominal += (int) $r['tx_total'];
    $pendingSum += (int) ($r['pending_count'] ?? 0);
    if ($r['status'] === 'Terverifikasi') {
        $verifiedCnt++;
    }
}
$allVerified = count($recapRows) > 0 && $verifiedCnt === count($recapRows);
?>
<div class="mb-4">
    <h1 class="arena-page-title">Rekap Transaksi Harian</h1>
    <p class="arena-page-subtitle">Pemeriksaan dan verifikasi rekapitulasi transaksi harian per tanggal &amp; shift (WIB).</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-tile h-100">
            <div class="kpi-label"><span>Transaksi Lunas</span><span class="kpi-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span></div>
            <div class="kpi-value tnum"><?= esc($totalTx) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-tile h-100">
            <div class="kpi-label"><span>Menunggu Pembayaran</span><span class="kpi-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span></div>
            <div class="kpi-value tnum <?= $pendingSum > 0 ? 'text-warning' : '' ?>"><?= esc($pendingSum) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-tile h-100">
            <div class="kpi-label"><span>Total Nilai Shift</span><span class="kpi-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></span></div>
            <div class="kpi-value tnum">Rp <?= number_format($totalNominal, 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-tile h-100">
            <div class="kpi-label"><span>Shift Terverifikasi</span><span class="kpi-icon"><i class="bi bi-patch-check" aria-hidden="true"></i></span></div>
            <div class="kpi-value tnum"><?= esc($verifiedCnt) ?> / <?= esc(count($recapRows)) ?></div>
        </div>
    </div>
</div>

<div class="arena-card mb-4">
    <h2 class="arena-card-title"><i class="bi bi-funnel text-primary"></i> Pilih Rekap per Tanggal &amp; Shift</h2>
    <form action="/spv-operasional/rekap" method="get" class="row g-3 align-items-end">
        <div class="col-12 col-md-5">
            <label for="tanggal" class="form-label">Tanggal Rekap Harian</label>
            <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?= esc($selectedDate) ?>">
        </div>
        <div class="col-12 col-md-4">
            <label for="shift" class="form-label">Shift Operasional</label>
            <select class="form-select" id="shift" name="shift">
                <?php foreach (['Semua Shift', 'Shift Pagi', 'Shift Siang', 'Shift Malam'] as $sh): ?>
                    <option value="<?= esc($sh) ?>" <?= ($selectedShift === $sh) ? 'selected' : '' ?>><?= esc($sh) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-3">
            <button type="submit" class="btn btn-arena-outline w-100">Tampilkan rekap</button>
        </div>
    </form>
</div>

<div class="arena-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="arena-card-title mb-0"><i class="bi bi-clipboard-check text-primary"></i> Pemeriksaan &amp; Verifikasi (<?= esc(date('d M Y', strtotime($selectedDate))) ?>)</h2>
    </div>

    <?php if ($pendingSum > 0 && ! $allVerified): ?>
        <div class="alert alert-warning border-warning-subtle d-flex align-items-start gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div class="small">
                <strong>Peringatan Pembayaran Tertunda:</strong> Terdapat <strong><?= esc($pendingSum) ?> transaksi</strong> berstatus
                <em>Menunggu Pembayaran</em> pada periode ini. Pastikan Anda memahami bahwa nominal terverifikasi hanya menghitung transaksi <strong>Lunas</strong>.
            </div>
        </div>
    <?php endif; ?>

    <div class="table-responsive mb-3">
        <table class="arena-kv-table">
            <thead>
                <tr>
                    <th scope="col">Shift</th>
                    <th scope="col">Transaksi Lunas</th>
                    <th scope="col">Menunggu Bayar</th>
                    <th scope="col">Nilai Transaksi</th>
                    <th scope="col">Status Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recapRows as $row): ?>
                    <tr>
                        <td class="fw-bold text-dark"><?= esc($row['shift']) ?></td>
                        <td class="tnum"><?= esc($row['tx_count']) ?> transaksi</td>
                        <td class="tnum">
                            <?php if (($row['pending_count'] ?? 0) > 0): ?>
                                <span class="badge-status badge-menunggu"><?= esc($row['pending_count']) ?> pending</span>
                            <?php else: ?>
                                <span class="text-secondary">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-bold tnum">Rp <?= number_format($row['tx_total'], 0, ',', '.') ?></td>
                        <td>
                            <span class="badge-status <?= $row['status'] === 'Terverifikasi' ? 'badge-terverifikasi' : 'badge-menunggu' ?>">
                                <?= esc($row['status']) ?>
                            </span>
                            <?php if ($row['verified_by']): ?>
                                <div class="small text-secondary mt-1">
                                    Oleh <?= esc($row['verified_by']) ?> (<?= esc($row['verified_at']) ?>)
                                    <?php if (! empty($row['warning_ack'])): ?>
                                        <span class="d-block text-warning-emphasis">Diverifikasi dengan peringatan pending</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (! $allVerified): ?>
        <form action="/spv-operasional/rekap/verify" method="post" class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-3 border-top">
            <?= csrf_field() ?>
            <input type="hidden" name="tanggal" value="<?= esc($selectedDate) ?>">
            <input type="hidden" name="shift" value="<?= esc($selectedShift) ?>">
            <div>
                <?php if ($pendingSum > 0): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="ack_pending" name="ack_pending" required>
                        <label class="form-check-label small fw-semibold" for="ack_pending">
                            Saya mengetahui masih ada transaksi Menunggu Pembayaran dan tetap memverifikasi rekap transaksi Lunas.
                        </label>
                    </div>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-arena-dark">
                <i class="bi bi-check2-all me-1"></i>Verifikasi rekap shift
            </button>
        </form>
    <?php else: ?>
        <div class="small text-success fw-semibold pt-2 border-top">
            <i class="bi bi-patch-check-fill me-1"></i>Seluruh shift yang ditampilkan pada tanggal ini telah diverifikasi.
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

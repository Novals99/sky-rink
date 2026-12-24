<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$glovesItem = null;
$socksItem  = null;
foreach ($inventory['accessories'] as $ac) {
    if ($ac['id'] === 'ACC-1') $glovesItem = $ac;
    if ($ac['id'] === 'ACC-2') $socksItem  = $ac;
}
$glovesPrice = (int) ($glovesItem['price'] ?? 0);
$socksPrice  = (int) ($socksItem['price'] ?? 0);
$glovesStock = (int) ($glovesItem['stock'] ?? 0);
$socksStock  = (int) ($socksItem['stock'] ?? 0);

$pageTitle = match ($step) {
    'method'  => 'Pilihan Metode Pembayaran Walk-In',
    'confirm' => 'Pembayaran ' . ($selectedOrder['payment_method'] ?? '') . ' Walk-In',
    'paid'    => 'Tiket Fisik Walk-In Siap Dicetak',
    default   => 'Transaksi Walk-In',
};
$stepIndex = match ($step) {
    'method'  => 2,
    'confirm' => 3,
    'paid'    => 4,
    default   => 1,
};

$walkinConfig = [
    'unitPrice'   => (int) $priceInfo['price'],
    'glovesPrice' => $glovesPrice,
    'socksPrice'  => $socksPrice,
    'shoes'       => $inventory['shoes'],
    'aids'        => $inventory['skating_aids'],
    'lockers'     => $inventory['lockers'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 no-print">
    <div>
        <nav aria-label="Tahapan Walk-In" class="booking-steps mb-2">
            <div class="booking-step-item <?= $stepIndex > 1 ? 'done' : ($stepIndex === 1 ? 'active' : '') ?>">
                <span class="step-num"><?= $stepIndex > 1 ? '<i class="bi bi-check" aria-hidden="true"></i>' : '1' ?></span><span>Input Pesanan</span>
            </div>
            <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
            <div class="booking-step-item <?= $stepIndex > 2 ? 'done' : ($stepIndex === 2 ? 'active' : '') ?>">
                <span class="step-num"><?= $stepIndex > 2 ? '<i class="bi bi-check" aria-hidden="true"></i>' : '2' ?></span><span>Metode</span>
            </div>
            <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
            <div class="booking-step-item <?= $stepIndex > 3 ? 'done' : ($stepIndex === 3 ? 'active' : '') ?>">
                <span class="step-num"><?= $stepIndex > 3 ? '<i class="bi bi-check" aria-hidden="true"></i>' : '3' ?></span><span>Konfirmasi</span>
            </div>
            <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
            <div class="booking-step-item <?= $stepIndex === 4 ? 'active' : '' ?>" <?= $stepIndex === 4 ? 'aria-current="step"' : '' ?>>
                <span class="step-num">4</span><span>Cetak Tiket</span>
            </div>
        </nav>
        <h1 class="arena-page-title"><?= esc($pageTitle) ?></h1>
        <p class="arena-page-subtitle">Pencatatan transaksi walk-in, pilihan perlengkapan per tiket, dan cetak tiket QR fisik.</p>
    </div>
</div>

<?php if ($step === 'entry' || ! $selectedOrder): ?>
    <form action="/kasir/walkin" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_walkin">
        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <div class="arena-card mb-4">
                    <h2 class="arena-card-title"><i class="bi bi-person-plus text-primary" aria-hidden="true"></i> Pembelian Tiket Walk-In</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-7">
                            <label for="customer_name" class="form-label">Nama Pengunjung (Opsional)</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" placeholder="Pengunjung Walk-In" autocomplete="name">
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="qty" class="form-label">Jumlah Tiket</label>
                            <input type="number" class="form-control tnum" id="qty" name="qty" min="1" max="10" value="1" required>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="session_id" class="form-label">Sesi Skating</label>
                        <select class="form-select" id="session_id" name="session_id" required>
                            <?php foreach ($sessions as $s): ?>
                                <?php $rem = max(0, (int) $s['quota'] - (int) $s['filled']); ?>
                                <?php if ($rem > 0 && $s['status'] !== 'Sesi telah Selesai' && $s['status'] !== 'Penuh'): ?>
                                    <option value="<?= esc($s['id']) ?>">
                                        <?= esc($s['name'] . ' (' . $s['time_label'] . ') - Sisa ' . $rem) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="arena-card mb-4">
                    <h2 class="arena-card-title"><i class="bi bi-ticket-perforated text-primary" aria-hidden="true"></i> Pilihan Per Tiket</h2>
                    <div id="walkinTicketRows" class="d-grid gap-3"></div>
                </div>

                <div class="arena-card">
                    <h2 class="arena-card-title"><i class="bi bi-bag text-primary" aria-hidden="true"></i> Aksesoris (Dijual)</h2>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6">
                            <label for="gloves_qty" class="form-label">Sarung Tangan</label>
                            <input type="number" class="form-control tnum" id="gloves_qty" name="gloves_qty" min="0"
                                   max="<?= esc(min(20, $glovesStock)) ?>" value="0" <?= (! $glovesItem || $glovesStock <= 0) ? 'disabled' : '' ?>>
                            <div class="form-text tnum">Rp <?= number_format($glovesPrice, 0, ',', '.') ?> &bull; Stok: <?= esc($glovesStock) ?></div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="socks_qty" class="form-label">Kaos Kaki</label>
                            <input type="number" class="form-control tnum" id="socks_qty" name="socks_qty" min="0"
                                   max="<?= esc(min(20, $socksStock)) ?>" value="0" <?= (! $socksItem || $socksStock <= 0) ? 'disabled' : '' ?>>
                            <div class="form-text tnum">Rp <?= number_format($socksPrice, 0, ',', '.') ?> &bull; Stok: <?= esc($socksStock) ?></div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-arena-dark w-100 py-2">
                        Catat &amp; lanjut ke pembayaran <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="arena-card position-sticky sticky-summary">
                    <h2 class="arena-card-title"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Ringkasan Transaksi Walk-In</h2>
                    <table class="arena-kv-table">
                        <tbody>
                            <tr><th scope="row" class="text-secondary fw-normal">Tiket (<?= esc($priceInfo['category']) ?>)</th><td class="text-end fw-semibold tnum" id="wTicket">-</td></tr>
                            <tr><th scope="row" class="text-secondary fw-normal">Ukuran Sepatu</th><td class="text-end fw-medium small" id="wShoe">-</td></tr>
                            <tr><th scope="row" class="text-secondary fw-normal">Alat Bantu Skating</th><td class="text-end fw-medium tnum" id="wAid">Rp 0</td></tr>
                            <tr><th scope="row" class="text-secondary fw-normal">Loker</th><td class="text-end fw-medium tnum" id="wLocker">Rp 0</td></tr>
                            <tr><th scope="row" class="text-secondary fw-normal">Sarung Tangan</th><td class="text-end fw-medium tnum" id="wGloves">0 pasang</td></tr>
                            <tr><th scope="row" class="text-secondary fw-normal">Kaos Kaki</th><td class="text-end fw-medium tnum" id="wSocks">0 pasang</td></tr>
                            <tr class="row-total-ice">
                                <th scope="row" class="fw-bold text-navy">Total Estimasi</th>
                                <td class="text-end fw-bold fs-5 tnum text-navy" id="wTotal">Rp 0</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </form>

<?php elseif ($step === 'method'): ?>
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Ringkasan Transaksi Walk-In</h2>
                <table class="arena-kv-table mb-2">
                    <tbody>
                        <tr><th scope="row" class="text-secondary fw-normal">Transaksi</th><td class="fw-bold tnum"><?= esc($selectedOrder['order_id']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tiket</th><td><?= esc($selectedOrder['qty']) ?> tiket (<?= esc($selectedOrder['ticket_category']) ?>)</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tanggal / Sesi</th><td><?= esc(date('d M Y', strtotime($selectedOrder['tanggal']))) ?> / <?= esc($selectedOrder['session_label']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Sepatu</th><td><?= esc($selectedOrder['shoe_size']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Layanan Tambahan</th><td>Alat bantu: <?= esc($selectedOrder['skating_aid']) ?>, Loker: <?= esc($selectedOrder['locker']) ?></td></tr>
                        <tr class="row-total-ice"><th scope="row" class="fw-bold text-navy">Total Pembayaran</th><td class="fw-bold fs-5 tnum text-navy">Rp <?= number_format($selectedOrder['total_amount'], 0, ',', '.') ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-wallet2 text-primary" aria-hidden="true"></i> Pilih Metode Pembayaran</h2>
                <form action="/kasir/walkin" method="post" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="select_method">
                    <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                    <?php foreach (['Cash' => 'bi-cash-coin', 'QRIS' => 'bi-qr-code', 'Kartu Debit' => 'bi-credit-card', 'Kartu Kredit' => 'bi-credit-card-2-front'] as $m => $ic): ?>
                        <button type="submit" name="payment_method" value="<?= esc($m) ?>" class="payment-method-btn">
                            <span class="d-flex align-items-center gap-3"><span class="payment-icon-box"><i class="bi <?= esc($ic) ?>" aria-hidden="true"></i></span><span class="fw-bold"><?= esc($m) ?></span></span>
                            <i class="bi bi-chevron-right text-secondary" aria-hidden="true"></i>
                        </button>
                    <?php endforeach; ?>
                    <a href="/kasir/walkin" class="btn btn-arena-outline mt-2">Kembali ke transaksi</a>
                </form>
            </div>
        </div>
    </div>

<?php elseif ($step === 'confirm'): ?>
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Ringkasan Transaksi Walk-In</h2>
                <table class="arena-kv-table">
                    <tbody>
                        <tr><th scope="row" class="text-secondary fw-normal">Transaksi</th><td class="fw-bold tnum"><?= esc($selectedOrder['order_id']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tiket</th><td><?= esc($selectedOrder['qty']) ?> tiket</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tanggal / Sesi</th><td><?= esc(date('d M Y', strtotime($selectedOrder['tanggal']))) ?> / <?= esc($selectedOrder['session_label']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Metode Pembayaran</th><td class="fw-semibold"><?= esc($selectedOrder['payment_method']) ?></td></tr>
                        <tr class="row-total-ice"><th scope="row" class="fw-bold text-navy">Total Pembayaran</th><td class="fw-bold fs-5 tnum text-navy">Rp <?= number_format($selectedOrder['total_amount'], 0, ',', '.') ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="arena-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="arena-card-title mb-0"><i class="bi bi-shield-check text-primary" aria-hidden="true"></i> Proses Pembayaran</h2>
                    <span class="badge-status badge-menunggu">Menunggu Pembayaran</span>
                </div>
                <?php if ($selectedOrder['payment_method'] === 'QRIS' && ! empty($qrisSvg)): ?>
                    <div class="arena-qr-box mb-3">
                        <img src="<?= esc($qrisSvg) ?>" alt="QRIS Walk-In" width="168" height="168" class="bg-white p-2 border rounded-3 mb-2 img-fluid">
                        <div class="fw-bold text-dark">QRIS Pembayaran Walk-In</div>
                        <div class="arena-simulation-note">Simulasi internal &bull; tampilkan kepada pembeli sebelum konfirmasi.</div>
                    </div>
                <?php endif; ?>

                <form action="/kasir/walkin" method="post" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                    <button type="submit" name="action" value="confirm_walkin_paid" class="btn btn-arena-dark py-2">Konfirmasi Berhasil</button>
                    <button type="submit" name="action" value="confirm_walkin_failed" class="btn btn-arena-outline">Konfirmasi Gagal (Lepaskan Kuota)</button>
                    <a href="/kasir/walkin?step=method&order=<?= urlencode($selectedOrder['order_id']) ?>" class="btn btn-arena-ghost">Ubah metode pembayaran</a>
                </form>
            </div>
        </div>
    </div>

<?php elseif ($step === 'paid'): ?>
    <div class="row g-4 print-area">
        <div class="col-12 col-lg-5">
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Ringkasan Transaksi Walk-In</h2>
                <table class="arena-kv-table mb-3">
                    <tbody>
                        <tr><th scope="row" class="text-secondary fw-normal">Transaksi</th><td class="fw-bold tnum"><?= esc($selectedOrder['order_id']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Jumlah Tiket</th><td><?= esc($selectedOrder['qty']) ?> tiket</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tanggal / Sesi</th><td><?= esc(date('d M Y', strtotime($selectedOrder['tanggal']))) ?> / <?= esc($selectedOrder['session_label']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Metode Pembayaran</th><td><?= esc($selectedOrder['payment_method']) ?></td></tr>
                        <tr class="row-total-ice"><th scope="row" class="fw-bold text-navy">Total Pembayaran</th><td class="fw-bold fs-5 tnum text-navy">Rp <?= number_format($selectedOrder['total_amount'], 0, ',', '.') ?></td></tr>
                    </tbody>
                </table>
                <div class="d-grid gap-2 no-print">
                    <button type="button" class="btn btn-arena-dark w-100" data-action="print">
                        <i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak Ringkasan &amp; Tiket
                    </button>
                    <a href="/kasir/walkin" class="btn btn-arena-outline w-100">Transaksi Walk-In Baru</a>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-7">
            <div class="d-grid gap-3">
                <?php foreach ($selectedOrder['tickets'] as $t): ?>
                    <div class="eticket-pass">
                        <div class="eticket-pass-header">
                            <div>
                                <div class="small text-info fw-semibold text-uppercase">Tiket Walk-In</div>
                                <div class="fw-bold fs-5 tnum"><?= esc($t['ticket_code']) ?></div>
                            </div>
                            <span class="badge-status badge-lunas">Lunas</span>
                        </div>
                        <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <?php if (! empty($t['qr_svg'])): ?>
                                    <img src="<?= esc($t['qr_svg']) ?>" alt="QR <?= esc($t['ticket_code']) ?>" width="84" height="84" class="bg-white p-1 border rounded-2">
                                <?php endif; ?>
                                <div class="small">
                                    <div><strong>Sepatu:</strong> <?= esc($t['shoe_size']) ?></div>
                                    <div><strong>Alat Bantu:</strong> <?= esc($t['skating_aid']) ?></div>
                                    <div><strong>Loker:</strong> <?= esc($t['locker']) ?></div>
                                </div>
                            </div>
                            <a href="/kasir/tiket/<?= urlencode($t['ticket_code']) ?>" target="_blank" rel="noopener" class="btn btn-arena-dark btn-sm no-print">
                                <i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak Tiket Fisik
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($step === 'entry' || ! $selectedOrder): ?>
<script type="application/json" id="walkinConfig"><?= json_encode($walkinConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= base_url('assets/js/kasir-walkin.js') ?>"></script>
<?php endif; ?>
<?= $this->endSection() ?>

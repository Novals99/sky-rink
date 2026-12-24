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
$maxQty      = max(1, min(10, (int) $remaining));

$bookingConfig = [
    'unitPrice'   => (int) $priceInfo['price'],
    'maxQty'      => $maxQty,
    'glovesPrice' => $glovesPrice,
    'socksPrice'  => $socksPrice,
    'shoes'       => $inventory['shoes'],
    'aids'        => $inventory['skating_aids'],
    'lockers'     => $inventory['lockers'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <nav aria-label="Tahapan Pemesanan" class="booking-steps mb-2">
            <div class="booking-step-item done">
                <span class="step-num"><i class="bi bi-check" aria-hidden="true"></i></span>
                <span>Pilih Jadwal Sesi</span>
            </div>
            <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
            <div class="booking-step-item active" aria-current="step">
                <span class="step-num">2</span>
                <span>Tiket &amp; Perlengkapan</span>
            </div>
            <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
            <div class="booking-step-item">
                <span class="step-num">3</span>
                <span>Pembayaran &amp; E-Ticket</span>
            </div>
        </nav>
        <h1 class="arena-page-title">Pemesanan Tiket &amp; Perlengkapan</h1>
        <p class="arena-page-subtitle">
            Tentukan jumlah tiket serta ukuran sepatu, alat bantu, dan loker untuk setiap pengunjung.
        </p>
    </div>

    <a href="/customer/jadwal?tanggal=<?= urlencode($selectedDate) ?>" class="btn btn-arena-outline btn-sm">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Ubah Jadwal Sesi
    </a>
</div>

<form action="/customer/pesan" method="post" id="bookingForm">
    <?= csrf_field() ?>
    <input type="hidden" name="session_id" value="<?= esc($selectedSession['id']) ?>">
    <input type="hidden" name="tanggal" value="<?= esc($selectedDate) ?>">

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="arena-card mb-4">
                <h2 class="arena-card-title"><i class="bi bi-ticket-detailed text-primary" aria-hidden="true"></i> Detail Pemesanan Tiket</h2>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="selected_session_display" class="form-label">Sesi Dipilih</label>
                        <input type="text" id="selected_session_display" class="form-control bg-light" value="<?= esc($selectedSession['name'] . ' (' . $selectedSession['time_label'] . ')') ?>" readonly>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="selected_date_display" class="form-label">Tanggal Operasional</label>
                        <input type="text" id="selected_date_display" class="form-control bg-light" value="<?= esc(date('d M Y', strtotime($selectedDate))) ?>" readonly>
                    </div>
                    <div class="col-12">
                        <label for="qty" class="form-label">Jumlah Tiket Pengunjung</label>
                        <input type="number" class="form-control tnum" id="qty" name="qty" min="1" max="<?= esc($maxQty) ?>" value="1" required>
                        <div class="form-text tnum">
                            Tarif <?= esc($priceInfo['category']) ?>: <strong>Rp <?= number_format($priceInfo['price'], 0, ',', '.') ?></strong> / tiket &bull; Sisa kuota sesi: <?= esc($remaining) ?> orang.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Per-Ticket Item Selection Container -->
            <div class="arena-card mb-4">
                <div class="row g-3 align-items-center mb-3 pb-3 border-bottom">
                    <div class="col-auto d-none d-sm-block">
                        <picture>
                            <source type="image/webp" srcset="<?= base_url('assets/img/arena-skates-thumb.webp') ?>">
                            <img src="<?= base_url('assets/img/arena-skates-thumb.jpg') ?>" alt="Sepatu Ice Skate Skyrink"
                                 class="rounded-3 border thumb-skates" width="68" height="68" loading="lazy">
                        </picture>
                    </div>
                    <div class="col">
                        <h2 class="arena-card-title mb-1">Pilihan Per Tiket (Sepatu, Alat Bantu &amp; Loker)</h2>
                        <p class="small text-secondary mb-0">
                            Setiap tiket mendapatkan 1 pasang sepatu ice skate dan QR E-Ticket terpisah.
                        </p>
                    </div>
                </div>

                <div id="ticketRowsContainer" class="d-grid gap-3"></div>
            </div>

            <!-- Consumable Accessories (DB-Driven Pricing) -->
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-bag text-primary" aria-hidden="true"></i> Aksesoris Tambahan (Dijual)</h2>
                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label for="gloves_qty" class="form-label">Sarung Tangan</label>
                        <input type="number" class="form-control tnum" id="gloves_qty" name="gloves_qty" min="0"
                               max="<?= esc(min(20, $glovesStock)) ?>" value="0" <?= (! $glovesItem || $glovesStock <= 0) ? 'disabled' : '' ?>>
                        <div class="form-text tnum">
                            <?php if ($glovesItem && $glovesStock > 0): ?>
                                Rp <?= number_format($glovesPrice, 0, ',', '.') ?> / pasang &bull; Stok: <?= esc($glovesStock) ?>
                            <?php else: ?>
                                Tidak tersedia / stok habis
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="socks_qty" class="form-label">Kaos Kaki</label>
                        <input type="number" class="form-control tnum" id="socks_qty" name="socks_qty" min="0"
                               max="<?= esc(min(20, $socksStock)) ?>" value="0" <?= (! $socksItem || $socksStock <= 0) ? 'disabled' : '' ?>>
                        <div class="form-text tnum">
                            <?php if ($socksItem && $socksStock > 0): ?>
                                Rp <?= number_format($socksPrice, 0, ',', '.') ?> / pasang &bull; Stok: <?= esc($socksStock) ?>
                            <?php else: ?>
                                Tidak tersedia / stok habis
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="arena-card position-sticky sticky-summary">
                <h2 class="arena-card-title"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Ringkasan Pemesanan</h2>

                <div class="arena-card-muted mb-3">
                    <div class="d-flex justify-content-between small mb-1 gap-2">
                        <span class="text-secondary">Sesi</span>
                        <span class="fw-semibold text-dark text-end"><?= esc($selectedSession['name'] . ' (' . $selectedSession['time_label'] . ')') ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-secondary">Tanggal</span>
                        <span class="fw-semibold text-dark"><?= esc(date('d M Y', strtotime($selectedDate))) ?></span>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-secondary">Sisa Kuota</span>
                        <span class="fw-semibold text-dark tnum"><?= esc($remaining) ?> pengunjung</span>
                    </div>
                </div>

                <table class="arena-kv-table mb-3">
                    <tbody>
                        <tr><th scope="row" class="text-secondary fw-normal">Tiket Masuk</th><td class="text-end fw-semibold tnum" id="summaryTicket">-</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Ukuran Sepatu</th><td class="text-end fw-medium small" id="summaryShoe">-</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Alat Bantu</th><td class="text-end fw-medium tnum" id="summaryAid">Rp 0</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Loker</th><td class="text-end fw-medium tnum" id="summaryLocker">Rp 0</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Sarung Tangan</th><td class="text-end fw-medium tnum" id="summaryGloves">0 pasang</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Kaos Kaki</th><td class="text-end fw-medium tnum" id="summarySocks">0 pasang</td></tr>
                        <tr class="row-total-ice">
                            <th scope="row" class="fw-bold text-navy">Total Estimasi</th>
                            <td class="text-end fw-bold fs-5 tnum text-navy" id="summaryTotal">Rp 0</td>
                        </tr>
                    </tbody>
                </table>

                <div class="arena-simulation-note mb-3">
                    <i class="bi bi-shield-check me-1" aria-hidden="true"></i>Total akhir dihitung dan diverifikasi ulang oleh server dari database.
                </div>

                <button type="submit" class="btn btn-arena-dark w-100 py-2 mb-2">
                    Catat pilihan &amp; lanjut ke pembayaran <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </button>
                <a href="/customer/jadwal?tanggal=<?= urlencode($selectedDate) ?>" class="btn btn-arena-outline w-100">
                    Kembali ke jadwal
                </a>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="application/json" id="bookingConfig"><?= json_encode($bookingConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= base_url('assets/js/customer-pesan.js') ?>"></script>
<?= $this->endSection() ?>

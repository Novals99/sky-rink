<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$pageTitle = match ($step) {
    'select_method'  => 'Pilihan Metode Pembayaran',
    'confirm_method' => ($selectedOrder['payment_method'] ?? '') === 'QRIS' ? 'Pembayaran QRIS' : 'Konfirmasi Metode Pembayaran',
    default          => 'Pembayaran & E-Ticket',
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <nav aria-label="Tahapan Pemesanan" class="booking-steps mb-2">
            <div class="booking-step-item done">
                <span class="step-num"><i class="bi bi-check" aria-hidden="true"></i></span>
                <span>Pilih Jadwal Sesi</span>
            </div>
            <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
            <div class="booking-step-item done">
                <span class="step-num"><i class="bi bi-check" aria-hidden="true"></i></span>
                <span>Tiket &amp; Perlengkapan</span>
            </div>
            <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
            <div class="booking-step-item active" aria-current="step">
                <span class="step-num">3</span>
                <span>Pembayaran &amp; E-Ticket</span>
            </div>
        </nav>
        <h1 class="arena-page-title"><?= esc($pageTitle) ?></h1>
        <p class="arena-page-subtitle">Kelola pembayaran pesanan Anda serta tampilkan atau cetak E-Ticket QR resmi.</p>
    </div>

    <?php if (count($orders) > 1): ?>
        <form action="/customer/pembayaran" method="get" class="d-flex flex-wrap align-items-center gap-2">
            <label for="orderSelect" class="small fw-semibold mb-0 text-secondary">Pesanan:</label>
            <select id="orderSelect" name="order" class="form-select form-select-sm order-select-min" data-auto-submit="change">
                <?php foreach ($orders as $o): ?>
                    <option value="<?= esc($o['order_id']) ?>" <?= ($selectedOrder && $o['order_id'] === $selectedOrder['order_id']) ? 'selected' : '' ?>>
                        <?= esc($o['order_id']) ?> &mdash; <?= esc($o['order_status'] === 'Dibatalkan' ? 'Dibatalkan' : $o['payment_status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
</div>

<?php if (! $selectedOrder): ?>
    <div class="arena-card text-center py-5">
        <i class="bi bi-ticket-perforated fs-1 text-secondary mb-2 d-block" aria-hidden="true"></i>
        <h2 class="h5 fw-bold">Belum ada pesanan tiket</h2>
        <p class="text-secondary small mb-3">Silakan pilih jadwal sesi terlebih dahulu untuk melakukan pemesanan tiket.</p>
        <a href="/customer/jadwal" class="btn btn-arena-dark">Lihat Jadwal Sesi</a>
    </div>

<?php elseif ($step === 'select_method'): ?>
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Ringkasan Pesanan Customer</h2>
                <table class="arena-kv-table mb-3">
                    <tbody>
                        <tr><th scope="row" class="text-secondary fw-normal">Kode Pesanan</th><td class="fw-bold tnum"><?= esc($selectedOrder['order_id']) ?> (<?= esc($selectedOrder['qty']) ?> tiket)</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tanggal / Sesi</th><td><?= esc(date('d M Y', strtotime($selectedOrder['tanggal']))) ?> &bull; <?= esc($selectedOrder['session_label']) ?></td></tr>
                        <tr>
                            <th scope="row" class="text-secondary fw-normal">Sepatu &amp; Layanan</th>
                            <td>
                                Sepatu <?= esc($selectedOrder['shoe_size']) ?>
                                <div class="small text-secondary">Alat bantu: <?= esc($selectedOrder['skating_aid']) ?>, Loker: <?= esc($selectedOrder['locker']) ?>, Sarung tangan: <?= esc($selectedOrder['gloves_qty']) ?>, Kaos kaki: <?= esc($selectedOrder['socks_qty']) ?></div>
                            </td>
                        </tr>
                        <?php if ($selectedOrder['expires_at']): ?>
                            <tr><th scope="row" class="text-secondary fw-normal">Batas Pembayaran</th><td class="fw-semibold text-warning tnum"><?= esc($selectedOrder['expires_at']) ?></td></tr>
                        <?php endif; ?>
                        <tr class="row-total-ice">
                            <th scope="row" class="fw-bold text-navy">Total Pembayaran</th>
                            <td class="fw-bold fs-5 tnum text-navy">Rp <?= number_format($selectedOrder['total_amount'], 0, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>
                <form action="/customer/pembayaran/cancel" method="post" data-confirm="Batalkan pesanan ini? Kuota dan reservasi akan dilepaskan.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100">Batalkan Pesanan</button>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-wallet2 text-primary" aria-hidden="true"></i> Pilih Metode Pembayaran</h2>
                <p class="small text-secondary mb-3">Pilih metode pembayaran untuk melanjutkan verifikasi di Kasir.</p>
                <form action="/customer/pembayaran" method="post" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                    <input type="hidden" name="action" value="choose_method">

                    <?php foreach ([
                        ['Cash', 'Cash / Tunai', 'bi-cash-coin', 'Bayar langsung di loket Kasir arena'],
                        ['QRIS', 'QRIS', 'bi-qr-code', 'Pindai kode QRIS simulasi & konfirmasi di Kasir'],
                        ['Kartu Debit', 'Kartu Debit', 'bi-credit-card', 'Pembayaran mesin EDC di loket Kasir'],
                        ['Kartu Kredit', 'Kartu Kredit', 'bi-credit-card-2-front', 'Pembayaran kartu kredit via EDC loket Kasir'],
                    ] as [$val, $label, $icon, $desc]): ?>
                        <button type="submit" name="payment_method" value="<?= esc($val) ?>" class="payment-method-btn">
                            <span class="d-flex align-items-center gap-3">
                                <span class="payment-icon-box"><i class="bi <?= esc($icon) ?>" aria-hidden="true"></i></span>
                                <span>
                                    <span class="d-block fw-bold"><?= esc($label) ?></span>
                                    <span class="d-block small text-secondary"><?= esc($desc) ?></span>
                                </span>
                            </span>
                            <i class="bi bi-chevron-right text-secondary" aria-hidden="true"></i>
                        </button>
                    <?php endforeach; ?>
                    <a href="/customer/jadwal" class="btn btn-arena-outline mt-2">Kembali ke jadwal sesi</a>
                </form>
            </div>
        </div>
    </div>

<?php elseif ($step === 'confirm_method'): ?>
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Ringkasan Pesanan Customer</h2>
                <table class="arena-kv-table">
                    <tbody>
                        <tr><th scope="row" class="text-secondary fw-normal">Pesanan</th><td class="fw-bold tnum"><?= esc($selectedOrder['order_id']) ?> (<?= esc($selectedOrder['qty']) ?> tiket)</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tanggal / Sesi</th><td><?= esc(date('d M Y', strtotime($selectedOrder['tanggal']))) ?> &bull; <?= esc($selectedOrder['session_label']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Metode Pembayaran</th><td class="fw-semibold"><?= esc($selectedOrder['payment_method']) ?></td></tr>
                        <tr class="row-total-ice"><th scope="row" class="fw-bold text-navy">Total Pembayaran</th><td class="fw-bold fs-5 tnum text-navy">Rp <?= number_format($selectedOrder['total_amount'], 0, ',', '.') ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="arena-card">
                <?php if ($selectedOrder['payment_method'] === 'QRIS' && ! empty($qrisSvg)): ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="arena-card-title mb-0"><i class="bi bi-qr-code text-primary" aria-hidden="true"></i> QRIS Pembayaran</h2>
                        <span class="badge-status badge-menunggu">Menunggu Pembayaran</span>
                    </div>
                    <div class="arena-qr-box mb-3">
                        <img src="<?= esc($qrisSvg) ?>" alt="QRIS Pembayaran Simulasi" width="176" height="176" class="bg-white p-2 border rounded-3 mb-2 img-fluid">
                        <div class="fw-bold text-dark">QRIS Ice Skating Arena</div>
                        <div class="arena-simulation-note">Simulasi internal &bull; bukan gateway pembayaran pihak ketiga</div>
                    </div>
                <?php else: ?>
                    <h2 class="arena-card-title"><i class="bi bi-check2-square text-primary" aria-hidden="true"></i> Konfirmasi Metode</h2>
                    <div class="arena-card-muted mb-3 d-flex justify-content-between align-items-center">
                        <span class="small text-secondary">Metode pembayaran terpilih</span>
                        <strong class="text-dark"><?= esc($selectedOrder['payment_method']) ?></strong>
                    </div>
                <?php endif; ?>

                <form action="/customer/pembayaran" method="post" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                    <input type="hidden" name="action" value="confirm_payment">
                    <button type="submit" class="btn btn-arena-dark">Lanjutkan &amp; Cek Status Pembayaran</button>
                </form>
                <form action="/customer/pembayaran" method="post" class="mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                    <input type="hidden" name="action" value="reset_method">
                    <button type="submit" class="btn btn-arena-outline w-100">Ubah metode pembayaran</button>
                </form>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="arena-card">
                <h2 class="arena-card-title"><i class="bi bi-info-circle text-primary" aria-hidden="true"></i> Informasi Pesanan &amp; Pembayaran</h2>
                <table class="arena-kv-table mb-3">
                    <tbody>
                        <tr><th scope="row" class="text-secondary fw-normal">Pesanan</th><td class="fw-bold tnum"><?= esc($selectedOrder['order_id']) ?> (<?= esc($selectedOrder['qty']) ?> tiket)</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tanggal / Sesi</th><td><?= esc(date('d M Y', strtotime($selectedOrder['tanggal']))) ?> &bull; <?= esc($selectedOrder['session_label']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Alat Bantu / Loker</th><td><?= esc($selectedOrder['skating_aid']) ?> / <?= esc($selectedOrder['locker']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Aksesoris</th><td>Sarung tangan: <?= esc($selectedOrder['gloves_qty']) ?>, Kaos kaki: <?= esc($selectedOrder['socks_qty']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Total Pembayaran</th><td class="fw-bold tnum">Rp <?= number_format($selectedOrder['total_amount'], 0, ',', '.') ?></td></tr>
                    </tbody>
                </table>

                <?php
                $badgeText = $selectedOrder['order_status'] === 'Dibatalkan' ? 'Dibatalkan / Kedaluwarsa' : $selectedOrder['payment_status'];
                $pBadge = match ($selectedOrder['order_status'] === 'Dibatalkan' ? 'Dibatalkan' : $selectedOrder['payment_status']) {
                    'Lunas' => 'badge-lunas',
                    'Gagal', 'Dibatalkan' => 'badge-gagal',
                    default => 'badge-menunggu',
                };
                ?>
                <div class="arena-card-muted mb-3 d-flex justify-content-between align-items-center">
                    <div class="small text-secondary">Metode: <strong class="text-dark"><?= esc($selectedOrder['payment_method']) ?></strong></div>
                    <span class="badge-status <?= esc($pBadge) ?>"><?= esc($badgeText) ?></span>
                </div>

                <?php if ($selectedOrder['order_status'] === 'Pending' && $selectedOrder['expires_at']): ?>
                    <div class="small text-secondary mb-3 tnum">
                        <i class="bi bi-clock me-1" aria-hidden="true"></i>Batas pembayaran: <strong><?= esc($selectedOrder['expires_at']) ?></strong>
                    </div>
                <?php endif; ?>

                <div class="d-grid gap-2">
                    <a href="/customer/pembayaran?order=<?= urlencode($selectedOrder['order_id']) ?>&step=status" class="btn btn-arena-outline">
                        <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Periksa Status Pembayaran
                    </a>
                    <?php if ($selectedOrder['payment_status'] !== 'Lunas' && $selectedOrder['order_status'] !== 'Dibatalkan'): ?>
                        <form action="/customer/pembayaran" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                            <input type="hidden" name="action" value="reset_method">
                            <button type="submit" class="btn btn-arena-outline w-100">Ubah / Ulangi Metode Pembayaran</button>
                        </form>
                        <form action="/customer/pembayaran/cancel" method="post" data-confirm="Batalkan pesanan ini?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                            <button type="submit" class="btn btn-outline-danger w-100">Batalkan Pesanan</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <?php if ($selectedOrder['payment_status'] === 'Lunas' && ! empty($selectedOrder['tickets'])): ?>
                <div class="d-grid gap-3">
                    <?php foreach ($selectedOrder['tickets'] as $idx => $t): ?>
                        <div class="eticket-pass">
                            <div class="eticket-pass-header">
                                <div>
                                    <div class="small text-info fw-semibold text-uppercase eyebrow-tracked">
                                        E-Ticket Resmi #<?= esc($idx + 1) ?>
                                    </div>
                                    <div class="fw-bold fs-5 tnum"><?= esc($t['ticket_code']) ?></div>
                                </div>
                                <span class="badge-status <?= $t['status'] === 'Sudah Digunakan' ? 'badge-used' : 'badge-valid' ?>">
                                    <?= esc($t['status']) ?>
                                </span>
                            </div>

                            <div class="p-3 p-md-4 d-flex flex-wrap align-items-center gap-4">
                                <div class="text-center mx-auto mx-md-0">
                                    <img src="<?= esc($t['qr_svg']) ?>" alt="QR E-Ticket <?= esc($t['ticket_code']) ?>"
                                         width="156" height="156" class="bg-white p-2 border rounded-3 shadow-xs img-fluid">
                                </div>
                                <div class="flex-grow-1 small">
                                    <div class="fw-bold text-dark fs-6 mb-1"><?= esc($selectedOrder['customer_name']) ?></div>
                                    <div class="text-secondary mb-2"><?= esc($selectedOrder['session_label']) ?> &bull; <?= esc(date('d M Y', strtotime($selectedOrder['tanggal']))) ?></div>
                                    <div><strong>Ukuran Sepatu:</strong> <?= esc($t['shoe_size']) ?></div>
                                    <div><strong>Alat Bantu:</strong> <?= esc($t['skating_aid']) ?></div>
                                    <div><strong>Loker:</strong> <?= esc($t['locker']) ?></div>
                                    <?php if ($t['validated_at']): ?>
                                        <div class="mt-1 text-secondary">Divalidasi: <?= esc($t['validated_at']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="eticket-pass-divider"></div>

                            <div class="p-3 px-4 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="small text-secondary tnum"><?= esc($selectedOrder['order_id']) ?></span>
                                <a href="/customer/tiket/<?= urlencode($t['ticket_code']) ?>" target="_blank" rel="noopener" class="btn btn-arena-dark btn-sm">
                                    <i class="bi bi-printer me-1" aria-hidden="true"></i>Tampilkan / Cetak Tiket
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="arena-card h-100 d-flex flex-column justify-content-center">
                    <h2 class="arena-card-title"><i class="bi bi-qr-code text-primary" aria-hidden="true"></i> E-Ticket QR</h2>
                    <div class="arena-qr-box py-5">
                        <i class="bi bi-qr-code-scan fs-1 text-secondary d-block mb-2" aria-hidden="true"></i>
                        <div class="fw-bold text-dark mb-1">QR Belum Diterbitkan</div>
                        <div class="small text-secondary">
                            <?= $selectedOrder['order_status'] === 'Dibatalkan'
                                ? 'Pesanan telah dibatalkan atau kedaluwarsa.'
                                : 'E-ticket QR resmi terbit otomatis setelah pembayaran dikonfirmasi Lunas oleh Kasir.' ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

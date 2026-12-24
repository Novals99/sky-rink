<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$pendingCount = 0;
$paidCount    = 0;
$paidRevenue  = 0;
foreach ($orders as $o) {
    if ($o['payment_status'] === 'Menunggu Pembayaran' && $o['order_status'] !== 'Dibatalkan') {
        $pendingCount++;
    } elseif ($o['payment_status'] === 'Lunas') {
        $paidCount++;
        $paidRevenue += (int) $o['total_amount'];
    }
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 no-print">
    <div>
        <h1 class="arena-page-title">Pembayaran &amp; E-Ticket</h1>
        <p class="arena-page-subtitle">Verifikasi pembayaran pesanan pelanggan dan penerbitan e-ticket QR Code resmi.</p>
    </div>
    <a href="/kasir/walkin" class="btn btn-arena-dark">
        <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Transaksi Walk-In Baru
    </a>
</div>

<div class="row g-3 mb-4 no-print">
    <div class="col-12 col-sm-4">
        <div class="kpi-tile">
            <div class="kpi-label"><span>Menunggu Konfirmasi</span><span class="kpi-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span></div>
            <div class="kpi-value tnum"><?= esc($pendingCount) ?> pesanan</div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="kpi-tile">
            <div class="kpi-label"><span>Transaksi Lunas</span><span class="kpi-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span></div>
            <div class="kpi-value tnum"><?= esc($paidCount) ?> transaksi</div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="kpi-tile">
            <div class="kpi-label"><span>Total Penerimaan Tercatat</span><span class="kpi-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span></div>
            <div class="kpi-value tnum">Rp <?= number_format($paidRevenue, 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<?php if (! empty($orders)): ?>
    <div class="arena-card mb-4 py-3 no-print">
        <form action="/kasir/pembayaran" method="get" class="row g-2 align-items-center">
            <div class="col-12 col-md-auto">
                <label for="orderSelect" class="form-label mb-0 text-secondary">Pilih Pesanan Aktif:</label>
            </div>
            <div class="col-12 col-md">
                <select id="orderSelect" name="order" class="form-select" data-auto-submit="change">
                    <?php foreach ($orders as $o): ?>
                        <option value="<?= esc($o['order_id']) ?>" <?= ($selectedOrder && $o['order_id'] === $selectedOrder['order_id']) ? 'selected' : '' ?>>
                            <?= esc($o['order_id']) ?> &bull; <?= esc($o['customer_name']) ?> &bull; <?= esc($o['payment_method']) ?> (<?= esc($o['order_status'] === 'Dibatalkan' ? 'Dibatalkan' : $o['payment_status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php if (! $selectedOrder): ?>
    <div class="arena-card text-center py-5">
        <p class="text-secondary mb-0">Belum ada data pesanan yang tersedia.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-12 col-lg-5 no-print">
            <div class="arena-card h-100">
                <h2 class="arena-card-title"><i class="bi bi-credit-card text-primary" aria-hidden="true"></i> Proses Pembayaran</h2>

                <div class="mb-3">
                    <label for="info_pesanan" class="form-label">Informasi Pesanan</label>
                    <input type="text" id="info_pesanan" class="form-control bg-light"
                           value="<?= esc($selectedOrder['order_id'] . ' - ' . $selectedOrder['customer_name'] . ' (' . $selectedOrder['qty'] . ' tiket)') ?>" readonly>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="metode_pilihan" class="form-label">Metode Pilihan</label>
                        <input type="text" id="metode_pilihan" class="form-control bg-light" value="<?= esc($selectedOrder['payment_method']) ?>" readonly>
                    </div>
                    <div class="col-6">
                        <label for="nominal_bayar" class="form-label">Nominal Pembayaran</label>
                        <input type="text" id="nominal_bayar" class="form-control bg-light fw-bold tnum"
                               value="Rp <?= number_format($selectedOrder['total_amount'], 0, ',', '.') ?>" readonly>
                    </div>
                </div>

                <div class="arena-card-muted mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-secondary">Status Pembayaran</span>
                    <?php if ($selectedOrder['order_status'] === 'Dibatalkan'): ?>
                        <span class="badge-status badge-gagal"><i class="bi bi-slash-circle" aria-hidden="true"></i> Dibatalkan</span>
                    <?php elseif ($selectedOrder['payment_status'] === 'Lunas'): ?>
                        <span class="badge-status badge-lunas"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Lunas &bull; Tercatat</span>
                    <?php elseif ($selectedOrder['payment_status'] === 'Gagal'): ?>
                        <span class="badge-status badge-gagal"><i class="bi bi-x-circle-fill" aria-hidden="true"></i> Gagal</span>
                    <?php else: ?>
                        <span class="badge-status badge-menunggu"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Menunggu Konfirmasi Kasir</span>
                    <?php endif; ?>
                </div>

                <?php if ($selectedOrder['payment_status'] !== 'Lunas' && $selectedOrder['order_status'] !== 'Dibatalkan'): ?>
                    <form action="/kasir/pembayaran/confirm" method="post" class="d-grid gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= esc($selectedOrder['order_id']) ?>">
                        <button type="submit" name="status" value="Lunas" class="btn btn-arena-dark py-2">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Konfirmasi Pembayaran (Lunas)
                        </button>
                        <button type="submit" name="status" value="Gagal" class="btn btn-arena-outline">
                            Konfirmasi Gagal (Lepaskan Kuota)
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="arena-card h-100 print-area">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="arena-card-title mb-0"><i class="bi bi-ticket-perforated text-primary" aria-hidden="true"></i> Ringkasan &amp; E-Ticket</h2>
                    <button type="button" class="btn btn-arena-outline btn-sm no-print" data-action="print">
                        <i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak Ringkasan
                    </button>
                </div>

                <table class="arena-kv-table mb-3">
                    <tbody>
                        <tr><th scope="row" class="text-secondary fw-normal">Pesanan</th><td class="fw-bold tnum"><?= esc($selectedOrder['order_id']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Customer</th><td class="fw-semibold"><?= esc($selectedOrder['customer_name']) ?> (<?= esc($selectedOrder['qty']) ?> tiket)</td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Sumber / Waktu</th><td><?= esc($selectedOrder['source']) ?> &bull; <?= esc($selectedOrder['created_at']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Tanggal / Sesi</th><td><?= esc(date('d M Y', strtotime($selectedOrder['tanggal']))) ?> / <?= esc($selectedOrder['session_label']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Sepatu &amp; Layanan</th><td>Sepatu <?= esc($selectedOrder['shoe_size']) ?>, <?= esc($selectedOrder['skating_aid']) ?>, <?= esc($selectedOrder['locker']) ?></td></tr>
                        <tr><th scope="row" class="text-secondary fw-normal">Metode / Status</th><td><?= esc($selectedOrder['payment_method']) ?> &mdash; <strong><?= esc($selectedOrder['order_status'] === 'Dibatalkan' ? 'Dibatalkan' : $selectedOrder['payment_status']) ?></strong></td></tr>
                        <tr class="row-total-ice"><th scope="row" class="fw-bold text-navy">Total Pembayaran</th><td class="fw-bold tnum text-navy">Rp <?= number_format($selectedOrder['total_amount'], 0, ',', '.') ?></td></tr>
                    </tbody>
                </table>

                <?php if ($selectedOrder['payment_status'] === 'Lunas' && ! empty($selectedOrder['tickets'])): ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($selectedOrder['tickets'] as $t): ?>
                            <div class="arena-card-muted d-flex flex-wrap align-items-center gap-3 p-3">
                                <img src="<?= esc($t['qr_svg']) ?>" alt="QR <?= esc($t['ticket_code']) ?>" width="88" height="88" class="bg-white p-1 border rounded-2">
                                <div class="flex-grow-1 small">
                                    <div class="fw-bold text-dark tnum"><?= esc($t['ticket_code']) ?></div>
                                    <div class="text-secondary">Sepatu <?= esc($t['shoe_size']) ?> &bull; <?= esc($t['skating_aid']) ?></div>
                                    <span class="badge-status mt-1 <?= $t['status'] === 'Sudah Digunakan' ? 'badge-used' : 'badge-valid' ?>"><?= esc($t['status']) ?></span>
                                </div>
                                <a href="/kasir/tiket/<?= urlencode($t['ticket_code']) ?>" target="_blank" rel="noopener" class="btn btn-arena-outline btn-sm no-print">
                                    <i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak Tiket
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="arena-qr-box py-4">
                        <i class="bi bi-qr-code fs-2 text-secondary d-block mb-2" aria-hidden="true"></i>
                        <div class="fw-bold text-dark mb-1">QR belum diterbitkan</div>
                        <div class="arena-simulation-note">Terbit otomatis setelah pembayaran dikonfirmasi Lunas.</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

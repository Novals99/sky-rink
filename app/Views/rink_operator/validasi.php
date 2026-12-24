<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$aktifCount = count(array_filter($tickets, static fn($t) => $t['ticket_status'] === 'Aktif'));
$usedCount  = count(array_filter($tickets, static fn($t) => $t['ticket_status'] === 'Sudah Digunakan'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="arena-page-title">Validasi QR E-Ticket</h1>
        <p class="arena-page-subtitle">Pemindaian QR token atau kode e-ticket pengunjung di pintu masuk arena.</p>
    </div>
    <div class="d-flex gap-2">
        <span class="badge-status badge-valid tnum"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> Aktif: <?= esc($aktifCount) ?></span>
        <span class="badge-status badge-used tnum"><i class="bi bi-check2-all" aria-hidden="true"></i> Terpakai: <?= esc($usedCount) ?></span>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="arena-card h-100">
            <h2 class="arena-card-title"><i class="bi bi-qr-code-scan text-primary" aria-hidden="true"></i> Pindai / Verifikasi QR Code</h2>
            <form action="/rink-operator/validasi" method="post">
                <?= csrf_field() ?>
                <div class="arena-qr-box mb-3 text-start">
                    <div class="text-center mb-3">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-3 mb-2 icon-box-ice">
                            <i class="bi bi-qr-code-scan fs-3" aria-hidden="true"></i>
                        </div>
                        <div class="fw-bold text-dark">Area Verifikasi E-Ticket</div>
                        <div class="small text-secondary">Pindai dengan barcode/QR scanner (USB/HP) atau masukkan kode/token tiket</div>
                    </div>

                    <label for="ticket_code" class="form-label">Kode E-Ticket / Token QR</label>
                    <input type="text" class="form-control mb-3 tnum" id="ticket_code" name="ticket_code"
                           placeholder="Masukkan kode tiket atau token hasil scan QR"
                           value="<?= esc($validationResult['ticket_code'] ?? '') ?>" required>

                    <?php if (! empty($tickets)): ?>
                        <div class="small text-secondary fw-semibold mb-2">Tiket lunas terbaru:</div>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach (array_slice($tickets, 0, 6) as $t): ?>
                                <button type="button" class="btn btn-sm btn-arena-outline py-1 tnum quick-tkt"
                                        data-code="<?= esc($t['ticket_code']) ?>">
                                    <?= esc($t['ticket_code']) ?> &middot; <?= esc($t['ticket_status']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-arena-dark w-100 py-2">
                    <i class="bi bi-upc-scan me-1" aria-hidden="true"></i>
                    <?= $validationResult ? 'Validasi e-ticket berikutnya' : 'Verifikasi E-Ticket' ?>
                </button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="arena-card h-100 d-flex flex-column">
            <h2 class="arena-card-title"><i class="bi bi-clipboard-check text-primary" aria-hidden="true"></i> Informasi &amp; Hasil Validasi</h2>

            <?php if ($validationResult): ?>
                <div class="p-3 rounded-3 mb-3 border <?= $validationResult['valid'] ? 'bg-success-subtle border-success-subtle text-success-emphasis' : 'bg-danger-subtle border-danger-subtle text-danger-emphasis' ?>" role="status" aria-live="polite">
                    <div class="fw-bold d-flex align-items-center gap-2">
                        <i class="bi <?= $validationResult['valid'] ? 'bi-check-circle-fill' : 'bi-exclamation-octagon-fill' ?>" aria-hidden="true"></i>
                        <span><?= esc($validationResult['message']) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <table class="arena-kv-table mb-4 flex-grow-1">
                <tbody>
                    <tr>
                        <th scope="row" class="text-secondary fw-normal">E-Ticket</th>
                        <td class="fw-semibold tnum">
                            <?= $validationResult ? esc($validationResult['ticket_code'] . ' (' . $validationResult['customer'] . ')') : '<span class="text-secondary fw-normal">[menunggu pemindaian]</span>' ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="text-secondary fw-normal">Sesi</th>
                        <td><?= $validationResult ? esc($validationResult['session']) : '&mdash;' ?></td>
                    </tr>
                    <tr>
                        <th scope="row" class="text-secondary fw-normal">Ukuran Sepatu</th>
                        <td><?= ($validationResult && ! empty($validationResult['shoe_size'])) ? esc($validationResult['shoe_size']) : '&mdash;' ?></td>
                    </tr>
                    <tr>
                        <th scope="row" class="text-secondary fw-normal">Status</th>
                        <td>
                            <?php if ($validationResult): ?>
                                <span class="badge-status <?= $validationResult['valid'] ? 'badge-valid' : 'badge-penuh' ?>">
                                    <?= $validationResult['valid'] ? 'Valid &bull; Diizinkan Masuk' : 'Ditolak' ?>
                                </span>
                            <?php else: ?>
                                <span class="badge-status badge-selesai">Belum diperiksa</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <?php
            $sepatuUrl = '/rink-operator/sepatu?mode=pinjam';
            if ($validationResult && ! empty($validationResult['valid'])) {
                $sepatuUrl .= '&customer=' . urlencode($validationResult['customer'])
                            . '&size=' . urlencode($validationResult['shoe_size'] ?? '')
                            . '&ticket=' . urlencode($validationResult['ticket_code']);
            }
            ?>
            <a href="<?= esc($sepatuUrl) ?>" class="btn btn-arena-outline w-100">
                <i class="bi bi-box-seam me-1" aria-hidden="true"></i>Lanjut ke Peminjaman Sepatu
            </a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/rink-validasi.js') ?>"></script>
<?= $this->endSection() ?>

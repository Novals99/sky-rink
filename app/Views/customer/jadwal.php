<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Hero Section (Ice Rink Experience) -->
<section class="customer-hero mb-4">
    <picture>
        <source type="image/webp"
                srcset="<?= base_url('assets/img/arena-hero-800.webp') ?> 800w, <?= base_url('assets/img/arena-hero.webp') ?> 1344w"
                sizes="100vw">
        <img src="<?= base_url('assets/img/arena-hero.jpg') ?>" alt="Permukaan Es Ice Skating Arena" class="customer-hero-img" width="1344" height="756">
    </picture>
    <div class="customer-hero-scrim"></div>
    <div class="customer-hero-content d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div class="hero-copy">
            <span class="hero-eyebrow"><i class="bi bi-snow2" aria-hidden="true"></i> Reservasi Sesi Harian</span>
            <h1 class="fw-bold text-white mb-2 hero-title-lg">
                Jadwal Sesi &amp; Sisa Kuota Arena
            </h1>
            <p class="small hero-subcopy mb-0">
                Pilih tanggal kunjungan Anda untuk melihat ketersediaan kuota setiap sesi skating secara langsung dan mulai pemesanan tiket.
            </p>
        </div>

        <div class="tariff-chip">
            <div class="small text-secondary fw-semibold mb-1">
                Tarif Berlaku (<?= esc($priceInfo['category']) ?>)
            </div>
            <div class="fs-4 fw-bold tnum hero-tariff-value">
                Rp <?= number_format($priceInfo['price'], 0, ',', '.') ?>
                <span class="fs-6 fw-normal text-secondary">/ tiket</span>
            </div>
            <div class="small text-secondary mt-1">
                <?= esc(date('d M Y', strtotime($selectedDate))) ?>
            </div>
        </div>
    </div>
</section>

<!-- Booking Stepper + Date Selector -->
<div class="arena-card mb-4">
    <div class="row g-3 align-items-center justify-content-between">
        <div class="col-12 col-lg-auto">
            <nav aria-label="Tahapan Pemesanan" class="booking-steps">
                <div class="booking-step-item active" aria-current="step">
                    <span class="step-num">1</span>
                    <span>Pilih Jadwal Sesi</span>
                </div>
                <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
                <div class="booking-step-item">
                    <span class="step-num">2</span>
                    <span>Tiket &amp; Perlengkapan</span>
                </div>
                <i class="bi bi-chevron-right text-muted small" aria-hidden="true"></i>
                <div class="booking-step-item">
                    <span class="step-num">3</span>
                    <span>Pembayaran &amp; E-Ticket</span>
                </div>
            </nav>
        </div>

        <div class="col-12 col-lg-auto">
            <form action="/customer/jadwal" method="get" class="d-flex flex-wrap align-items-center gap-2">
                <label for="tanggal" class="form-label mb-0 me-1 text-secondary">Tanggal Operasional:</label>
                <input type="date" class="form-control form-control-sm date-filter-input" id="tanggal" name="tanggal" value="<?= esc($selectedDate) ?>">
                <button type="submit" class="btn btn-arena-dark btn-sm">
                    <i class="bi bi-calendar-check me-1" aria-hidden="true"></i>Tampilkan Jadwal
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Daftar Sesi -->
<div class="arena-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="arena-card-title mb-0"><i class="bi bi-clock-history text-primary" aria-hidden="true"></i> Daftar Sesi Operasional</h2>
        <span class="small text-secondary tnum">Kapasitas maks. 250 pengunjung / sesi</span>
    </div>

    <div class="table-responsive">
        <table class="arena-kv-table">
            <thead>
                <tr>
                    <th scope="col">Sesi</th>
                    <th scope="col">Waktu Pelaksanaan</th>
                    <th scope="col">Okupansi &amp; Kuota</th>
                    <th scope="col">Status Sesi</th>
                    <th scope="col" class="text-end">Pemesanan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $s): ?>
                    <?php
                    $quota     = max(1, (int) $s['quota']);
                    $filled    = (int) $s['filled'];
                    $remaining = max(0, $quota - $filled);
                    $pct       = min(100, round(($filled / $quota) * 100));
                    $pctStep   = (int) (round($pct / 5) * 5);
                    $isAvailable = ($s['status'] === 'Tersedia' || $s['status'] === 'Hampir Penuh') && $remaining > 0;
                    $badgeClass = match ($s['status']) {
                        'Tersedia'     => 'badge-tersedia',
                        'Hampir Penuh' => 'badge-hampir-penuh',
                        'Penuh'        => 'badge-penuh',
                        default        => 'badge-selesai',
                    };
                    $barClass = ($pct >= 100) ? 'is-full' : (($pct >= 80) ? 'is-warning' : '');
                    ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-dark"><?= esc($s['name']) ?></div>
                            <div class="small text-secondary"><?= esc($s['shift']) ?></div>
                        </td>
                        <td class="tnum fw-medium"><?= esc($s['time_label']) ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="quota-bar d-none d-sm-block" aria-hidden="true">
                                    <div class="quota-bar-fill w-pct-<?= esc($pctStep) ?> <?= esc($barClass) ?>"></div>
                                </div>
                                <span class="fw-semibold tnum"><?= esc($filled) ?> / <?= esc($quota) ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="badge-status <?= esc($badgeClass) ?>"><?= esc($s['status']) ?></span>
                            <div class="small text-secondary mt-1 tnum">
                                <?= $s['status'] === 'Penuh' ? 'Kuota telah terpenuhi' : 'Sisa ' . esc($remaining) . ' pengunjung' ?>
                            </div>
                        </td>
                        <td class="text-end">
                            <?php if ($isAvailable): ?>
                                <a href="/customer/pesan?session=<?= urlencode($s['id']) ?>&tanggal=<?= urlencode($selectedDate) ?>"
                                   class="btn btn-arena-dark btn-sm px-3">
                                    Pilih sesi &amp; pesan <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                </a>
                            <?php else: ?>
                                <button type="button" class="btn btn-arena-outline btn-sm px-3" disabled>
                                    Tidak dapat dipesan
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-3 small text-secondary">
        <span><strong class="text-dark">Keterangan Status:</strong></span>
        <span><span class="badge-status badge-tersedia">Tersedia</span> 0&ndash;199</span>
        <span><span class="badge-status badge-hampir-penuh">Hampir Penuh</span> 200&ndash;249</span>
        <span><span class="badge-status badge-penuh">Penuh</span> 250</span>
        <span><span class="badge-status badge-selesai">Sesi telah Selesai</span> Sesi berakhir</span>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h1 class="arena-page-title">Kelola Jadwal Sesi &amp; Kuota</h1>
    <p class="arena-page-subtitle">Pengaturan jadwal operasional sesi dan kapasitas kuota pengunjung arena.</p>
</div>

<div class="row g-4">
    <!-- Left Card: Pengaturan sesi -->
    <div class="col-12 col-lg-5">
        <div class="arena-card">
            <h2 class="arena-card-title"><i class="bi bi-sliders text-primary" aria-hidden="true"></i> Pengaturan Sesi</h2>
            <form action="/manager/jadwal" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="session_id" class="form-label">Pilih Sesi</label>
                    <select class="form-select" id="session_id" name="session_id" required>
                        <?php foreach ($sessions as $s): ?>
                            <option value="<?= esc($s['id']) ?>"
                                    data-time="<?= esc($s['time_label']) ?>"
                                    data-quota="<?= esc($s['quota']) ?>"
                                    data-status="<?= esc($s['status']) ?>">
                                <?= esc($s['name']) ?> (<?= esc($s['shift']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="time_label" class="form-label">Jadwal Waktu Sesi</label>
                    <input type="text" class="form-control tnum" id="time_label" name="time_label"
                           value="<?= esc($sessions[0]['time_label'] ?? '') ?>" required>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6">
                        <label for="quota" class="form-label">Kuota Pengunjung</label>
                        <input type="number" class="form-control tnum" id="quota" name="quota" min="10" max="500"
                               value="<?= esc($sessions[0]['quota'] ?? 250) ?>" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="status" class="form-label">Status Sesi</label>
                        <select class="form-select" id="status" name="status">
                            <option value="Tersedia">Tersedia</option>
                            <option value="Hampir Penuh">Hampir Penuh</option>
                            <option value="Penuh">Penuh</option>
                            <option value="Sesi telah Selesai">Sesi telah Selesai</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-arena-dark w-100 py-2">Simpan jadwal &amp; kuota</button>
            </form>
        </div>
    </div>

    <!-- Right Card: Daftar jadwal & kuota -->
    <div class="col-12 col-lg-7">
        <div class="arena-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="arena-card-title mb-0"><i class="bi bi-calendar-range text-primary" aria-hidden="true"></i> Daftar Jadwal &amp; Kuota</h2>
                <span class="small text-secondary">Klik atau tekan Enter pada baris untuk menyunting</span>
            </div>
            <div class="table-responsive">
                <table class="arena-kv-table">
                    <thead>
                        <tr>
                            <th scope="col">Sesi</th>
                            <th scope="col">Jadwal</th>
                            <th scope="col">Okupansi</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $s): ?>
                            <?php
                            $quota   = max(1, (int) $s['quota']);
                            $pct     = min(100, round(((int) $s['filled'] / $quota) * 100));
                            $pctStep = (int) (round($pct / 5) * 5);
                            $badgeClass = match ($s['status']) {
                                'Tersedia'     => 'badge-tersedia',
                                'Hampir Penuh' => 'badge-hampir-penuh',
                                'Penuh'        => 'badge-penuh',
                                default        => 'badge-selesai',
                            };
                            ?>
                            <tr class="interactive-row"
                                tabindex="0"
                                role="button"
                                aria-selected="false"
                                aria-label="Pilih <?= esc($s['name'] . ' ' . $s['shift'] . ' ' . $s['time_label']) ?> untuk disunting"
                                data-session-row="1"
                                data-session-id="<?= esc($s['id']) ?>">
                                <td>
                                    <div class="fw-bold text-dark"><?= esc($s['name']) ?></div>
                                    <div class="small text-secondary"><?= esc($s['shift']) ?></div>
                                </td>
                                <td class="tnum"><?= esc($s['time_label']) ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="quota-bar quota-bar-sm d-none d-sm-block" aria-hidden="true">
                                            <div class="quota-bar-fill w-pct-<?= esc($pctStep) ?> <?= $pct >= 100 ? 'is-full' : ($pct >= 80 ? 'is-warning' : '') ?>"></div>
                                        </div>
                                        <span class="tnum fw-semibold"><?= esc($s['filled']) ?> / <?= esc($s['quota']) ?></span>
                                    </div>
                                </td>
                                <td><span class="badge-status <?= esc($badgeClass) ?>"><?= esc($s['status']) ?></span></td>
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
<script src="<?= base_url('assets/js/manager-jadwal.js') ?>"></script>
<?= $this->endSection() ?>

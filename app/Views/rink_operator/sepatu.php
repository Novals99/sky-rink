<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="arena-page-title">Peminjaman &amp; Pengembalian Sepatu</h1>
        <p class="arena-page-subtitle">Kelola peminjaman sepatu terhubung tiket dan tutup peminjaman aktif saat pengembalian.</p>
    </div>

    <div class="btn-group" role="group" aria-label="Mode Pencatatan">
        <a href="/rink-operator/sepatu?mode=pinjam"
           class="btn <?= $mode === 'pinjam' ? 'btn-arena-dark' : 'btn-arena-outline' ?>">
            <i class="bi bi-box-arrow-right me-1"></i>Peminjaman
        </a>
        <a href="/rink-operator/sepatu?mode=kembali"
           class="btn <?= $mode === 'kembali' ? 'btn-arena-dark' : 'btn-arena-outline' ?>">
            <i class="bi bi-box-arrow-in-left me-1"></i>Pengembalian (<?= esc(count($activeRentals)) ?>)
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="arena-card">
            <?php if ($mode === 'kembali'): ?>
                <h2 class="arena-card-title"><i class="bi bi-arrow-return-left text-primary"></i> Catat Pengembalian Sepatu</h2>
                <?php if (empty($activeRentals)): ?>
                    <div class="arena-card-muted text-center py-4 small text-secondary">
                        Tidak ada peminjaman sepatu aktif saat ini.
                    </div>
                <?php else: ?>
                    <form action="/rink-operator/sepatu" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="activity" value="Pengembalian">
                        <div class="mb-4">
                            <label for="rental_code" class="form-label">Pilih Peminjaman Aktif</label>
                            <select class="form-select" id="rental_code" name="rental_code" required>
                                <?php foreach ($activeRentals as $ar): ?>
                                    <option value="<?= esc($ar['id']) ?>">
                                        <?= esc($ar['id']) ?> &bull; <?= esc($ar['customer_name']) ?> &bull; Ukuran <?= esc($ar['shoe_size']) ?> (<?= esc($ar['shoe_code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Pengembalian akan menutup catatan aktif yang dipilih dan mengembalikan stok secara otomatis.</div>
                        </div>
                        <button type="submit" class="btn btn-arena-dark w-100 py-2">
                            <i class="bi bi-check2-circle me-1"></i>Konfirmasi Pengembalian
                        </button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <h2 class="arena-card-title"><i class="bi bi-bag-plus text-primary"></i> Catat Peminjaman Sepatu</h2>
                <form action="/rink-operator/sepatu" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="activity" value="Peminjaman">

                    <div class="mb-3">
                        <label for="ticket_code" class="form-label">Tautkan E-Ticket (Disarankan)</label>
                        <select class="form-select" id="ticket_code" name="ticket_code">
                            <option value="">-- Tanpa tautan tiket / pilih manual --</option>
                            <?php foreach ($paidTickets as $pt): ?>
                                <option value="<?= esc($pt['ticket_code']) ?>"
                                        data-customer="<?= esc($pt['customer_name']) ?>"
                                        data-size="<?= esc($pt['shoe_size']) ?>"
                                        <?= ($prefillTicket === $pt['ticket_code']) ? 'selected' : '' ?>>
                                    <?= esc($pt['ticket_code']) ?> &bull; <?= esc($pt['customer_name']) ?> (Sepatu <?= esc($pt['shoe_size']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="customer_info" class="form-label">Nama Pengunjung</label>
                        <input type="text" class="form-control" id="customer_info" name="customer_info"
                               value="<?= esc($prefillCustomer) ?>" placeholder="Nama pengunjung" required>
                    </div>

                    <div class="mb-3">
                        <label for="shoe_size" class="form-label">Ukuran Sepatu</label>
                        <select class="form-select" id="shoe_size" name="shoe_size" required>
                            <?php foreach ($shoes as $shoe): ?>
                                <option value="<?= esc($shoe['size']) ?>" <?= ($prefillSize === $shoe['size']) ? 'selected' : '' ?>>
                                    Ukuran <?= esc($shoe['size']) ?> &mdash; Tersedia: <?= esc($shoe['available']) ?> | Dipesan: <?= esc($shoe['reserved']) ?> | Dipinjam: <?= esc($shoe['borrowed']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="shoe_code" class="form-label">Kode Unit Sepatu (Opsional)</label>
                        <input type="text" class="form-control" id="shoe_code" name="shoe_code" placeholder="Contoh: SKT-39-01">
                    </div>

                    <button type="submit" class="btn btn-arena-dark w-100 py-2">Simpan Peminjaman</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="arena-card mb-4">
            <h2 class="arena-card-title"><i class="bi bi-clock-history text-warning"></i> Peminjaman Aktif (<?= esc(count($activeRentals)) ?>)</h2>
            <div class="table-responsive">
                <table class="arena-kv-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode / Tiket</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Sepatu</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($activeRentals)): ?>
                            <tr><td colspan="4" class="text-center text-secondary py-3">Tidak ada sepatu yang sedang dipinjam.</td></tr>
                        <?php else: ?>
                            <?php foreach ($activeRentals as $ar): ?>
                                <tr>
                                    <td class="tnum">
                                        <div class="fw-bold text-dark"><?= esc($ar['id']) ?></div>
                                        <div class="small text-secondary"><?= esc($ar['ticket_code']) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($ar['customer_name']) ?></div>
                                        <div class="small text-secondary tnum"><?= esc($ar['borrowed_at']) ?></div>
                                    </td>
                                    <td class="tnum">Ukuran <?= esc($ar['shoe_size']) ?> <span class="text-secondary">(<?= esc($ar['shoe_code']) ?>)</span></td>
                                    <td class="text-end">
                                        <form action="/rink-operator/sepatu" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="activity" value="Pengembalian">
                                            <input type="hidden" name="rental_code" value="<?= esc($ar['id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-arena-outline">Kembalikan</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="arena-card">
            <h2 class="arena-card-title"><i class="bi bi-journal-text text-primary"></i> Riwayat Peminjaman &amp; Pengembalian</h2>
            <div class="table-responsive">
                <table class="arena-kv-table">
                    <thead>
                        <tr>
                            <th scope="col">Customer / Tiket</th>
                            <th scope="col">Sepatu</th>
                            <th scope="col">Waktu</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rentals)): ?>
                            <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada catatan aktivitas.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rentals as $r): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= esc($r['customer_name']) ?></div>
                                        <div class="small text-secondary tnum"><?= esc($r['id']) ?> &bull; <?= esc($r['ticket_code']) ?></div>
                                    </td>
                                    <td class="tnum">Ukuran <?= esc($r['shoe_size']) ?> <span class="text-secondary">(<?= esc($r['shoe_code']) ?>)</span></td>
                                    <td class="small tnum">
                                        <div>Pinjam: <?= esc($r['borrowed_at']) ?></div>
                                        <?php if ($r['returned_at']): ?>
                                            <div class="text-success">Kembali: <?= esc($r['returned_at']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge-status <?= $r['status'] === 'Sedang Dipinjam' ? 'badge-menunggu' : 'badge-lunas' ?>">
                                            <?= esc($r['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/rink-sepatu.js') ?>"></script>
<?= $this->endSection() ?>

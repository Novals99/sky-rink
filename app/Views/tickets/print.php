<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'E-Ticket Skyrink') ?></title>
    <link href="<?= base_url('assets/css/fonts.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/print-ticket.css') ?>" rel="stylesheet">
</head>
<body>
    <div class="toolbar no-print">
        <a href="<?= esc($backUrl) ?>" class="btn">&larr; Kembali</a>
        <button type="button" class="btn btn-dark" id="printTicketBtn">Cetak E-Ticket</button>
    </div>

    <main>
        <article class="ticket print-area" aria-label="E-Ticket <?= esc($ticket['ticket_code']) ?>">
            <header class="ticket-head">
                <div>
                    <div class="eyebrow">SKY RINK &bull; E-Ticket Resmi Arena</div>
                    <h1 class="code"><?= esc($ticket['ticket_code']) ?></h1>
                </div>
                <span class="status-pill <?= $ticket['status'] === 'Sudah Digunakan' ? 'used' : '' ?>">
                    <?= esc($ticket['status']) ?>
                </span>
            </header>

            <section class="qr-wrap" aria-label="Kode QR Verifikasi">
                <img src="<?= esc($qrSvg) ?>" alt="QR Code E-Ticket <?= esc($ticket['ticket_code']) ?>" width="210" height="210">
                <div class="token-note">Tunjukkan QR Code ini kepada Rink Operator di pintu masuk arena.</div>
            </section>

            <section class="meta" aria-label="Rincian E-Ticket">
                <table>
                    <tbody>
                        <tr><th scope="row">Kode Pesanan</th><td><?= esc($ticket['order_code']) ?></td></tr>
                        <tr><th scope="row">Nama Pengunjung</th><td><?= esc($ticket['customer_name']) ?></td></tr>
                        <tr><th scope="row">Tanggal Kunjungan</th><td><?= esc(date('d M Y', strtotime($ticket['order_date']))) ?></td></tr>
                        <tr><th scope="row">Sesi Skating</th><td><?= esc($ticket['session_label']) ?></td></tr>
                        <tr><th scope="row">Ukuran Sepatu</th><td><?= esc($ticket['shoe_size']) ?></td></tr>
                        <tr><th scope="row">Alat Bantu Skating</th><td><?= esc($ticket['skating_aid']) ?></td></tr>
                        <tr><th scope="row">Loker</th><td><?= esc($ticket['locker']) ?></td></tr>
                        <tr><th scope="row">Status Pembayaran</th><td><?= esc($ticket['payment_status']) ?> (<?= esc($ticket['payment_method']) ?>)</td></tr>
                    </tbody>
                </table>
            </section>

            <footer class="foot">
                Berlaku untuk 1 kali masuk pada sesi yang tertera &bull; SKY RINK Ice Skating Arena
            </footer>
        </article>
    </main>

    <script src="<?= base_url('assets/js/print-ticket.js') ?>"></script>
</body>
</html>

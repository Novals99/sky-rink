/* ==========================================================================
   SKY RINK — Manager User Role Hint (CSP-safe)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const hint = document.getElementById('roleHint');
    if (!hint) return;

    const roleHints = {
        'Kasir': 'Peran terpilih: Kasir — mengelola transaksi dan tiket.',
        'Rink Operator': 'Peran terpilih: Rink Operator — memvalidasi e-ticket dan mencatat sepatu.',
        'SPV Operasional': 'Peran terpilih: SPV Operasional — memeriksa dan memverifikasi rekap harian.',
        'Owner': 'Peran terpilih: Owner — memantau laporan keuangan dan pengunjung.'
    };

    document.querySelectorAll('input[name="role"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            hint.textContent = roleHints[radio.value] || '';
        });
    });
});

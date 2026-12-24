/* ==========================================================================
   SKY RINK — Manager Report Chart (CSP-safe)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('managerChannelChart');
    const cfgEl = document.getElementById('managerChartConfig');
    if (!ctx || !cfgEl || typeof Chart === 'undefined') return;

    const cfg = JSON.parse(cfgEl.textContent || '{}');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Pemesanan Online', 'Transaksi Walk-In'],
            datasets: [{
                data: [Number(cfg.online || 0), Number(cfg.walkin || 0)],
                backgroundColor: ['#102A43', '#1D5B8A'],
                borderWidth: 0
            }]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            cutout: '64%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, font: { family: 'Plus Jakarta Sans', size: 12 } }
                }
            }
        }
    });
});

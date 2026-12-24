/* ==========================================================================
   SKY RINK — Owner Report Charts (CSP-safe, focus-aware F-22)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const cfgEl = document.getElementById('ownerChartConfig');
    if (!cfgEl || typeof Chart === 'undefined') return;

    const cfg = JSON.parse(cfgEl.textContent || '{}');
    const baseLegend = {
        position: 'bottom',
        labels: { boxWidth: 12, font: { family: 'Plus Jakarta Sans', size: 12 } }
    };

    const sessionCtx = document.getElementById('ownerSessionChart');
    if (sessionCtx) {
        new Chart(sessionCtx, {
            type: 'bar',
            data: {
                labels: cfg.sessionLabels || [],
                datasets: [
                    {
                        label: 'Pengunjung Terisi',
                        data: cfg.sessionFilled || [],
                        backgroundColor: '#102A43',
                        borderRadius: 6
                    },
                    {
                        label: 'Kapasitas Maksimal',
                        data: cfg.sessionQuota || [],
                        backgroundColor: '#DCEFFA',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                animation: false,
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: baseLegend },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#E5ECF2' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const methodCtx = document.getElementById('ownerMethodChart');
    if (methodCtx) {
        new Chart(methodCtx, {
            type: 'doughnut',
            data: {
                labels: cfg.methodLabels || [],
                datasets: [{
                    data: cfg.methodData || [],
                    backgroundColor: ['#102A43', '#1D5B8A', '#166534', '#854D0E'],
                    borderWidth: 0
                }]
            },
            options: {
                animation: false,
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: { legend: baseLegend }
            }
        });
    }

    const channelCtx = document.getElementById('ownerChannelChart');
    if (channelCtx) {
        new Chart(channelCtx, {
            type: 'doughnut',
            data: {
                labels: ['Online', 'Walk-In'],
                datasets: [{
                    data: [Number(cfg.channelOnline || 0), Number(cfg.channelWalkin || 0)],
                    backgroundColor: ['#102A43', '#1D5B8A'],
                    borderWidth: 0
                }]
            },
            options: {
                animation: false,
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: { legend: baseLegend }
            }
        });
    }

    const shiftCtx = document.getElementById('ownerShiftChart');
    if (shiftCtx) {
        new Chart(shiftCtx, {
            type: 'bar',
            data: {
                labels: cfg.shiftLabels || [],
                datasets: [{
                    label: 'Jumlah Pengunjung Lunas',
                    data: cfg.shiftData || [],
                    backgroundColor: '#1D5B8A',
                    borderRadius: 6
                }]
            },
            options: {
                animation: false,
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: baseLegend },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#E5ECF2' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
});

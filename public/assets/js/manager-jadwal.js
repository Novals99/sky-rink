/* ==========================================================================
   SKY RINK — Manager Schedule Row Selection (Mouse + Keyboard, WCAG 2.2 AA)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const sessSel = document.getElementById('session_id');
    const timeEl = document.getElementById('time_label');
    const quotaEl = document.getElementById('quota');
    const statusEl = document.getElementById('status');
    const rows = document.querySelectorAll('tr[data-session-row]');
    if (!sessSel || !timeEl || !quotaEl || !statusEl) return;

    function highlightSelectedRow() {
        rows.forEach(function (row) {
            const selected = row.dataset.sessionId === sessSel.value;
            row.classList.toggle('is-selected-row', selected);
            row.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
    }

    function syncSessionFields() {
        const opt = sessSel.options[sessSel.selectedIndex];
        if (!opt) return;
        timeEl.value = opt.dataset.time || '';
        quotaEl.value = opt.dataset.quota || '250';
        statusEl.value = opt.dataset.status || 'Tersedia';
        highlightSelectedRow();
    }

    function selectSession(id, focusForm) {
        sessSel.value = id;
        syncSessionFields();
        if (focusForm) {
            timeEl.focus();
        }
    }

    rows.forEach(function (row) {
        row.addEventListener('click', function () {
            selectSession(row.dataset.sessionId || '', false);
        });
        row.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectSession(row.dataset.sessionId || '', true);
            }
        });
    });

    sessSel.addEventListener('change', syncSessionFields);
    syncSessionFields();
});

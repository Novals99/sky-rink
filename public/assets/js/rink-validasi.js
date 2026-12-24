/* ==========================================================================
   SKY RINK — Rink Operator Ticket Validation Quick-Pick (CSP-safe)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('ticket_code');
    if (!input) return;
    document.querySelectorAll('.quick-tkt').forEach(function (btn) {
        btn.addEventListener('click', function () {
            input.value = btn.dataset.code || '';
            input.focus();
        });
    });
});

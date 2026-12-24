/* ==========================================================================
   SKY RINK — Standalone Printable E-Ticket Controls (CSP-safe)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const printBtn = document.getElementById('printTicketBtn');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }
});

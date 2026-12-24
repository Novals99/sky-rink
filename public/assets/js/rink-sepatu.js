/* ==========================================================================
   SKY RINK — Rink Operator Shoe Rental Autofill (CSP-safe)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const tktSel = document.getElementById('ticket_code');
    if (!tktSel) return;
    tktSel.addEventListener('change', function () {
        const opt = tktSel.options[tktSel.selectedIndex];
        if (opt && opt.value) {
            const custEl = document.getElementById('customer_info');
            const sizeEl = document.getElementById('shoe_size');
            if (custEl && opt.dataset.customer) custEl.value = opt.dataset.customer;
            if (sizeEl && opt.dataset.size && opt.dataset.size !== 'Ukur di skate rental') {
                sizeEl.value = opt.dataset.size;
            }
        }
    });
});

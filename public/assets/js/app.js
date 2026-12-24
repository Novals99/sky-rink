/* ==========================================================================
   SKY RINK — Global Progressive Behavior (CSP-safe, no inline handlers)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    // Auto-submit select/input controls marked with data-auto-submit="change"
    document.querySelectorAll('[data-auto-submit="change"]').forEach(function (el) {
        el.addEventListener('change', function () {
            if (el.form) {
                el.form.submit();
            }
        });
    });

    // Confirmation prompts on forms marked with data-confirm="message"
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const msg = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // Genuine browser print workflow for buttons/links marked data-action="print"
    document.querySelectorAll('[data-action="print"]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.preventDefault();
            window.print();
        });
    });

    // Toggle aria-expanded state cleanly for Customer mobile offcanvas drawer
    const mobileNavEl = document.getElementById('customerMobileNav');
    if (mobileNavEl) {
        const triggers = document.querySelectorAll('[data-bs-target="#customerMobileNav"]');
        mobileNavEl.addEventListener('show.bs.offcanvas', function () {
            triggers.forEach(function (t) { t.setAttribute('aria-expanded', 'true'); });
        });
        mobileNavEl.addEventListener('hide.bs.offcanvas', function () {
            triggers.forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
        });
    }
});

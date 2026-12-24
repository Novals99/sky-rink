/* ==========================================================================
   SKY RINK — Manager Inventory Form Toggle (CSP-safe)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const itemTypeEl = document.getElementById('item_type');
    const shoeSizeGroup = document.getElementById('shoeSizeGroup');
    const shoeSizeEl = document.getElementById('shoe_size');
    const stockEl = document.getElementById('stock');
    if (!itemTypeEl || !shoeSizeGroup || !shoeSizeEl || !stockEl) return;

    function syncInv() {
        if (itemTypeEl.value === 'Sepatu ice skate') {
            shoeSizeGroup.classList.remove('d-none');
            const opt = shoeSizeEl.options[shoeSizeEl.selectedIndex];
            stockEl.value = (opt && opt.dataset.stock) || '0';
        } else {
            shoeSizeGroup.classList.add('d-none');
            const opt = itemTypeEl.options[itemTypeEl.selectedIndex];
            stockEl.value = (opt && opt.dataset.stock) || '0';
        }
    }

    itemTypeEl.addEventListener('change', syncInv);
    shoeSizeEl.addEventListener('change', syncInv);
    syncInv();
});

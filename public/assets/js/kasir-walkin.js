/* ==========================================================================
   SKY RINK — Kasir Walk-In Per-Ticket Selector (CSP-safe)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const cfgEl = document.getElementById('walkinConfig');
    const qtyEl = document.getElementById('qty');
    const container = document.getElementById('walkinTicketRows');
    const glovesEl = document.getElementById('gloves_qty');
    const socksEl = document.getElementById('socks_qty');
    if (!cfgEl || !qtyEl || !container || !glovesEl || !socksEl) return;

    const cfg = JSON.parse(cfgEl.textContent || '{}');
    const unitPrice = Number(cfg.unitPrice || 0);
    const glovesPrice = Number(cfg.glovesPrice || 0);
    const socksPrice = Number(cfg.socksPrice || 0);
    const shoes = Array.isArray(cfg.shoes) ? cfg.shoes : [];
    const aids = Array.isArray(cfg.aids) ? cfg.aids : [];
    const lockers = Array.isArray(cfg.lockers) ? cfg.lockers : [];

    function formatRp(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    function createOption(value, text, price, disabled, selected) {
        const opt = document.createElement('option');
        opt.value = value;
        opt.textContent = text;
        if (price !== null && price !== undefined) opt.dataset.price = String(price);
        if (disabled) opt.disabled = true;
        if (selected) opt.selected = true;
        return opt;
    }

    function buildRow(idx) {
        const card = document.createElement('div');
        card.className = 'arena-card-muted p-3 wt-row';

        const heading = document.createElement('div');
        heading.className = 'fw-bold small text-dark mb-2';
        heading.textContent = 'Tiket #' + (idx + 1);
        card.appendChild(heading);

        const row = document.createElement('div');
        row.className = 'row g-2';

        const sCol = document.createElement('div');
        sCol.className = 'col-12 col-md-4';
        const sLbl = document.createElement('label');
        sLbl.className = 'form-label small';
        sLbl.htmlFor = 'ws_' + idx;
        sLbl.textContent = 'Ukuran Sepatu';
        const sSel = document.createElement('select');
        sSel.className = 'form-select form-select-sm wt-shoe';
        sSel.id = 'ws_' + idx;
        sSel.name = 'tickets[' + idx + '][shoe_size]';
        shoes.forEach(function (s) {
            const avail = Number(s.available || 0);
            sSel.appendChild(createOption(String(s.size), 'Ukuran ' + s.size + ' (sisa ' + avail + ')', null, avail <= 0, String(s.size) === '39' && avail > 0));
        });
        sCol.appendChild(sLbl);
        sCol.appendChild(sSel);

        const aCol = document.createElement('div');
        aCol.className = 'col-12 col-md-4';
        const aLbl = document.createElement('label');
        aLbl.className = 'form-label small';
        aLbl.htmlFor = 'wa_' + idx;
        aLbl.textContent = 'Alat Bantu';
        const aSel = document.createElement('select');
        aSel.className = 'form-select form-select-sm wt-aid';
        aSel.id = 'wa_' + idx;
        aSel.name = 'tickets[' + idx + '][aid_code]';
        aSel.appendChild(createOption('none', 'Tidak perlu', 0, false, false));
        aids.forEach(function (a) {
            const avail = Number(a.available || 0);
            aSel.appendChild(createOption(String(a.id), a.name + ' (+' + formatRp(a.price) + ', sisa ' + avail + ')', a.price, avail <= 0 || a.status === 'Nonaktif', false));
        });
        aCol.appendChild(aLbl);
        aCol.appendChild(aSel);

        const lCol = document.createElement('div');
        lCol.className = 'col-12 col-md-4';
        const lLbl = document.createElement('label');
        lLbl.className = 'form-label small';
        lLbl.htmlFor = 'wl_' + idx;
        lLbl.textContent = 'Loker';
        const lSel = document.createElement('select');
        lSel.className = 'form-select form-select-sm wt-lkr';
        lSel.id = 'wl_' + idx;
        lSel.name = 'tickets[' + idx + '][locker_code]';
        lSel.appendChild(createOption('none', 'Tidak perlu', 0, false, false));
        lockers.forEach(function (l) {
            const avail = Number(l.available || 0);
            lSel.appendChild(createOption(String(l.id), l.name + ' (+' + formatRp(l.price) + ', sisa ' + avail + ')', l.price, avail <= 0 || l.status === 'Nonaktif', false));
        });
        lCol.appendChild(lLbl);
        lCol.appendChild(lSel);

        row.appendChild(sCol);
        row.appendChild(aCol);
        row.appendChild(lCol);
        card.appendChild(row);
        return card;
    }

    function update() {
        const rows = container.querySelectorAll('.wt-row');
        let aidTotal = 0;
        let lkrTotal = 0;
        const sizes = [];
        rows.forEach(function (r) {
            sizes.push(r.querySelector('.wt-shoe').value);
            const a = r.querySelector('.wt-aid');
            const l = r.querySelector('.wt-lkr');
            aidTotal += parseInt((a.options[a.selectedIndex] && a.options[a.selectedIndex].dataset.price) || '0', 10);
            lkrTotal += parseInt((l.options[l.selectedIndex] && l.options[l.selectedIndex].dataset.price) || '0', 10);
        });
        const g = glovesEl.disabled ? 0 : Math.max(0, parseInt(glovesEl.value || '0', 10));
        const s = socksEl.disabled ? 0 : Math.max(0, parseInt(socksEl.value || '0', 10));
        const total = (rows.length * unitPrice) + aidTotal + lkrTotal + (g * glovesPrice) + (s * socksPrice);

        document.getElementById('wTicket').textContent = rows.length + 'x (' + formatRp(rows.length * unitPrice) + ')';
        document.getElementById('wShoe').textContent = sizes.join(', ');
        document.getElementById('wAid').textContent = formatRp(aidTotal);
        document.getElementById('wLocker').textContent = formatRp(lkrTotal);
        document.getElementById('wGloves').textContent = g + ' pasang (' + formatRp(g * glovesPrice) + ')';
        document.getElementById('wSocks').textContent = s + ' pasang (' + formatRp(s * socksPrice) + ')';
        document.getElementById('wTotal').textContent = formatRp(total);
    }

    function syncRows() {
        const target = Math.max(1, Math.min(10, parseInt(qtyEl.value || '1', 10)));
        while (container.children.length < target) container.appendChild(buildRow(container.children.length));
        while (container.children.length > target) container.removeChild(container.lastChild);
        update();
    }

    qtyEl.addEventListener('input', syncRows);
    qtyEl.addEventListener('change', syncRows);
    container.addEventListener('change', update);
    glovesEl.addEventListener('input', update);
    socksEl.addEventListener('input', update);
    syncRows();
});

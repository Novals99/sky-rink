/* ==========================================================================
   SKY RINK — Customer Booking Per-Ticket Selector (CSP-safe)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    const cfgEl = document.getElementById('bookingConfig');
    const qtyEl = document.getElementById('qty');
    const container = document.getElementById('ticketRowsContainer');
    const glovesEl = document.getElementById('gloves_qty');
    const socksEl = document.getElementById('socks_qty');
    if (!cfgEl || !qtyEl || !container || !glovesEl || !socksEl) return;

    const cfg = JSON.parse(cfgEl.textContent || '{}');
    const unitPrice = Number(cfg.unitPrice || 0);
    const maxQty = Number(cfg.maxQty || 1);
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
        if (price !== null && price !== undefined) {
            opt.dataset.price = String(price);
        }
        if (disabled) opt.disabled = true;
        if (selected) opt.selected = true;
        return opt;
    }

    function buildRow(idx) {
        const card = document.createElement('div');
        card.className = 'arena-card-muted p-3 ticket-row';

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-center mb-2';
        const title = document.createElement('span');
        title.className = 'fw-bold small text-dark';
        const icon = document.createElement('i');
        icon.className = 'bi bi-ticket-perforated me-1 text-primary';
        icon.setAttribute('aria-hidden', 'true');
        title.appendChild(icon);
        title.appendChild(document.createTextNode('Tiket #' + (idx + 1)));
        const priceSpan = document.createElement('span');
        priceSpan.className = 'small text-secondary tnum';
        priceSpan.textContent = formatRp(unitPrice);
        header.appendChild(title);
        header.appendChild(priceSpan);
        card.appendChild(header);

        const row = document.createElement('div');
        row.className = 'row g-2';

        // Shoe column
        const shoeCol = document.createElement('div');
        shoeCol.className = 'col-12 col-md-4';
        const shoeLbl = document.createElement('label');
        shoeLbl.className = 'form-label small';
        shoeLbl.htmlFor = 'shoe_' + idx;
        shoeLbl.textContent = 'Ukuran Sepatu';
        const shoeSel = document.createElement('select');
        shoeSel.className = 'form-select form-select-sm t-shoe';
        shoeSel.id = 'shoe_' + idx;
        shoeSel.name = 'tickets[' + idx + '][shoe_size]';
        shoes.forEach(function (s) {
            const avail = Number(s.available || 0);
            shoeSel.appendChild(createOption(
                String(s.size),
                'Ukuran ' + s.size + ' (Tersedia: ' + avail + ')',
                null,
                avail <= 0,
                String(s.size) === '39' && avail > 0
            ));
        });
        const unkWrap = document.createElement('div');
        unkWrap.className = 'form-check mt-1';
        const unkChk = document.createElement('input');
        unkChk.className = 'form-check-input t-unknown';
        unkChk.type = 'checkbox';
        unkChk.value = '1';
        unkChk.id = 'unk_' + idx;
        unkChk.name = 'tickets[' + idx + '][unknown_shoe_size]';
        const unkLbl = document.createElement('label');
        unkLbl.className = 'form-check-label small';
        unkLbl.htmlFor = 'unk_' + idx;
        unkLbl.textContent = 'Ukur di tempat';
        unkWrap.appendChild(unkChk);
        unkWrap.appendChild(unkLbl);
        shoeCol.appendChild(shoeLbl);
        shoeCol.appendChild(shoeSel);
        shoeCol.appendChild(unkWrap);

        // Aid column
        const aidCol = document.createElement('div');
        aidCol.className = 'col-12 col-md-4';
        const aidLbl = document.createElement('label');
        aidLbl.className = 'form-label small';
        aidLbl.htmlFor = 'aid_' + idx;
        aidLbl.textContent = 'Alat Bantu Skating';
        const aidSel = document.createElement('select');
        aidSel.className = 'form-select form-select-sm t-aid';
        aidSel.id = 'aid_' + idx;
        aidSel.name = 'tickets[' + idx + '][aid_code]';
        aidSel.appendChild(createOption('none', 'Tidak perlu (Rp 0)', 0, false, false));
        aids.forEach(function (a) {
            const avail = Number(a.available || 0);
            const dis = avail <= 0 || a.status === 'Nonaktif';
            aidSel.appendChild(createOption(
                String(a.id),
                a.name + ' (+' + formatRp(a.price) + ', sisa ' + avail + ')',
                a.price,
                dis,
                false
            ));
        });
        aidCol.appendChild(aidLbl);
        aidCol.appendChild(aidSel);

        // Locker column
        const lkrCol = document.createElement('div');
        lkrCol.className = 'col-12 col-md-4';
        const lkrLbl = document.createElement('label');
        lkrLbl.className = 'form-label small';
        lkrLbl.htmlFor = 'lkr_' + idx;
        lkrLbl.textContent = 'Loker';
        const lkrSel = document.createElement('select');
        lkrSel.className = 'form-select form-select-sm t-lkr';
        lkrSel.id = 'lkr_' + idx;
        lkrSel.name = 'tickets[' + idx + '][locker_code]';
        lkrSel.appendChild(createOption('none', 'Tidak perlu (Rp 0)', 0, false, false));
        lockers.forEach(function (l) {
            const avail = Number(l.available || 0);
            const dis = avail <= 0 || l.status === 'Nonaktif';
            lkrSel.appendChild(createOption(
                String(l.id),
                l.name + ' (+' + formatRp(l.price) + ', sisa ' + avail + ')',
                l.price,
                dis,
                false
            ));
        });
        lkrCol.appendChild(lkrLbl);
        lkrCol.appendChild(lkrSel);

        row.appendChild(shoeCol);
        row.appendChild(aidCol);
        row.appendChild(lkrCol);
        card.appendChild(row);
        return card;
    }

    function updateSummary() {
        const rows = container.querySelectorAll('.ticket-row');
        const qty = rows.length;
        let aidTotal = 0;
        let lkrTotal = 0;
        const sizeList = [];

        rows.forEach(function (row) {
            const shoeSel = row.querySelector('.t-shoe');
            const unkChk = row.querySelector('.t-unknown');
            const aidSel = row.querySelector('.t-aid');
            const lkrSel = row.querySelector('.t-lkr');

            shoeSel.disabled = unkChk.checked;
            sizeList.push(unkChk.checked ? 'Ukur' : shoeSel.value);
            aidTotal += parseInt((aidSel.options[aidSel.selectedIndex] && aidSel.options[aidSel.selectedIndex].dataset.price) || '0', 10);
            lkrTotal += parseInt((lkrSel.options[lkrSel.selectedIndex] && lkrSel.options[lkrSel.selectedIndex].dataset.price) || '0', 10);
        });

        const gloves = glovesEl.disabled ? 0 : Math.max(0, parseInt(glovesEl.value || '0', 10));
        const socks = socksEl.disabled ? 0 : Math.max(0, parseInt(socksEl.value || '0', 10));
        const ticketTotal = qty * unitPrice;
        const total = ticketTotal + aidTotal + lkrTotal + (gloves * glovesPrice) + (socks * socksPrice);

        document.getElementById('summaryTicket').textContent = qty + 'x (' + formatRp(ticketTotal) + ')';
        document.getElementById('summaryShoe').textContent = sizeList.join(', ');
        document.getElementById('summaryAid').textContent = formatRp(aidTotal);
        document.getElementById('summaryLocker').textContent = formatRp(lkrTotal);
        document.getElementById('summaryGloves').textContent = gloves + ' pasang (' + formatRp(gloves * glovesPrice) + ')';
        document.getElementById('summarySocks').textContent = socks + ' pasang (' + formatRp(socks * socksPrice) + ')';
        document.getElementById('summaryTotal').textContent = formatRp(total);
    }

    function syncRows() {
        const target = Math.max(1, Math.min(maxQty, parseInt(qtyEl.value || '1', 10)));
        while (container.children.length < target) {
            container.appendChild(buildRow(container.children.length));
        }
        while (container.children.length > target) {
            container.removeChild(container.lastChild);
        }
        updateSummary();
    }

    qtyEl.addEventListener('input', syncRows);
    qtyEl.addEventListener('change', syncRows);
    container.addEventListener('change', updateSummary);
    glovesEl.addEventListener('input', updateSummary);
    socksEl.addEventListener('input', updateSummary);
    syncRows();
});

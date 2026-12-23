// New-bill form: add/remove item rows and show running totals.
// Totals here are a preview in integer paisa; the server recomputes everything on issue.
const form = document.querySelector('[data-bill-form]');

if (form) {
    const lines = form.querySelector('[data-lines]');
    const vatRegistered = form.dataset.vat === '1';
    const paisa = (value, places = 2) => {
        const number = Number(String(value).trim() || 0);
        return Number.isFinite(number) && number >= 0 ? Math.round(number * 10 ** places) : 0;
    };
    const format = (amount) => (amount / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const recalculate = () => {
        let taxable = 0;
        let nontaxable = 0;
        lines.querySelectorAll('[data-line]').forEach((row) => {
            const gross = Math.round((paisa(row.querySelector('[data-qty]').value, 3) * paisa(row.querySelector('[data-rate]').value)) / 1000);
            const amount = Math.max(gross - paisa(row.querySelector('[data-discount]').value), 0);
            row.querySelector('[data-amount]').textContent = format(amount);
            if (vatRegistered && row.querySelector('[data-tax]').value === 'taxable') {
                taxable += amount;
            } else {
                nontaxable += amount;
            }
        });
        const vat = Math.round((taxable * 13) / 100);
        form.querySelector('[data-total="taxable"]').textContent = format(taxable);
        form.querySelector('[data-total="nontaxable"]').textContent = format(nontaxable);
        form.querySelector('[data-total="vat"]').textContent = format(vat);
        form.querySelector('[data-total="grand"]').textContent = format(taxable + nontaxable + vat);
    };

    const renumber = () => {
        lines.querySelectorAll('[data-line]').forEach((row, index) => {
            row.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/lines\[\d+\]/, `lines[${index}]`);
            });
        });
    };

    form.querySelector('[data-add]').addEventListener('click', () => {
        const row = lines.querySelector('[data-line]').cloneNode(true);
        row.querySelectorAll('input').forEach((field) => {
            field.value = field.matches('[data-qty]') ? '1' : '';
            field.removeAttribute('autofocus');
        });
        row.querySelector('select').selectedIndex = 0;
        lines.appendChild(row);
        renumber();
        recalculate();
        row.querySelector('input').focus();
    });

    lines.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove]') && lines.querySelectorAll('[data-line]').length > 1) {
            event.target.closest('[data-line]').remove();
            renumber();
            recalculate();
        }
    });

    // Saved items and customers: typing a saved name (or an item's code) fills the rest of the row.
    const items = JSON.parse(form.dataset.items || '[]');
    const customers = JSON.parse(form.dataset.customers || '[]');
    const same = (a, b) => String(a ?? '').trim().toLowerCase() === String(b ?? '').trim().toLowerCase();
    form.addEventListener('change', (event) => {
        const field = event.target;
        if (field.matches('[data-desc]') && field.value.trim() !== '') {
            const item = items.find((saved) => same(saved.name, field.value) || same(saved.code, field.value));
            if (item) {
                const row = field.closest('[data-line]');
                field.value = item.name;
                row.querySelector('[data-rate]').value = item.price;
                if (row.querySelector(`[data-tax] option[value="${item.tax_category}"]`)) {
                    row.querySelector('[data-tax]').value = item.tax_category;
                }
                recalculate();
            }
        }
        if (field.name === 'buyer_name') {
            const customer = customers.find((saved) => same(saved.name, field.value));
            if (customer) {
                form.querySelector('[name="buyer_pan"]').value = customer.pan ?? '';
                form.querySelector('[name="buyer_address"]').value = customer.address ?? '';
            }
        }
    });

    const mode = form.querySelector('[name="payment_mode"]');
    const showDigital = () => {
        form.querySelector('[data-digital]').hidden = !['wallet', 'card'].includes(mode.value);
    };
    mode.addEventListener('change', showDigital);
    showDigital();

    form.addEventListener('input', recalculate);
    recalculate();
}

// A bill page asks to be printed right after its print has been counted.
if (document.querySelector('[data-print-now]')) {
    window.addEventListener('load', () => window.print());
}

// Credit note form: fill every line with the quantity that can still be returned.
document.querySelector('[data-return-all]')?.addEventListener('click', (event) => {
    event.target.closest('form').querySelectorAll('[data-max]').forEach((field) => {
        field.value = field.dataset.max;
    });
});

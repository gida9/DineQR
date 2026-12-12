(() => {
    'use strict';

    const mode = document.getElementById('dq-payment-mode');
    const form = document.getElementById('dq-payment-form');
    const preview = document.getElementById('dq-items-payment-preview');
    const totalOutput = document.getElementById('dq-items-payment-total');
    const itemControls = Array.from(
        document.querySelectorAll('[data-dq-item-control]')
    );

    function toggleField(id, visible) {
        const field = document.getElementById(id);
        if (!field) return;

        field.hidden = !visible;

        const input = field.querySelector('input');
        if (input) {
            input.disabled = !visible;
            input.required = visible;
        }
    }

    function updateItemControls() {
        const itemMode = mode?.value === 'items';
        let totalCents = 0;
        let selectedCount = 0;

        itemControls.forEach((control) => {
            const checkbox = control.querySelector('[data-dq-item-check]');
            const quantity = control.querySelector('[data-dq-item-quantity]');
            const available = Number(control.dataset.availableUnits || 0);
            const unitPrice = Number(control.dataset.unitPriceCents || 0);

            if (!checkbox || !quantity) return;

            checkbox.disabled = !itemMode || available < 1;
            quantity.disabled = !itemMode || !checkbox.checked;

            if (itemMode && checkbox.checked) {
                const max = Math.max(1, available);
                quantity.max = String(max);

                let qty = Number.parseInt(quantity.value, 10);
                if (!Number.isFinite(qty) || qty < 1) qty = 1;
                if (qty > max) qty = max;
                quantity.value = String(qty);

                totalCents += unitPrice * qty;
                selectedCount++;
            }
        });

        if (preview) {
            preview.hidden = !itemMode;
        }

        if (totalOutput) {
            const currency = preview?.dataset.currency || '';
            const formatted = new Intl.NumberFormat(
                document.documentElement.lang || 'en',
                { minimumFractionDigits: 2, maximumFractionDigits: 2 }
            ).format(totalCents / 100);

            totalOutput.textContent = formatted;
            if (preview) preview.dataset.selectedCount = String(selectedCount);
        }

        return selectedCount;
    }

    function update() {
        if (!mode) return;

        toggleField('dq-amount-field', mode.value === 'partial');
        toggleField('dq-parts-field', mode.value === 'equal');
        updateItemControls();
    }

    if (mode) {
        mode.addEventListener('change', update);
        update();
    }

    itemControls.forEach((control) => {
        control.querySelector('[data-dq-item-check]')
            ?.addEventListener('change', updateItemControls);

        control.querySelector('[data-dq-item-quantity]')
            ?.addEventListener('input', updateItemControls);
    });

    form?.addEventListener('submit', (event) => {
        if (mode?.value !== 'items') return;

        const selectedCount = updateItemControls();
        if (selectedCount < 1) {
            event.preventDefault();
            window.alert('Select at least one available item.');
        }
    });

    document.getElementById('dq-print-bill')
        ?.addEventListener('click', () => window.print());
})();

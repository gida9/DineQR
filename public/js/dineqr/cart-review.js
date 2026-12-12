
(() => {
    'use strict';

    const form = document.getElementById('customer-order');
    const dialog = document.getElementById('dq-review-dialog');
    const submit = document.getElementById('place-order');
    const list = document.getElementById('dq-review-items');
    const total = document.getElementById('dq-review-total');
    const confirm = document.getElementById('dq-review-confirm');

    if (!form || !dialog || !submit || !list || !confirm) return;
    if (typeof dialog.showModal !== 'function') return;

    let approved = false;
    let sending = false;

    function review() {
        list.replaceChildren();

        let count = 0;

        form.querySelectorAll('.customer-product').forEach(card => {

            const qty = Number(
                card.querySelector('.qty')?.textContent
            );

            if (!Number.isInteger(qty) || qty < 1) return;

            count += qty;

            const row = document.createElement('div');
            row.className = 'dq-review-item';

            const title = document.createElement('span');
            const price = document.createElement('strong');

            title.textContent =
                (card.querySelector('h3')?.textContent || 'Item').trim()
                + ' × ' + qty;

            price.textContent =
                (Number(card.dataset.price) * qty).toFixed(2);

            row.append(title, price);
            list.append(row);

            const notes = card.querySelector('.item-notes')?.value;

            if (notes) {
                const detail = document.createElement('p');
                detail.className = 'muted';
                detail.textContent = notes;
                list.append(detail);
            }
        });

        total.textContent =
            document.getElementById('cart-total')?.textContent || '';

        if (count === 0) return;

        confirm.disabled = false;
        dialog.showModal();
    }

    // Capture submission before the existing ordering handler.
    form.addEventListener('submit', event => {

        if (approved && !sending) {
            approved = false;
            sending = true;
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        if (!sending) review();

    }, true);

    confirm.addEventListener('click', () => {

        if (sending || !form.reportValidity()) return;

        confirm.disabled = true;
        approved = true;
        dialog.close();

        form.requestSubmit(submit);

        approved = false;
    });

    document.getElementById('dq-review-back')
        ?.addEventListener('click', () => dialog.close());

})();

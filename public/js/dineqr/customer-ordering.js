// DINEQR SMART CART V6.4
(() => {
    'use strict';

    const form = document.getElementById('customer-order');
    const cartPanel = document.getElementById('dq-smart-cart');

    if (!form || !cartPanel) return;

    const cards = [...form.querySelectorAll('[data-product]')];
    const cart = new Map();
    const catalog = new Map();

    const labels = JSON.parse(cartPanel.dataset.labels);
    const currency = form.dataset.currency;
    const persistent = form.dataset.persistCart === 'true';
    const cartPage = form.dataset.cartStep === 'cart';
    const menuPage = form.dataset.cartStep === 'menu';

    const storageKey =
        'dineqr.cart.v6:' + window.location.pathname;

    const oldKey =
        'dineqr.cart.v4:' + window.location.pathname;

    const dialog = document.getElementById('dq-product-dialog');
    const groupBox = document.getElementById('dq-product-groups');
    const errorBox = document.getElementById('dq-product-error');
    const addButton = document.getElementById('dq-add-configured-product');
    const notice = document.getElementById('dq-cart-notice');
    const lines = document.getElementById('dq-cart-lines');
    const placeOrder = document.getElementById('place-order');

    let current = null;
    let editingKey = null;
    let dialogQty = 1;
    let submitting = false;

    const money = cents =>
        (cents / 100).toFixed(2) + ' ' + currency;

    function notify(message) {
        notice.textContent = message;
        notice.hidden = !message;
    }

    function make(tag, text, className) {
        const element = document.createElement(tag);

        if (text !== undefined) {
            element.textContent = text;
        }

        if (className) {
            element.className = className;
        }

        return element;
    }

    function button(text, action, label) {
        const element = make('button', text, 'secondary');

        element.type = 'button';

        if (label) {
            element.setAttribute('aria-label', label);
        }

        element.addEventListener('click', action);

        return element;
    }

    for (const card of cards) {

        const config = card.querySelector('.dq-product-config');

        if (!config) continue;

        const product = {
            id: String(card.dataset.product),
            name: config.dataset.productName,
            base: Math.round(Number(card.dataset.price) * 100),
            groups: JSON.parse(config.dataset.modifierGroups || '[]'),
            card,
            image: card.querySelector("img.dish-image, img.dq-product-thumbnail")?.src || "",
            description: card.querySelector(".dish-body p")?.textContent.trim() || ""
        };

        catalog.set(product.id, product);

        config.querySelector('[data-configure-product]')
            .addEventListener('click', () => openProduct(product));
    }

    function priceSelection(product, ids) {

        if (!product || !Array.isArray(ids) || ids.length > 50) {
            return null;
        }

        ids = ids.map(String);

        const selected = new Set(ids);

        if (selected.size !== ids.length) return null;

        let cents = product.base;
        const names = [];
        const matched = new Set();

        for (const group of product.groups) {

            const chosen = group.options.filter(
                option => selected.has(String(option.id))
            );

            if (
                chosen.length < group.min ||
                chosen.length > group.max
            ) {
                return null;
            }

            for (const option of chosen) {
                cents += Number(option.cents);
                names.push(group.name + ': ' + option.name);
                matched.add(String(option.id));
            }
        }

        if (
            matched.size !== selected.size ||
            !Number.isSafeInteger(cents) ||
            cents < 0 ||
            cents > 999999999999
        ) {
            return null;
        }

        return {
            cents,
            names,
            ids: [...selected].sort()
        };
    }

    function lineKey(id, ids, notes) {
        return JSON.stringify([
            String(id),
            [...ids].map(String).sort(),
            notes
        ]);
    }

    function insertLine(id, ids, notes, qty) {

        const product = catalog.get(String(id));
        const pricing = priceSelection(product, ids);

        if (!pricing) return false;

        notes = String(notes || '').slice(0, 500);
        qty = Number(qty);

        if (
            !Number.isInteger(qty) ||
            qty < 1 ||
            qty > 50
        ) return false;

        const key = lineKey(id, pricing.ids, notes);
        const existing = cart.get(key);

        if (!existing && cart.size >= 50) return false;

        const totalQty = (existing?.qty || 0) + qty;

        if (totalQty > 50) return false;

        cart.set(key, {
            product,
            ids: pricing.ids,
            names: pricing.names,
            price: pricing.cents,
            notes,
            qty: totalQty
        });

        return true;
    }

    function saveCart(submittedReference = null) {

        if (!persistent) return true;

        try {
            sessionStorage.setItem(
                storageKey,
                JSON.stringify({
                    savedAt: Date.now(),
                    submittedReference,
                    items: [...cart.values()].map(item => ({
                        id: item.product.id,
                        qty: item.qty,
                        notes: item.notes,
                        modifier_ids: item.ids,
                        price: item.price
                    }))
                })
            );

            return true;

        } catch {
            return false;
        }
    }

    function restoreCart() {

        if (!persistent) {
            try {
                const oldItems = JSON.parse(
                    form.dataset.oldItems || '[]'
                );

                let changed = false;

                if (Array.isArray(oldItems)) {
                    for (const entry of oldItems.slice(0, 50)) {
                        if (!insertLine(
                            entry.product_id,
                            entry.modifier_ids || [],
                            entry.notes,
                            entry.qty
                        )) {
                            changed = true;
                        }
                    }
                }

                if (changed) notify(labels.changed);

            } catch {
                notify(labels.changed);
            }

            return;
        }

        let changed = false;

        try {

            const raw = sessionStorage.getItem(storageKey)
                || sessionStorage.getItem(oldKey);

            if (!raw) return;

            const saved = JSON.parse(raw);

            if (
                !Array.isArray(saved.items) ||
                !Number.isFinite(Number(saved.savedAt)) ||
                Date.now() - Number(saved.savedAt) > 7200000
            ) {
                sessionStorage.removeItem(storageKey);
                sessionStorage.removeItem(oldKey);
                return;
            }

            for (const entry of saved.items.slice(0, 50)) {

                const ids = Array.isArray(entry.modifier_ids)
                    ? entry.modifier_ids
                    : [];

                const product = catalog.get(String(entry.id));
                const pricing = priceSelection(product, ids);

                if (
                    !pricing ||
                    !insertLine(entry.id, ids, entry.notes, entry.qty)
                ) {
                    changed = true;
                    continue;
                }

                if (
                    entry.price !== undefined &&
                    Number(entry.price) !== pricing.cents
                ) changed = true;
            }

            if (saveCart(saved.submittedReference || null)) {
                sessionStorage.removeItem(oldKey);
            }

        } catch {
            changed = true;
        }

        if (changed) notify(labels.changed);
    }

    function selection() {
        return [...groupBox.querySelectorAll(
            'input[data-option-id]:checked'
        )].map(input => input.dataset.optionId);
    }

    function updateDialog() {

        if (!current) return;

        const selected = selection();

        const price = priceSelection(current, selected);

        document.getElementById('dq-dialog-qty')
            .textContent = dialogQty;

        document.getElementById('dq-configured-total')
            .textContent = price
                ? money(price.cents * dialogQty)
                : '—';

        addButton.disabled = !price;

        for (const fieldset of groupBox.querySelectorAll('fieldset')) {

            const checked = [...fieldset.querySelectorAll(
                'input:checked'
            )];

            const max = Number(fieldset.dataset.max);

            fieldset.querySelectorAll(
                'input[type="checkbox"]'
            ).forEach(input => {
                input.disabled =
                    !input.checked && checked.length >= max;
            });
        }

        errorBox.hidden = true;
    }

    function openProduct(product, key = null) {

        editingKey = key;
        const existing = key === null ? null : cart.get(key);
        addButton.querySelector("span").textContent = existing ? labels.save : labels.add;

        current = product;
        const detailImage = document.getElementById('dq-detail-image');
        if (detailImage) {
            detailImage.hidden = !product.image;
            if (product.image) detailImage.src = product.image;
            else detailImage.removeAttribute('src');
        }
        const description = document.getElementById('dq-detail-description');
        if (description) {
            description.textContent = product.description;
            description.hidden = !product.description;
        }
        dialogQty = existing?.qty || 1;

        document.getElementById('dq-product-dialog-title')
            .textContent = product.name;

        document.getElementById('dq-product-base-price')
            .textContent = money(product.base);

        document.getElementById('dq-product-notes').value = existing?.notes || '';

        groupBox.replaceChildren();

        for (const group of product.groups) {

            const fieldset = make('fieldset', undefined, 'dq-option-group');

            fieldset.dataset.max = String(group.max);

            const legend = make('legend', group.name);

            const info = make(
                'small',
                (group.min > 0 ? labels.required : labels.optional)
                + ' · ' + group.min + '–' + group.max,
                'muted'
            );

            fieldset.append(legend, info);

            for (const option of group.options) {

                const label = make('label', undefined, 'dq-option-row');

                const input = document.createElement('input');

                input.type = group.max === 1
                    ? 'radio' : 'checkbox';

                input.name = 'dq_choice_' + group.id;
                input.dataset.optionId = option.id;
                input.checked = existing?.ids.includes(String(option.id)) || false;

                input.addEventListener('change', updateDialog);

                label.append(
                    input,
                    make('span', option.name, 'dq-option-name'),
                    make('small', '+' + money(option.cents))
                );

                fieldset.appendChild(label);
            }

            // Allow clearing a single optional radio selection.
            if (group.max === 1 && group.min === 0) {

                fieldset.appendChild(
                    button(labels.remove, () => {
                        fieldset.querySelectorAll('input')
                            .forEach(input => input.checked = false);

                        updateDialog();
                    })
                );
            }

            groupBox.appendChild(fieldset);
        }

        updateDialog();
        dialog.showModal();
    }

    dialog.querySelector('[data-close-product-dialog]')
        .addEventListener('click', () => dialog.close());

    dialog.querySelectorAll('[data-dialog-step]')
        .forEach(control => {

            control.addEventListener('click', () => {

                dialogQty = Math.max(
                    1,
                    Math.min(
                        50,
                        dialogQty + Number(control.dataset.dialogStep)
                    )
                );

                updateDialog();
            });
        });

    addButton.addEventListener('click', () => {

        if (!current) return;

        const ids = selection();

        if (!priceSelection(current, ids)) {
            errorBox.textContent = labels.invalid;
            errorBox.hidden = false;
            return;
        }

        const notes =
            document.getElementById('dq-product-notes').value;

        const previous = editingKey === null ? null : cart.get(editingKey);
        if (previous) cart.delete(editingKey);

        if (!insertLine(current.id, ids, notes, dialogQty)) {
            if (previous) cart.set(editingKey, previous);
            errorBox.textContent = labels.limit;
            errorBox.hidden = false;
            return;
        }

        dialog.close();

        if (!saveCart()) notify(labels.storage);

        render();
    });

    function changeQty(key, amount) {

        const item = cart.get(key);

        if (!item) return;

        const qty = item.qty + amount;

        if (qty > 50) return;

        if (qty <= 0) {
            cart.delete(key);
        } else {
            item.qty = qty;
        }

        if (!saveCart()) notify(labels.storage);
        render();
    }

    function render() {

        let count = 0;
        let total = 0;

        const quantities = new Map();

        lines.replaceChildren();

        for (const [key, item] of cart) {

            count += item.qty;
            total += item.qty * item.price;

            quantities.set(
                item.product.id,
                (quantities.get(item.product.id) || 0) + item.qty
            );

            const article = make('article', undefined, 'dq-smart-line');

            const details = make('div', undefined, 'dq-smart-line-details');

            details.appendChild(
                make('strong', item.product.name)
            );

            for (const name of item.names) {
                details.appendChild(
                    make('small', name, 'muted')
                );
            }

            if (item.notes) {
                details.appendChild(
                    make('small', item.notes, 'dq-line-note')
                );
            }

            const actions = make('div', undefined, 'dq-line-actions');

            actions.appendChild(
                make('strong', money(item.price * item.qty))
            );

            const quantity = make('div', undefined, 'dq-line-quantity');

            quantity.append(
                button('−', () => changeQty(key, -1), labels.decrease),
                make('output', String(item.qty)),
                button('+', () => changeQty(key, 1), labels.increase)
            );

            actions.append(
                quantity,
                button(labels.edit, () => openProduct(item.product, key)),
                button(labels.remove, () => {
                    cart.delete(key);
                    if (!saveCart()) notify(labels.storage);
                    render();
                })
            );

            const picture = make('div', undefined, 'dq-cart-picture');
            if (item.product.image) {
                const img = document.createElement('img');
                img.src = item.product.image;
                img.alt = '';
                picture.appendChild(img);
            } else {
                picture.textContent = item.product.name.slice(0, 1);
            }
            article.append(picture, details, actions);
            lines.appendChild(article);
        }

        for (const product of catalog.values()) {

            const quantity = quantities.get(product.id) || 0;

            const selected = product.card.querySelector(
                '[data-product-selected]'
            );

            selected.hidden = quantity === 0;

            selected.textContent =
                labels.selected + ': ' + quantity;
        }

        const headerCount = document.getElementById('dq-header-cart-count');
        if (headerCount) {
            headerCount.textContent = String(count);
            headerCount.hidden = count === 0;
        }
        document.getElementById('cart-count').textContent =
            labels.items + ': ' + count;

        document.getElementById('cart-total').textContent =
            money(total);

        document.getElementById('dq-smart-cart-empty').hidden =
            cart.size > 0;

        placeOrder.disabled =
            submitting ||
            count === 0 ||
            cart.size > 50 ||
            total > 999999999999;

        if (cartPage) {

            form.querySelectorAll('section').forEach(section => {

                if (section.querySelector('[data-product]')) {
                    section.hidden = true;
                }
            });

            const empty = document.getElementById('dq-empty-cart');

            if (empty) empty.hidden = cart.size !== 0;
        }
    }

    document.getElementById('menu-search')
        ?.addEventListener('input', event => {

            if (cartPage) return;

            const term = event.target.value.toLowerCase();

            for (const product of catalog.values()) {
                product.card.hidden = !product.card.textContent
                    .toLowerCase().includes(term);
            }
        });

    function hiddenInput(parent, name, value) {

        const input = document.createElement('input');

        input.type = 'hidden';
        input.name = name;
        input.value = value;

        parent.appendChild(input);
    }

    form.addEventListener('submit', event => {

        const total = [...cart.values()].reduce(
            (sum, item) => sum + item.qty * item.price,
            0
        );

        if (
            submitting ||
            !cart.size ||
            cart.size > 50 ||
            !Number.isSafeInteger(total) ||
            total > 999999999999
        ) {
            event.preventDefault();
            return;
        }

        if (menuPage) {

            event.preventDefault();

            if (!saveCart()) {
                notify(labels.storage);
                return;
            }

            window.location.assign(form.dataset.cartUrl);

            return;
        }

        const inputs = document.getElementById('order-inputs');

        const fieldCount = [...cart.values()].reduce(
            (sum, item) => sum + 4 + item.ids.length,
            0
        );

        if (fieldCount > 850) {
            event.preventDefault();
            notify(labels.limit);
            return;
        }

        inputs.replaceChildren();

        groupBox.querySelectorAll('input').forEach(input => {
            input.disabled = true;
        });

        let index = 0;

        for (const item of cart.values()) {

            const prefix = `items[${index}]`;

            hiddenInput(inputs, prefix + '[product_id]', item.product.id);
            hiddenInput(inputs, prefix + '[qty]', item.qty);

            hiddenInput(
                inputs,
                prefix + '[expected_unit_price_cents]',
                item.price
            );
            hiddenInput(inputs, prefix + '[notes]', item.notes);

            for (const id of item.ids) {
                hiddenInput(inputs, prefix + '[modifier_ids][]', id);
            }

            index++;
        }

        const reference = form.querySelector(
            'input[name="reference"]'
        )?.value;

        if (!saveCart(reference || null)) {
            event.preventDefault();

            groupBox.querySelectorAll('input').forEach(input => {
                input.disabled = false;
            });

            notify(labels.storage);
            return;
        }

        submitting = true;
        placeOrder.disabled = true;

        form.setAttribute('aria-busy', 'true');
    });

    document.getElementById('dq-clear-cart')
        ?.addEventListener('click', () => {

            cart.clear();

            try {
                sessionStorage.removeItem(storageKey);
                sessionStorage.removeItem(oldKey);
            } catch {}

            render();
        });

    window.addEventListener('pageshow', event => {

        if (event.persisted && persistent) {
            window.location.reload();
        } else if (event.persisted) {
            submitting = false;
            form.removeAttribute('aria-busy');
            render();
        }
    });

    document.querySelector('.dq-app-cart')?.addEventListener('click', event => {
        if (!saveCart()) {
            event.preventDefault();
            notify(labels.storage);
        }
    });
    restoreCart();
    render();

})();

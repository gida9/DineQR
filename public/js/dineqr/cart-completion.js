(() => {
    'use strict';

    const marker = document.getElementById('dq-cart-completion');

    if (!marker) return;

    const reference = marker.dataset.orderReference;

    if (!reference) return;

    try {
        const keys = [];

        for (let i = 0; i < sessionStorage.length; i++) {
            const key = sessionStorage.key(i);

            if (key?.startsWith('dineqr.cart.v6:')) {
                keys.push(key);
            }
        }

        for (const key of keys) {
            try {
                const cart = JSON.parse(
                    sessionStorage.getItem(key) || 'null'
                );

                if (cart?.submittedReference === reference) {
                    sessionStorage.removeItem(key);
                }
            } catch {
                // Do not remove unrelated carts.
            }
        }
    } catch {
        // Storage failure must not block order tracking.
    }
})();

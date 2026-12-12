(() => {
    'use strict';
    const pages = [...document.querySelectorAll('[data-preview-page]')];
    function show(page) {
        if (!pages.some(p => p.dataset.previewPage === page)) return;
        pages.forEach(p => p.hidden = p.dataset.previewPage !== page);
        window.scrollTo(0, 0);
        if (window.parent !== window) window.parent.postMessage({type:'dq-preview-page', page}, location.origin);
    }
    document.addEventListener('click', event => {
        const category = event.target.closest('[data-preview-category]');
        if (category) {
            const key = category.dataset.previewCategory;
            document.querySelectorAll('[data-preview-product-category]').forEach(card => {
                card.hidden = key !== 'all' && card.dataset.previewProductCategory !== key;
            });
            document.querySelectorAll('[data-preview-category]').forEach(button => button.setAttribute('aria-pressed', String(button === category)));
            return;
        }
        const target = event.target.closest('[data-preview-target]');
        if (!target) return;
        event.preventDefault();
        show(target.dataset.previewTarget);
    });
    window.addEventListener('message', event => {
        if (event.origin === location.origin && event.source === window.parent && event.data?.type === 'dq-studio-page') show(event.data.page);
    });
})();

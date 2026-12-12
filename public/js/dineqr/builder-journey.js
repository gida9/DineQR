
(() => {
    const button = document.getElementById(
        'dq-journey-preview-link'
    );

    const frame = document.getElementById('menu-preview');

    if (!button || !frame) return;

    button.addEventListener('click', () => {
        frame.src = button.dataset.previewUrl;
    });
})();

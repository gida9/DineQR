(() => {
    'use strict';
    const form = document.getElementById('menu-builder');
    const frame = document.getElementById('menu-preview');
    if (!form || !frame) return;
    const fields = [...form.querySelectorAll('[data-theme-field]')];
    const tabs = [...document.querySelectorAll('[data-studio-page]')];
    const palette = {white:'#ffffff',black:'#171717',pink:'#e62297',green:'#059669',amber:'#b45309',cream:'#f5efe6'};
    let current = 'landing';
    const urls = {};
    const revisions = {};
    function feedback(input, message, error = false) {
        let note = input.parentElement.querySelector('.dq-media-feedback');
        if (!note) { note = document.createElement('small'); note.className = 'dq-media-feedback'; note.setAttribute('role','status'); input.after(note); }
        note.textContent = message; note.classList.toggle('dq-media-error', error);
    }
    function send(data) { frame.contentWindow?.postMessage(data, location.origin); }
    function update(input) {
        if (!input.dataset.themeField || (input.type === 'radio' && !input.checked)) return;
        send({type:'dineqr-theme',field:input.dataset.themeField,value:input.value});
        const hex = form.querySelector(`[data-color-hex="${input.name}"]`);
        if (hex) hex.value = input.value;
        const output = form.querySelector(`[data-range-output="${input.name}"]`);
        if (output) output.textContent = input.value + 'px';
    }
    function select(page, notify = true) {
        if (!tabs.some(t => t.dataset.studioPage === page)) return;
        current = page;
        tabs.forEach(t => t.setAttribute('aria-pressed', String(t.dataset.studioPage === page)));
        if (notify) send({type:'dq-studio-page',page});
    }
    function images() {
        const doc = frame.contentDocument;
        if (!doc?.body) return;
        const logos = doc.querySelectorAll('.dq-restaurant-logo');
        if (urls.logo) for (const logo of logos) {
            const img = doc.createElement('img');
            img.className = 'dq-restaurant-logo'; img.alt = 'Restaurant logo'; img.src = urls.logo;
            logo.replaceWith(img);
        }
        if (urls.background) { doc.body.style.setProperty('--dq-theme-image', `url("${urls.background}")`); doc.body.classList.add('dq-unified'); }
        const icon = doc.querySelector('[data-dq-menu-icon]');
        if (urls.menu_icon && icon) {
            const img = doc.createElement('img'); img.className = 'dq-custom-menu-icon'; img.alt = ''; img.src = urls.menu_icon; icon.replaceChildren(img);
        }
        if (form.elements.remove_background.checked && !urls.background) doc.body.style.setProperty('--dq-theme-image','none');
        if (form.elements.remove_menu_icon.checked && icon) {
            const fallback = doc.getElementById('dq-default-menu-icon');
            icon.replaceChildren(fallback ? fallback.content.cloneNode(true) : doc.createTextNode('☰'));
        }
    }
    form.addEventListener('input', e => {
        const input = e.target;
        if (input.matches('[data-color-hex]')) {
            if (/^#[0-9a-f]{6}$/i.test(input.value)) {
                const color = form.elements.namedItem(input.dataset.colorHex);
                color.value = input.value; update(color);
            }
        } else update(input);
    });
    form.addEventListener('click', e => {
        const button = e.target.closest('[data-swatch]');
        if (!button) return;
        const input = form.elements.namedItem(button.dataset.colorTarget);
        input.value = palette[button.dataset.swatch]; update(input);
    });
    form.addEventListener('change', e => {
        const input = e.target;
        if (input.dataset.themeField) update(input);
        if (input.name === 'customer_layout' && input.checked) select('menu');
        if (['remove_background','remove_menu_icon'].includes(input.name)) {
            const name = input.name.slice(7);
            if (input.checked) {
                revisions[name] = (revisions[name] || 0) + 1;
                delete urls[name];
                const fileInput = form.elements.namedItem(name);
                fileInput.value = '';
                fileInput.setCustomValidity('');
                feedback(fileInput, 'Image removed in preview — save design to apply.');
                images();
            } else {
                frame.src = frame.getAttribute('src');
            }
            return;
        }
        if (!['logo','background','menu_icon'].includes(input.name)) return;
        const file = input.files?.[0];
        if (file && form.elements.namedItem('remove_'+input.name)) form.elements.namedItem('remove_'+input.name).checked = false;
        const revision = revisions[input.name] = (revisions[input.name] || 0) + 1;
        if (!file) { delete urls[input.name]; input.setCustomValidity(''); feedback(input,'No new image selected'); frame.src = frame.getAttribute('src'); return; }
        const max = input.name === 'background' ? 4 : 2;
        const validType = ['image/jpeg','image/png','image/webp'].includes(file.type) || (!file.type && /\.(jpe?g|png|webp)$/i.test(file.name));
        if (!validType || file.size > max * 1024 * 1024) {
            const message = `Choose a JPG, PNG or WebP up to ${max} MB (selected ${(file.size / 1048576).toFixed(2)} MB).`;
            input.setCustomValidity(message); feedback(input, message, true); return;
        }
        input.setCustomValidity('');
        feedback(input, 'Loading image…');
        const reader = new FileReader();
        reader.onerror = () => { if (revisions[input.name] === revision) { input.setCustomValidity('Cannot read image.'); feedback(input,'Cannot read image.',true); } };
        reader.onload = () => {
            if (revisions[input.name] !== revision) return;
            const probe = new Image();
            probe.onerror = () => { if (revisions[input.name] === revision) { input.setCustomValidity('Cannot decode image.'); feedback(input,'Cannot decode image.',true); } };
            probe.onload = () => {
                if (revisions[input.name] !== revision) return;
                urls[input.name] = reader.result;
                images();
                feedback(input, 'Image ready — save design to publish changes.');
            };
            probe.src = reader.result;
        };
        reader.readAsDataURL(file);
    });
    tabs.forEach(t => t.addEventListener('click', () => select(t.dataset.studioPage)));
    window.addEventListener('message', e => {
        if (e.origin === location.origin && e.source === frame.contentWindow && e.data?.type === 'dq-preview-page') select(e.data.page, false);
    });
    function sync() { fields.forEach(update); select(current); images(); }
    frame.addEventListener('load', sync);
    sync();
    document.getElementById('dq-reset-preview')?.addEventListener('click', () => {
        form.reset();
        Object.keys(revisions).forEach(k => revisions[k]++);
        form.querySelectorAll('.dq-media-feedback').forEach(n => n.remove());
        Object.keys(urls).forEach(k => delete urls[k]);
        form.querySelectorAll('input[type=file]').forEach(i => i.setCustomValidity(''));
        fields.forEach(update); frame.src = frame.getAttribute('src');
    });
})();

(() => {
    const dialog = document.getElementById('sareeTryOn');
    const triggers = document.querySelectorAll('button[aria-controls="sareeTryOn"]');
    if (!dialog || !triggers.length || typeof dialog.showModal !== 'function') return;
    triggers.forEach(button => button.addEventListener('click', () => dialog.showModal()));

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                entry.target.classList.toggle('is-in-view', entry.isIntersecting);
            });
        }, { threshold: 0.5 });
        triggers.forEach(button => observer.observe(button));
    }

    const form = dialog.querySelector('.saree-try-on__form');
    if (!form) return;
    if (location.hash === '#sareeTryOn') {
        dialog.showModal();
        history.replaceState(history.state, '', location.pathname + location.search);
    }
    const status = dialog.querySelector('[role="status"]');
    const result = dialog.querySelector('.saree-try-on__editor');
    const title = dialog.querySelector('#sareeTryOnTitle');
    const formTitle = title.textContent;
    const image = result.querySelector('img');
    const zoom = result.querySelector('.saree-try-on__zoom');
    const viewport = result.querySelector('.saree-try-on__photo-view');
    const download = result.querySelector('[download]');
    const gallery = result.querySelector('.saree-try-on__gallery-link');
    const submit = form.querySelector('button');
    const photo = form.elements.photo;
    const localPhoto = form.querySelector('.saree-try-on__local-photo');
    const pickLabel = form.querySelector('.saree-try-on__pick-action span');
    const loading = dialog.querySelector('.saree-try-on__loading');
    const intro = dialog.querySelector('.saree-try-on__intro');
    let controller;
    let imageUrl;

    function setZoom(on, point) {
        const bounds = viewport.getBoundingClientRect();
        const x = point ? (point.clientX - bounds.left) / bounds.width : .5;
        const y = point ? (point.clientY - bounds.top) / bounds.height : .5;
        zoom.setAttribute('aria-pressed', String(on));
        zoom.title = on ? 'Zoom out' : 'Zoom in';
        viewport.tabIndex = on ? 0 : -1;
        viewport.scrollLeft = on ? viewport.scrollWidth * x - viewport.clientWidth / 2 : 0;
        viewport.scrollTop = on ? viewport.scrollHeight * y - viewport.clientHeight / 2 : 0;
    }
    zoom.addEventListener('click', () => setZoom(zoom.getAttribute('aria-pressed') !== 'true'));
    image.addEventListener('click', event => setZoom(zoom.getAttribute('aria-pressed') !== 'true', event));

    function clearResult() {
        setZoom(false);
        dialog.classList.remove('saree-try-on--result');
        dialog.style.removeProperty('--photo-ratio');
        title.textContent = formTitle;
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        imageUrl = undefined;
        image.removeAttribute('src');
        download.removeAttribute('href');
        gallery.hidden = true;
        result.hidden = true;
    }

    function clearLocalPhoto() {
        const url = localPhoto.getAttribute('src');
        if (url) URL.revokeObjectURL(url);
        localPhoto.removeAttribute('src');
        localPhoto.hidden = true;
        pickLabel.textContent = 'Choose photo';
    }

    photo.addEventListener('change', async () => {
        clearResult();
        clearLocalPhoto();
        status.textContent = '';
        const file = photo.files[0];
        photo.setCustomValidity('');
        if (!file) return;
        const limit = Number(photo.dataset.maxMb);
        if (file.size > limit * 1024 * 1024) {
            photo.setCustomValidity('Choose a photo up to ' + limit + ' MB.');
        } else if (file.type && !photo.accept.split(',').includes(file.type)) {
            photo.setCustomValidity('Choose a JPG, PNG or WebP photo.');
        }
        if (!photo.reportValidity()) return;

        const url = URL.createObjectURL(file);
        localPhoto.src = url;
        try {
            await localPhoto.decode();
            if (localPhoto.getAttribute('src') !== url) return;
            localPhoto.hidden = false;
            pickLabel.textContent = 'Change photo';
        } catch {
            if (localPhoto.getAttribute('src') !== url) return;
            clearLocalPhoto();
            photo.setCustomValidity('This image could not be opened. Choose another photo.');
            photo.reportValidity();
        }
    });

    function resetForm() {
        clearResult();
        clearLocalPhoto();
        form.reset();
        photo.setCustomValidity('');
        status.textContent = '';
        submit.disabled = false;
        photo.disabled = false;
        loading.hidden = true;
        form.hidden = false;
        intro.hidden = false;
    }

    dialog.addEventListener('close', () => {
        controller?.abort();
        controller = undefined;
        resetForm();
    });

    result.querySelector('.saree-try-on__restart').addEventListener('click', () => {
        resetForm();
        photo.focus();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        clearResult();
        const request = new AbortController();
        controller = request;
        const body = new FormData(form);
        form.hidden = true;
        intro.hidden = true;
        loading.hidden = false;
        submit.disabled = true;
        photo.disabled = true;
        status.textContent = 'Generating your image. This can take a minute.';
        try {
            const response = await fetch(form.action, { method: 'POST', body, signal: request.signal });
            if (!response.ok) {
                const error = await response.json().catch(() => ({}));
                throw new Error(error.message || 'Try-on is temporarily unavailable.');
            }
            const blob = await response.blob();
            if (controller !== request) return;
            if (blob.type !== 'image/png') throw new Error('The service returned an unexpected response.');
            imageUrl = URL.createObjectURL(blob);
            image.src = imageUrl;
            await image.decode();
            if (controller !== request) return;
            clearLocalPhoto();
            download.href = imageUrl;
            const saved = response.headers.get('X-Try-On-Saved') === '1';
            gallery.hidden = !saved;
            dialog.style.setProperty('--photo-ratio', image.naturalWidth / image.naturalHeight);
            title.textContent = 'Your saree preview';
            result.hidden = false;
            dialog.classList.add('saree-try-on--result');
            status.textContent = saved ? '' : 'Gallery save failed. Download your photo to keep it.';
            if (dialog.open) title.focus({ preventScroll: true });
        } catch (error) {
            if (controller === request) {
                clearResult();
                form.hidden = false;
                intro.hidden = false;
                status.textContent = error.message;
            }
        } finally {
            if (controller === request) {
                submit.disabled = false;
                loading.hidden = true;
                photo.disabled = false;
                controller = undefined;
            }
        }
    });
})();

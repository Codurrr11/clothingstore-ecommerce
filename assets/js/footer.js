(() => {
    const sections = [...document.querySelectorAll('details.saree-footer__section')];
    const mobile = window.matchMedia('(max-width: 767px)');
    const updateSections = () => sections.forEach(section => {
        section.open = !mobile.matches;
        const summary = section.querySelector('summary');
        if (mobile.matches) summary.removeAttribute('tabindex');
        else summary.tabIndex = -1;
    });
    updateSections();
    mobile.addEventListener('change', updateSections);
    sections.forEach(section => section.querySelector('summary').addEventListener('click', event => {
        if (!mobile.matches) event.preventDefault();
    }));
    const form = document.getElementById('footerNewsletter');
    if (!form) return;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const button = form.querySelector('button');
        const status = document.getElementById('footerNewsletterStatus');
        button.disabled = true;
        button.textContent = 'Subscribing…';
        status.hidden = false;
        status.textContent = '';
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            const data = await response.json();
            status.textContent = data.message || 'Please try again shortly.';
            if (response.ok && data.success) form.reset();
        } catch (_) {
            status.textContent = 'Could not connect. Please try again shortly.';
        } finally {
            button.disabled = false;
            button.textContent = 'Subscribe';
        }
    });
})();

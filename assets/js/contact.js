/**
 * CLOTHING STORE — CONTACT & ATELIERS INTERACTION SCRIPT
 *
 * The form posts to contact.php, which stores the enquiry and answers JSON.
 * With scripting off the same form still submits normally and the page renders
 * the result, so nothing here is load-bearing for delivery.
 */

document.addEventListener('DOMContentLoaded', function () {
    const contactForm = document.getElementById('contactForm');
    const formAlert = document.getElementById('formAlert');
    const storeSelect = document.getElementById('contactStore');

    // Handle "Book Appointment" or store inquiry buttons from cards
    const bookButtons = document.querySelectorAll('[data-book-store]');
    bookButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const storeVal = this.getAttribute('data-book-store');
            if (storeSelect && storeVal) {
                storeSelect.value = storeVal;
            }
            const formSection = document.getElementById('contactFormSection');
            if (formSection) {
                formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    function showAlert(message, isError) {
        if (!formAlert) { return; }
        formAlert.textContent = message;
        formAlert.classList.toggle('is-error', !!isError);
        formAlert.classList.add('is-visible');
        formAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // Handle Form Submit
    if (contactForm) {
        contactForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const submitBtn = contactForm.querySelector('.contact-form-submit');
            const originalText = submitBtn ? submitBtn.innerHTML : 'Send Message';

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = 'Sending...';
            }

            fetch('contact', {
                method: 'POST',
                body: new FormData(contactForm),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(res => res.json())
                .then(resp => {
                    showAlert(resp.message, !resp.success);
                    if (resp.success) {
                        contactForm.reset();
                    }
                })
                .catch(() => {
                    showAlert('We could not send your message just now. Please try again, or call us directly.', true);
                })
                .finally(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    }
                });
        });
    }
});

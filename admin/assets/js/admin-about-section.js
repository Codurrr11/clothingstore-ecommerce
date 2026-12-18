/**
 * RK ADMIN — HOME ABOUT SECTION CONTROLLER
 *
 * Image preview and AJAX save for about-section.php. Self-contained: the page
 * loads this before admin.js, so it carries its own toast helper rather than
 * reaching into that file's closure.
 */
(function () {
    'use strict';

    var form = document.getElementById('aboutForm');
    if (!form) { return; }

    var submitBtn = document.getElementById('aboutSubmitBtn');

    var imageInput  = document.getElementById('aboutImage');
    var dropzone    = document.getElementById('aboutDropzone');
    var thumb       = document.getElementById('aboutDropzoneThumb');
    var filenameEl  = document.getElementById('aboutDropzoneFilename');
    var statusEl    = document.getElementById('aboutDropzoneStatus');

    var MAX_BYTES = 5 * 1024 * 1024;

    /* ======================================================================
       Toast
       ====================================================================== */
    function showToast(message, type) {
        // One look for every admin notification: the shared SweetAlert popup
        if (window.Swal && typeof window.showAdminToast === 'function') { return window.showAdminToast(message, type, true); }
        type = type || 'success';

        var container = document.getElementById('adminToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'adminToastContainer';
            container.className = 'admin-toast-container';
            document.body.appendChild(container);
        }

        var iconClass = 'bi-exclamation-circle-fill admin-toast__icon--error';
        if (type === 'success') {
            iconClass = 'bi-check-circle-fill admin-toast__icon--success';
        } else if (type === 'warning') {
            iconClass = 'bi-exclamation-triangle-fill admin-toast__icon--warning';
        }

        var toast = document.createElement('div');
        toast.className = 'admin-toast admin-toast--' + type;

        var icon = document.createElement('i');
        icon.className = 'bi ' + iconClass;
        icon.setAttribute('aria-hidden', 'true');

        var text = document.createElement('span');
        text.textContent = message;

        toast.appendChild(icon);
        toast.appendChild(text);
        container.appendChild(toast);

        setTimeout(function () {
            toast.classList.add('is-leaving');
            setTimeout(function () {
                if (toast.parentNode) { toast.parentNode.removeChild(toast); }
            }, 200);
        }, 3500);
    }

    /* ======================================================================
       Live image preview
       ====================================================================== */
    if (imageInput) {
        imageInput.addEventListener('change', function () {
            if (!this.files || !this.files[0]) { return; }

            var file = this.files[0];

            if (!file.type.match(/^image\//)) {
                showToast('Please select a valid image file (JPG, PNG, WEBP, GIF).', 'error');
                this.value = '';
                return;
            }
            if (file.size > MAX_BYTES) {
                showToast('Image file size must not exceed 5MB.', 'error');
                this.value = '';
                return;
            }

            var reader = new FileReader();
            reader.onload = function (e) {
                thumb.src = e.target.result;
                filenameEl.textContent = file.name;
                statusEl.textContent   = (file.size / 1024).toFixed(1) + ' KB • Selected';
                dropzone.classList.add('has-preview');
            };
            reader.readAsDataURL(file);
        });
    }

    /* ======================================================================
       Save
       ====================================================================== */
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var btnText  = submitBtn.querySelector('.btn-text');
        var original = btnText.textContent;

        submitBtn.disabled = true;
        btnText.textContent = 'Saving...';

        fetch('about-section', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showToast(resp.message, 'success');

                // The file input is cleared so a second save does not re-upload
                // the same picture; the stored path is already committed.
                if (resp.image) {
                    imageInput.value = '';
                    thumb.src = resp.image;
                    filenameEl.textContent = 'Current Portrait';
                    statusEl.textContent   = 'Click or drop new file to replace';
                }
            } else {
                showToast(resp.message || 'Failed to save the about section.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while saving the about section.', 'error');
        })
        .finally(function () {
            submitBtn.disabled = false;
            btnText.textContent = original;
        });
    });
})();

/**
 * RK ADMIN — ABOUT OUR APPROACH CONTROLLER
 */
(function () {
    'use strict';

    var form = document.getElementById('aboutApproachForm');
    if (!form) { return; }

    var submitBtn  = document.getElementById('aboutApproachSubmitBtn');
    var dropzone   = document.getElementById('approachDropzone');
    var fileInput  = document.getElementById('approachImage');
    var thumb      = document.getElementById('approachDropzoneThumb');
    var filenameEl = document.getElementById('approachDropzoneFilename');
    var statusEl   = document.getElementById('approachDropzoneStatus');
    var MAX_BYTES  = 5 * 1024 * 1024;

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
        if (type === 'success') { iconClass = 'bi-check-circle-fill admin-toast__icon--success'; }
        else if (type === 'warning') { iconClass = 'bi-exclamation-triangle-fill admin-toast__icon--warning'; }

        var toast = document.createElement('div');
        toast.className = 'admin-toast admin-toast--' + type;
        var icon = document.createElement('i');
        icon.className = 'bi ' + iconClass;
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

    var flash = document.getElementById('adminFlashMessage');
    if (flash) {
        var msg = flash.getAttribute('data-message');
        var type = flash.getAttribute('data-type') || 'success';
        if (msg) { showToast(msg, type); }
    }

    // Dropzone logic
    if (dropzone && fileInput) {
        function handleFile(file) {
            if (!file) { return; }
            if (!file.type.match(/^image\//)) {
                showToast('Please select a valid image file (JPG, PNG, WEBP, GIF).', 'error');
                return;
            }
            if (file.size > MAX_BYTES) {
                showToast('Image file size must not exceed 5MB.', 'error');
                return;
            }

            var reader = new FileReader();
            reader.onload = function (e) {
                if (thumb) { thumb.src = e.target.result; }
                dropzone.classList.add('has-preview');
                if (filenameEl) { filenameEl.textContent = file.name; }
                if (statusEl) { statusEl.textContent = (file.size / 1024).toFixed(1) + ' KB — Ready to upload'; }
            };
            reader.readAsDataURL(file);
        }

        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files[0]) {
                handleFile(fileInput.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                handleFile(e.dataTransfer.files[0]);
            }
        });
    }

    // AJAX submit
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var btnText = submitBtn ? submitBtn.querySelector('.btn-text') : null;
        var original = btnText ? btnText.textContent : 'Save Changes';

        if (submitBtn) {
            submitBtn.disabled = true;
            if (btnText) { btnText.textContent = 'Saving...'; }
        }

        fetch('about-approach', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showToast(resp.message, 'success');
                if (resp.image && thumb) {
                    thumb.src = resp.image;
                }
            } else {
                showToast(resp.message || 'Failed to save approach section.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while saving.', 'error');
        })
        .finally(function () {
            if (submitBtn) {
                submitBtn.disabled = false;
                if (btnText) { btnText.textContent = original; }
            }
        });
    });
})();

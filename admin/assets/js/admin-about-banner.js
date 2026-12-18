/**
 * RK ADMIN — ABOUT HERO BANNER CONTROLLER
 *
 * Real-time WYSIWYG preview, image dropzone, and AJAX save for about-banner.php.
 */
(function () {
    'use strict';

    var form = document.getElementById('aboutBannerForm');
    if (!form) { return; }

    var submitBtn = document.getElementById('aboutBannerSubmitBtn');

    // Form inputs
    var inputEyebrow     = document.getElementById('bannerEyebrow');
    var inputScriptTitle = document.getElementById('bannerScriptTitle');
    var inputTitle1      = document.getElementById('bannerTitleLine1');
    var inputTitle2      = document.getElementById('bannerTitleLine2');
    var inputDesc        = document.getElementById('bannerDescription');
    var imageInput       = document.getElementById('bannerImage');

    // Dropzone elements
    var dropzone    = document.getElementById('bannerDropzone');
    var thumb       = document.getElementById('bannerDropzoneThumb');
    var filenameEl  = document.getElementById('bannerDropzoneFilename');
    var statusEl    = document.getElementById('bannerDropzoneStatus');

    // Preview elements
    var previewContainer   = document.getElementById('bannerLivePreview');
    var previewEyebrow     = document.getElementById('previewEyebrow');
    var previewScript      = document.getElementById('previewScript');
    var previewTitle1      = document.getElementById('previewTitle1');
    var previewTitle2      = document.getElementById('previewTitle2');
    var previewTitle2Break = document.getElementById('previewTitle2Break');
    var previewDesc        = document.getElementById('previewDesc');

    var MAX_BYTES = 5 * 1024 * 1024;

    /* ======================================================================
       Toast Notification Helper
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

    /* Check for Flash Message from PHP */
    var flash = document.getElementById('adminFlashMessage');
    if (flash) {
        var msg  = flash.getAttribute('data-message');
        var type = flash.getAttribute('data-type') || 'success';
        if (msg) {
            showToast(msg, type);
        }
    }

    /* ======================================================================
       Real-Time Live Preview Sync
       ====================================================================== */
    function updateLivePreview() {
        // 1. Eyebrow badge
        if (inputEyebrow && previewEyebrow) {
            var valEyebrow = inputEyebrow.value.trim();
            if (valEyebrow) {
                previewEyebrow.textContent = valEyebrow;
                previewEyebrow.style.display = 'inline-block';
            } else {
                previewEyebrow.style.display = 'none';
            }
        }

        // 2. Script accent
        if (inputScriptTitle && previewScript) {
            var valScript = inputScriptTitle.value.trim();
            if (valScript) {
                previewScript.textContent = valScript;
                previewScript.style.display = 'block';
            } else {
                previewScript.style.display = 'none';
            }
        }

        // 3. Title Line 1
        if (inputTitle1 && previewTitle1) {
            previewTitle1.textContent = inputTitle1.value.trim() || 'Clothing Store';
        }

        // 4. Title Line 2
        if (inputTitle2 && previewTitle2 && previewTitle2Break) {
            var valT2 = inputTitle2.value.trim();
            if (valT2) {
                previewTitle2.textContent = valT2;
                previewTitle2.style.display = 'inline';
                previewTitle2Break.style.display = 'inline';
            } else {
                previewTitle2.style.display = 'none';
                previewTitle2Break.style.display = 'none';
            }
        }

        // 5. Description
        if (inputDesc && previewDesc) {
            var valDesc = inputDesc.value.trim();
            if (valDesc) {
                previewDesc.textContent = valDesc;
                previewDesc.style.display = 'block';
            } else {
                previewDesc.style.display = 'none';
            }
        }
    }

    if (inputEyebrow)     { inputEyebrow.addEventListener('input', updateLivePreview); }
    if (inputScriptTitle) { inputScriptTitle.addEventListener('input', updateLivePreview); }
    if (inputTitle1)      { inputTitle1.addEventListener('input', updateLivePreview); }
    if (inputTitle2)      { inputTitle2.addEventListener('input', updateLivePreview); }
    if (inputDesc)        { inputDesc.addEventListener('input', updateLivePreview); }

    /* ======================================================================
       Image Selection & Preview
       ====================================================================== */
    function handleImageFile(file) {
        if (!file) { return; }

        if (!file.type.match(/^image\//)) {
            showToast('Please select a valid image file (JPG, PNG, WEBP, GIF).', 'error');
            if (imageInput) { imageInput.value = ''; }
            return;
        }
        if (file.size > MAX_BYTES) {
            showToast('Image file size must not exceed 5MB.', 'error');
            if (imageInput) { imageInput.value = ''; }
            return;
        }

        var reader = new FileReader();
        reader.onload = function (e) {
            var resultUrl = e.target.result;
            if (thumb) { thumb.src = resultUrl; }
            if (filenameEl) { filenameEl.textContent = file.name; }
            if (statusEl) { statusEl.textContent = (file.size / 1024).toFixed(1) + ' KB • Selected'; }
            if (dropzone) { dropzone.classList.add('has-preview'); }

            // Update live preview card background
            if (previewContainer) {
                previewContainer.style.backgroundImage = 'linear-gradient(180deg, rgba(30, 4, 7, 0.68) 0%, rgba(18, 2, 4, 0.92) 100%), url("' + resultUrl + '")';
            }
        };
        reader.readAsDataURL(file);
    }

    if (imageInput) {
        imageInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                handleImageFile(this.files[0]);
            }
        });
    }

    /* Drag and drop support */
    if (dropzone) {
        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', function (e) {
            var dt = e.dataTransfer;
            if (dt && dt.files && dt.files[0]) {
                if (imageInput) {
                    imageInput.files = dt.files;
                }
                handleImageFile(dt.files[0]);
            }
        });
    }

    /* ======================================================================
       AJAX Form Save
       ====================================================================== */
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var btnText  = submitBtn ? submitBtn.querySelector('.btn-text') : null;
        var original = btnText ? btnText.textContent : 'Save Changes';

        if (submitBtn) {
            submitBtn.disabled = true;
            if (btnText) { btnText.textContent = 'Saving...'; }
        }

        fetch('about-banner', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showToast(resp.message, 'success');

                if (resp.image) {
                    if (imageInput) { imageInput.value = ''; }
                    if (thumb) { thumb.src = resp.image; }
                    if (filenameEl) { filenameEl.textContent = 'Current Banner Image'; }
                    if (statusEl) { statusEl.textContent = 'Click or drop new image to replace'; }
                    if (previewContainer) {
                        previewContainer.style.backgroundImage = 'linear-gradient(180deg, rgba(30, 4, 7, 0.68) 0%, rgba(18, 2, 4, 0.92) 100%), url("' + resp.image + '")';
                    }
                }
            } else {
                showToast(resp.message || 'Failed to save the about banner.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while saving the about banner.', 'error');
        })
        .finally(function () {
            if (submitBtn) {
                submitBtn.disabled = false;
                if (btnText) { btnText.textContent = original; }
            }
        });
    });
})();

/**
 * RK ADMIN — HOME HERO SLIDER CONTROLLER
 *
 * Modal, AJAX CRUD and image preview for hero-slider.php. Self-contained: the
 * page loads this before admin.js, so it carries its own toast helper rather
 * than reaching into that file's closure.
 */
(function () {
    'use strict';

    var modalOverlay = document.getElementById('heroModalOverlay');
    var heroForm     = document.getElementById('heroForm');

    if (!modalOverlay || !heroForm) { return; }

    var modalTitle     = document.getElementById('heroModalTitle');
    var modalSubtitle  = document.getElementById('heroModalSubtitle');
    var modalDeleteBtn = document.getElementById('heroModalDeleteBtn');
    var modalSubmitBtn = document.getElementById('heroModalSubmitBtn');

    var actionInput = document.getElementById('heroAction');
    var idInput     = document.getElementById('heroId');
    var imageInput  = document.getElementById('heroImage');

    var dropzone         = document.getElementById('heroDropzone');
    var dropzoneThumb    = document.getElementById('heroDropzoneThumb');
    var dropzoneFilename = document.getElementById('heroDropzoneFilename');
    var dropzoneStatus   = document.getElementById('heroDropzoneStatus');

    var openAddBtn   = document.getElementById('openAddSlideBtn');
    var countValueEl = document.getElementById('slideCountValue');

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
       Modal
       ====================================================================== */
    function openModal(mode, data) {
        imageInput.value = '';
        dropzone.classList.remove('has-preview');

        if (mode === 'edit' && data) {
            modalTitle.textContent    = 'Edit Slide';
            modalSubtitle.textContent = 'Upload a new banner to replace this slide.';
            actionInput.value = 'edit';
            idInput.value     = data.id;

            if (data.image) {
                dropzoneThumb.src = data.image;
                dropzoneFilename.textContent = 'Current Banner';
                dropzoneStatus.textContent   = 'Click or drop new file to replace';
                dropzone.classList.add('has-preview');
            }

            modalDeleteBtn.classList.remove('admin-is-hidden');
            modalSubmitBtn.querySelector('.btn-text').textContent = 'Update Slide';
        } else {
            modalTitle.textContent    = 'Add New Slide';
            modalSubtitle.textContent = 'Upload the banner image for this slide.';
            actionInput.value = 'add';
            idInput.value     = '';

            modalDeleteBtn.classList.add('admin-is-hidden');
            modalSubmitBtn.querySelector('.btn-text').textContent = 'Save Slide';
        }

        modalOverlay.classList.add('is-active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modalOverlay.classList.remove('is-active');
        document.body.style.overflow = '';
    }

    if (openAddBtn) {
        openAddBtn.addEventListener('click', function () { openModal('add'); });
    }

    document.querySelectorAll('[data-close-hero-modal]').forEach(function (btn) {
        btn.addEventListener('click', closeModal);
    });

    modalOverlay.addEventListener('click', function (e) {
        if (e.target === modalOverlay) { closeModal(); }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modalOverlay.classList.contains('is-active')) {
            closeModal();
        }
    });

    /* ======================================================================
       Live image preview
       ====================================================================== */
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
            dropzoneThumb.src = e.target.result;
            dropzoneFilename.textContent = file.name;
            dropzoneStatus.textContent   = (file.size / 1024).toFixed(1) + ' KB • Selected';
            dropzone.classList.add('has-preview');
        };
        reader.readAsDataURL(file);
    });

    /* ======================================================================
       Table refresh + row listeners
       ====================================================================== */
    function csrfToken() {
        var el = document.querySelector('input[name="csrf_token"]');
        return el ? el.value : '';
    }

    function refreshTable() {
        fetch('hero-slider?fetch_table=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data.success) { return; }

            var container = document.getElementById('heroTableContainer');
            if (container) {
                container.innerHTML = data.html;
                attachRowListeners();
            }
            if (countValueEl) {
                countValueEl.textContent = data.count + (data.count === 1 ? ' Slide' : ' Slides');
            }
        })
        .catch(function (err) {
            console.error('Error reloading hero slides table:', err);
        });
    }

    function attachRowListeners() {
        document.querySelectorAll('.js-edit-slide').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal('edit', {
                    id:    this.getAttribute('data-id'),
                    image: this.getAttribute('data-image')
                });
            });
        });

        document.querySelectorAll('.js-delete-slide').forEach(function (btn) {
            btn.addEventListener('click', function () {
                executeDelete(this.getAttribute('data-id'), this.getAttribute('data-label'));
            });
        });

        var emptyAddBtn = document.getElementById('emptyAddSlideBtn');
        if (emptyAddBtn) {
            emptyAddBtn.addEventListener('click', function () { openModal('add'); });
        }
    }

    /* ======================================================================
       Delete
       ====================================================================== */
    async function executeDelete(id, label) {
        if (!id) { return; }

        var name = label || 'this slide';
        if (!(await window.rkConfirm('Are you sure you want to delete ' + name + '? This will permanently remove its image.'))) {
            return;
        }

        var formData = new FormData();
        formData.append('action', 'delete');
        formData.append('slide_id', id);
        formData.append('csrf_token', csrfToken());

        fetch('hero-slider', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showToast(resp.message, 'success');
                closeModal();
                refreshTable();
            } else {
                showToast(resp.message || 'Failed to delete slide.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while deleting the slide.', 'error');
        });
    }

    modalDeleteBtn.addEventListener('click', function () {
        executeDelete(idInput.value, 'this slide');
    });

    /* ======================================================================
       Submit
       ====================================================================== */
    heroForm.addEventListener('submit', function (e) {
        e.preventDefault();

        var isAdd = actionInput.value === 'add';
        if (!imageInput.files || !imageInput.files[0]) {
            showToast(isAdd ? 'Please choose a slide image to upload.'
                            : 'Choose a replacement image to update this slide.', 'warning');
            return;
        }

        var btnText  = modalSubmitBtn.querySelector('.btn-text');
        var original = btnText.textContent;

        modalSubmitBtn.disabled = true;
        btnText.textContent = 'Saving...';

        fetch('hero-slider', {
            method: 'POST',
            body: new FormData(heroForm),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showToast(resp.message, 'success');
                closeModal();
                refreshTable();
            } else {
                showToast(resp.message || 'Failed to save the slide.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while saving the slide.', 'error');
        })
        .finally(function () {
            modalSubmitBtn.disabled = false;
            btnText.textContent = original;
        });
    });

    attachRowListeners();
})();

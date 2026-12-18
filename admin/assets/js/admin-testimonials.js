/**
 * RK ADMIN — HOME TESTIMONIALS CONTROLLER
 *
 * Two independent savers on one page: the section heading form at the top, and
 * the review table's add / edit / delete modal below it. Self-contained: the
 * page loads this before admin.js, so it carries its own toast helper rather
 * than reaching into that file's closure.
 */
(function () {
    'use strict';

    var headingForm  = document.getElementById('testimonialHeadingForm');
    var modalOverlay = document.getElementById('reviewModalOverlay');
    var reviewForm   = document.getElementById('reviewForm');

    if (!headingForm && !modalOverlay) { return; }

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

    function csrfToken() {
        var el = document.querySelector('input[name="csrf_token"]');
        return el ? el.value : '';
    }

    /* Posts a form and swaps the button label while it is in flight. */
    function submitForm(form, button, onSuccess) {
        var btnText  = button.querySelector('.btn-text');
        var original = btnText.textContent;

        button.disabled = true;
        btnText.textContent = 'Saving...';

        fetch('testimonials', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showToast(resp.message, 'success');
                if (onSuccess) { onSuccess(resp); }
            } else {
                showToast(resp.message || 'Failed to save.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while saving.', 'error');
        })
        .finally(function () {
            button.disabled = false;
            btnText.textContent = original;
        });
    }

    /* ======================================================================
       1. Section heading form
       ====================================================================== */
    if (headingForm) {
        headingForm.addEventListener('submit', function (e) {
            e.preventDefault();
            submitForm(headingForm, document.getElementById('testiHeadingSubmitBtn'));
        });
    }

    if (!modalOverlay || !reviewForm) { return; }

    /* ======================================================================
       2. Review modal
       ====================================================================== */
    var modalTitle     = document.getElementById('reviewModalTitle');
    var modalSubtitle  = document.getElementById('reviewModalSubtitle');
    var modalDeleteBtn = document.getElementById('reviewModalDeleteBtn');
    var modalSubmitBtn = document.getElementById('reviewModalSubmitBtn');

    var actionInput   = document.getElementById('reviewAction');
    var idInput       = document.getElementById('reviewId');
    var nameInput     = document.getElementById('reviewName');
    var locationInput = document.getElementById('reviewLocation');
    var ratingInput   = document.getElementById('reviewRating');
    var dateInput     = document.getElementById('reviewDate');
    var quoteInput    = document.getElementById('reviewQuote');
    var imageInput    = document.getElementById('reviewImage');
    var imageReqMark  = document.getElementById('reviewImageReq');

    var dropzone         = document.getElementById('reviewDropzone');
    var dropzoneThumb    = document.getElementById('reviewDropzoneThumb');
    var dropzoneFilename = document.getElementById('reviewDropzoneFilename');
    var dropzoneStatus   = document.getElementById('reviewDropzoneStatus');

    var openAddBtn   = document.getElementById('openAddReviewBtn');
    var countValueEl = document.getElementById('reviewCountValue');
    var searchInput  = document.getElementById('reviewSearchInput');

    function openModal(mode, data) {
        imageInput.value = '';
        dropzone.classList.remove('has-preview');

        if (mode === 'edit' && data) {
            modalTitle.textContent    = 'Edit Review';
            modalSubtitle.textContent = 'Update the reviewer details, their words or their photo.';
            actionInput.value = 'edit';
            idInput.value     = data.id;

            nameInput.value     = data.name || '';
            locationInput.value = data.location || '';
            ratingInput.value   = data.rating || '5';
            dateInput.value     = data.date || '';
            quoteInput.value    = data.quote || '';

            // The photo already exists, so an edit may leave it untouched.
            imageInput.required = false;
            if (imageReqMark) { imageReqMark.hidden = true; }

            if (data.image) {
                dropzoneThumb.src = data.image;
                dropzoneFilename.textContent = (data.name || 'Reviewer') + ' Photo';
                dropzoneStatus.textContent   = 'Click or drop new file to replace';
                dropzone.classList.add('has-preview');
            }

            modalDeleteBtn.classList.remove('admin-is-hidden');
            modalSubmitBtn.querySelector('.btn-text').textContent = 'Update Review';
        } else {
            modalTitle.textContent    = 'Add New Review';
            modalSubtitle.textContent = 'Enter the reviewer details and their words.';
            actionInput.value = 'add';
            idInput.value     = '';

            nameInput.value     = '';
            locationInput.value = '';
            ratingInput.value   = '5';
            dateInput.value     = '';
            quoteInput.value    = '';
            imageInput.required = true;
            if (imageReqMark) { imageReqMark.hidden = false; }

            modalDeleteBtn.classList.add('admin-is-hidden');
            modalSubmitBtn.querySelector('.btn-text').textContent = 'Save Review';
        }

        modalOverlay.classList.add('is-active');
        document.body.style.overflow = 'hidden';
        setTimeout(function () { nameInput.focus(); }, 100);
    }

    function closeModal() {
        modalOverlay.classList.remove('is-active');
        document.body.style.overflow = '';
    }

    if (openAddBtn) {
        openAddBtn.addEventListener('click', function () { openModal('add'); });
    }

    document.querySelectorAll('[data-close-review-modal]').forEach(function (btn) {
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

    /* --- Live photo preview ---------------------------------------------- */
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
       3. Table refresh, row listeners and filtering
       ====================================================================== */
    function applySearchFilter() {
        if (!searchInput) { return; }
        var term = searchInput.value.trim().toLowerCase();

        document.querySelectorAll('#testimonialTableBody tr').forEach(function (row) {
            row.hidden = term !== '' && row.textContent.toLowerCase().indexOf(term) === -1;
        });
    }

    function refreshTable() {
        fetch('testimonials?fetch_table=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data.success) { return; }

            var container = document.getElementById('testimonialTableContainer');
            if (container) {
                container.innerHTML = data.html;
                attachRowListeners();
                applySearchFilter();
            }
            if (countValueEl) {
                countValueEl.textContent = data.count + (data.count === 1 ? ' Review' : ' Reviews');
            }
        })
        .catch(function (err) {
            console.error('Error reloading reviews table:', err);
        });
    }

    function attachRowListeners() {
        document.querySelectorAll('.js-edit-review').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal('edit', {
                    id:       this.getAttribute('data-id'),
                    name:     this.getAttribute('data-name'),
                    location: this.getAttribute('data-location'),
                    quote:    this.getAttribute('data-quote'),
                    rating:   this.getAttribute('data-rating'),
                    date:     this.getAttribute('data-date'),
                    image:    this.getAttribute('data-image')
                });
            });
        });

        document.querySelectorAll('.js-delete-review').forEach(function (btn) {
            btn.addEventListener('click', function () {
                executeDelete(this.getAttribute('data-id'), this.getAttribute('data-name'));
            });
        });

        var emptyAddBtn = document.getElementById('emptyAddReviewBtn');
        if (emptyAddBtn) {
            emptyAddBtn.addEventListener('click', function () { openModal('add'); });
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applySearchFilter);
    }

    /* ======================================================================
       4. Delete
       ====================================================================== */
    async function executeDelete(id, name) {
        if (!id) { return; }

        if (!(await window.rkConfirm('Are you sure you want to delete the review by "' + (name || 'this reviewer') + '"? This will permanently remove its photo.'))) {
            return;
        }

        var formData = new FormData();
        formData.append('action', 'delete');
        formData.append('review_id', id);
        formData.append('csrf_token', csrfToken());

        fetch('testimonials', {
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
                showToast(resp.message || 'Failed to delete review.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while deleting the review.', 'error');
        });
    }

    modalDeleteBtn.addEventListener('click', function () {
        executeDelete(idInput.value, nameInput.value);
    });

    /* ======================================================================
       5. Save a review
       ====================================================================== */
    reviewForm.addEventListener('submit', function (e) {
        e.preventDefault();

        if (actionInput.value === 'add' && (!imageInput.files || !imageInput.files[0])) {
            showToast('Please choose a reviewer photo to upload.', 'warning');
            return;
        }

        submitForm(reviewForm, modalSubmitBtn, function () {
            closeModal();
            refreshTable();
        });
    });

    attachRowListeners();
})();

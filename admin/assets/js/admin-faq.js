/**
 * RK ADMIN — HOME FAQ CONTROLLER
 *
 * Two independent savers on one page: the section heading form at the top, and
 * the question table's add / edit / delete modal below it. Self-contained: the
 * page loads this before admin.js, so it carries its own toast helper rather
 * than reaching into that file's closure.
 */
(function () {
    'use strict';

    var headingForm  = document.getElementById('faqHeadingForm');
    var modalOverlay = document.getElementById('faqModalOverlay');
    var faqForm      = document.getElementById('faqForm');

    if (!headingForm && !modalOverlay) { return; }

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

        fetch('faq', {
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
            submitForm(headingForm, document.getElementById('faqHeadingSubmitBtn'));
        });
    }

    if (!modalOverlay || !faqForm) { return; }

    /* ======================================================================
       2. Question modal
       ====================================================================== */
    var modalTitle     = document.getElementById('faqModalTitle');
    var modalSubtitle  = document.getElementById('faqModalSubtitle');
    var modalDeleteBtn = document.getElementById('faqModalDeleteBtn');
    var modalSubmitBtn = document.getElementById('faqModalSubmitBtn');

    var actionInput   = document.getElementById('faqAction');
    var idInput       = document.getElementById('faqId');
    var questionInput = document.getElementById('faqQuestion');
    var answerInput   = document.getElementById('faqAnswer');

    var openAddBtn   = document.getElementById('openAddFaqBtn');
    var countValueEl = document.getElementById('faqCountValue');
    var searchInput  = document.getElementById('faqSearchInput');

    function openModal(mode, data) {
        if (mode === 'edit' && data) {
            modalTitle.textContent    = 'Edit Question';
            modalSubtitle.textContent = 'Update the question or the answer shown when it expands.';
            actionInput.value = 'edit';
            idInput.value     = data.id;

            questionInput.value = data.question || '';
            answerInput.value   = data.answer || '';

            modalDeleteBtn.classList.remove('admin-is-hidden');
            modalSubmitBtn.querySelector('.btn-text').textContent = 'Update Question';
        } else {
            modalTitle.textContent    = 'Add New Question';
            modalSubtitle.textContent = 'Enter the question and the answer shown when it expands.';
            actionInput.value = 'add';
            idInput.value     = '';

            questionInput.value = '';
            answerInput.value   = '';

            modalDeleteBtn.classList.add('admin-is-hidden');
            modalSubmitBtn.querySelector('.btn-text').textContent = 'Save Question';
        }

        modalOverlay.classList.add('is-active');
        document.body.style.overflow = 'hidden';
        setTimeout(function () { questionInput.focus(); }, 100);
    }

    function closeModal() {
        modalOverlay.classList.remove('is-active');
        document.body.style.overflow = '';
    }

    if (openAddBtn) {
        openAddBtn.addEventListener('click', function () { openModal('add'); });
    }

    document.querySelectorAll('[data-close-faq-modal]').forEach(function (btn) {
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
       3. Table refresh, row listeners and filtering
       ====================================================================== */
    function applySearchFilter() {
        if (!searchInput) { return; }
        var term = searchInput.value.trim().toLowerCase();

        document.querySelectorAll('#faqTableBody tr').forEach(function (row) {
            row.hidden = term !== '' && row.textContent.toLowerCase().indexOf(term) === -1;
        });
    }

    function refreshTable() {
        fetch('faq?fetch_table=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data.success) { return; }

            var container = document.getElementById('faqTableContainer');
            if (container) {
                container.innerHTML = data.html;
                attachRowListeners();
                applySearchFilter();
            }
            if (countValueEl) {
                countValueEl.textContent = data.count + (data.count === 1 ? ' Question' : ' Questions');
            }
        })
        .catch(function (err) {
            console.error('Error reloading FAQ table:', err);
        });
    }

    function attachRowListeners() {
        document.querySelectorAll('.js-edit-faq').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal('edit', {
                    id:       this.getAttribute('data-id'),
                    question: this.getAttribute('data-question'),
                    answer:   this.getAttribute('data-answer')
                });
            });
        });

        document.querySelectorAll('.js-delete-faq').forEach(function (btn) {
            btn.addEventListener('click', function () {
                executeDelete(this.getAttribute('data-id'), this.getAttribute('data-question'));
            });
        });

        var emptyAddBtn = document.getElementById('emptyAddFaqBtn');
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
    async function executeDelete(id, question) {
        if (!id) { return; }

        var label = question ? '"' + question + '"' : 'this question';
        if (!(await window.rkConfirm('Are you sure you want to delete ' + label + '?'))) {
            return;
        }

        var formData = new FormData();
        formData.append('action', 'delete');
        formData.append('faq_id', id);
        formData.append('csrf_token', csrfToken());

        fetch('faq', {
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
                showToast(resp.message || 'Failed to delete question.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while deleting the question.', 'error');
        });
    }

    modalDeleteBtn.addEventListener('click', function () {
        executeDelete(idInput.value, questionInput.value);
    });

    /* ======================================================================
       5. Save a question
       ====================================================================== */
    faqForm.addEventListener('submit', function (e) {
        e.preventDefault();
        submitForm(faqForm, modalSubmitBtn, function () {
            closeModal();
            refreshTable();
        });
    });

    attachRowListeners();
})();

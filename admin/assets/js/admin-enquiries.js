/**
 * RK ADMIN — CONTACT ENQUIRIES CONTROLLER
 *
 * Read-only detail modal, mark-as-read and delete for enquiries.php.
 * Self-contained: the page loads this before admin.js, so it carries its own
 * toast helper rather than reaching into that file's closure.
 */
(function () {
    'use strict';

    var modalOverlay = document.getElementById('enquiryModalOverlay');
    if (!modalOverlay) { return; }

    var modalTitle    = document.getElementById('enquiryModalTitle');
    var modalSubtitle = document.getElementById('enquiryModalSubtitle');
    var deleteBtn     = document.getElementById('enquiryModalDeleteBtn');
    var replyBtn      = document.getElementById('enquiryReplyBtn');

    var idInput      = document.getElementById('enquiryId');
    var emailLink    = document.getElementById('enquiryDetailEmail');
    var phoneLink    = document.getElementById('enquiryDetailPhone');
    var phoneRow     = document.getElementById('enquiryPhoneRow');
    var subjectEl    = document.getElementById('enquiryDetailSubject');
    var subjectRow   = document.getElementById('enquirySubjectRow');
    var messageEl    = document.getElementById('enquiryDetailMessage');

    var countValueEl  = document.getElementById('enquiryCountValue');
    var unreadBadge   = document.getElementById('enquiryUnreadBadge');
    var unreadValueEl = document.getElementById('enquiryUnreadValue');
    var searchInput   = document.getElementById('enquirySearchInput');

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

    function setUnread(count) {
        if (unreadValueEl) { unreadValueEl.textContent = count; }
        if (unreadBadge) { unreadBadge.classList.toggle('admin-is-hidden', count === 0); }
    }

    /* ======================================================================
       Detail modal
       ====================================================================== */
    function openModal(data) {
        idInput.value = data.id;

        modalTitle.textContent    = data.name || 'Enquiry';
        modalSubtitle.textContent = data.date ? 'Received ' + data.date : 'Received';

        // textContent throughout: the customer wrote this, so it is never
        // interpreted as markup.
        emailLink.textContent = data.email || '';
        emailLink.href        = data.email ? 'mailto:' + data.email : '#';

        if (data.phone) {
            phoneLink.textContent = data.phone;
            phoneLink.href        = 'tel:' + data.phone.replace(/[^0-9+]/g, '');
            phoneRow.hidden = false;
        } else {
            phoneRow.hidden = true;
        }

        if (data.subject) {
            subjectEl.textContent = data.subject;
            subjectRow.hidden = false;
        } else {
            subjectRow.hidden = true;
        }

        messageEl.textContent = data.message || '';

        if (replyBtn) {
            replyBtn.href = data.email
                ? 'mailto:' + data.email + '?subject=' + encodeURIComponent('Re: ' + (data.subject || 'Your enquiry'))
                : '#';
        }

        modalOverlay.classList.add('is-active');
        document.body.style.overflow = 'hidden';

        // Opening an enquiry is what marks it read.
        if (data.status === 'new') {
            markRead(data.id);
        }
    }

    function closeModal() {
        modalOverlay.classList.remove('is-active');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-close-enquiry-modal]').forEach(function (btn) {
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
       Mark read
       ====================================================================== */
    function markRead(id) {
        var formData = new FormData();
        formData.append('action', 'mark_read');
        formData.append('enquiry_id', id);
        formData.append('csrf_token', csrfToken());

        fetch('enquiries', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (!resp.success) { return; }

            if (typeof resp.unread !== 'undefined') { setUnread(resp.unread); }

            // Update the row in place rather than reloading the whole table
            // under the open modal.
            var row = document.getElementById('enquiryRow_' + id);
            if (row) {
                row.classList.remove('is-unread');
                var pill = row.querySelector('.admin-enquiry-status');
                if (pill) {
                    pill.className = 'admin-enquiry-status admin-enquiry-status--read';
                    pill.textContent = 'Read';
                }
                var viewBtn = row.querySelector('.js-view-enquiry');
                if (viewBtn) { viewBtn.setAttribute('data-status', 'read'); }
            }
        })
        .catch(function () { /* a failed read flag is not worth interrupting for */ });
    }

    /* ======================================================================
       Table refresh, row listeners and filtering
       ====================================================================== */
    function applySearchFilter() {
        if (!searchInput) { return; }
        var term = searchInput.value.trim().toLowerCase();

        document.querySelectorAll('#enquiryTableBody tr').forEach(function (row) {
            row.hidden = term !== '' && row.textContent.toLowerCase().indexOf(term) === -1;
        });
    }

    function refreshTable() {
        fetch('enquiries?fetch_table=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data.success) { return; }

            var container = document.getElementById('enquiryTableContainer');
            if (container) {
                container.innerHTML = data.html;
                attachRowListeners();
                applySearchFilter();
            }
            if (countValueEl) {
                countValueEl.textContent = data.count + (data.count === 1 ? ' Enquiry' : ' Enquiries');
            }
            if (typeof data.unread !== 'undefined') { setUnread(data.unread); }
        })
        .catch(function (err) {
            console.error('Error reloading enquiries table:', err);
        });
    }

    function attachRowListeners() {
        document.querySelectorAll('.js-view-enquiry').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal({
                    id:      this.getAttribute('data-id'),
                    name:    this.getAttribute('data-name'),
                    email:   this.getAttribute('data-email'),
                    phone:   this.getAttribute('data-phone'),
                    subject: this.getAttribute('data-subject'),
                    message: this.getAttribute('data-message'),
                    date:    this.getAttribute('data-date'),
                    status:  this.getAttribute('data-status')
                });
            });
        });

        document.querySelectorAll('.js-delete-enquiry').forEach(function (btn) {
            btn.addEventListener('click', function () {
                executeDelete(this.getAttribute('data-id'), this.getAttribute('data-name'));
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applySearchFilter);
    }

    /* ======================================================================
       Delete
       ====================================================================== */
    async function executeDelete(id, name) {
        if (!id) { return; }

        var message = 'Delete the enquiry from "' + (name || 'this customer') + '"? This cannot be undone.';
        var confirmed;
        if (window.Swal && typeof window.rkSwal === 'function') {
            var result = await window.rkSwal({
                title: 'Delete enquiry?', text: message, icon: 'warning', tone: 'danger',
                showCancelButton: true, confirmButtonText: 'Delete', cancelButtonText: 'Cancel'
            });
            confirmed = result.isConfirmed;
        } else {
            confirmed = window.confirm(message);
        }
        if (!confirmed) { return; }

        var formData = new FormData();
        formData.append('action', 'delete');
        formData.append('enquiry_id', id);
        formData.append('csrf_token', csrfToken());

        fetch('enquiries', {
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
                showToast(resp.message || 'Failed to delete enquiry.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while deleting the enquiry.', 'error');
        });
    }

    deleteBtn.addEventListener('click', function () {
        var row = document.getElementById('enquiryRow_' + idInput.value);
        var name = row ? row.querySelector('.admin-cat-name').textContent : '';
        executeDelete(idInput.value, name);
    });

    attachRowListeners();
})();

/**
 * RK ADMIN — STORE LOCATIONS CONTROLLER
 *
 * Modal and AJAX CRUD for store-locations.php. Self-contained: the page loads
 * this before admin.js, so it carries its own toast helper rather than
 * reaching into that file's closure.
 */
(function () {
    'use strict';

    var modalOverlay = document.getElementById('storeModalOverlay');
    var storeForm    = document.getElementById('storeForm');

    if (!modalOverlay || !storeForm) { return; }

    var modalTitle     = document.getElementById('storeModalTitle');
    var modalSubtitle  = document.getElementById('storeModalSubtitle');
    var modalDeleteBtn = document.getElementById('storeModalDeleteBtn');
    var modalSubmitBtn = document.getElementById('storeModalSubmitBtn');

    var actionInput  = document.getElementById('storeAction');
    var idInput      = document.getElementById('storeId');
    var nameInput    = document.getElementById('storeName');
    var cityInput    = document.getElementById('storeCity');
    var addressInput = document.getElementById('storeAddress');
    var phoneInput   = document.getElementById('storePhone');
    var mapInput     = document.getElementById('storeMap');

    var openAddBtn   = document.getElementById('openAddStoreBtn');
    var countValueEl = document.getElementById('storeCountValue');
    var searchInput  = document.getElementById('storeSearchInput');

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

    /* ======================================================================
       Modal
       ====================================================================== */
    function openModal(mode, data) {
        if (mode === 'edit' && data) {
            modalTitle.textContent    = 'Edit Store';
            modalSubtitle.textContent = 'Update this boutique’s address or contact details.';
            actionInput.value = 'edit';
            idInput.value     = data.id;

            nameInput.value    = data.name || '';
            cityInput.value    = data.city || '';
            addressInput.value = data.address || '';
            phoneInput.value   = data.phone || '';
            mapInput.value     = data.map || '';

            modalDeleteBtn.classList.remove('admin-is-hidden');
            modalSubmitBtn.querySelector('.btn-text').textContent = 'Update Store';
        } else {
            modalTitle.textContent    = 'Add New Store';
            modalSubtitle.textContent = 'Enter the boutique address and contact details.';
            actionInput.value = 'add';
            idInput.value     = '';

            nameInput.value    = '';
            cityInput.value    = '';
            addressInput.value = '';
            phoneInput.value   = '';
            mapInput.value     = '';

            modalDeleteBtn.classList.add('admin-is-hidden');
            modalSubmitBtn.querySelector('.btn-text').textContent = 'Save Store';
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

    document.querySelectorAll('[data-close-store-modal]').forEach(function (btn) {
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
       Table refresh, row listeners and filtering
       ====================================================================== */
    function applySearchFilter() {
        if (!searchInput) { return; }
        var term = searchInput.value.trim().toLowerCase();

        document.querySelectorAll('#storeTableBody tr').forEach(function (row) {
            row.hidden = term !== '' && row.textContent.toLowerCase().indexOf(term) === -1;
        });
    }

    function refreshTable() {
        fetch('store-locations?fetch_table=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data.success) { return; }

            var container = document.getElementById('storeTableContainer');
            if (container) {
                container.innerHTML = data.html;
                attachRowListeners();
                applySearchFilter();
            }
            if (countValueEl) {
                countValueEl.textContent = data.count + (data.count === 1 ? ' Store' : ' Stores');
            }
        })
        .catch(function (err) {
            console.error('Error reloading stores table:', err);
        });
    }

    function attachRowListeners() {
        document.querySelectorAll('.js-edit-store').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal('edit', {
                    id:      this.getAttribute('data-id'),
                    city:    this.getAttribute('data-city'),
                    name:    this.getAttribute('data-name'),
                    address: this.getAttribute('data-address'),
                    phone:   this.getAttribute('data-phone'),
                    map:     this.getAttribute('data-map')
                });
            });
        });

        document.querySelectorAll('.js-delete-store').forEach(function (btn) {
            btn.addEventListener('click', function () {
                executeDelete(this.getAttribute('data-id'), this.getAttribute('data-name'));
            });
        });

        var emptyAddBtn = document.getElementById('emptyAddStoreBtn');
        if (emptyAddBtn) {
            emptyAddBtn.addEventListener('click', function () { openModal('add'); });
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applySearchFilter);
    }

    /* ======================================================================
       Delete
       ====================================================================== */
    async function executeDelete(id, name) {
        if (!id) { return; }

        if (!(await window.rkConfirm('Are you sure you want to delete the store "' + (name || 'this store') + '"?'))) {
            return;
        }

        var formData = new FormData();
        formData.append('action', 'delete');
        formData.append('store_id', id);
        formData.append('csrf_token', csrfToken());

        fetch('store-locations', {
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
                showToast(resp.message || 'Failed to delete store.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while deleting the store.', 'error');
        });
    }

    modalDeleteBtn.addEventListener('click', function () {
        executeDelete(idInput.value, nameInput.value);
    });

    /* ======================================================================
       Save
       ====================================================================== */
    storeForm.addEventListener('submit', function (e) {
        e.preventDefault();

        var btnText  = modalSubmitBtn.querySelector('.btn-text');
        var original = btnText.textContent;

        modalSubmitBtn.disabled = true;
        btnText.textContent = 'Saving...';

        fetch('store-locations', {
            method: 'POST',
            body: new FormData(storeForm),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showToast(resp.message, 'success');
                closeModal();
                refreshTable();
            } else {
                showToast(resp.message || 'Failed to save the store.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while saving the store.', 'error');
        })
        .finally(function () {
            modalSubmitBtn.disabled = false;
            btnText.textContent = original;
        });
    });

    attachRowListeners();
})();

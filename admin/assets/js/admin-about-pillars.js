/**
 * RK ADMIN — ABOUT PILLARS & SERVICES CONTROLLER
 *
 * Real-time WYSIWYG card simulation and AJAX save for about-pillars.php.
 */
(function () {
    'use strict';

    var form = document.getElementById('aboutPillarsForm');
    if (!form) { return; }

    var submitBtn = document.getElementById('aboutPillarsSubmitBtn');

    // Heading inputs
    var inputHeading1 = document.getElementById('headingLine1');
    var inputHeading2 = document.getElementById('headingLine2');

    // Heading preview elements
    var previewHeading1     = document.getElementById('previewHeading1');
    var previewHeading2     = document.getElementById('previewHeading2');
    var previewHeadingBreak = document.getElementById('previewHeadingBreak');

    // SVG icon templates map
    var SVG_ICONS = {
        'services': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-8"></path><path d="M12 14C8 14 5 11 5 7c4 0 7 3 7 7z"></path><path d="M12 14c4 0 7-3 7-7-4 0-7 3-7 7z"></path></svg>',
        'heritage': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>',
        'shop':     '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>',
        'sparkles': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>',
        'gem':      '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 18 3 22 9 12 22 2 9 6 3"></polygon></svg>',
        'heart':    '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg>'
    };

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
       Heading Live Preview
       ====================================================================== */
    function updateHeadingPreview() {
        if (inputHeading1 && previewHeading1) {
            previewHeading1.textContent = inputHeading1.value.trim() || 'Sourcing & styling beautiful';
        }
        if (inputHeading2 && previewHeading2 && previewHeadingBreak) {
            var valH2 = inputHeading2.value.trim();
            if (valH2) {
                previewHeading2.textContent = valH2;
                previewHeading2.style.display = 'inline';
                previewHeadingBreak.style.display = 'inline';
            } else {
                previewHeading2.style.display = 'none';
                previewHeadingBreak.style.display = 'none';
            }
        }
    }

    if (inputHeading1) { inputHeading1.addEventListener('input', updateHeadingPreview); }
    if (inputHeading2) { inputHeading2.addEventListener('input', updateHeadingPreview); }

    /* ======================================================================
       Pillars Live Preview
       ====================================================================== */
    // Icon changes
    document.querySelectorAll('.admin-pillar-icon-select').forEach(function (select) {
        select.addEventListener('change', function () {
            var pid = select.getAttribute('data-pillar-id');
            var iconKey = select.value;
            var svgHtml = SVG_ICONS[iconKey] || SVG_ICONS['services'];

            var indicator = document.getElementById('pillarIconIndicator_' + pid);
            if (indicator) { indicator.innerHTML = svgHtml; }

            var previewIcon = document.getElementById('previewColIcon_' + pid);
            if (previewIcon) { previewIcon.innerHTML = svgHtml; }
        });
    });

    // Label changes
    document.querySelectorAll('.admin-pillar-input-label').forEach(function (input) {
        input.addEventListener('input', function () {
            var pid = input.getAttribute('data-pillar-id');
            var val = input.value.trim();

            var cardTitle = document.getElementById('pillarCardTitle_' + pid);
            if (cardTitle) { cardTitle.textContent = val || ('Pillar #' + pid); }

            var previewLabel = document.getElementById('previewColLabel_' + pid);
            if (previewLabel) { previewLabel.textContent = val || 'Pillar'; }
        });
    });

    // Description changes
    document.querySelectorAll('.admin-pillar-input-desc').forEach(function (textarea) {
        textarea.addEventListener('input', function () {
            var pid = textarea.getAttribute('data-pillar-id');
            var previewDesc = document.getElementById('previewColDesc_' + pid);
            if (previewDesc) {
                previewDesc.textContent = textarea.value.trim();
            }
        });
    });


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

        fetch('about-pillars', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showToast(resp.message, 'success');
            } else {
                showToast(resp.message || 'Failed to save pillars and services.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while saving pillars and services.', 'error');
        })
        .finally(function () {
            if (submitBtn) {
                submitBtn.disabled = false;
                if (btnText) { btnText.textContent = original; }
            }
        });
    });
})();

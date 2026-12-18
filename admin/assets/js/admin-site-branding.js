/**
 * RK ADMIN — SITE BRANDING & SOCIAL LINKS JAVASCRIPT
 *
 * Handles live previewing of header logo, favicon, and footer logo,
 * real-time social link reflection into live preview cards, and smooth
 * AJAX form submission with modern animated toasts and in-page alert banners.
 *
 * ZERO default browser window.rkAlert() calls.
 */

(function () {
    'use strict';

    /* ======================================================================
       TOAST NOTIFICATION ENGINE
       ====================================================================== */
    function showToast(message, type) {
        // One look for every admin notification: the shared SweetAlert popup
        if (window.Swal && typeof window.showAdminToast === 'function') { return window.showAdminToast(message, type, true); }
        type = type || 'success';

        // 1. Check if global admin.js toast is available
        if (typeof window.showAdminToast === 'function') {
            window.showAdminToast(message, type);
            return;
        }
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
            return;
        }

        // 2. Fallback direct toast element creation matching admin.css design tokens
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

        var span = document.createElement('span');
        span.textContent = message;

        toast.appendChild(icon);
        toast.appendChild(span);
        container.appendChild(toast);

        setTimeout(function () {
            toast.classList.add('is-leaving');
            setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 250);
        }, 3500);
    }

    /* ======================================================================
       IN-PAGE ALERT BANNER HELPER
       ====================================================================== */
    function showInPageAlert(message, type) {
        var alertContainer = document.getElementById('brandingAlertContainer');
        if (!alertContainer) return;

        type = type || 'success';
        var iconClass = (type === 'success') ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill';

        alertContainer.innerHTML =
            '<div class="admin-alert admin-alert--' + type + '" role="alert">' +
                '<div class="admin-alert__body">' +
                    '<i class="bi ' + iconClass + ' admin-alert__icon" aria-hidden="true"></i>' +
                    '<div>' + message + '</div>' +
                '</div>' +
                '<button type="button" class="admin-alert__close" onclick="this.closest(\'.admin-alert\').remove();" aria-label="Dismiss alert">&times;</button>' +
            '</div>';

        alertContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    /* Check for Non-AJAX Flash Message from PHP */
    var flash = document.getElementById('adminFlashMessage');
    if (flash) {
        var msg  = flash.getAttribute('data-message');
        var type = flash.getAttribute('data-type') || 'success';
        if (msg) {
            showToast(msg, type);
        }
    }

    /* ======================================================================
       IMAGE PREVIEWS
       ====================================================================== */
    function bindImagePreview(inputId, previewImgIds) {
        var input = document.getElementById(inputId);
        if (!input) return;

        input.addEventListener('change', function (e) {
            var file = e.target.files && e.target.files[0];
            if (!file) return;

            // Validate image type
            if (!file.type.match(/^image\//) && !file.name.match(/\.(ico|svg|png|jpg|jpeg|webp)$/i)) {
                showToast('Please select a valid image file (.png, .jpg, .webp, .svg, .ico).', 'warning');
                input.value = '';
                return;
            }

            // Max 5MB
            if (file.size > 5 * 1024 * 1024) {
                showToast('Selected file exceeds the 5MB size limit.', 'error');
                input.value = '';
                return;
            }

            var reader = new FileReader();
            reader.onload = function (evt) {
                previewImgIds.forEach(function (targetId) {
                    var el = document.getElementById(targetId);
                    if (el) {
                        el.src = evt.target.result;
                    }
                });
            };
            reader.readAsDataURL(file);
        });
    }

    bindImagePreview('inputHeaderLogo', ['previewHeaderLogo', 'simHeaderLogo']);
    bindImagePreview('inputFavicon', ['previewFavicon', 'simTabFavicon']);
    bindImagePreview('inputFooterLogo', ['previewFooterLogo', 'simFooterLogo']);

    /* ======================================================================
       LIVE SOCIAL LINKS SYNC
       ====================================================================== */
    function bindSocialSync(inputId, linkId) {
        var input = document.getElementById(inputId);
        var link  = document.getElementById(linkId);
        if (!input || !link) return;

        input.addEventListener('input', function () {
            var val = input.value.trim();
            link.href = val || '#';
            link.style.opacity = val ? '1' : '0.4';
        });
    }

    bindSocialSync('socialInstagram', 'simLinkInstagram');
    bindSocialSync('socialFacebook', 'simLinkFacebook');
    bindSocialSync('socialWhatsapp', 'simLinkWhatsapp');
    bindSocialSync('socialPinterest', 'simLinkPinterest');
    bindSocialSync('socialYoutube', 'simLinkYoutube');

    /* ======================================================================
       AJAX FORM SUBMISSION (ELEGANT TOAST & BANNER FEEDBACK — ZERO BROWSER ALERTS)
       ====================================================================== */
    var form      = document.getElementById('brandingForm');
    var submitBtn = document.getElementById('brandingSubmitBtn');

    if (form && submitBtn) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var btnText      = submitBtn.querySelector('.btn-text');
            var originalText = btnText ? btnText.textContent : 'Save Branding';
            var originalHtml = submitBtn.innerHTML;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true" style="width: 14px; height: 14px; border-width: 2px;"></span><span>Saving...</span>';

            var formData = new FormData(form);

            fetch('site-branding', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Server responded with status ' + res.status);
                }
                return res.json();
            })
            .then(function (data) {
                if (data.success) {
                    // Update button to success state temporarily
                    submitBtn.innerHTML = '<i class="bi bi-check2-all me-1" aria-hidden="true"></i><span>Saved Successfully!</span>';
                    submitBtn.classList.remove('admin-btn--primary');
                    submitBtn.classList.add('admin-btn--success');

                    setTimeout(function () {
                        submitBtn.disabled = false;
                        submitBtn.className = 'admin-btn admin-btn--primary';
                        submitBtn.innerHTML = originalHtml;
                    }, 2200);

                    // Show modern toast & in-page banner
                    showToast(data.message || 'Branding settings updated successfully!', 'success');
                    showInPageAlert(data.message || 'Branding settings updated successfully!', 'success');

                    // Synchronize preview images from server response if returned
                    if (data.header_logo_url) {
                        var hImg = document.getElementById('previewHeaderLogo');
                        var sHImg = document.getElementById('simHeaderLogo');
                        if (hImg) hImg.src = data.header_logo_url;
                        if (sHImg) sHImg.src = data.header_logo_url;
                    }
                    if (data.favicon_url) {
                        var fImg = document.getElementById('previewFavicon');
                        var sFImg = document.getElementById('simTabFavicon');
                        if (fImg) fImg.src = data.favicon_url;
                        if (sFImg) sFImg.src = data.favicon_url;
                    }
                    if (data.footer_logo_url) {
                        var ftImg = document.getElementById('previewFooterLogo');
                        var sFtImg = document.getElementById('simFooterLogo');
                        if (ftImg) ftImg.src = data.footer_logo_url;
                        if (sFtImg) sFtImg.src = data.footer_logo_url;
                    }

                    // Reset file input selections so same file can be re-uploaded if changed
                    var fileInputs = form.querySelectorAll('input[type="file"]');
                    fileInputs.forEach(function (inp) { inp.value = ''; });
                } else {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHtml;
                    var errText = data.message || 'Failed to save branding settings.';
                    showToast(errText, 'error');
                    showInPageAlert(errText, 'error');
                }
            })
            .catch(function () {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
                var netErr = 'Network error occurred while saving. Please try again.';
                showToast(netErr, 'error');
                showInPageAlert(netErr, 'error');
            });
        });
    }
})();

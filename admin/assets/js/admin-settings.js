/**
 * RK ADMIN — SETTINGS PAGE INTERACTION SCRIPT
 * Handles tabs, real-time avatar preview, password toggles, strength meter, and alerts.
 */

(function () {
    'use strict';

    // 1. Tab Switching & Hash Navigation
    var tabBtns   = document.querySelectorAll('[data-settings-tab]');
    var tabPanels = document.querySelectorAll('.admin-settings-panel');

    function switchTab(targetTabId) {
        if (!targetTabId) return;

        // Clean ID
        targetTabId = targetTabId.replace('#', '');
        if (targetTabId === 'tab-profile' || targetTabId === 'profile') targetTabId = 'tab-profile';
        if (targetTabId === 'tab-security' || targetTabId === 'security') targetTabId = 'tab-security';
        if (targetTabId === 'tab-preferences' || targetTabId === 'preferences') targetTabId = 'tab-preferences';
        if (!Array.from(tabPanels).some(function (panel) { return panel.id === targetTabId; })) return;

        tabBtns.forEach(function (btn) {
            var tabAttr = btn.getAttribute('data-settings-tab');
            if (tabAttr === targetTabId) {
                btn.classList.add('is-active');
                btn.setAttribute('aria-selected', 'true');
            } else {
                btn.classList.remove('is-active');
                btn.setAttribute('aria-selected', 'false');
            }
        });

        tabPanels.forEach(function (panel) {
            if (panel.id === targetTabId) {
                panel.classList.add('is-active');
                panel.removeAttribute('hidden');
            } else {
                panel.classList.remove('is-active');
                panel.setAttribute('hidden', 'true');
            }
        });

        // Update URL hash without scrolling
        if (history.replaceState) {
            history.replaceState(null, null, '#' + targetTabId.replace('tab-', ''));
        }
    }

    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var target = btn.getAttribute('data-settings-tab');
            switchTab(target);
        });
    });

    // Check hash on page load (e.g. settings.php#security)
    var initialHash = window.location.hash;
    if (initialHash) {
        switchTab(initialHash);
    }

    // 2. Avatar File Selection & Instant Live Preview
    var avatarInput        = document.getElementById('avatarFileInput');
    var triggerChooseBtn   = document.getElementById('triggerAvatarChoose');
    var cameraChangeBtn    = document.getElementById('cameraChangeBtn');
    var removeAvatarBtn    = document.getElementById('removeAvatarBtn');
    var removeAvatarInput  = document.getElementById('removeAvatarInput');
    var previewBoxImg      = document.getElementById('previewBoxImg');
    var sidebarAvatarImg   = document.getElementById('sidebarAvatarImg');
    var previewBoxFallback = document.getElementById('previewBoxFallback');
    var sidebarFallback    = document.getElementById('sidebarFallback');

    // Trigger file chooser on button click
    function openFileChooser() {
        if (avatarInput) avatarInput.click();
    }

    if (triggerChooseBtn) triggerChooseBtn.addEventListener('click', openFileChooser);
    if (cameraChangeBtn) cameraChangeBtn.addEventListener('click', openFileChooser);

    var defaultSidebarPfp = 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=100&auto=format&fit=crop&q=80';
    var globalSidebarAvatar = document.getElementById('globalSidebarAvatar');
    var topbarAvatarImg     = document.querySelector('.admin-account__avatar-img');

    // Live preview when file is selected
    if (avatarInput) {
        avatarInput.addEventListener('change', function () {
            var file = avatarInput.files && avatarInput.files[0];
            if (!file) return;

            // Validate file size (max 4MB)
            if (file.size > 4 * 1024 * 1024) {
                var sizeMsg = 'Selected image exceeds the 4MB limit. Please choose a smaller image.';
                if (typeof window.showToast === 'function') {
                    window.showToast(sizeMsg, 'error');
                } else if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast(sizeMsg, 'error');
                }
                avatarInput.value = '';
                return;
            }

            // Read file with FileReader for immediate display
            var reader = new FileReader();
            reader.onload = function (e) {
                var imgSrc = e.target.result;

                // Update Preview Box in Form
                if (previewBoxImg) {
                    previewBoxImg.src = imgSrc;
                    previewBoxImg.style.display = 'block';
                }
                if (previewBoxFallback) previewBoxFallback.style.display = 'none';

                // Update Left Dark Card Avatar
                if (sidebarAvatarImg) {
                    sidebarAvatarImg.src = imgSrc;
                    sidebarAvatarImg.style.display = 'block';
                }
                if (sidebarFallback) sidebarFallback.style.display = 'none';

                // Update Global Left Navigation Sidebar Avatar
                if (globalSidebarAvatar) {
                    globalSidebarAvatar.src = imgSrc;
                    globalSidebarAvatar.style.display = 'block';
                }

                // Update Topbar Avatar
                if (topbarAvatarImg) {
                    topbarAvatarImg.src = imgSrc;
                    topbarAvatarImg.style.display = 'block';
                }

                // Clear remove flag
                if (removeAvatarInput) removeAvatarInput.value = '0';
                if (removeAvatarBtn) removeAvatarBtn.style.display = 'inline-flex';
            };
            reader.readAsDataURL(file);
        });
    }

    // Remove avatar handler
    if (removeAvatarBtn) {
        removeAvatarBtn.addEventListener('click', async function () {
            if ((await window.rkConfirm('Are you sure you want to reset your profile photo to the default sidebar image?'))) {
                if (removeAvatarInput) removeAvatarInput.value = '1';
                if (avatarInput) avatarInput.value = '';

                // Reset images to default sidebar avatar
                if (previewBoxImg) {
                    previewBoxImg.src = defaultSidebarPfp;
                    previewBoxImg.style.display = 'block';
                }
                if (sidebarAvatarImg) {
                    sidebarAvatarImg.src = defaultSidebarPfp;
                    sidebarAvatarImg.style.display = 'block';
                }
                if (globalSidebarAvatar) {
                    globalSidebarAvatar.src = defaultSidebarPfp;
                    globalSidebarAvatar.style.display = 'block';
                }
                if (topbarAvatarImg) {
                    topbarAvatarImg.src = defaultSidebarPfp;
                    topbarAvatarImg.style.display = 'block';
                }

                if (previewBoxFallback) previewBoxFallback.style.display = 'none';
                if (sidebarFallback) sidebarFallback.style.display = 'none';

                removeAvatarBtn.style.display = 'none';
            }
        });
    }

    // 3. Password Visibility Toggles
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-toggle-password');
            var input    = document.getElementById(targetId);
            var icon     = btn.querySelector('i');

            if (!input) return;

            if (input.type === 'password') {
                input.type = 'text';
                if (icon) {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
                btn.setAttribute('aria-label', 'Hide password');
            } else {
                input.type = 'password';
                if (icon) {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
                btn.setAttribute('aria-label', 'Show password');
            }
        });
    });

    // 4. Real-Time Password Strength Meter (Security Tab)
    var newPasswordInput = document.getElementById('newPasswordInput');
    var strengthBars     = document.querySelectorAll('.admin-pwd-meter__segment, .admin-pwd-strength__bar');
    var strengthText     = document.getElementById('strengthText');
    var confirmInput     = document.getElementById('confirmPasswordInput');
    var matchHelper      = document.getElementById('passwordMatchHelper');

    if (newPasswordInput && strengthBars.length > 0) {
        newPasswordInput.addEventListener('input', function () {
            var val   = newPasswordInput.value;
            var score = 0;

            if (val.length >= 8) score++;
            if (val.length >= 8) score++;
            if (/[0-9]/.test(val) && /[a-zA-Z]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            var colors = ['#e2e8f0', '#ef4444', '#f59e0b', '#3b82f6', '#10b981'];
            var labels = ['Minimum 8 characters', 'Weak password', 'Fair password', 'Good password', 'Strong password!'];

            strengthBars.forEach(function (bar, idx) {
                if (val.length === 0) {
                    bar.style.backgroundColor = '#e2e8f0';
                } else if (idx < score) {
                    bar.style.backgroundColor = colors[score];
                } else {
                    bar.style.backgroundColor = '#e2e8f0';
                }
            });

            if (strengthText) {
                strengthText.textContent = val.length === 0 ? 'Minimum 8 characters' : labels[score];
                strengthText.style.color = val.length === 0 ? '#64748b' : colors[score];
            }

            checkPasswordMatch();
        });
    }

    // Password matching validator
    function checkPasswordMatch() {
        if (!confirmInput || !newPasswordInput || !matchHelper) return;
        var pwd     = newPasswordInput.value;
        var confirm = confirmInput.value;

        if (confirm.length === 0) {
            matchHelper.textContent = '';
            matchHelper.style.color = '#64748b';
            return;
        }

        if (pwd === confirm) {
            matchHelper.textContent = '✓ Passwords match';
            matchHelper.style.color = '#16a34a';
        } else {
            matchHelper.textContent = '✕ Passwords do not match';
            matchHelper.style.color = '#dc2626';
        }
    }

    if (confirmInput) {
        confirmInput.addEventListener('input', checkPasswordMatch);
    }

    // 5. Dismissible Alert handler
    document.querySelectorAll('[data-dismiss-alert]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alertEl = btn.closest('.admin-settings-alert');
            if (alertEl) {
                alertEl.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
                alertEl.style.opacity = '0';
                alertEl.style.transform = 'translateY(-4px)';
                setTimeout(function () {
                    alertEl.remove();
                }, 200);
            }
        });
    });

})();

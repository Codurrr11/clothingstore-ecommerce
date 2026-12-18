/* ==========================================================================
   RK ADMIN — DASHBOARD INTERACTION SCRIPT
   Handles shell behavior (sidebar, account menu, keyboard shortcuts),
   Chart.js Radar Chart setup, tab switching, and pagination handlers.
   ========================================================================== */

(function () {
    'use strict';

    var layout = document.getElementById('adminLayout');
    if (!layout) {
        return;
    }

    var MOBILE = 575.98;
    var STORE_KEY = 'rkAdminSidebarCollapsed';

    var isMobile = function () {
        return window.matchMedia('(max-width: ' + MOBILE + 'px)').matches;
    };

    /* ======================================================================
       1. Sidebar — collapse on desktop, off-canvas on phones
       ====================================================================== */
    var panelCollapseBtn = document.getElementById('adminPanelCollapseBtn');
    var railExpandBtn    = document.getElementById('adminRailExpandBtn');
    var overlay          = document.getElementById('adminOverlay');

    function setCollapsed(collapsed) {
        layout.classList.toggle('is-collapsed', collapsed);
        if (panelCollapseBtn) {
            panelCollapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            panelCollapseBtn.setAttribute('aria-label', collapsed ? 'Open sidebar panel' : 'Close sidebar panel');
        }
        if (railExpandBtn) {
            railExpandBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            railExpandBtn.setAttribute('aria-label', collapsed ? 'Open sidebar panel' : 'Close sidebar panel');
        }
        try {
            window.localStorage.setItem(STORE_KEY, collapsed ? '1' : '0');
        } catch (e) {
            /* private mode — preference won't persist */
        }
    }

    /* Restore last desktop preference */
    try {
        if (window.localStorage.getItem(STORE_KEY) === '1') {
            layout.classList.add('is-collapsed');
            if (panelCollapseBtn) {
                panelCollapseBtn.setAttribute('aria-expanded', 'false');
            }
        }
    } catch (e) {}

    /* Sidebar Close Button (inside panel header) */
    if (panelCollapseBtn) {
        panelCollapseBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (isMobile()) {
                closeNav();
            } else {
                setCollapsed(!layout.classList.contains('is-collapsed'));
            }
        });
    }

    /* Sidebar Open Button (inside slim rail) */
    if (railExpandBtn) {
        railExpandBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            setCollapsed(!layout.classList.contains('is-collapsed'));
        });
    }

    /* Module Tab switching in rail (Store vs Settings, etc.) */
    var panelTitle = document.getElementById('adminPanelTitle');
    var panelTag   = document.getElementById('adminPanelTag');

    document.querySelectorAll('.js-rail-tab').forEach(function (tab) {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            if (layout.classList.contains('is-collapsed')) {
                setCollapsed(false);
            }

            var targetId = tab.getAttribute('data-rail-target');
            if (!targetId) return;

            // Update rail tabs
            document.querySelectorAll('.js-rail-tab').forEach(function (t) {
                t.classList.remove('is-active');
                t.setAttribute('aria-selected', 'false');
            });
            tab.classList.add('is-active');
            tab.setAttribute('aria-selected', 'true');

            // Switch panes
            document.querySelectorAll('.admin-sidebar__pane').forEach(function (pane) {
                pane.classList.remove('is-active');
            });
            var targetPane = document.getElementById(targetId);
            if (targetPane) {
                targetPane.classList.add('is-active');
            }

            // Update header title & tag
            if (panelTitle && tab.getAttribute('data-module-title')) {
                panelTitle.textContent = tab.getAttribute('data-module-title');
            }
            if (panelTag && tab.getAttribute('data-module-tag')) {
                panelTag.textContent = tab.getAttribute('data-module-tag');
            }
        });
    });

    /* Expanding when clicking the rail brand logo tile while collapsed */
    var railBrand = document.querySelector('.admin-sidebar__rail-brand');
    if (railBrand) {
        railBrand.addEventListener('click', function (e) {
            if (layout.classList.contains('is-collapsed')) {
                e.preventDefault();
                e.stopPropagation();
                setCollapsed(false);
            }
        });
    }


    /* Keyboard shortcut: Ctrl/Cmd + B toggles panel */
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b' && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) {
            e.preventDefault();
            setCollapsed(!layout.classList.contains('is-collapsed'));
        }
    });

    function openNav() {
        layout.classList.add('is-nav-open');
        if (overlay) {
            overlay.hidden = false;
            window.requestAnimationFrame(function () { overlay.classList.add('is-visible'); });
        }
        document.body.style.overflow = 'hidden';
    }

    function closeNav() {
        layout.classList.remove('is-nav-open');
        if (overlay) {
            overlay.classList.remove('is-visible');
            window.setTimeout(function () { overlay.hidden = true; }, 220);
        }
        document.body.style.overflow = '';
    }

    if (overlay) {
        overlay.addEventListener('click', closeNav);
    }

    window.addEventListener('resize', function () {
        if (!isMobile() && layout.classList.contains('is-nav-open')) {
            closeNav();
        }
    });

    /* Section Accordion toggles */
    document.querySelectorAll('[data-toggle-section]').forEach(function (header) {
        header.addEventListener('click', function () {
            var section = header.closest('.admin-sidebar__section');
            if (section) {
                section.classList.toggle('is-closed');
            }
        });
    });

    /* Star Favorite Buttons */
    document.querySelectorAll('.admin-sidebar__star-btn').forEach(function (star) {
        star.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            star.classList.toggle('is-favorited');
        });
    });

    /* Tab switching on nav items without external link */
    document.querySelectorAll('.admin-sidebar .admin-sidebar__item').forEach(function (item) {
        item.addEventListener('click', function (e) {
            var href = item.getAttribute('href');
            if (!href || href === '#') {
                e.preventDefault();
                document.querySelectorAll('.admin-sidebar .admin-sidebar__item').forEach(function (i) {
                    i.classList.remove('is-active');
                });
                item.classList.add('is-active');
            }
        });
    });

    /* Pro Card Dismiss */
    var proClose = document.querySelector('.admin-sidebar__pro-close');
    if (proClose) {
        proClose.addEventListener('click', function () {
            var proCard = proClose.closest('.admin-sidebar__pro-card');
            if (proCard) {
                proCard.style.display = 'none';
            }
        });
    }

    /* ======================================================================
       2. Account dropdown & Keyboard shortcuts
       ====================================================================== */
    var accountTrigger = document.getElementById('adminAccountTrigger');
    var accountMenu    = document.getElementById('adminAccountMenu');

    function closeAccount() {
        if (!accountMenu) { return; }
        accountMenu.hidden = true;
        if (accountTrigger) {
            accountTrigger.setAttribute('aria-expanded', 'false');
        }
    }

    if (accountTrigger && accountMenu) {
        accountTrigger.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = accountMenu.hidden;
            accountMenu.hidden = !open;
            accountTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!accountMenu.hidden && !accountMenu.contains(e.target)) {
                closeAccount();
            }
        });
    }

    /* ======================================================================
       2b. Sign Out Confirmation Modal
       ====================================================================== */
    var logoutModal     = document.getElementById('adminLogoutModal');
    var logoutCloseBtn  = document.getElementById('adminLogoutCloseBtn');
    var logoutCancelBtn = document.getElementById('adminLogoutCancelBtn');

    function openLogoutModal() {
        if (!logoutModal) { return; }
        closeAccount();
        logoutModal.classList.add('is-active');
        logoutModal.setAttribute('aria-hidden', 'false');
        if (logoutCancelBtn) {
            logoutCancelBtn.focus();
        }
    }

    function closeLogoutModal() {
        if (!logoutModal) { return; }
        logoutModal.classList.remove('is-active');
        logoutModal.setAttribute('aria-hidden', 'true');
    }

    // Intercept clicks on sign out triggers across the entire dashboard
    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('a[href*="logout"], [data-admin-logout]');
        if (trigger && !trigger.closest('#adminLogoutModal')) {
            e.preventDefault();
            e.stopPropagation();
            openLogoutModal();
        }
    });

    if (logoutCloseBtn) {
        logoutCloseBtn.addEventListener('click', function (e) {
            e.preventDefault();
            closeLogoutModal();
        });
    }

    if (logoutCancelBtn) {
        logoutCancelBtn.addEventListener('click', function (e) {
            e.preventDefault();
            closeLogoutModal();
        });
    }

    if (logoutModal) {
        logoutModal.addEventListener('click', function (e) {
            if (e.target === logoutModal) {
                closeLogoutModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAccount();
            closeLogoutModal();
            if (layout.classList.contains('is-nav-open')) { closeNav(); }
        }
        /* "/" focuses search unless activeElement is already input */
        if (e.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) {
            var search = document.getElementById('adminSearch');
            if (search) {
                e.preventDefault();
                search.focus();
            }
        }
    });

    /* ======================================================================
       3. Progress bars
       ====================================================================== */
    document.querySelectorAll('[data-progress]').forEach(function (bar) {
        var pct = Math.max(0, Math.min(100, parseFloat(bar.getAttribute('data-progress')) || 0));
        window.requestAnimationFrame(function () {
            bar.style.width = pct + '%';
        });
    });

    /* ======================================================================
       4. Chart.js Radar Chart (Green theme matching reference image)
       ====================================================================== */
    if (typeof Chart !== 'undefined') {
        var radarCanvas = document.getElementById('adminRadarChart');
        if (radarCanvas) {
            var radarData = {};
            try {
                radarData = JSON.parse(radarCanvas.getAttribute('data-radar') || '{}');
            } catch (e) {
                radarData = {};
            }

            var GREEN      = '#16a34a';
            var DARK_GREEN = '#15803d';
            var BORDER     = 'rgba(0, 0, 0, 0.08)';
            var LABEL_COLOR= '#475569';

            var buildRadarData = function (metric) {
                var set = radarData[metric] || radarData['revenue'];
                if (!set) { return null; }

                return {
                    labels: set.labels,
                    datasets: [
                        {
                            label: 'Current position',
                            data: set.this_month,
                            backgroundColor: 'rgba(22, 163, 74, 0.35)',
                            borderColor: GREEN,
                            borderWidth: 2,
                            pointBackgroundColor: GREEN,
                            pointBorderColor: '#ffffff',
                            pointHoverBackgroundColor: '#ffffff',
                            pointHoverBorderColor: GREEN,
                            pointRadius: 4
                        },
                        {
                            label: 'To be',
                            data: set.last_month,
                            backgroundColor: 'rgba(21, 128, 61, 0.18)',
                            borderColor: DARK_GREEN,
                            borderWidth: 2,
                            pointBackgroundColor: DARK_GREEN,
                            pointBorderColor: '#ffffff',
                            pointHoverBackgroundColor: '#ffffff',
                            pointHoverBorderColor: DARK_GREEN,
                            pointRadius: 4
                        }
                    ]
                };
            };

            var radarChart = new Chart(radarCanvas, {
                type: 'radar',
                data: buildRadarData('revenue'),
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#181a22',
                            borderColor: 'rgba(255, 255, 255, 0.1)',
                            borderWidth: 1,
                            padding: 10,
                            cornerRadius: 6,
                            usePointStyle: true
                        }
                    },
                    scales: {
                        r: {
                            angleLines: { color: BORDER },
                            grid: { color: BORDER },
                            pointLabels: {
                                font: {
                                    family: '"Overpass", system-ui, sans-serif',
                                    size: 11,
                                    weight: 600
                                },
                                color: LABEL_COLOR
                            },
                            ticks: {
                                display: false,
                                stepSize: 20
                            },
                            suggestedMin: 0,
                            suggestedMax: 100
                        }
                    }
                }
            });

            /* Radar Tab Switcher (Revenue / Orders / Overall) */
            var radarTabs = document.querySelectorAll('[data-radar-tab]');
            radarTabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var metric = tab.getAttribute('data-radar-tab');
                    var newData = buildRadarData(metric);
                    if (!newData) { return; }

                    radarTabs.forEach(function (t) {
                        t.classList.remove('is-active');
                        t.setAttribute('aria-selected', 'false');
                    });
                    tab.classList.add('is-active');
                    tab.setAttribute('aria-selected', 'true');

                    radarChart.data = newData;
                    radarChart.update();
                });
            });
        }
    }

    /* ======================================================================
       5. Recommended Actions Tab Switcher
       ====================================================================== */
    var actionTabs = document.querySelectorAll('[data-action-tab]');
    actionTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var targetTab = tab.getAttribute('data-action-tab');

            actionTabs.forEach(function (tabItem) {
                tabItem.classList.remove('is-active');
                tabItem.setAttribute('aria-selected', 'false');
            });
            tab.classList.add('is-active');
            tab.setAttribute('aria-selected', 'true');

            document.querySelectorAll('.admin-actions-pane').forEach(function (pane) {
                pane.classList.remove('is-active');
            });

            var targetPane = document.getElementById('adminActionPane-' + targetTab);
            if (targetPane) {
                targetPane.classList.add('is-active');
            }
        });
    });

    /* ======================================================================
       6. Tasks / Goals Tab Switcher
       ====================================================================== */
    var taskTabs = document.querySelectorAll('[data-task-tab]');
    taskTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var targetView = tab.getAttribute('data-task-tab');

            taskTabs.forEach(function (tabItem) {
                tabItem.classList.remove('is-active');
                tabItem.setAttribute('aria-selected', 'false');
            });
            tab.classList.add('is-active');
            tab.setAttribute('aria-selected', 'true');

            document.querySelectorAll('.admin-tasks-pane').forEach(function (pane) {
                pane.classList.remove('is-active');
            });

            var targetPane = document.getElementById('adminTasksPane-' + targetView);
            if (targetPane) {
                targetPane.classList.add('is-active');
            }
        });
    });

    /* ======================================================================
       7. Card Pagination Controls
       ====================================================================== */
    function setupPagination(prevBtnId, nextBtnId, infoId, maxPages) {
        var prevBtn = document.getElementById(prevBtnId);
        var nextBtn = document.getElementById(nextBtnId);
        var info    = document.getElementById(infoId);

        if (!prevBtn || !nextBtn || !info) { return; }

        var currentPage = 1;

        var updateView = function () {
            info.textContent = currentPage + ' of ' + maxPages;
        };

        prevBtn.addEventListener('click', function () {
            currentPage = currentPage > 1 ? currentPage - 1 : maxPages;
            updateView();
        });

        nextBtn.addEventListener('click', function () {
            currentPage = currentPage < maxPages ? currentPage + 1 : 1;
            updateView();
        });
    }

    setupPagination('adminTasksPrev', 'adminTasksNext', 'adminTasksPageInfo', 3);
    setupPagination('adminActivityPrev', 'adminActivityNext', 'adminActivityPageInfo', 3);

    /* ======================================================================
       8. Category Management Controller (Modal, AJAX CRUD, Image Preview)
       ====================================================================== */
    function showAdminToast(message, type, asText) {
        type = type || 'success';
        // SweetAlert popup: success closes itself, errors and warnings wait for OK.
        // Messages from here are escaped server-side (they were set as innerHTML
        // before); page toasts that used textContent pass asText to stay plain text.
        if (window.Swal) {
            var icon = ['success', 'error', 'warning', 'info'].indexOf(type) > -1 ? type : 'info';
            var titles = { success: 'Done', error: 'Something went wrong', warning: 'Please check', info: 'Notice' };
            window.rkSwal({
                icon: icon,
                title: titles[icon],
                html: asText ? undefined : message,
                text: asText ? String(message) : undefined,
                confirmButtonText: icon === 'success' ? 'Great' : 'OK',
                timer: icon === 'success' ? 2500 : undefined,
                timerProgressBar: icon === 'success'
            });
            return;
        }
        var container = document.getElementById('adminToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'adminToastContainer';
            container.className = 'admin-toast-container';
            document.body.appendChild(container);
        }
        var toast = document.createElement('div');
        toast.className = 'admin-toast admin-toast--' + type;
        var iconClass = 'bi-exclamation-circle-fill admin-toast__icon--error';
        if (type === 'success') {
            iconClass = 'bi-check-circle-fill admin-toast__icon--success';
        } else if (type === 'warning') {
            iconClass = 'bi-exclamation-triangle-fill admin-toast__icon--warning';
        }
        toast.innerHTML = '<i class="bi ' + iconClass + '" aria-hidden="true"></i><span>' + message + '</span>';
        container.appendChild(toast);
        setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px)';
            setTimeout(function () {
                if (toast.parentNode) { toast.parentNode.removeChild(toast); }
            }, 200);
        }, 3500);
    }
    window.showToast = showAdminToast;
    window.showAdminToast = showAdminToast;

    /**
     * Admin-styled SweetAlert: options as for Swal.fire. The popup takes the
     * colour of its icon (rk-swal--success / error / warning / info / question);
     * pass `tone: 'danger'` to colour a question red, e.g. before deleting.
     */
    window.rkSwal = function (opts) {
        if (!window.Swal) { return Promise.resolve({ isConfirmed: window.confirm(opts.text || opts.title || '') }); }
        var tone = opts.tone || opts.icon || 'info';
        delete opts.tone;
        // Crisp Bootstrap Icons glyphs instead of SweetAlert's drawn icons
        var glyphs = { success: 'bi-check-lg', error: 'bi-x-lg', warning: 'bi-exclamation-lg', info: 'bi-info-lg', question: 'bi-question-lg' };
        if (opts.icon && glyphs[opts.icon] && !opts.iconHtml) {
            opts.iconHtml = '<i class="bi ' + glyphs[opts.icon] + '" aria-hidden="true"></i>';
        }
        return window.Swal.fire(Object.assign({
            buttonsStyling: false,
            reverseButtons: true,
            showClass: { popup: 'rk-swal-in' },
            hideClass: { popup: 'rk-swal-out' },
            customClass: {
                container: 'rk-swal-backdrop',
                popup: 'rk-swal rk-swal--' + tone,
                title: 'rk-swal__title',
                htmlContainer: 'rk-swal__text',
                actions: 'rk-swal__actions',
                confirmButton: 'rk-swal__btn rk-swal__btn--confirm',
                cancelButton: 'rk-swal__btn rk-swal__btn--cancel',
                timerProgressBar: 'rk-swal__timer'
            }
        }, opts));
    };

    var categoryModalOverlay  = document.getElementById('categoryModalOverlay');
    var categoryForm          = document.getElementById('categoryForm');
    var catIdInput            = document.getElementById('catId');
    var catActionInput        = document.getElementById('catAction');
    var catNameInput          = document.getElementById('catName');
    var catImageInput         = document.getElementById('catImage');
    var catDropzone           = document.getElementById('catDropzone');
    var catDropzoneThumb      = document.getElementById('catDropzoneThumb');
    var catDropzoneFilename   = document.getElementById('catDropzoneFilename');
    var catDropzoneStatus     = document.getElementById('catDropzoneStatus');
    var categoryModalTitle    = document.getElementById('categoryModalTitle');
    var categoryModalSubtitle = document.getElementById('categoryModalSubtitle');
    var categoryModalSubmitBtn= document.getElementById('categoryModalSubmitBtn');
    var categoryModalDeleteBtn= document.getElementById('categoryModalDeleteBtn');
    var catFeaturedInput      = document.getElementById('catFeatured');
    var catParentSelect       = document.getElementById('catParent');
    var catParentHint         = document.getElementById('catParentHint');
    var catDescriptionInput   = document.getElementById('catDescription');
    var CAT_PARENT_HINT       = catParentHint ? catParentHint.textContent : '';

    /* Parent picker: a category is never its own parent, and one that already
       has subcategories stays top-level (two levels only) */
    function setCategoryParent(value, selfId, childCount) {
        if (!catParentSelect) { return; }
        Array.prototype.forEach.call(catParentSelect.options, function (opt) {
            opt.disabled = selfId && opt.value === String(selfId);
        });
        catParentSelect.value = String(value || 0);
        var locked = parseInt(childCount, 10) > 0;
        catParentSelect.disabled = locked;
        if (catParentHint) {
            catParentHint.textContent = locked
                ? 'This category has ' + childCount + ' subcategor' + (childCount === '1' ? 'y' : 'ies') + ', so it stays a main category.'
                : CAT_PARENT_HINT;
        }
    }

    /* Rebuild the parent options after a save (a new main category can now hold subcategories) */
    function rebuildCategoryParents(parents) {
        if (!catParentSelect || !parents) { return; }
        var current = catParentSelect.value;
        catParentSelect.innerHTML = '<option value="0">None: this is a main category</option>';
        parents.forEach(function (p) {
            var opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = p.name;
            catParentSelect.appendChild(opt);
        });
        catParentSelect.value = current;
    }
    var openAddCategoryBtn    = document.getElementById('openAddCategoryBtn');
    var emptyAddCategoryBtn   = document.getElementById('emptyAddCategoryBtn');
    var categorySearchInput   = document.getElementById('categorySearchInput');
    var categoryTableBody     = document.getElementById('categoryTableBody');
    var categoryCountValue    = document.getElementById('categoryCountValue');
    var featuredCountValue    = document.getElementById('featuredCountValue');

    function openCategoryModal(mode, data) {
        if (!categoryModalOverlay || !categoryForm) { return; }

        if (mode === 'add') {
            categoryModalTitle.textContent = 'Add New Category';
            categoryModalSubtitle.textContent = 'Upload a category image and enter the title.';
            catActionInput.value = 'add';
            catIdInput.value = '';
            catNameInput.value = '';
            catImageInput.value = '';
            catImageInput.required = true;
            setCategoryParent(0, null, 0);
            if (catDescriptionInput) { catDescriptionInput.value = ''; }
            if (catFeaturedInput) {
                catFeaturedInput.checked = false;
                catFeaturedInput.dataset.originalFeatured = '0';
            }
            if (catDropzone) {
                catDropzone.classList.remove('has-preview');
            }
            if (categoryModalDeleteBtn) {
                categoryModalDeleteBtn.classList.add('admin-is-hidden');
            }
            if (categoryModalSubmitBtn) {
                categoryModalSubmitBtn.querySelector('.btn-text').textContent = 'Save Category';
            }
        } else if (mode === 'edit' && data) {
            categoryModalTitle.textContent = 'Edit Category';
            categoryModalSubtitle.textContent = 'Update category name or replace the category image.';
            catActionInput.value = 'edit';
            catIdInput.value = data.id;
            catNameInput.value = data.name;
            catImageInput.value = '';
            catImageInput.required = false;
            setCategoryParent(data.parent, data.id, data.children);
            if (catDescriptionInput) { catDescriptionInput.value = data.description || ''; }

            if (catFeaturedInput) {
                var isFeat = (parseInt(data.featured, 10) === 1);
                catFeaturedInput.checked = isFeat;
                catFeaturedInput.dataset.originalFeatured = isFeat ? '1' : '0';
            }

            if (catDropzoneThumb && data.image) {
                catDropzoneThumb.src = data.image;
                catDropzoneFilename.textContent = data.name + ' Image';
                catDropzoneStatus.textContent = 'Click or drag new image to replace';
                catDropzone.classList.add('has-preview');
            }
            if (categoryModalDeleteBtn) {
                categoryModalDeleteBtn.classList.remove('admin-is-hidden');
            }
            if (categoryModalSubmitBtn) {
                categoryModalSubmitBtn.querySelector('.btn-text').textContent = 'Update Category';
            }
        }

        categoryModalOverlay.classList.add('is-active');
        document.body.style.overflow = 'hidden';
        setTimeout(function () {
            if (catNameInput) { catNameInput.focus(); }
        }, 100);
    }

    /* Client-side Max 5 Featured Check on Toggle Change */
    if (catFeaturedInput) {
        catFeaturedInput.addEventListener('change', function () {
            if (this.checked) {
                var currentFeatCount = featuredCountValue ? parseInt(featuredCountValue.textContent, 10) : 0;
                var wasAlreadyFeatured = (catActionInput.value === 'edit' && this.dataset.originalFeatured === '1');
                if (currentFeatCount >= 5 && !wasAlreadyFeatured) {
                    this.checked = false;
                    showAdminToast('Only 5 categories can be featured on the homepage. Please unfeature an existing category first.', 'warning');
                }
            }
        });
    }

    function closeCategoryModal() {
        if (!categoryModalOverlay) { return; }
        categoryModalOverlay.classList.remove('is-active');
        document.body.style.overflow = '';
    }

    if (openAddCategoryBtn) {
        openAddCategoryBtn.addEventListener('click', function () {
            openCategoryModal('add');
        });
    }

    if (emptyAddCategoryBtn) {
        emptyAddCategoryBtn.addEventListener('click', function () {
            openCategoryModal('add');
        });
    }

    document.querySelectorAll('[data-close-category-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeCategoryModal();
        });
    });

    if (categoryModalOverlay) {
        categoryModalOverlay.addEventListener('click', function (e) {
            if (e.target === categoryModalOverlay) {
                closeCategoryModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && categoryModalOverlay && categoryModalOverlay.classList.contains('is-active')) {
            closeCategoryModal();
        }
    });

    /* Live preview for image selection */
    if (catImageInput) {
        catImageInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                var file = this.files[0];
                if (!file.type.match(/^image\//)) {
                    showAdminToast('Please select a valid image file (JPG, PNG, WEBP, GIF).', 'error');
                    this.value = '';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    showAdminToast('Image file size must not exceed 5MB.', 'error');
                    this.value = '';
                    return;
                }

                var reader = new FileReader();
                reader.onload = function (e) {
                    if (catDropzoneThumb) {
                        catDropzoneThumb.src = e.target.result;
                    }
                    if (catDropzoneFilename) {
                        catDropzoneFilename.textContent = file.name;
                    }
                    if (catDropzoneStatus) {
                        var sizeKb = (file.size / 1024).toFixed(1);
                        catDropzoneStatus.textContent = sizeKb + ' KB • Selected';
                    }
                    if (catDropzone) {
                        catDropzone.classList.add('has-preview');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    /* Reload categories table dynamically via AJAX */
    function refreshCategoriesTable() {
        fetch('categories?fetch_table=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.success) {
                var container = document.getElementById('categoryTableContainer');
                if (container) {
                    container.innerHTML = data.html;
                    attachCategoryRowListeners();
                }
                if (categoryCountValue) {
                    categoryCountValue.textContent = data.count + ' Categories';
                }
                rebuildCategoryParents(data.parents);
                if (data.featured_count !== undefined) {
                    var featCountEl = document.getElementById('featuredCountValue');
                    if (featCountEl) {
                        featCountEl.textContent = data.featured_count;
                    }
                }
            }
        })
        .catch(function (err) {
            console.error('Error reloading table:', err);
        });
    }

    /* Attach Edit, Delete, and Quick Featured Toggle listeners to table rows */
    function attachCategoryRowListeners() {
        document.querySelectorAll('.js-edit-category').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var catData = {
                    id: this.getAttribute('data-id'),
                    name: this.getAttribute('data-name'),
                    image: this.getAttribute('data-image'),
                    featured: this.getAttribute('data-featured') || '0',
                    parent: this.getAttribute('data-parent') || '0',
                    children: this.getAttribute('data-children') || '0',
                    description: this.getAttribute('data-description') || ''
                };
                openCategoryModal('edit', catData);
            });
        });

        document.querySelectorAll('.js-delete-category').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = this.getAttribute('data-id');
                var name = this.getAttribute('data-name');
                executeCategoryDelete(id, name);
            });
        });

        /* Instant 1-Click Toggle Featured in Table (No row movement, updates in-place) */
        document.querySelectorAll('.js-toggle-featured').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = this.getAttribute('data-id');
                var currentFeat = this.getAttribute('data-featured');
                var csrfEl = document.querySelector('input[name="csrf_token"]');
                var csrfToken = csrfEl ? csrfEl.value : '';

                var toggleBtn = this;
                toggleBtn.disabled = true;

                var formData = new FormData();
                formData.append('action', 'toggle_featured');
                formData.append('category_id', id);
                formData.append('current_featured', currentFeat);
                formData.append('csrf_token', csrfToken);

                fetch('categories', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (res) { return res.json(); })
                .then(function (resp) {
                    if (resp.success) {
                        showAdminToast(resp.message, 'success');
                        var newFeat = parseInt(resp.is_featured, 10);
                        toggleBtn.setAttribute('data-featured', newFeat);

                        if (newFeat === 1) {
                            toggleBtn.className = 'admin-badge-toggle admin-badge-toggle--active js-toggle-featured';
                            toggleBtn.innerHTML = '<i class="bi bi-star-fill" aria-hidden="true"></i><span>Featured</span>';
                            toggleBtn.title = 'Currently featured on homepage — click to unfeature';
                        } else {
                            toggleBtn.className = 'admin-badge-toggle admin-badge-toggle--inactive js-toggle-featured';
                            toggleBtn.innerHTML = '<i class="bi bi-star" aria-hidden="true"></i><span>Not Featured</span>';
                            toggleBtn.title = 'Not featured — click to feature on homepage (max 5)';
                        }

                        var row = toggleBtn.closest('tr');
                        if (row) {
                            var editBtn = row.querySelector('.js-edit-category');
                            if (editBtn) {
                                editBtn.setAttribute('data-featured', newFeat);
                            }
                        }

                        if (resp.featured_count !== undefined && featuredCountValue) {
                            featuredCountValue.textContent = resp.featured_count;
                        }
                    } else {
                        showAdminToast(resp.message || 'Only 5 categories can be featured on the homepage.', 'warning');
                    }
                })
                .catch(function () {
                    showAdminToast('Network error while updating featured status.', 'error');
                })
                .finally(function () {
                    toggleBtn.disabled = false;
                });
            });
        });
    }

    /* Execute Category Deletion */
    async function executeCategoryDelete(id, name) {
        if (!(await window.rkConfirm('Are you sure you want to delete the category "' + name + '"? This will permanently remove its image.'))) {
            return;
        }

        var csrfToken = '';
        var csrfEl = document.querySelector('input[name="csrf_token"]');
        if (csrfEl) { csrfToken = csrfEl.value; }

        var formData = new FormData();
        formData.append('action', 'delete');
        formData.append('category_id', id);
        formData.append('csrf_token', csrfToken);

        fetch('categories', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showAdminToast(resp.message, 'success');
                closeCategoryModal();
                refreshCategoriesTable();
            } else {
                showAdminToast(resp.message || 'Failed to delete category.', 'error');
            }
        })
        .catch(function () {
            showAdminToast('Network error while deleting category.', 'error');
        });
    }

    /* Delete from inside the modal popup */
    if (categoryModalDeleteBtn) {
        categoryModalDeleteBtn.addEventListener('click', function () {
            var id = catIdInput.value;
            var name = catNameInput.value;
            if (id) {
                executeCategoryDelete(id, name);
            }
        });
    }

    /* Handle Category Form Submit via AJAX */
    if (categoryForm) {
        categoryForm.addEventListener('submit', function (e) {
            e.preventDefault();

            var nameVal = catNameInput.value.trim();
            if (!nameVal) {
                showAdminToast('Please enter a category name.', 'error');
                catNameInput.focus();
                return;
            }

            if (catActionInput.value === 'add' && (!catImageInput.files || catImageInput.files.length === 0)) {
                showAdminToast('Please select a category image.', 'error');
                return;
            }

            var submitBtn = categoryModalSubmitBtn;
            var btnTextEl = submitBtn ? submitBtn.querySelector('.btn-text') : null;
            var originalText = btnTextEl ? btnTextEl.textContent : 'Save';

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                if (btnTextEl) { btnTextEl.textContent = 'Saving...'; }
            }

            var formData = new FormData(categoryForm);

            fetch('categories', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) { return res.json(); })
            .then(function (resp) {
                if (resp.success) {
                    showAdminToast(resp.message, 'success');
                    closeCategoryModal();
                    refreshCategoriesTable();
                } else {
                    var toastType = resp.limit_reached ? 'warning' : 'error';
                    showAdminToast(resp.message || 'An error occurred.', toastType);
                }
            })
            .catch(function () {
                showAdminToast('Network error. Please try again.', 'error');
            })
            .finally(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('is-loading');
                    if (btnTextEl) { btnTextEl.textContent = originalText; }
                }
            });
        });
    }

    /* Table Real-Time Search Filter */
    if (categorySearchInput) {
        categorySearchInput.addEventListener('input', function () {
            var filter = this.value.toLowerCase().trim();
            var rows = document.querySelectorAll('#categoryTableBody tr');
            var matchedCount = 0;

            rows.forEach(function (row) {
                var nameEl = row.querySelector('.admin-cat-name');
                if (nameEl) {
                    var text = nameEl.textContent.toLowerCase();
                    if (text.indexOf(filter) > -1) {
                        row.style.display = '';
                        matchedCount++;
                    } else {
                        row.style.display = 'none';
                    }
                }
            });

            if (categoryCountValue) {
                if (filter) {
                    categoryCountValue.textContent = matchedCount + ' found';
                } else {
                    categoryCountValue.textContent = rows.length + ' Categories';
                }
            }
        });
    }

    // Initialize row listeners on first load
    attachCategoryRowListeners();

    /* ======================================================================
       9. Product & Saree Management Controller (Listing Filters, Form & Images)
       ====================================================================== */
    
    /* 9.1 Saree Form: Discount Calculator */
    var productPriceInput     = document.getElementById('productPrice');
    var productSalePriceInput = document.getElementById('productSalePrice');
    var productDiscountBadge  = document.getElementById('productDiscountPreview');

    function updateDiscountPreview() {
        if (!productPriceInput || !productDiscountBadge) { return; }

        var regular = parseFloat(productPriceInput.value) || 0;
        var sale    = productSalePriceInput ? (parseFloat(productSalePriceInput.value) || 0) : 0;
        var sellEl  = document.getElementById('productPricePreviewSell');
        var mrpEl   = document.getElementById('productPricePreviewMrp');
        var saveEl  = document.getElementById('productPricePreviewSave');
        var rupees  = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };
        var pays    = sale > 0 ? sale : regular;

        if (sellEl) { sellEl.textContent = rupees(pays); }
        if (mrpEl)  { mrpEl.textContent = ''; }
        if (saveEl) { saveEl.textContent = ''; }
        if (productSalePriceInput) { productSalePriceInput.setCustomValidity(''); }

        if (regular > 0 && sale > 0 && sale < regular) {
            var pct = Math.round(((regular - sale) / regular) * 100);
            productDiscountBadge.textContent = pct + '% OFF';
            productDiscountBadge.classList.add('has-discount');
            if (mrpEl)  { mrpEl.textContent = rupees(regular); }
            if (saveEl) { saveEl.textContent = 'Customer saves ' + rupees(regular - sale); }
        } else if (regular > 0 && sale > regular) {
            productDiscountBadge.textContent = 'Higher than MRP';
            productDiscountBadge.classList.remove('has-discount');
            if (productSalePriceInput) { productSalePriceInput.setCustomValidity('Selling price cannot be higher than the MRP.'); }
        } else {
            productDiscountBadge.textContent = 'No Discount';
            productDiscountBadge.classList.remove('has-discount');
        }
    }

    if (productPriceInput) {
        productPriceInput.addEventListener('input', updateDiscountPreview);
    }
    if (productSalePriceInput) {
        productSalePriceInput.addEventListener('input', updateDiscountPreview);
        // Initial run on load
        updateDiscountPreview();
    }

    /* 9.2 Product Form: Auto-Generate SKU & Size Presets */
    var generateSkuBtn = document.getElementById('generateSkuBtn');
    var productSkuInput = document.getElementById('productSku');
    var productCategorySelect = document.getElementById('productCategory');

    if (generateSkuBtn && productSkuInput) {
        generateSkuBtn.addEventListener('click', function () {
            var catPrefix = 'PRD';
            if (productCategorySelect && productCategorySelect.selectedIndex > 0) {
                var selectedText = productCategorySelect.options[productCategorySelect.selectedIndex].text;
                var cleaned = selectedText.replace(/[^A-Za-z]/g, '');
                if (cleaned.length >= 3) {
                    catPrefix = cleaned.substring(0, 3).toUpperCase();
                }
            }
            var randNum = Math.floor(100 + Math.random() * 900);
            productSkuInput.value = 'CS-' + catPrefix + '-' + randNum;
            showAdminToast('Generated SKU: ' + productSkuInput.value, 'success');
        });
    }

    var productSizesInput = document.getElementById('productSizes');
    if (productSizesInput) {
        document.querySelectorAll('.js-size-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                productSizesInput.value = this.getAttribute('data-sizes') || '';
                productSizesInput.focus();
            });
        });
    }

    /* 9.3 Saree Form: Multi-Image File Selection Live Preview */
    var productImagesInput     = document.getElementById('productImagesInput');
    var productFilesPreviewList= document.getElementById('productFilesPreviewList');

    if (productImagesInput && productFilesPreviewList) {
        productImagesInput.addEventListener('change', function () {
            productFilesPreviewList.innerHTML = '';
            var files = this.files;
            if (!files || files.length === 0) { return; }

            var firstPhotoSeen = false;
            Array.from(files).forEach(function (file) {
                var isVideo = /^video\//.test(file.type);
                if (!isVideo && !/^image\//.test(file.type)) { return; }

                var chip  = document.createElement('div');
                chip.className = 'admin-preview-chip';
                var media = document.createElement(isVideo ? 'video' : 'img');
                media.className = 'admin-preview-chip__img';
                media.src = URL.createObjectURL(file);
                if (isVideo) {
                    media.muted = true;
                    media.preload = 'metadata';
                } else {
                    media.alt = 'Upload preview';
                }
                var name = document.createElement('span');
                name.className = 'admin-preview-chip__name';
                var label = isVideo ? '▶ Video: ' : (!firstPhotoSeen ? '★ Cover: ' : '');
                if (!isVideo) { firstPhotoSeen = true; }
                name.textContent = label + file.name;
                chip.appendChild(media);
                chip.appendChild(name);
                productFilesPreviewList.appendChild(chip);
            });
        });
    }

    /* 9.4 Saree Form: Existing Gallery Delete & Primary Cover Interactivity */
    document.querySelectorAll('.js-delete-img-checkbox').forEach(function (chk) {
        chk.addEventListener('change', function () {
            var tile = this.closest('.admin-gallery-tile');
            if (tile) {
                if (this.checked) {
                    tile.classList.add('is-marked-delete');
                } else {
                    tile.classList.remove('is-marked-delete');
                }
            }
        });
    });

    document.querySelectorAll('input[name="primary_image_id"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.admin-gallery-tile').forEach(function (t) {
                t.classList.remove('is-primary-tile');
                var badge = t.querySelector('.admin-gallery-tile__primary-badge');
                if (badge) { badge.parentNode.removeChild(badge); }
            });

            var tile = this.closest('.admin-gallery-tile');
            if (tile) {
                tile.classList.add('is-primary-tile');
                // Unmark delete if it was marked
                var delChk = tile.querySelector('.js-delete-img-checkbox');
                if (delChk && delChk.checked) {
                    delChk.checked = false;
                    tile.classList.remove('is-marked-delete');
                }
                var wrap = tile.querySelector('.admin-gallery-tile__img-wrap');
                if (wrap && !wrap.querySelector('.admin-gallery-tile__primary-badge')) {
                    var newBadge = document.createElement('span');
                    newBadge.className = 'admin-gallery-tile__primary-badge';
                    newBadge.textContent = 'Cover Photo';
                    wrap.prepend(newBadge);
                }
            }
        });
    });

    /* 9.5 Saree Form: Submit validation & loading state */
    var productForm = document.getElementById('productForm');
    if (productForm) {
        productForm.addEventListener('submit', function (e) {
            var catEl = document.getElementById('productCategory');
            var titleEl = document.getElementById('productTitle');
            var priceEl = document.getElementById('productPrice');

            if (catEl && !catEl.value) {
                e.preventDefault();
                showAdminToast('Please select a category.', 'error');
                catEl.focus();
                return false;
            }

            if (titleEl && !titleEl.value.trim()) {
                e.preventDefault();
                showAdminToast('Please provide a product title.', 'error');
                titleEl.focus();
                return false;
            }

            if (priceEl && (!priceEl.value || parseFloat(priceEl.value) <= 0)) {
                e.preventDefault();
                showAdminToast('Please enter a valid regular price.', 'error');
                priceEl.focus();
                return false;
            }

            var submitBtn = document.getElementById('saveProductBtn') || document.getElementById('productFormSubmitBtn');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                var textSpan = submitBtn.querySelector('.btn-text');
                if (textSpan) {
                    textSpan.textContent = 'Saving Product...';
                }
            }
        });
    }

    /* 9.6 Products List: Combined Live Search & Filter */
    var productSearchInput    = document.getElementById('productSearchInput');
    var productCategoryFilter = document.getElementById('productCategoryFilter');
    var productStockFilter    = document.getElementById('productStockFilter');
    var productCountBadge     = document.getElementById('productCountBadge');

    function filterProductsTable() {
        var searchTerm     = productSearchInput ? productSearchInput.value.toLowerCase().trim() : '';
        var selectedCat    = productCategoryFilter ? productCategoryFilter.value.toLowerCase().trim() : '';
        var selectedStock  = productStockFilter ? productStockFilter.value.trim() : '';
        var rows           = document.querySelectorAll('#productTableBody tr');

        var visibleCount = 0;

        rows.forEach(function (row) {
            var rowText     = row.textContent.toLowerCase();
            var rowCat      = (row.getAttribute('data-category') || '').toLowerCase();
            var rowStock    = row.getAttribute('data-stock') || '';

            var matchesSearch = !searchTerm || (rowText.indexOf(searchTerm) > -1);
            // Rows carry "parent|subcategory", so a main category also matches its subcategories
            var matchesCat    = !selectedCat || rowCat.split('|').indexOf(selectedCat) > -1;
            var matchesStock  = !selectedStock || (rowStock === selectedStock);

            if (matchesSearch && matchesCat && matchesStock) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (productCountBadge) {
            if (searchTerm || selectedCat || selectedStock) {
                productCountBadge.textContent = visibleCount + ' of ' + rows.length + ' Products';
            } else {
                productCountBadge.textContent = rows.length + ' Products';
            }
        }
    }

    if (productSearchInput) {
        productSearchInput.addEventListener('input', filterProductsTable);
    }
    if (productCategoryFilter) {
        productCategoryFilter.addEventListener('change', filterProductsTable);
    }
    if (productStockFilter) {
        productStockFilter.addEventListener('change', filterProductsTable);
    }

    /* 9.7 Products List: AJAX Saree Deletion */
    document.querySelectorAll('.js-delete-product').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            var prodId    = this.getAttribute('data-id');
            var prodTitle = this.getAttribute('data-title') || 'this product';

            if (!(await window.rkConfirm('Are you sure you want to delete "' + prodTitle + '"? This will permanently remove its record and all uploaded gallery images.'))) {
                return;
            }

            var csrfToken = '';
            var csrfInput = document.getElementById('globalProductCsrfToken') || document.querySelector('input[name="csrf_token"]');
            if (csrfInput) { csrfToken = csrfInput.value; }

            var formData = new FormData();
            formData.append('action', 'delete');
            formData.append('product_id', prodId);
            formData.append('csrf_token', csrfToken);

            var row = document.getElementById('prodRow_' + prodId);
            if (row) {
                row.style.opacity = '0.4';
                row.style.pointerEvents = 'none';
            }

            fetch('products', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) { return res.json(); })
            .then(function (resp) {
                if (resp.success) {
                    showAdminToast(resp.message, 'success');
                    if (row) {
                        row.style.transition = 'all 0.25s ease';
                        row.style.opacity = '0';
                        row.style.transform = 'scale(0.96)';
                        setTimeout(function () {
                            if (row.parentNode) { row.parentNode.removeChild(row); }
                            filterProductsTable();
                        }, 250);
                    }
                } else {
                    if (row) {
                        row.style.opacity = '';
                        row.style.pointerEvents = '';
                    }
                    showAdminToast(resp.message || 'Failed to delete product.', 'error');
                }
            })
            .catch(function () {
                if (row) {
                    row.style.opacity = '';
                    row.style.pointerEvents = '';
                }
                showAdminToast('Network error while deleting product.', 'error');
            });
        });
    });

    /* Interactive multi-tag picker in product-form.php */
    document.querySelectorAll('.js-tag-checkbox').forEach(function (chk) {
        chk.addEventListener('change', function () {
            var label = this.closest('.admin-tag-choice');
            var icon = label ? label.querySelector('.admin-tag-choice__icon') : null;
            if (this.checked) {
                if (label) { label.classList.add('is-selected'); }
                if (icon) {
                    icon.className = 'bi bi-check2 admin-tag-choice__icon';
                }
            } else {
                if (label) { label.classList.remove('is-selected'); }
                if (icon) {
                    icon.className = 'bi bi-tag admin-tag-choice__icon';
                }
            }
        });
    });

    /* ==========================================================================
       PRODUCT TAGS MANAGEMENT (tags.php)
       ========================================================================== */
    var tagModalOverlay    = document.getElementById('tagModalOverlay');
    var tagForm            = document.getElementById('tagForm');
    var tagIdInput         = document.getElementById('tagId');
    var tagActionInput     = document.getElementById('tagAction');
    var tagNameInput       = document.getElementById('tagName');
    var tagSlugInput       = document.getElementById('tagSlug');
    var tagModalTitle      = document.getElementById('tagModalTitle');
    var tagModalSubtitle   = document.getElementById('tagModalSubtitle');
    var tagModalSubmitBtn  = document.getElementById('tagModalSubmitBtn');
    var tagModalDeleteBtn  = document.getElementById('tagModalDeleteBtn');
    var openAddTagBtn      = document.getElementById('openAddTagBtn');
    var emptyAddTagBtn     = document.getElementById('emptyAddTagBtn');
    var tagSearchInput     = document.getElementById('tagSearchInput');
    var tagCountValue      = document.getElementById('tagCountValue');

    function openTagModal(mode, data) {
        if (!tagModalOverlay || !tagForm) { return; }

        if (mode === 'add') {
            tagModalTitle.textContent = 'Add New Tag';
            tagModalSubtitle.textContent = 'Create a tag to link with clothing products for filtering and badges.';
            tagActionInput.value = 'add';
            tagIdInput.value = '';
            tagNameInput.value = '';
            if (tagSlugInput) { tagSlugInput.value = ''; }
            if (tagModalDeleteBtn) { tagModalDeleteBtn.classList.add('admin-is-hidden'); }
            if (tagModalSubmitBtn) { tagModalSubmitBtn.querySelector('.btn-text').textContent = 'Save Tag'; }
        } else if (mode === 'edit' && data) {
            tagModalTitle.textContent = 'Edit Tag';
            tagModalSubtitle.textContent = 'Update tag name and URL slug.';
            tagActionInput.value = 'edit';
            tagIdInput.value = data.id;
            tagNameInput.value = data.name;
            if (tagSlugInput) { tagSlugInput.value = data.slug || ''; }
            if (tagModalDeleteBtn) { tagModalDeleteBtn.classList.remove('admin-is-hidden'); }
            if (tagModalSubmitBtn) { tagModalSubmitBtn.querySelector('.btn-text').textContent = 'Update Tag'; }
        }

        tagModalOverlay.classList.add('is-active');
        document.body.style.overflow = 'hidden';
        setTimeout(function () {
            if (tagNameInput) { tagNameInput.focus(); }
        }, 100);
    }

    function closeTagModal() {
        if (!tagModalOverlay) { return; }
        tagModalOverlay.classList.remove('is-active');
        document.body.style.overflow = '';
    }

    if (openAddTagBtn) {
        openAddTagBtn.addEventListener('click', function () {
            openTagModal('add');
        });
    }

    if (emptyAddTagBtn) {
        emptyAddTagBtn.addEventListener('click', function () {
            openTagModal('add');
        });
    }

    document.querySelectorAll('[data-close-tag-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeTagModal();
        });
    });

    if (tagModalOverlay) {
        tagModalOverlay.addEventListener('click', function (e) {
            if (e.target === tagModalOverlay) {
                closeTagModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && tagModalOverlay && tagModalOverlay.classList.contains('is-active')) {
            closeTagModal();
        }
    });

    function attachTagRowListeners() {
        document.querySelectorAll('.js-edit-tag').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tagData = {
                    id: this.getAttribute('data-id'),
                    name: this.getAttribute('data-name'),
                    slug: this.getAttribute('data-slug')
                };
                openTagModal('edit', tagData);
            });
        });

        document.querySelectorAll('.js-delete-tag').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = this.getAttribute('data-id');
                var name = this.getAttribute('data-name');
                executeTagDelete(id, name);
            });
        });
    }

    async function executeTagDelete(id, name) {
        if (!(await window.rkConfirm('Are you sure you want to delete the tag "' + name + '"? It will also be removed from any linked products.'))) {
            return;
        }

        var csrfEl = document.querySelector('input[name="csrf_token"]');
        var csrfToken = csrfEl ? csrfEl.value : '';

        var formData = new FormData();
        formData.append('action', 'delete');
        formData.append('tag_id', id);
        formData.append('csrf_token', csrfToken);

        fetch('tags', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                showAdminToast(resp.message, 'success');
                closeTagModal();
                refreshTagsTable();
            } else {
                showAdminToast(resp.message || 'Failed to delete tag.', 'error');
            }
        })
        .catch(function () {
            showAdminToast('Network error while deleting tag.', 'error');
        });
    }

    if (tagModalDeleteBtn) {
        tagModalDeleteBtn.addEventListener('click', function () {
            var id = tagIdInput.value;
            var name = tagNameInput.value;
            if (id) {
                executeTagDelete(id, name);
            }
        });
    }

    function refreshTagsTable() {
        fetch('tags?fetch_table=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.success) {
                var container = document.getElementById('tagTableContainer');
                if (container) {
                    container.innerHTML = data.html;
                    attachTagRowListeners();
                }
                if (tagCountValue) {
                    tagCountValue.textContent = data.count + ' Tags';
                }
            }
        })
        .catch(function (err) {
            console.error('Error reloading tags table:', err);
        });
    }

    if (tagForm) {
        tagForm.addEventListener('submit', function (e) {
            e.preventDefault();

            var nameVal = tagNameInput.value.trim();
            if (!nameVal) {
                showAdminToast('Please enter a tag name.', 'error');
                tagNameInput.focus();
                return;
            }

            var submitBtn = tagModalSubmitBtn;
            var btnTextEl = submitBtn ? submitBtn.querySelector('.btn-text') : null;
            var originalText = btnTextEl ? btnTextEl.textContent : 'Save';

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                if (btnTextEl) { btnTextEl.textContent = 'Saving...'; }
            }

            var formData = new FormData(tagForm);

            fetch('tags', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) { return res.json(); })
            .then(function (resp) {
                if (resp.success) {
                    showAdminToast(resp.message, 'success');
                    closeTagModal();
                    refreshTagsTable();
                } else {
                    showAdminToast(resp.message || 'An error occurred.', 'error');
                }
            })
            .catch(function () {
                showAdminToast('Network error. Please try again.', 'error');
            })
            .finally(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('is-loading');
                    if (btnTextEl) { btnTextEl.textContent = originalText; }
                }
            });
        });
    }

    // Client-side real-time filter for tags
    if (tagSearchInput) {
        tagSearchInput.addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            var rows = document.querySelectorAll('#tagTableBody tr');
            var matched = 0;
            rows.forEach(function (row) {
                var text = row.textContent.toLowerCase();
                if (!q || text.indexOf(q) !== -1) {
                    row.style.display = '';
                    matched++;
                } else {
                    row.style.display = 'none';
                }
            });
            if (tagCountValue) {
                tagCountValue.textContent = (q ? matched + ' Found' : rows.length + ' Tags');
            }
        });
    }

    // Product Form: Tag Multi-Select Pill Toggle
    var tagCheckboxes = document.querySelectorAll('.js-tag-checkbox');
    if (tagCheckboxes.length > 0) {
        tagCheckboxes.forEach(function (chk) {
            chk.addEventListener('change', function () {
                var choice = this.closest('.admin-tag-choice');
                var icon = choice ? choice.querySelector('.admin-tag-choice__icon') : null;
                if (this.checked) {
                    if (choice) choice.classList.add('is-selected');
                    if (icon) {
                        icon.classList.remove('bi-tag');
                        icon.classList.add('bi-check2');
                    }
                } else {
                    if (choice) choice.classList.remove('is-selected');
                    if (icon) {
                        icon.classList.remove('bi-check2');
                        icon.classList.add('bi-tag');
                    }
                }
            });
        });
    }

    // Initialize row listeners for tags table on initial load
    attachTagRowListeners();

    // Check for session flash message
    var flashEl = document.getElementById('adminFlashMessage');
    if (flashEl) {
        var flashMsg = flashEl.getAttribute('data-message');
        var flashType = flashEl.getAttribute('data-type') || 'success';
        if (flashMsg) {
            showAdminToast(flashMsg, flashType);
        }
    }

}());


/* ==========================================================================
   PRODUCT FORM — discount %, related products picker
   ========================================================================== */
(function () {
    'use strict';

    /* Discount %: typing it fills the selling price; editing prices updates it */
    var mrpInput  = document.getElementById('productPrice');
    var saleInput = document.getElementById('productSalePrice');
    var pctInput  = document.getElementById('productDiscountPct');
    if (mrpInput && saleInput && pctInput) {
        var syncPct = function () {
            var mrp = parseFloat(mrpInput.value) || 0;
            var sale = parseFloat(saleInput.value) || 0;
            pctInput.value = (mrp > 0 && sale > 0 && sale < mrp) ? (Math.round((mrp - sale) / mrp * 10000) / 100) : '';
        };
        pctInput.addEventListener('input', function () {
            var mrp = parseFloat(mrpInput.value) || 0;
            var pct = Math.min(Math.max(parseFloat(pctInput.value) || 0, 0), 99);
            if (mrp <= 0) { return; }
            saleInput.value = Math.round(mrp * (100 - pct) / 100);
            saleInput.dispatchEvent(new Event('input'));
        });
        mrpInput.addEventListener('input', syncPct);
        saleInput.addEventListener('input', function (e) { if (document.activeElement !== pctInput) { syncPct(); } });
        syncPct();
    }

    /* Also Show In: hide (and untick) the category chosen as the main one */
    var mainCat = document.getElementById('productCategory');
    var extraPicker = document.getElementById('extraCategoriesPicker');
    if (mainCat && extraPicker) {
        var syncExtra = function () {
            extraPicker.querySelectorAll('input[name="extra_category_ids[]"]').forEach(function (chk) {
                var isMain = chk.value === mainCat.value;
                chk.closest('.admin-tag-choice').hidden = isMain;
                if (isMain && chk.checked) {
                    chk.checked = false;
                    chk.dispatchEvent(new Event('change'));
                }
            });
        };
        mainCat.addEventListener('change', syncExtra);
    }

    /* Related products: search to add, Auto from the main category, × to remove */
    var list = document.getElementById('relatedList');
    if (!list) { return; }
    var search  = document.getElementById('relatedSearch');
    var results = document.getElementById('relatedResults');
    var empty   = document.getElementById('relatedEmpty');
    var autoBtn = document.getElementById('relatedAutoBtn');
    var selfId  = list.getAttribute('data-product-id') || '0';
    var timer = null;

    var addedIds = function () {
        return Array.prototype.map.call(list.querySelectorAll('.rk-related-item'), function (li) { return li.getAttribute('data-id'); });
    };
    var refreshEmpty = function () { if (empty) { empty.hidden = list.children.length > 0; } };
    var escapeHtml = function (s) {
        return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    };
    var addItem = function (p) {
        if (addedIds().indexOf(String(p.id)) > -1) { return; }
        var li = document.createElement('li');
        li.className = 'rk-related-item';
        li.setAttribute('data-id', p.id);
        li.innerHTML = '<input type="hidden" name="related_ids[]" value="' + parseInt(p.id, 10) + '">' +
            '<img src="' + escapeHtml(p.image) + '" alt="" loading="lazy">' +
            '<span class="rk-related-item__text"><strong>' + escapeHtml(p.title) + '</strong><small>' + escapeHtml(p.sku || '') + '</small></span>' +
            '<button type="button" class="rk-related-item__remove" aria-label="Remove">&times;</button>';
        list.appendChild(li);
        refreshEmpty();
    };
    var fetchProducts = function (params) {
        return fetch('product-search?' + params + '&exclude=' + encodeURIComponent(selfId), { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : []; })
            .catch(function () { return []; });
    };

    list.addEventListener('click', function (e) {
        var btn = e.target.closest('.rk-related-item__remove');
        if (btn) { btn.closest('.rk-related-item').remove(); refreshEmpty(); }
    });

    if (search && results) {
        search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
        search.addEventListener('input', function () {
            clearTimeout(timer);
            var q = search.value.trim();
            if (q.length < 2) { results.hidden = true; results.innerHTML = ''; return; }
            timer = setTimeout(function () {
                fetchProducts('q=' + encodeURIComponent(q)).then(function (rows) {
                    var have = addedIds();
                    results.innerHTML = rows.length ? '' : '<li class="is-added">No matching products</li>';
                    rows.forEach(function (p) {
                        var li = document.createElement('li');
                        if (have.indexOf(String(p.id)) > -1) { li.className = 'is-added'; }
                        li.innerHTML = '<img src="' + escapeHtml(p.image) + '" alt=""><span class="rk-related-item__text"><strong>' +
                            escapeHtml(p.title) + '</strong><small>' + escapeHtml(p.sku || '') + '</small></span>';
                        li.addEventListener('click', function () {
                            addItem(p);
                            li.className = 'is-added';
                        });
                        results.appendChild(li);
                    });
                    results.hidden = false;
                });
            }, 250);
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.rk-related-search')) { results.hidden = true; }
        });
    }

    if (autoBtn) {
        autoBtn.addEventListener('click', function () {
            var cat = document.getElementById('productCategory');
            if (!cat || !cat.value) { window.rkAlert('Choose the catalog category first.'); return; }
            fetchProducts('auto=' + encodeURIComponent(cat.value)).then(function (rows) {
                if (!rows.length) { window.rkAlert('No other products in this category yet.'); return; }
                rows.forEach(addItem);
            });
        });
    }
}());

// Shared asynchronous dialogs for all admin page controllers.
window.rkConfirm = function (message) {
    return window.rkSwal({ title: 'Please confirm', text: message, icon: 'warning',
        showCancelButton: true, confirmButtonText: 'Confirm', cancelButtonText: 'Cancel'
    }).then(function (result) { return result.isConfirmed; });
};
window.rkAlert = function (message) {
    return window.rkSwal({ title: 'Notice', text: message, icon: 'info' });
};
// Preserve submitter name/value and native form validation after confirmation.
document.addEventListener('submit', async function (event) {
    var form = event.target;
    var button = event.submitter;
    var source = button && button.hasAttribute('data-confirm-message') ? button : form;
    if (!source.hasAttribute('data-confirm-message')) { return; }
    if (form.rkConfirmedSubmit) { return; }
    event.preventDefault();
    event.stopImmediatePropagation();
    if (form.rkConfirmPending) { return; }
    form.rkConfirmPending = true;
    try {
        if (await window.rkConfirm(source.getAttribute('data-confirm-message'))) {
            form.rkConfirmedSubmit = true;
            try { form.requestSubmit(button || undefined); }
            finally { form.rkConfirmedSubmit = false; }
        }
    } finally { form.rkConfirmPending = false; }
}, true);

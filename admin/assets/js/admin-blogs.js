/**
 * RK ADMIN — JOURNAL / BLOG MANAGEMENT JAVASCRIPT
 * Live search, category & status filtering, AJAX deletion, auto-slug,
 * date string formatting, and image dropzone preview.
 */

document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    /* ======================================================================
       1. BLOGS TABLE FILTERING & SEARCH
       ====================================================================== */
    var blogSearchInput    = document.getElementById('blogSearchInput');
    var blogCategoryFilter = document.getElementById('blogCategoryFilter');
    var blogStatusFilter   = document.getElementById('blogStatusFilter');
    var blogCountBadge     = document.getElementById('blogCountBadge');
    var blogTableBody      = document.getElementById('blogTableBody');

    function filterBlogsTable() {
        if (!blogTableBody) return;

        var term = blogSearchInput ? blogSearchInput.value.toLowerCase().trim() : '';
        var selectedCat = blogCategoryFilter ? blogCategoryFilter.value.toLowerCase().trim() : '';
        var selectedStatus = blogStatusFilter ? blogStatusFilter.value.toLowerCase().trim() : '';

        var rows = blogTableBody.querySelectorAll('tr[id^="blogRow_"]');
        var visibleCount = 0;

        rows.forEach(function (row) {
            var rowCat    = (row.getAttribute('data-category') || '').toLowerCase();
            var rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
            var text      = row.textContent.toLowerCase();

            var matchesTerm   = (!term || text.indexOf(term) !== -1);
            var matchesCat    = (!selectedCat || rowCat === selectedCat);
            var matchesStatus = (!selectedStatus || rowStatus === selectedStatus);

            if (matchesTerm && matchesCat && matchesStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        // Update count badge
        if (blogCountBadge) {
            blogCountBadge.textContent = visibleCount + (visibleCount === 1 ? ' Article' : ' Articles');
        }

        // Show/hide empty state
        var emptyNotice = document.getElementById('blogNoResultsRow');
        if (visibleCount === 0) {
            if (!emptyNotice) {
                emptyNotice = document.createElement('tr');
                emptyNotice.id = 'blogNoResultsRow';
                emptyNotice.innerHTML = '<td colspan="7" class="admin-text-center" style="padding: 36px 16px; color: var(--admin-text-muted);">' +
                    '<i class="bi bi-search" style="font-size: 20px; display: block; margin-bottom: 8px;"></i>' +
                    'No articles match your search criteria. Try clearing filters.' +
                    '</td>';
                blogTableBody.appendChild(emptyNotice);
            }
            emptyNotice.style.display = '';
        } else if (emptyNotice) {
            emptyNotice.style.display = 'none';
        }
    }

    if (blogSearchInput) {
        blogSearchInput.addEventListener('input', filterBlogsTable);
    }
    if (blogCategoryFilter) {
        blogCategoryFilter.addEventListener('change', filterBlogsTable);
    }
    if (blogStatusFilter) {
        blogStatusFilter.addEventListener('change', filterBlogsTable);
    }

    /* ======================================================================
       2. AJAX BLOG DELETION & MODAL
       ====================================================================== */
    var activeDeleteId    = null;
    var activeDeleteTitle = '';
    var deleteModal       = document.getElementById('blogDeleteModal');
    var modalArticleTitle = document.getElementById('modalArticleTitle');
    var confirmDeleteBtn  = document.getElementById('confirmDeleteBlogBtn');

    function openDeleteModal(id, title) {
        activeDeleteId = id;
        activeDeleteTitle = title;
        if (modalArticleTitle) {
            modalArticleTitle.textContent = title || 'this article';
        }
        if (deleteModal) {
            deleteModal.classList.add('is-open');
            deleteModal.setAttribute('aria-hidden', 'false');
        }
    }

    function closeDeleteModal() {
        activeDeleteId = null;
        activeDeleteTitle = '';
        if (deleteModal) {
            deleteModal.classList.remove('is-open');
            deleteModal.setAttribute('aria-hidden', 'true');
        }
    }

    // Bind delete triggers
    document.querySelectorAll('.js-delete-blog').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var id = this.getAttribute('data-id');
            var title = this.getAttribute('data-title');
            openDeleteModal(id, title);
        });
    });

    // Close buttons inside modal
    if (deleteModal) {
        deleteModal.querySelectorAll('[data-dismiss="modal"]').forEach(function (btn) {
            btn.addEventListener('click', closeDeleteModal);
        });
        deleteModal.addEventListener('click', function (e) {
            if (e.target === deleteModal) {
                closeDeleteModal();
            }
        });
    }

    // Confirm deletion via AJAX
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', function () {
            if (!activeDeleteId) return;

            var blogId = activeDeleteId;
            var csrfInput = document.getElementById('globalBlogCsrfToken') || document.querySelector('input[name="csrf_token"]');
            var csrfToken = csrfInput ? csrfInput.value : '';

            var originalBtnHtml = confirmDeleteBtn.innerHTML;
            confirmDeleteBtn.disabled = true;
            confirmDeleteBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Deleting...';

            var formData = new FormData();
            formData.append('action', 'delete');
            formData.append('blog_id', blogId);
            formData.append('csrf_token', csrfToken);

            var row = document.getElementById('blogRow_' + blogId);
            if (row) {
                row.style.opacity = '0.4';
                row.style.pointerEvents = 'none';
            }

            fetch('blogs', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) { return res.json(); })
            .then(function (resp) {
                confirmDeleteBtn.disabled = false;
                confirmDeleteBtn.innerHTML = originalBtnHtml;
                closeDeleteModal();

                if (resp.success) {
                    if (typeof showAdminToast === 'function') {
                        showAdminToast(resp.message, 'success');
                    }
                    if (row) {
                        row.style.transition = 'all 0.25s ease';
                        row.style.opacity = '0';
                        row.style.transform = 'scale(0.96)';
                        setTimeout(function () {
                            if (row.parentNode) { row.parentNode.removeChild(row); }
                            filterBlogsTable();
                        }, 250);
                    }
                } else {
                    if (row) {
                        row.style.opacity = '';
                        row.style.pointerEvents = '';
                    }
                    if (typeof showAdminToast === 'function') {
                        showAdminToast(resp.message || 'Failed to delete article.', 'error');
                    } else if (typeof window.showToast === 'function') {
                        window.showToast(resp.message || 'Failed to delete article.', 'error');
                    }
                }
            })
            .catch(function () {
                confirmDeleteBtn.disabled = false;
                confirmDeleteBtn.innerHTML = originalBtnHtml;
                closeDeleteModal();
                if (row) {
                    row.style.opacity = '';
                    row.style.pointerEvents = '';
                }
                if (typeof showAdminToast === 'function') {
                    showAdminToast('Network error while deleting article.', 'error');
                } else if (typeof window.showToast === 'function') {
                    window.showToast('Network error while deleting article.', 'error');
                }
            });
        });
    }

    /* ======================================================================
       3. BLOG FORM LOGIC (AUTO-SLUG, DATES, CATEGORIES, TAGS & DROPZONE)
       ====================================================================== */
    var blogTitleInput  = document.getElementById('blogTitleInput');
    var blogSlugInput   = document.getElementById('blogSlugInput');
    var isUserEditedSlug = false;

    if (blogSlugInput) {
        blogSlugInput.addEventListener('input', function () {
            isUserEditedSlug = (this.value.trim().length > 0);
        });
    }

    if (blogTitleInput && blogSlugInput) {
        blogTitleInput.addEventListener('input', function () {
            if (!isUserEditedSlug || blogSlugInput.value.trim() === '') {
                var raw = this.value;
                var slug = raw.toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .trim()
                    .replace(/[\s-]+/g, '-');
                blogSlugInput.value = slug;
            }
        });
    }

    // Category selection and auto-filling cat_slug
    var blogCategorySelect = document.getElementById('blogCategorySelect');
    var blogCatSlugInput   = document.getElementById('blogCatSlugInput');

    var categoryMap = {
        'AUTHENTICITY GUIDE': 'authenticity',
        'HERITAGE WEAVING': 'heritage',
        'FASHION TRENDS': 'trends',
        'DRAPE & STYLING': 'styling',
        'SILK CARE': 'care',
        'BRIDAL EDIT': 'bridal',
        'ARTISAN STORIES': 'artisans'
    };

    if (blogCategorySelect && blogCatSlugInput) {
        blogCategorySelect.addEventListener('change', function () {
            var catVal = this.value.trim();
            if (categoryMap[catVal]) {
                blogCatSlugInput.value = categoryMap[catVal];
            } else if (catVal !== '') {
                blogCatSlugInput.value = catVal.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            }
        });
    }

    // Publication Date ISO -> Formatted Display Date (e.g. 2026-09-08 -> SEPTEMBER 08, 2026)
    var blogDateIsoInput     = document.getElementById('blogDateIsoInput');
    var blogDisplayDateInput = document.getElementById('blogDisplayDateInput');

    if (blogDateIsoInput && blogDisplayDateInput) {
        blogDateIsoInput.addEventListener('change', function () {
            var val = this.value;
            if (!val) return;
            var parts = val.split('-');
            if (parts.length === 3) {
                var months = ['JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE', 'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER'];
                var mIdx = parseInt(parts[1], 10) - 1;
                var monthName = months[mIdx] || 'SEPTEMBER';
                var formatted = monthName + ' ' + parts[2] + ', ' + parts[0];
                blogDisplayDateInput.value = formatted;
            }
        });
    }

    // Status Radio Card Visual Selection
    document.querySelectorAll('.admin-status-radio-card input[type="radio"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.admin-status-radio-card').forEach(function (c) {
                c.classList.remove('is-selected');
            });
            if (this.checked) {
                this.closest('.admin-status-radio-card').classList.add('is-selected');
            }
        });
    });

    // Quick Tag Chips Click to add into comma-separated tags field
    var blogTagsInput = document.getElementById('blogTagsInput');
    document.querySelectorAll('.admin-quick-tag-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (!blogTagsInput) return;
            var tagText = this.getAttribute('data-tag') || this.textContent.trim();
            var currentTags = blogTagsInput.value.split(',').map(function (t) { return t.trim(); }).filter(Boolean);

            var idx = currentTags.indexOf(tagText);
            if (idx === -1) {
                currentTags.push(tagText);
                this.classList.add('is-active');
            } else {
                currentTags.splice(idx, 1);
                this.classList.remove('is-active');
            }
            blogTagsInput.value = currentTags.join(', ');
        });
    });

    // Image Dropzone Preview Handling
    var blogCoverDropzone = document.getElementById('blogCoverDropzone');
    var blogCoverInput    = document.getElementById('blogCoverInput');
    var blogCoverPreview  = document.getElementById('blogCoverPreviewImg');
    var blogCoverFilename = document.getElementById('blogCoverFilename');

    if (blogCoverInput && blogCoverDropzone) {
        blogCoverInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                var file = this.files[0];

                // Validate image type
                if (!file.type.match(/^image\//)) {
                    var typeMsg = 'Please select a valid image file (JPG, PNG, WEBP).';
                    if (typeof showAdminToast === 'function') {
                        showAdminToast(typeMsg, 'error');
                    } else if (typeof window.showToast === 'function') {
                        window.showToast(typeMsg, 'error');
                    }
                    this.value = '';
                    return;
                }

                // Max 8MB
                if (file.size > 8 * 1024 * 1024) {
                    var sizeMsg = 'Image size exceeds 8MB limit.';
                    if (typeof showAdminToast === 'function') {
                        showAdminToast(sizeMsg, 'error');
                    } else if (typeof window.showToast === 'function') {
                        window.showToast(sizeMsg, 'error');
                    }
                    this.value = '';
                    return;
                }

                var reader = new FileReader();
                reader.onload = function (e) {
                    if (blogCoverPreview) {
                        blogCoverPreview.src = e.target.result;
                    }
                    if (blogCoverFilename) {
                        blogCoverFilename.textContent = file.name;
                    }
                    blogCoverDropzone.classList.add('has-preview');
                };
                reader.readAsDataURL(file);
            }
        });
    }

});

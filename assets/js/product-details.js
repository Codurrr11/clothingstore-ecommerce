/* ==========================================================================
   CLOTHING STORE — PRODUCT DETAILS PAGE
   Gallery cycling, quantity stepper and the specifications toggle.
   Loaded only on product-details.php.
   ========================================================================== */
(function () {
    'use strict';

    var root = document.getElementById('productDetails');
    if (!root) { return; }

    /* ======================================================================
       Gallery — thumbnails drive the main stage
       ====================================================================== */
    (function initGallery() {
        var slides = Array.prototype.slice.call(root.querySelectorAll('.product-details__stage-img'));
        var thumbs = Array.prototype.slice.call(root.querySelectorAll('.product-details__thumb'));

        if (slides.length < 2) { return; }

        var index = 0;

        function show(nextIndex) {
            index = (nextIndex + slides.length) % slides.length;

            slides.forEach(function (slide, i) {
                var on = i === index;
                slide.classList.toggle('is-active', on);
                // Videos play only while they are the one on show
                if (slide.tagName === 'VIDEO') {
                    if (on) {
                        var p = slide.play();
                        if (p && p.catch) { p.catch(function () {}); }
                    } else {
                        slide.pause();
                    }
                }
            });
            root.querySelector('.product-details__stage').classList.toggle('is-video', slides[index].tagName === 'VIDEO');

            thumbs.forEach(function (thumb, i) {
                var on = i === index;
                thumb.classList.toggle('is-active', on);
                thumb.setAttribute('aria-selected', on ? 'true' : 'false');
            });
        }

        thumbs.forEach(function (thumb, i) {
            thumb.addEventListener('click', function () { show(i); });
        });
        // A video placed first starts on its own, muted
        if (slides[0].tagName === 'VIDEO') { show(0); }

        root.querySelector('.product-details__stage').addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft')  { show(index - 1); }
            if (e.key === 'ArrowRight') { show(index + 1); }
        });
    })();

    /* ======================================================================
       Gallery zoom — toggle to magnify, move the pointer to pan
       ====================================================================== */
    (function initZoom() {
        var stage = root.querySelector('.product-details__stage');
        var btn   = document.getElementById('productZoom');
        var opener = root.querySelector('.product-details__open-photo');
        var dialog = document.getElementById('productPhotoDialog');

        if (!stage || !btn) { return; }

        function setOrigin(clientX, clientY) {
            var rect = stage.getBoundingClientRect();
            var x = ((clientX - rect.left) / rect.width) * 100;
            var y = ((clientY - rect.top) / rect.height) * 100;

            stage.style.setProperty('--zoom-x', Math.min(100, Math.max(0, x)) + '%');
            stage.style.setProperty('--zoom-y', Math.min(100, Math.max(0, y)) + '%');
        }

        function setZoom(on, clientX, clientY) {
            stage.classList.toggle('is-zoomed', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            btn.setAttribute('aria-label', on ? 'Zoom out' : 'Zoom in');

            if (on && typeof clientX === 'number') {
                setOrigin(clientX, clientY);
            } else if (!on) {
                stage.style.removeProperty('--zoom-x');
                stage.style.removeProperty('--zoom-y');
            }
        }

        function isZoomed() { return stage.classList.contains('is-zoomed'); }

        // Zoom is for photos; on a video the clicks belong to its controls
        function onVideo() { return stage.classList.contains('is-video'); }

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (onVideo()) { return; }
            setZoom(!isZoomed());
        });

        if (opener && dialog && typeof dialog.showModal === 'function') {
            var preview = dialog.querySelector('img');
            opener.addEventListener('click', function () {
                var photo = stage.querySelector('img.is-active');
                if (!photo || dialog.open) { return; }
                setZoom(false);
                preview.alt = photo.alt;
                preview.src = photo.currentSrc || photo.src;
                dialog.showModal();
            });
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) { dialog.close(); }
            });
        }

        stage.addEventListener('pointermove', function (e) {
            if (!isZoomed()) { return; }
            e.preventDefault();
            setOrigin(e.clientX, e.clientY);
        });

        stage.addEventListener('pointerleave', function (e) {
            if (e.pointerType === 'mouse' && isZoomed()) { setZoom(false); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && isZoomed()) { setZoom(false); }
        });

        // Changing the frame always drops back to the un-zoomed view.
        root.querySelectorAll('.product-details__thumb').forEach(function (el) {
            el.addEventListener('click', function () { setZoom(false); });
        });
    })();

    /* ======================================================================
       Quantity stepper
       ====================================================================== */
    (function initQuantity() {
        var input = document.getElementById('productQty');
        var minus = root.querySelector('.product-details__qty-btn--minus');
        var plus  = root.querySelector('.product-details__qty-btn--plus');

        if (!input) { return; }

        var MIN = parseInt(input.min, 10) || 1;
        var MAX = parseInt(input.max, 10) || 10;

        function set(value) {
            var next = Math.min(MAX, Math.max(MIN, value));
            input.value = next;
            if (minus) { minus.disabled = next <= MIN; }
            if (plus)  { plus.disabled  = next >= MAX; }
        }

        if (minus) {
            minus.addEventListener('click', function () { set(parseInt(input.value, 10) - 1); });
        }
        if (plus) {
            plus.addEventListener('click', function () { set(parseInt(input.value, 10) + 1); });
        }
        input.addEventListener('change', function () { set(parseInt(input.value, 10) || MIN); });

        set(parseInt(input.value, 10) || MIN);
    })();

    /* ======================================================================
       Add-to-cart feedback
       ====================================================================== */
    (function initAddToCart() {
        var cart = root.querySelector('.product-details__btn--cart');

        if (cart) {
            cart.addEventListener('click', function () {
                var original = cart.getAttribute('data-label') || cart.textContent;
                cart.classList.add('is-added');
                cart.textContent = 'Added to Bag';
                window.setTimeout(function () {
                    cart.classList.remove('is-added');
                    cart.textContent = original;
                }, 1800);
            });
        }
    })();

    /* ======================================================================
       Specifications — reveal the rows held behind "See More"
       ====================================================================== */
    (function initSpecs() {
        var list = document.getElementById('productSpecs');
        var more = document.getElementById('productSpecsMore');

        if (!list || !more) { return; }

        more.addEventListener('click', function () {
            var open = list.classList.toggle('is-open');
            more.textContent = open ? 'See Less' : 'See More';
            more.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    })();

    /* ======================================================================
       Customer Product Review Workflow (Eligibility Check, Star Picker, AJAX)
       ====================================================================== */
    (function initReviewFlow() {
        var container = document.getElementById('reviewWidgetContainer');
        var openBtn = document.getElementById('openReviewBtn');
        var ctaCard = document.getElementById('reviewCtaCard');
        var statusCard = document.getElementById('reviewStatusNotice');
        var statusIcon = document.getElementById('reviewStatusIcon');
        var statusTitle = document.getElementById('reviewStatusTitle');
        var statusMsg = document.getElementById('reviewStatusMsg');
        var statusActions = document.getElementById('reviewStatusActions');
        var formCard = document.getElementById('addReviewFormCard');
        var form = document.getElementById('addReviewForm');
        var successCard = document.getElementById('reviewSuccessCard');
        var closeBtn = document.getElementById('closeReviewFormBtn');
        var cancelBtn = document.getElementById('cancelReviewBtn');
        var submitBtn = document.getElementById('reviewSubmitBtn');
        var starPicker = document.getElementById('reviewStarPicker');
        var starHint = document.getElementById('reviewStarHint');
        var ratingInput = document.getElementById('reviewRatingInput');
        var alertBox = document.getElementById('reviewFormAlert');

        if (!container || !openBtn) return;

        var starLabels = {
            1: '1 Star — Needs Improvement',
            2: '2 Stars — Fair',
            3: '3 Stars — Good',
            4: '4 Stars — Very Good',
            5: '5 Stars — Exceptional'
        };

        function resetAllCards() {
            if (ctaCard) ctaCard.style.display = 'none';
            if (statusCard) statusCard.style.display = 'none';
            if (formCard) formCard.style.display = 'none';
            if (successCard) successCard.style.display = 'none';
        }

        function showCtaCard() {
            resetAllCards();
            if (ctaCard) ctaCard.style.display = 'block';
        }

        function showStatus(type, title, message, actionHtml) {
            resetAllCards();
            if (!statusCard) return;

            if (statusIcon) {
                statusIcon.className = 'product-reviews__status-icon product-reviews__status-icon--' + type;
                if (type === 'pending') {
                    statusIcon.innerHTML = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>';
                } else if (type === 'info') {
                    statusIcon.innerHTML = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>';
                } else if (type === 'success') {
                    statusIcon.innerHTML = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"></path></svg>';
                }
            }

            if (statusTitle) statusTitle.textContent = title;
            if (statusMsg) statusMsg.textContent = message;
            if (statusActions) {
                statusActions.innerHTML = actionHtml || '<button type="button" class="review-cta-secondary-btn js-close-status">Dismiss</button>';
                var dismissBtn = statusActions.querySelector('.js-close-status');
                if (dismissBtn) {
                    dismissBtn.addEventListener('click', showCtaCard);
                }
            }

            statusCard.style.display = 'block';
        }

        // Handle Star Rating Picker
        if (starPicker) {
            var buttons = Array.prototype.slice.call(starPicker.querySelectorAll('.star-pick-btn'));
            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var val = parseInt(btn.getAttribute('data-value'), 10) || 5;
                    starPicker.setAttribute('data-rating', val);
                    if (ratingInput) ratingInput.value = val;
                    if (starHint) starHint.textContent = starLabels[val] || (val + ' Stars');
                    buttons.forEach(function (b, idx) {
                        b.classList.toggle('active', idx < val);
                    });
                });
            });
        }

        // Close / Cancel form
        if (closeBtn) closeBtn.addEventListener('click', showCtaCard);
        if (cancelBtn) cancelBtn.addEventListener('click', showCtaCard);

        // Click "POST A REVIEW" Trigger
        openBtn.addEventListener('click', function () {
            var isLogged = container.getAttribute('data-logged') === '1';
            var hasDeliveredOrder = container.getAttribute('data-purchased') === '1';
            var existingStatus = container.getAttribute('data-existing') || 'none';
            var productId = container.getAttribute('data-product-id') || '0';

            // 1. Check logged in
            if (!isLogged) {
                var loginRedirect = 'login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search + '#productReviewsSection');
                showStatus(
                    'info',
                    'Sign In Required',
                    'To maintain genuine reviews from verified connoisseurs, please sign in to your Clothing Store account before reviewing.',
                    '<a href="' + loginRedirect + '" class="review-cta-btn" style="margin-bottom:10px;">SIGN IN TO REVIEW</a>' +
                    '<button type="button" class="review-cta-secondary-btn js-close-status" style="width:100%;">Cancel</button>'
                );
                return;
            }

            // 2. Check already submitted
            if (existingStatus === 'pending') {
                showStatus(
                    'pending',
                    'Review Under Moderation',
                    'You have already submitted a review for this saree. It is currently being verified by our curatorial team to ensure authentic patron experiences. It will be published once verified.',
                    '<button type="button" class="review-cta-secondary-btn js-close-status">Understood</button>'
                );
                return;
            }

            if (existingStatus === 'approved') {
                showStatus(
                    'success',
                    'Review Published',
                    'Thank you! Your verified review is already live in the Client Feedback section for this masterpiece.',
                    '<button type="button" class="review-cta-secondary-btn js-close-status">Close</button>'
                );
                return;
            }

            // 3. Verify order on account
            if (!hasDeliveredOrder) {
                showStatus(
                    'info',
                    'Delivered Order Required',
                    'Please place an order for this saree first. You can write a review after your order has been delivered.',
                    '<a href="shop" class="review-cta-btn" style="margin-bottom:10px;">EXPLORE COLLECTION</a>' +
                    '<button type="button" class="review-cta-secondary-btn js-close-status" style="width:100%;">Close</button>'
                );
                return;
            }

            // 4. All checks passed — reveal form
            resetAllCards();
            if (formCard) {
                formCard.style.display = 'block';
                var textEl = document.getElementById('reviewText');
                if (textEl) textEl.focus();
            }
        });

        // Order history review links arrive here after delivery and open the
        // same verified review flow as the product page's own review button.
        if (new URLSearchParams(window.location.search).get('write-review') === '1') {
            window.setTimeout(function () {
                openBtn.click();
                var reviews = document.getElementById('productReviewsSection');
                if (reviews) reviews.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 150);
        }

        // Submit form via AJAX
        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (alertBox) alertBox.style.display = 'none';

                var textEl = document.getElementById('reviewText');
                if (!textEl || textEl.value.trim().length < 10) {
                    if (alertBox) {
                        alertBox.style.display = 'block';
                        alertBox.style.background = '#fef2f2';
                        alertBox.style.color = '#991b1b';
                        alertBox.textContent = 'Please provide a detailed review of at least 10 characters.';
                    }
                    if (textEl) textEl.focus();
                    return;
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'SUBMITTING...';
                }

                var formData = new FormData(form);

                fetch('ajax-review', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'SUBMIT REVIEW';
                    }

                    if (data.success) {
                        resetAllCards();
                        container.setAttribute('data-existing', 'pending');
                        if (successCard) successCard.style.display = 'block';
                    } else {
                        if (alertBox) {
                            alertBox.style.display = 'block';
                            alertBox.style.background = '#fef2f2';
                            alertBox.style.color = '#991b1b';
                            alertBox.textContent = data.message || 'Unable to submit review. Please try again.';
                        }
                    }
                })
                .catch(function () {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'SUBMIT REVIEW';
                    }
                    if (alertBox) {
                        alertBox.style.display = 'block';
                        alertBox.style.background = '#fef2f2';
                        alertBox.style.color = '#991b1b';
                        alertBox.textContent = 'A network error occurred. Please try again.';
                    }
                });
            });
        }
    })();

    /* ======================================================================
       SKU tag — click to copy the code (handy when asking on WhatsApp)
       ====================================================================== */
    (function initSkuCopy() {
        var pill = root.querySelector('.js-copy-sku');
        if (!pill) { return; }
        var note = pill.querySelector('.product-details__sku-copied');
        var timer;

        pill.addEventListener('click', function () {
            var sku = pill.getAttribute('data-sku') || '';
            var done = function () {
                if (!note) { return; }
                note.textContent = 'Copied!';
                clearTimeout(timer);
                timer = setTimeout(function () { note.textContent = ''; }, 1400);
            };
            // Older copy route for browsers or pages without clipboard access
            var fallback = function () {
                var field = document.createElement('textarea');
                field.value = sku;
                field.setAttribute('readonly', '');
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.appendChild(field);
                field.select();
                try {
                    if (document.execCommand('copy')) { done(); }
                } catch (e) {}
                document.body.removeChild(field);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(sku).then(done, fallback);
            } else {
                fallback();
            }
        });
    })();
})();

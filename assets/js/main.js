// Clothing Store — Interactive & GSAP Motion Controller

(function () {
    'use strict';

    // CSRF token for state-changing AJAX calls (rendered by includes/header.php)
    window.rkCsrfToken = function () {
        var meta = document.querySelector('meta[name="rk-csrf"]');
        return meta ? meta.getAttribute('content') : '';
    };

    if (window.jQuery) {
        jQuery.ajaxSetup({
            beforeSend: function (xhr, settings) {
                if (!/^(GET|HEAD|OPTIONS)$/i.test(settings.type) && !settings.crossDomain) {
                    xhr.setRequestHeader('X-CSRF-Token', window.rkCsrfToken());
                }
            }
        });
    }

    window.rkShowToast = function (msg, type) {
        var toast = document.getElementById('rkGlobalToast');
        if (!toast) return;
        toast.textContent = msg;
        toast.className = 'rk-global-toast show ' + (type === 'error' ? 'toast-error' : 'toast-success');
        clearTimeout(window._rkToastTimer);
        window._rkToastTimer = setTimeout(function () {
            toast.classList.remove('show');
        }, 3200);
    };

    // Replays a CSS animation class: removed, reflowed, added, then cleared
    function rkBump($els) {
        $els.each(function () {
            var el = this;
            el.classList.remove('is-bump');
            void el.offsetWidth;
            el.classList.add('is-bump');
            setTimeout(function () { el.classList.remove('is-bump'); }, 900);
        });
    }

    // A count that goes up pops its badge and plays the icon's gesture
    function rkSetBadge($badge, count) {
        var before = parseInt($badge.first().text(), 10) || 0;
        if (count > 0) {
            $badge.text(count).show();
        } else {
            $badge.hide();
        }
        if (count > before) {
            rkBump($badge);
            rkBump($badge.closest('.header-icon-btn'));
        }
    }

    window.rkUpdateHeaderCounts = function (wishlistCount, cartCount) {
        if (typeof wishlistCount !== 'undefined') {
            rkSetBadge($('.js-header-wishlist-count'), wishlistCount);
        }
        if (typeof cartCount !== 'undefined') {
            rkSetBadge($('.js-header-cart-count'), cartCount);
        }
    };

    if (window.gsap && window.ScrollTrigger) {
        gsap.registerPlugin(ScrollTrigger);
    }

    function reducedMotion() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    /**
     * Sticky Header Behavior:
     * Smoothly collapses on scroll using hysteresis deadband and requestAnimationFrame
     * to completely eliminate jitter/oscillation across all scroll points.
     */
    function initNavbar() {
        var $header = $('#siteHeader');
        if (!$header.length) { return; }

        var collapsed = false;
        var ticking = false;

        function updateState() {
            var st = window.pageYOffset || document.documentElement.scrollTop || 0;
            // Generous hysteresis deadband (80px vs 25px) completely prevents boundary jitter
            if (!collapsed && st > 80) {
                collapsed = true;
                $header.addClass('is-stuck');
            } else if (collapsed && st < 25) {
                collapsed = false;
                $header.removeClass('is-stuck');
            }
            ticking = false;
        }

        function onScroll() {
            if (!ticking) {
                window.requestAnimationFrame(updateState);
                ticking = true;
            }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        updateState();
    }

    /**
     * Navigation Interaction:
     * Active state click handler and subtle hover indicator.
     */
    function initNavInteraction() {
        var items = document.querySelectorAll('.header-nav-grid__item');
        items.forEach(function (item) {
            item.addEventListener('click', function (e) {
                var link = item.querySelector('a');
                if (link && link.getAttribute('href') === '#') {
                    e.preventDefault();
                    items.forEach(function (i) { i.classList.remove('is-active'); });
                    item.classList.add('is-active');
                }
            });
        });
    }

    /**
     * Hero Royal Gallery Entrance:
     * Staggered GSAP reveal for the brandmark, nav cells, 4 arches, and plinth.
     */
    function initHeroAnimations() {
        if (!window.gsap || reducedMotion()) { return; }

        var tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

        // Staggered reveal for nav grid cells
        var navItems = document.querySelectorAll('.header-nav-grid__item');
        if (navItems.length) {
            tl.from(navItems, {
                y: -6,
                opacity: 0,
                duration: 0.5,
                stagger: 0.04,
                clearProps: 'transform,opacity'
            }, 0.1);
        }

        // Hero banner majestic reveal
        var banner = document.querySelector('.hero__banner');
        if (banner) {
            tl.from(banner, {
                scale: 0.985,
                y: 18,
                opacity: 0,
                duration: 1.2,
                clearProps: 'transform,opacity'
            }, 0.25);
        }
    }

    /**
     * About Section Reveal:
     * Scroll-triggered entrance — the headline and disc settle first, the
     * portrait rises, then the two label blocks fade in from either side.
     * Every tween clears its props so an interrupted timeline never leaves
     * the section stuck mid-animation.
     */
    function initAboutAnimations() {
        var section = document.getElementById('about');
        if (!section || !window.gsap || !window.ScrollTrigger || reducedMotion()) { return; }

        var tl = gsap.timeline({
            defaults: { ease: 'power3.out', clearProps: 'transform,opacity' },
            scrollTrigger: {
                trigger: section,
                start: 'top 78%',
                once: true
            }
        });

        tl.from(section.querySelector('.about__title'), {
            y: 26, opacity: 0, duration: 0.9
        });

        tl.from(section.querySelector('.about__disc'), {
            scale: 0.86, opacity: 0, duration: 1, transformOrigin: '50% 50%'
        }, '-=0.55');

        tl.from(section.querySelector('.about__portrait'), {
            y: 34, opacity: 0, duration: 1.05
        }, '-=0.75');

        tl.from(section.querySelector('.about__col--left'), {
            x: -22, opacity: 0, duration: 0.8
        }, '-=0.6');

        tl.from(section.querySelector('.about__col--right'), {
            x: 22, opacity: 0, duration: 0.8
        }, '-=0.65');
    }

    /**
     * Hero Slider Carousel Controller:
     * Enforces 3-second auto-advancing slides, pause-on-hover,
     * touch swipe support, and indicator synchronization.
     */
    function initHeroSlider() {
        var sliderEl = document.getElementById('heroSlider');
        if (!sliderEl) { return; }

        if (window.bootstrap && window.bootstrap.Carousel) {
            var carousel = bootstrap.Carousel.getOrCreateInstance(sliderEl, {
                interval: 3000,
                ride: 'carousel',
                pause: 'hover',
                wrap: true,
                touch: true
            });
            carousel.cycle();
        }
    }

    /**
     * Initialize Product Swiper Sliders:
     * Instantiates Swiper for every .js-product-swiper element on the page.
     */
    function initProductSliders() {
        if (!window.Swiper) { return; }

        var sliderSections = document.querySelectorAll('.product-slider-section');
        sliderSections.forEach(function (section) {
            var swiperEl = section.querySelector('.js-product-swiper');
            var prevBtn = section.querySelector('.js-swiper-prev');
            var nextBtn = section.querySelector('.js-swiper-next');

            if (!swiperEl) { return; }

            var progressEl = section.querySelector('.js-swiper-progress');
            var sliderOptions = {
                slidesPerView: 1.75,
                spaceBetween: 12,
                loop: true,
                loopAdditionalSlides: 8,
                speed: 800,
                grabCursor: true,
                watchSlidesProgress: true,
                autoplay: {
                    delay: 4500,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true
                },
                breakpoints: {
                    576: {
                        slidesPerView: 2.5,
                        spaceBetween: 16
                    },
                    768: {
                        slidesPerView: 3.2,
                        spaceBetween: 18
                    },
                    1024: {
                        slidesPerView: 4,
                        spaceBetween: 22
                    },
                    1600: {
                        slidesPerView: 5,
                        spaceBetween: 24
                    }
                }
            };

            // Only set when the row has a progress bar: Swiper crashes on every
            // slide change if it is given "pagination: undefined"
            if (progressEl) {
                sliderOptions.pagination = { el: progressEl, type: 'progressbar' };
            }

            var productSwiper = new Swiper(swiperEl, sliderOptions);

            if (productSwiper.autoplay && productSwiper.autoplay.start) {
                productSwiper.autoplay.start();
            }

            if (prevBtn) {
                prevBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    productSwiper.slidePrev();
                });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    productSwiper.slideNext();
                });
            }
        });
    }

    /**
     * Wishlist, Add to Bag and Buy Now clicks across the site. Kept apart from
     * the sliders so a slider problem can never disable shopping.
     */
    function initShopActions() {
        // Wishlist heart toggle click handler (Connected with MySQL database & Customer Login)
        $(document).on('click', '.js-wishlist-toggle', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var btn = $(this);
            var card = btn.closest('.product-card, .shop-grid__item, .wishlist-card, .product-details');
            var productId = btn.attr('data-product-id') || (card.length ? card.attr('data-id') : 0);

            if (!productId || productId <= 0) {
                console.warn('No product ID found on wishlist button.');
                return;
            }

            $.ajax({
                url: 'ajax-cart-wishlist',
                type: 'POST',
                data: {
                    action: 'toggle_wishlist',
                    product_id: productId,
                    current_url: window.location.pathname + window.location.search
                },
                dataType: 'json',
                success: function (res) {
                    if (res.require_login) {
                        rkShowToast('Please sign in to save items to your wishlist.', 'error');
                        setTimeout(function () {
                            window.location.href = res.redirect || 'login';
                        }, 1200);
                        return;
                    }

                    if (res.success) {
                        if (res.added) {
                            $('[data-product-id="' + productId + '"].js-wishlist-toggle')
                                .addClass('is-active')
                                .attr('aria-pressed', 'true')
                                .attr('aria-label', 'Remove from wishlist');
                        } else {
                            $('[data-product-id="' + productId + '"].js-wishlist-toggle')
                                .removeClass('is-active')
                                .attr('aria-pressed', 'false')
                                .attr('aria-label', 'Add to wishlist');
                        }
                        rkUpdateHeaderCounts(res.wishlist_count, undefined);
                        rkShowToast(res.message || (res.added ? 'Added to wishlist' : 'Removed from wishlist'), 'success');
                    } else if (res.error) {
                        rkShowToast(res.error, 'error');
                    }
                },
                error: function () {
                    rkShowToast('Unable to connect. Please try again.', 'error');
                }
            });
        });

        // Add to cart click handler (Product Cards)
        $(document).on('click', '.js-add-cart', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var btn   = $(this);
            var card = btn.closest('.product-card, .shop-grid__item');
            var productId = btn.attr('data-product-id') || (card.length ? card.attr('data-id') : 0);
            var label = btn.find('span');

            if (btn.hasClass('is-added')) { return; }

            if (!productId || productId <= 0) {
                console.warn('No product ID found on add-to-cart button.');
                return;
            }

            $.ajax({
                url: 'ajax-cart-wishlist',
                type: 'POST',
                data: {
                    action: 'add_to_cart',
                    product_id: productId,
                    quantity: 1,
                    current_url: window.location.pathname + window.location.search
                },
                dataType: 'json',
                success: function (res) {
                    if (res.require_login) {
                        rkShowToast('Please sign in to add items to your shopping bag.', 'error');
                        setTimeout(function () {
                            window.location.href = res.redirect || 'login';
                        }, 1200);
                        return;
                    }

                    if (res.success) {
                        var original = label.text();
                        btn.addClass('is-added');
                        label.text('Added to Cart');

                        rkUpdateHeaderCounts(undefined, res.cart_count);
                        rkShowToast('✓ Saree added to your shopping bag!', 'success');

                        setTimeout(function () {
                            btn.removeClass('is-added');
                            label.text(original);
                        }, 1600);
                    } else if (res.error) {
                        rkShowToast(res.error, 'error');
                    }
                },
                error: function () {
                    rkShowToast('Unable to connect. Please try again.', 'error');
                }
            });
        });

        // Detail Page Add to Bag & Buy Now handlers
        $(document).on('click', '.product-details__btn--cart', function (e) {
            e.preventDefault();
            var btn = $(this);
            var productId = btn.attr('data-product-id');
            var qty = parseInt($('#productQty').val(), 10) || 1;
            var color = $('.product-details__variant-active').text().trim() || null;

            if (!productId) return;

            $.ajax({
                url: 'ajax-cart-wishlist',
                type: 'POST',
                data: {
                    action: 'add_to_cart',
                    product_id: productId,
                    quantity: qty,
                    color: color,
                    current_url: window.location.pathname + window.location.search
                },
                dataType: 'json',
                success: function (res) {
                    if (res.require_login) {
                        rkShowToast('Please sign in to add items to your bag.', 'error');
                        setTimeout(function () { window.location.href = res.redirect || 'login'; }, 1200);
                        return;
                    }
                    if (res.success) {
                        rkUpdateHeaderCounts(undefined, res.cart_count);
                        rkShowToast('✓ ' + qty + ' saree(s) added to your shopping bag!', 'success');
                    } else {
                        rkShowToast(res.error || res.message || 'Could not add this saree. Please try again.', 'error');
                    }
                },
                error: function () {
                    rkShowToast('Unable to connect. Please try again.', 'error');
                }
            });
        });

        $(document).on('click', '.product-details__btn--buy', function (e) {
            e.preventDefault();
            var btn = $(this);
            var productId = btn.attr('data-product-id');
            var qty = parseInt($('#productQty').val(), 10) || 1;
            var color = $('.product-details__variant-active').text().trim() || null;

            if (!productId) return;

            $.ajax({
                url: 'ajax-cart-wishlist',
                type: 'POST',
                data: {
                    action: 'add_to_cart',
                    product_id: productId,
                    quantity: qty,
                    color: color,
                    current_url: 'checkout'
                },
                dataType: 'json',
                success: function (res) {
                    if (res.require_login) {
                        window.location.href = 'login?redirect=checkout&notice=login_required';
                        return;
                    }
                    if (res.success) {
                        window.location.href = 'checkout';
                    } else {
                        rkShowToast(res.error || res.message || 'Could not add this saree. Please try again.', 'error');
                    }
                },
                error: function () {
                    rkShowToast('Unable to connect. Please try again.', 'error');
                }
            });
        });
    }

    function initTestimonialSlider() {
        var swiperEl = document.querySelector('.js-testimonials-swiper');
        if (!window.Swiper || !swiperEl) { return; }

        var controls = swiperEl.closest('.testimonials').querySelector('.testimonials__controls');
        if (controls) { controls.hidden = false; }
        new Swiper(swiperEl, {
            slidesPerView: 1,
            spaceBetween: 16,
            speed: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 300,
            watchOverflow: true,
            navigation: controls ? {
                prevEl: controls.querySelector('.testimonials__prev'),
                nextEl: controls.querySelector('.testimonials__next')
            } : false,
            breakpoints: {
                640: { slidesPerView: 2, spaceBetween: 18 },
                1024: { slidesPerView: 3, spaceBetween: 22 }
            }
        });
    }

    /**
     * Initialize FAQ Accordion:
     * Handles smooth slideToggle collapse/expand with animated chevron icon rotation.
     */
    function initFaqAccordion() {
        var buttons = document.querySelectorAll('.faq__button');
        if (!buttons.length) { return; }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var item = button.closest('.faq__item');
                var willOpen = !item.classList.contains('is-open');

                // Each answer toggles on its own — several can stay open
                if (willOpen) {
                    buttons.forEach(function (otherButton) {
                        if (otherButton === button) { return; }
                        var otherItem = otherButton.closest('.faq__item');
                        otherItem.classList.remove('is-open');
                        otherButton.setAttribute('aria-expanded', 'false');
                    });
                }
                item.classList.toggle('is-open', willOpen);
                button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });
    }

    /**
     * Initialize Mobile Navigation Drawer:
     * Toggles offcanvas menu open/close state, handles backdrop overlay clicks & esc key.
     */
    /* ======================================================================
       MEGA MENU
       Hover panels on desktop, drawer accordion below 992px.
       ====================================================================== */
    function initMegaMenu() {
        var nav   = document.getElementById('headerNav');
        var host  = document.getElementById('megaMenuHost');
        var DELAY = 150;

        if (nav && host) {
            var triggers = Array.prototype.slice.call(nav.querySelectorAll('.header-nav-grid__item--mega'));
            var openTimer = null;
            var closeTimer = null;
            var current = null;

            function isDesktop() {
                return window.matchMedia('(min-width: 992px)').matches;
            }

            function panelFor(slug) {
                return host.querySelector('[data-mega-panel="' + slug + '"]');
            }

            function close() {
                if (!current) { return; }

                var panel = panelFor(current);
                var item  = nav.querySelector('.header-nav-grid__item--mega[data-mega="' + current + '"]');

                if (panel) {
                    panel.classList.remove('is-open');
                    // wait for the fade before pulling it out of the layout
                    window.setTimeout(function () {
                        if (!panel.classList.contains('is-open')) { panel.hidden = true; }
                    }, 200);
                }
                if (item) {
                    item.classList.remove('is-open');
                    var link = item.querySelector('.header-nav-grid__link');
                    if (link) { link.setAttribute('aria-expanded', 'false'); }
                }
                current = null;
            }

            function open(slug) {
                if (current === slug) { return; }
                close();

                var panel = panelFor(slug);
                var item  = nav.querySelector('.header-nav-grid__item--mega[data-mega="' + slug + '"]');
                if (!panel) { return; }

                panel.hidden = false;
                // Flush layout so the transition starts from the hidden state.
                // A forced reflow is reliable where rAF stalls in a background tab.
                void panel.offsetHeight;
                panel.classList.add('is-open');

                if (item) {
                    item.classList.add('is-open');
                    var link = item.querySelector('.header-nav-grid__link');
                    if (link) { link.setAttribute('aria-expanded', 'true'); }
                }
                current = slug;
            }

            function clearTimers() {
                window.clearTimeout(openTimer);
                window.clearTimeout(closeTimer);
            }

            function scheduleOpen(slug) {
                if (!isDesktop()) { return; }
                clearTimers();
                openTimer = window.setTimeout(function () { open(slug); }, DELAY);
            }

            function scheduleClose() {
                clearTimers();
                closeTimer = window.setTimeout(close, DELAY);
            }

            triggers.forEach(function (item) {
                var slug = item.getAttribute('data-mega');

                item.addEventListener('mouseenter', function () { scheduleOpen(slug); });

                // Keyboard: focusing the trigger opens its panel straight away
                var link = item.querySelector('.header-nav-grid__link');
                if (link) {
                    link.addEventListener('focus', function () {
                        if (isDesktop()) { clearTimers(); open(slug); }
                    });
                }
            });

            // Leaving the nav (triggers + panels are both inside it) closes.
            nav.addEventListener('mouseleave', scheduleClose);
            nav.addEventListener('mouseenter', function () { window.clearTimeout(closeTimer); });

            nav.addEventListener('focusout', function (e) {
                if (!nav.contains(e.relatedTarget)) { close(); }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && current) { close(); }
            });

            // Don't leave a panel hanging when the sticky header resizes.
            window.addEventListener('scroll', function () {
                if (current) { clearTimers(); close(); }
            }, { passive: true });

            window.addEventListener('resize', function () {
                if (!isDesktop() && current) { clearTimers(); close(); }
            });
        }

        /* --- Mobile drawer accordion ------------------------------------- */
        $(document).on('click', '.mobile-acc__trigger', function () {
            var $item = $(this).closest('.mobile-acc__item');
            var open  = !$item.hasClass('is-open');

            $item.siblings('.mobile-acc__item').removeClass('is-open')
                 .find('.mobile-acc__trigger').attr('aria-expanded', 'false');

            $item.toggleClass('is-open', open);
            $(this).attr('aria-expanded', open ? 'true' : 'false');
        });
    }

    function initMobileDrawer() {
        var drawer = document.getElementById('mobileDrawer');
        var overlay = document.getElementById('mobileDrawerOverlay');
        var openBtn = document.getElementById('mobileDrawerOpen');
        var closeBtn = document.getElementById('mobileDrawerClose');

        if (!drawer) { return; }

        function openDrawer() {
            drawer.classList.add('is-active');
            if (overlay) { overlay.classList.add('is-active'); }
            drawer.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }

        function closeDrawer() {
            drawer.classList.remove('is-active');
            if (overlay) { overlay.classList.remove('is-active'); }
            drawer.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        if (openBtn) { openBtn.addEventListener('click', openDrawer); }
        if (closeBtn) { closeBtn.addEventListener('click', closeDrawer); }
        if (overlay) { overlay.addEventListener('click', closeDrawer); }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && drawer.classList.contains('is-active')) {
                closeDrawer();
            }
        });

        // Close drawer when clicking any link inside
        var drawerLinks = drawer.querySelectorAll('a');
        drawerLinks.forEach(function (link) {
            link.addEventListener('click', closeDrawer);
        });
    }

    /**
     * Initialize Blog / Journal Swiper Slider:
     * Manually controlled carousel with prev/next navigation arrow controls.
     */
    function initBlogSlider() {
        if (!window.Swiper) { return; }

        var swiperEl = document.querySelector('.js-blog-swiper');
        if (!swiperEl) { return; }
        var section = swiperEl.closest('.blog-section');
        new Swiper(swiperEl, {
            slidesPerView: 1,
            spaceBetween: 16,
            speed: reducedMotion() ? 0 : 350,
            watchOverflow: true,
            navigation: {
                nextEl: section.querySelector('.js-blog-next'),
                prevEl: section.querySelector('.js-blog-prev')
            },
            a11y: {
                prevSlideMessage: 'Previous articles',
                nextSlideMessage: 'Next articles'
            },
            breakpoints: {
                640: { slidesPerView: 2, spaceBetween: 18 },
                1000: { slidesPerView: 3, spaceBetween: 24 }
            }
        });
    }

    function initTrustPillarsMotion() {
        var section = document.getElementById('trust-pillars');
        if (!section || !window.IntersectionObserver || reducedMotion()) { return; }

        var observer = new IntersectionObserver(function (entries) {
            if (!entries[0].isIntersecting) { return; }
            observer.disconnect();
            if (reducedMotion()) { return; }
            section.classList.add('is-in-view');
            section.querySelectorAll('img[data-animated-src]').forEach(function (icon) {
                icon.src = icon.dataset.animatedSrc;
            });
        }, { threshold: 0.25 });
        observer.observe(section);
    }

    $(document).ready(function () {
        initShopActions();
        initNavbar();
        initNavInteraction();
        initProductSliders();
        initBlogSlider();
        initTestimonialSlider();
        initTrustPillarsMotion();
        initFaqAccordion();
        initMobileDrawer();
        initMegaMenu();
        initHeroSlider();
        initHeroAnimations();
        initAboutAnimations();
    });
})();

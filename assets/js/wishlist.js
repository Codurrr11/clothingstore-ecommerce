/**
 * CLOTHING STORE — WISHLIST CONTROLLER
 * Real-time database sync for wishlist item removals, moving to bag, and toast notifications.
 */

document.addEventListener('DOMContentLoaded', function () {
    const wishlistGrid = document.getElementById('wishlistGrid');
    const wishlistTotalCount = document.getElementById('wishlistTotalCount');
    const wishlistEmptyState = document.getElementById('wishlistEmptyState');
    const moveAllToBagBtn = document.getElementById('moveAllToBagBtn');
    const wishlistToast = document.getElementById('wishlistToast');

    function showToast(message, type) {
        if (typeof window.rkShowToast === 'function') {
            window.rkShowToast(message, type);
            return;
        }
        if (!wishlistToast) return;
        wishlistToast.textContent = message;
        wishlistToast.classList.add('show');
        setTimeout(() => {
            wishlistToast.classList.remove('show');
        }, 3000);
    }

    function updateWishlistState() {
        if (!wishlistGrid) return;
        const remainingCards = wishlistGrid.querySelectorAll('.wishlist-card');
        const count = remainingCards.length;

        if (wishlistTotalCount) {
            wishlistTotalCount.textContent = '(' + count + ')';
        }

        if (count === 0) {
            wishlistGrid.style.display = 'none';
            if (wishlistEmptyState) wishlistEmptyState.style.display = 'block';
            if (moveAllToBagBtn) moveAllToBagBtn.style.display = 'none';
        }
    }

    // 1. Remove single wishlist item (Real DB Sync)
    if (wishlistGrid) {
        wishlistGrid.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.wishlist-remove-item');
            if (removeBtn) {
                const card = removeBtn.closest('.wishlist-card');
                if (!card) return;
                const productId = card.getAttribute('data-id');

                if (!productId) return;

                fetch('ajax-cart-wishlist', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': rkCsrfToken() },
                    body: new URLSearchParams({
                        action: 'toggle_wishlist',
                        product_id: productId
                    })
                })
                .then(r => r.json())
                .then(res => {
                    if (res.require_login) {
                        window.location.href = res.redirect || 'login';
                        return;
                    }
                    if (res.success) {
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.9)';
                        card.style.transition = 'all 0.25s ease';
                        setTimeout(() => {
                            card.remove();
                            updateWishlistState();
                            if (typeof window.rkUpdateHeaderCounts === 'function') {
                                window.rkUpdateHeaderCounts(res.wishlist_count, undefined);
                            }
                            showToast('✓ Saree removed from your wishlist.', 'success');
                        }, 250);
                    }
                })
                .catch(() => {
                    showToast('Connection failed. Please retry.', 'error');
                });
            }
        });
    }

    // 2. Add to Cart button (Individual item from wishlist)
    document.addEventListener('click', function (e) {
        const addToCartBtn = e.target.closest('.wishlist-add-to-cart');
        if (addToCartBtn) {
            const card = addToCartBtn.closest('.wishlist-card');
            const productId = card ? card.getAttribute('data-id') : null;
            const title = addToCartBtn.getAttribute('data-title') || 'Saree';

            if (!productId) return;

            fetch('ajax-cart-wishlist', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': rkCsrfToken() },
                body: new URLSearchParams({
                    action: 'add_to_cart',
                    product_id: productId,
                    quantity: 1
                })
            })
            .then(r => r.json())
            .then(res => {
                if (res.require_login) {
                    showToast('Please sign in to add items to your shopping bag.', 'error');
                    setTimeout(() => { window.location.href = res.redirect || 'login'; }, 1200);
                    return;
                }
                if (res.success) {
                    if (typeof window.rkUpdateHeaderCounts === 'function') {
                        window.rkUpdateHeaderCounts(undefined, res.cart_count);
                    }
                    showToast('✓ Added "' + title + '" to your shopping bag!', 'success');
                }
            })
            .catch(() => {
                showToast('Unable to connect. Please try again.', 'error');
            });
        }
    });

    // 3. Move All To Bag Button
    if (moveAllToBagBtn) {
        moveAllToBagBtn.addEventListener('click', function () {
            const cards = wishlistGrid ? wishlistGrid.querySelectorAll('.wishlist-card') : [];
            if (cards.length === 0) return;

            fetch('ajax-cart-wishlist', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': rkCsrfToken() },
                body: new URLSearchParams({
                    action: 'move_all_wishlist_to_bag'
                })
            })
            .then(r => r.json())
            .then(res => {
                if (res.require_login) {
                    window.location.href = res.redirect || 'login';
                    return;
                }
                if (res.success) {
                    cards.forEach(card => {
                        card.style.opacity = '0';
                        card.style.transform = 'translateY(-10px)';
                        card.style.transition = 'all 0.25s ease';
                    });

                    setTimeout(() => {
                        if (wishlistGrid) wishlistGrid.innerHTML = '';
                        updateWishlistState();
                        if (typeof window.rkUpdateHeaderCounts === 'function') {
                            window.rkUpdateHeaderCounts(res.wishlist_count, res.cart_count);
                        }
                        showToast('✓ All wishlist sarees moved to your shopping bag!', 'success');
                    }, 250);
                }
            })
            .catch(() => {
                showToast('Unable to move items. Please try again.', 'error');
            });
        });
    }
});

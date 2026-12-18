/**
 * CLOTHING STORE — CART INTERACTION CONTROLLER
 * Handles item quantity adjustments, checkbox selection, item deletion,
 * clear all, and live database sync via AJAX.
 */

document.addEventListener('DOMContentLoaded', function () {
    const cartItemsList = document.getElementById('cartItemsList');
    const cartItemBadge = document.getElementById('cartItemBadge');
    const cartClearAll = document.getElementById('cartClearAll');
    const cartEmptyState = document.getElementById('cartEmptyState');
    
    // Summary elements
    const summaryTotalItems = document.getElementById('summaryTotalItems');
    const summarySubtotal = document.getElementById('summarySubtotal');
    const summaryTaxes = document.getElementById('summaryTaxes');
    const summaryFinalTotal = document.getElementById('summaryFinalTotal');

    function formatRupee(amount) {
        return '₹' + Math.round(amount).toLocaleString('en-IN');
    }

    function showToast(msg, type) {
        if (typeof window.rkShowToast === 'function') {
            window.rkShowToast(msg, type);
        }
    }

    /**
     * Recalculate totals across all active checked rows
     */
    function recalculateCart() {
        const itemRows = document.querySelectorAll('.cart-item-row');
        let totalItemsCount = 0;
        let subtotalAmount = 0;
        let gstTaxes = 0;

        itemRows.forEach(row => {
            const checkbox = row.querySelector('.cart-item-checkbox');
            const qtyNumEl = row.querySelector('.cart-qty-num');
            const unitPrice = parseFloat(row.getAttribute('data-unit-price')) || 0;
            const currentQty = parseInt(qtyNumEl.textContent, 10) || 1;

            // Update row total text
            const priceCurrentEl = row.querySelector('.cart-item-price-current');
            if (priceCurrentEl) {
                priceCurrentEl.textContent = formatRupee(unitPrice * currentQty);
            }

            // The struck-through MRP is a line total too, so it scales with quantity
            const mrpPrice = parseFloat(row.getAttribute('data-mrp-price')) || 0;
            const priceOriginalEl = row.querySelector('.cart-item-price--original');
            if (priceOriginalEl && mrpPrice) {
                priceOriginalEl.textContent = formatRupee(mrpPrice * currentQty);
            }

            if (checkbox && checkbox.checked) {
                totalItemsCount += currentQty;
                subtotalAmount += (unitPrice * currentQty);
                // GST at this saree's own rate (rows without one charge 5%)
                const gstAttr = row.getAttribute('data-gst-rate');
                const gstRate = gstAttr !== null && gstAttr !== '' ? parseFloat(gstAttr) : 5;
                gstTaxes += Math.round(unitPrice * currentQty * gstRate) / 100;
            }
        });

        // Update item count badge
        if (cartItemBadge) {
            cartItemBadge.textContent = totalItemsCount < 10 ? '0' + totalItemsCount : totalItemsCount;
        }
        if (summaryTotalItems) {
            summaryTotalItems.textContent = (totalItemsCount < 10 ? '0' + totalItemsCount : totalItemsCount) + ' Items';
        }

        // Final Payment (Subtotal + per-product GST), as charged at checkout
        const finalPayment = subtotalAmount + gstTaxes;

        // Update DOM
        if (summarySubtotal) summarySubtotal.textContent = formatRupee(subtotalAmount);
        if (summaryTaxes) summaryTaxes.textContent = '+' + formatRupee(gstTaxes);
        if (summaryFinalTotal) summaryFinalTotal.textContent = formatRupee(finalPayment);

        // Update header badge
        if (typeof window.rkUpdateHeaderCounts === 'function') {
            window.rkUpdateHeaderCounts(undefined, totalItemsCount);
        }

        // Handle empty state
        if (itemRows.length === 0) {
            if (cartItemsList) cartItemsList.style.display = 'none';
            if (cartEmptyState) cartEmptyState.style.display = 'block';
            if (cartClearAll) cartClearAll.style.display = 'none';
            if (cartItemBadge) cartItemBadge.textContent = '00';
            const checkoutBtn = document.querySelector('.cart-checkout-btns');
            if (checkoutBtn) checkoutBtn.style.opacity = '0.5';
            if (checkoutBtn) checkoutBtn.style.pointerEvents = 'none';
        }
    }

    // Event Listener for Quantity Buttons & Actions inside Cart Container
    if (cartItemsList) {
        cartItemsList.addEventListener('click', function (e) {
            const target = e.target;
            const row = target.closest('.cart-item-row');
            if (!row) return;

            const cartId = row.getAttribute('data-cart-id') || row.getAttribute('data-id');
            const productId = row.getAttribute('data-product-id');

            // 1. Plus Button
            if (target.classList.contains('cart-qty-plus')) {
                const qtyEl = row.querySelector('.cart-qty-num');
                let count = parseInt(qtyEl.textContent, 10) || 1;
                count++;
                qtyEl.textContent = count < 10 ? '0' + count : count;
                recalculateCart();

                // Sync to DB
                fetch('ajax-cart-wishlist', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': rkCsrfToken() },
                    body: new URLSearchParams({ action: 'update_qty', cart_id: cartId, quantity: count })
                });
            }

            // 2. Minus Button
            if (target.classList.contains('cart-qty-minus')) {
                const qtyEl = row.querySelector('.cart-qty-num');
                let count = parseInt(qtyEl.textContent, 10) || 1;
                if (count > 1) {
                    count--;
                    qtyEl.textContent = count < 10 ? '0' + count : count;
                    recalculateCart();

                    // Sync to DB
                    fetch('ajax-cart-wishlist', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': rkCsrfToken() },
                        body: new URLSearchParams({ action: 'update_qty', cart_id: cartId, quantity: count })
                    });
                }
            }

            // 3. Delete Item Row
            if (target.closest('.cart-remove-item')) {
                fetch('ajax-cart-wishlist', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': rkCsrfToken() },
                    body: new URLSearchParams({ action: 'remove_cart_item', cart_id: cartId })
                })
                .then(r => r.json())
                .then(res => {
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(-20px)';
                    row.style.transition = 'all 0.25s ease';
                    setTimeout(() => {
                        row.remove();
                        recalculateCart();
                        showToast('✓ Saree removed from your shopping bag.', 'success');
                    }, 250);
                });
            }

            // 4. Save for Later / Wishlist toggle
            if (target.closest('.cart-wishlist-item')) {
                const wishlistBtn = target.closest('.cart-wishlist-item');
                if (!productId) return;

                fetch('ajax-cart-wishlist', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': rkCsrfToken() },
                    body: new URLSearchParams({ action: 'toggle_wishlist', product_id: productId })
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        const svg = wishlistBtn.querySelector('svg');
                        if (res.added) {
                            svg.setAttribute('fill', 'currentColor');
                            wishlistBtn.style.color = 'var(--color-maroon, #540b14)';
                            showToast('✓ Saved to your royal wishlist!', 'success');
                        } else {
                            svg.setAttribute('fill', 'none');
                            wishlistBtn.style.color = '#888075';
                            showToast('Removed from wishlist.', 'success');
                        }
                        if (typeof window.rkUpdateHeaderCounts === 'function') {
                            window.rkUpdateHeaderCounts(res.wishlist_count, undefined);
                        }
                    }
                });
            }
        });

        // Checkbox change listener
        cartItemsList.addEventListener('change', function (e) {
            if (e.target.classList.contains('cart-item-checkbox')) {
                recalculateCart();
            }
        });
    }

    // 5. Clear All Button
    if (cartClearAll) {
        cartClearAll.addEventListener('click', function () {
            if (!confirm('Are you sure you want to clear all sarees from your bag?')) {
                return;
            }

            fetch('ajax-cart-wishlist', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': rkCsrfToken() },
                body: new URLSearchParams({ action: 'clear_cart' })
            })
            .then(r => r.json())
            .then(res => {
                const itemRows = document.querySelectorAll('.cart-item-row');
                itemRows.forEach(row => {
                    row.style.opacity = '0';
                    row.style.transform = 'translateY(10px)';
                    row.style.transition = 'all 0.25s ease';
                });
                setTimeout(() => {
                    if (cartItemsList) cartItemsList.innerHTML = '';
                    recalculateCart();
                    showToast('✓ All sarees removed from your shopping bag.', 'success');
                }, 250);
            });
        });
    }

    // Initial calculation run
    recalculateCart();
});

/**
 * Checkout coupon box: Apply asks coupon-check for the discount and new
 * totals, updates the summary and the wallet split, and puts the code in the
 * order form. The order endpoint checks the code again before charging.
 */
(function () {
    'use strict';

    var input   = document.getElementById('couponInput');
    var field   = document.getElementById('couponCodeField');
    if (!input || !field) return;
    var applyBtn = document.getElementById('couponApply');
    var entry    = document.getElementById('couponEntry');
    var applied  = document.getElementById('couponApplied');
    var msg      = document.getElementById('couponMsg');
    var wallet   = document.getElementById('useWallet');
    var csrf     = document.querySelector('meta[name="rk-csrf"]');

    var rupees = function (n) {
        n = Number(n) || 0;
        return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
    };
    var say = function (text, ok) {
        msg.textContent = text || '';
        msg.hidden = !text;
        msg.classList.toggle('is-error', !ok);
    };

    function render(r) {
        document.getElementById('sumSubtotal').textContent = rupees(r.subtotal);
        document.getElementById('sumTax').textContent = rupees(r.tax);
        document.getElementById('sumTotal').textContent = rupees(r.total);
        var row = document.getElementById('sumDiscountRow');
        row.hidden = !(r.discount > 0);
        document.getElementById('sumDiscount').textContent = '− ' + rupees(r.discount);
        // The wallet split works on the payable total
        if (wallet) {
            wallet.dataset.total = Math.round(r.total * 100);
            wallet.dispatchEvent(new Event('change'));
        }
    }

    function check(code) {
        var data = new FormData();
        data.append('code', code);
        data.append('csrf_token', csrf ? csrf.content : '');
        applyBtn.disabled = true;
        return fetch('coupon-check', { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .catch(function () { return { ok: false, message: 'Could not check the coupon. Please try again.' }; })
            .finally(function () { applyBtn.disabled = false; });
    }

    function apply() {
        var code = input.value.trim().toUpperCase();
        if (!code) { say('Enter a coupon code.', false); input.focus(); return; }
        check(code).then(function (r) {
            if (r.subtotal !== undefined) render(r);
            if (!r.ok) { field.value = ''; say(r.message, false); return; }
            field.value = r.code;
            document.getElementById('couponAppliedCode').textContent = r.code;
            entry.hidden = true;
            applied.hidden = false;
            say(r.message, true);
        });
    }

    applyBtn.addEventListener('click', apply);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); apply(); } });
    input.addEventListener('input', function () { input.value = input.value.toUpperCase().replace(/[^A-Z0-9_-]/g, ''); });
    document.getElementById('couponRemove').addEventListener('click', function () {
        field.value = '';
        check('').then(function (r) { if (r.subtotal !== undefined) render(r); });
        applied.hidden = true;
        entry.hidden = false;
        say('', true);
        input.value = '';
        input.focus();
    });
}());

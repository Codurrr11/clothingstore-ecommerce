(function () {
    'use strict';
    window.rkOpenCashfree = function (payment) {
        if (typeof window.Cashfree !== 'function') return Promise.reject(new Error('Payment service could not load. Please open your payment status page and retry.'));
        return window.Cashfree({mode: payment.mode}).checkout({paymentSessionId: payment.payment_session_id, redirectTarget: '_self'});
    };
    var retry = document.getElementById('retryPayment');
    if (!retry) return;
    retry.addEventListener('click', function () {
        retry.disabled = true;
        var data = new FormData();
        data.append('order_id', retry.dataset.orderId);
        data.append('csrf_token', document.querySelector('meta[name="rk-csrf"]').content);
        fetch('payment-start', {method: 'POST', body: data}).then(function (r) { return r.json(); }).then(function (result) {
            if (!result.success) throw new Error(result.message);
            return window.rkOpenCashfree(result.cashfree);
        }).then(function (result) {
            if (result && result.error) throw new Error(result.error.message || 'Unable to open payment. Please check status again.');
        }).catch(function (e) { document.getElementById('paymentMessage').textContent = e.message; }).finally(function () { retry.disabled = false; });
    });
}());

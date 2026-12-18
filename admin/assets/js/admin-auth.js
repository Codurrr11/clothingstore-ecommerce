/**
 * RK ADMIN — SIGN-IN PAGES SCRIPT
 * Password show/hide, strength meter (register & reset), and a loading
 * state on submit.
 */

(function () {
    'use strict';

    // 1. Password visibility toggle
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            var icon  = btn.querySelector('i');
            if (!input) return;

            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (icon) {
                icon.classList.toggle('bi-eye', !show);
                icon.classList.toggle('bi-eye-slash', show);
            }
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    // 2. Password strength meter (any field marked data-strength-meter)
    document.querySelectorAll('[data-strength-meter]').forEach(function (input) {
        var meter = document.getElementById(input.getAttribute('data-strength-meter'));
        if (!meter) return;
        var bars  = meter.querySelectorAll('.rk-auth__meter-bar');
        var label = meter.querySelector('.rk-auth__meter-label');
        var empty = label ? label.textContent : '';

        var colors = ['#e9dfcc', '#b91c1c', '#c2410c', '#c5a059', '#3f6b2a'];
        var labels = [empty, 'Weak', 'Fair', 'Good', 'Strong'];

        input.addEventListener('input', function () {
            var val = input.value;
            var score = 0;
            if (val.length >= 8) score++;
            if (val.length >= 12) score++;
            if (/[0-9]/.test(val) && /[a-zA-Z]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;
            if (val.length > 0 && val.length < 8) score = 1;

            bars.forEach(function (bar, idx) {
                bar.style.background = val.length && idx < score ? colors[score] : colors[0];
            });
            if (label) {
                label.textContent = val.length ? labels[score] : empty;
                label.style.color = val.length ? colors[score] : '';
            }
        });
    });

    // 3. Loading state on submit
    document.querySelectorAll('.rk-auth__form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('.rk-auth__btn');
            if (btn) {
                btn.classList.add('is-loading');
                btn.disabled = true;
            }
        });
    });

})();

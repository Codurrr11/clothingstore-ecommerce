/* ==========================================================================
   CLOTHING STORE — CHECKOUT
   Payment selection highlight + form validation before order confirmation.
   ========================================================================== */

(function () {
    'use strict';

    var form = document.getElementById('checkoutForm');
    if (!form) {
        return;
    }

    var alertBox = document.getElementById('checkoutAlert');
    var placeBtn = document.querySelector('.checkout-place-btn');

    /* Payment option highlight ------------------------------------------- */
    var options = Array.prototype.slice.call(document.querySelectorAll('.checkout-pay__option'));

    options.forEach(function (opt) {
        opt.addEventListener('change', function () {
            options.forEach(function (o) {
                o.classList.toggle('is-selected', o.querySelector('.checkout-pay__radio').checked);
            });
        });
    });

    /* Saved addresses vs New address toggle ----------------------------- */
    var savedCards = Array.prototype.slice.call(document.querySelectorAll('.checkout-address-card'));
    var toggleNewBtn = document.getElementById('toggleNewAddressBtn');
    var cancelNewBtn = document.getElementById('cancelNewAddressBtn');
    var formWrap = document.getElementById('checkoutAddressFormWrap');
    var saveToBookCheck = document.getElementById('saveToBookCheck');

    var coName = document.getElementById('coName');
    var coPhone = document.getElementById('coPhone');
    var coEmail = document.getElementById('coEmail');
    var coAddress = document.getElementById('coAddress');
    var coCity = document.getElementById('coCity');
    var coState = document.getElementById('coState');
    var coPin = document.getElementById('coPin');

    function setSelectValue(select, value) {
        if (!select) return;
        var state = (value || '').trim();
        if (!state) {
            select.value = '';
            return;
        }
        var matchingOption = Array.prototype.find.call(select.options, function (option) {
            return option.value.toLocaleLowerCase() === state.toLocaleLowerCase();
        });
        if (!matchingOption) {
            matchingOption = new Option(state, state, true, true);
            select.add(matchingOption);
        }
        select.value = matchingOption.value;
    }

    function selectAddressCard(card) {
        if (!card) return;

        savedCards.forEach(function (c) {
            c.classList.remove('is-selected');
            c.setAttribute('aria-checked', 'false');
        });

        card.classList.add('is-selected');
        card.setAttribute('aria-checked', 'true');

        if (coName) coName.value = card.dataset.name || '';
        if (coPhone) coPhone.value = card.dataset.phone || '';
        if (coAddress) coAddress.value = card.dataset.street || '';
        if (coCity) coCity.value = card.dataset.city || '';
        setSelectValue(coState, card.dataset.state || '');
        if (coPin) coPin.value = card.dataset.pin || '';

        // Address is already in book, uncheck save_to_book
        if (saveToBookCheck) {
            saveToBookCheck.checked = false;
        }

        // Clean validation error highlights
        [coName, coPhone, coAddress, coCity, coState, coPin].forEach(function (f) {
            if (f) f.classList.remove('is-invalid');
        });

        // Hide new address form wrap if open
        if (formWrap && savedCards.length > 0) {
            formWrap.style.display = 'none';
            formWrap.classList.add('is-collapsed');
        }

        if (toggleNewBtn) {
            var icon = toggleNewBtn.querySelector('.btn-icon');
            var txt = toggleNewBtn.querySelector('.btn-text');
            if (icon) icon.textContent = '+';
            if (txt) txt.textContent = 'Deliver to a new address';
            toggleNewBtn.classList.remove('is-active');
        }
    }

    function openNewAddressForm() {
        if (!formWrap) return;

        formWrap.style.display = 'block';
        formWrap.classList.remove('is-collapsed');

        if (window.gsap) {
            gsap.fromTo(formWrap, { opacity: 0, y: -10 }, { opacity: 1, y: 0, duration: 0.25, ease: 'power2.out' });
        }

        savedCards.forEach(function (c) {
            c.classList.remove('is-selected');
            c.setAttribute('aria-checked', 'false');
        });

        // Clear address fields for new delivery entry
        if (coAddress) coAddress.value = '';
        if (coPin) coPin.value = '';
        if (coCity) coCity.value = '';

        if (saveToBookCheck) {
            saveToBookCheck.checked = true;
        }

        if (toggleNewBtn) {
            var icon = toggleNewBtn.querySelector('.btn-icon');
            var txt = toggleNewBtn.querySelector('.btn-text');
            if (icon) icon.textContent = '✕';
            if (txt) txt.textContent = 'Use saved address';
            toggleNewBtn.classList.add('is-active');
        }

        // Focus street address or name field
        if (coAddress) {
            coAddress.focus();
        }
    }

    if (savedCards.length > 0) {
        // Bind card clicks and keyboard navigation
        savedCards.forEach(function (card) {
            card.addEventListener('click', function () {
                selectAddressCard(card);
            });
            card.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    selectAddressCard(card);
                }
            });
        });

        // Initial selection: select first card (or default) and populate inputs
        var initialSelected = document.querySelector('.checkout-address-card.is-selected') || savedCards[0];
        selectAddressCard(initialSelected);

        // Toggle button: Deliver to new address
        if (toggleNewBtn) {
            toggleNewBtn.addEventListener('click', function () {
                var isFormOpen = formWrap && formWrap.style.display !== 'none' && !formWrap.classList.contains('is-collapsed');
                if (isFormOpen) {
                    var cardToRestore = document.querySelector('.checkout-address-card[data-id]') || savedCards[0];
                    selectAddressCard(cardToRestore);
                } else {
                    openNewAddressForm();
                }
            });
        }

        // Cancel button inside new address banner
        if (cancelNewBtn) {
            cancelNewBtn.addEventListener('click', function () {
                var cardToRestore = document.querySelector('.checkout-address-card[data-id]') || savedCards[0];
                selectAddressCard(cardToRestore);
            });
        }
    }

    /* Validation ---------------------------------------------------------- */
    function say(message, isError) {
        if (!alertBox) {
            return;
        }
        alertBox.textContent = message;
        alertBox.classList.toggle('is-error', !!isError);
        alertBox.hidden = false;
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    /* 10-digit mobile from what was typed: +91 or a leading 0 are fine */
    function mobileDigits(value) {
        var digits = value.replace(/\D/g, '');
        if (digits.length === 12 && digits.indexOf('91') === 0) { return digits.slice(2); }
        if (digits.length === 11 && digits.charAt(0) === '0') { return digits.slice(1); }
        return digits;
    }

    function validate() {
        var missing = [];

        form.querySelectorAll('[required]').forEach(function (field) {
            var empty = !field.value.trim();
            field.classList.toggle('is-invalid', empty);
            if (empty) {
                missing.push(field);
            }
        });

        var email = document.getElementById('coEmail');
        if (email && email.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim())) {
            email.classList.add('is-invalid');
            missing.push(email);
        }

        var phone = document.getElementById('coPhone');
        if (phone && phone.value.trim() && !/^[6-9]\d{9}$/.test(mobileDigits(phone.value))) {
            phone.classList.add('is-invalid');
            missing.push(phone);
        }

        var pin = document.getElementById('coPin');
        if (pin && pin.value.trim() && !/^\d{6}$/.test(pin.value.trim())) {
            pin.classList.add('is-invalid');
            missing.push(pin);
        }

        return missing;
    }

    form.addEventListener('input', function (e) {
        if (e.target.classList.contains('is-invalid') && e.target.value.trim()) {
            e.target.classList.remove('is-invalid');
        }
    });

    /* PIN code: fill city and state, which stay editable --------------------- */
    var pinInput    = document.getElementById('coPin');
    var pinStatus   = document.getElementById('coPinStatus');
    var cityInput   = document.getElementById('coCity');
    var stateSelect = document.getElementById('coState');
    var pinRequest  = 0;

    function pinSay(text, isError) {
        if (!pinStatus) { return; }
        pinStatus.textContent = text;
        pinStatus.style.color = isError ? '#b42318' : '';
    }

    function fillFromPin(result) {
        cityInput.value = result.city;
        cityInput.classList.remove('is-invalid');
        Array.prototype.some.call(stateSelect.options, function (option) {
            if (option.value.toLowerCase() !== result.state.toLowerCase()) { return false; }
            stateSelect.value = option.value;
            stateSelect.classList.remove('is-invalid');
            return true;
        });
        pinSay(result.city + ', ' + result.state);
    }

    if (pinInput && cityInput && stateSelect) {
        pinInput.addEventListener('input', function () {
            var pin = pinInput.value.replace(/\D/g, '').slice(0, 6);
            pinInput.value = pin;
            var request = ++pinRequest;

            if (pin.length < 6) { pinSay(''); return; }

            pinSay('Finding your city and state…');
            fetch('pincode-lookup?pin=' + pin)
                .then(function (res) { return res.json(); })
                .then(function (result) {
                    if (request !== pinRequest) { return; }
                    if (result.found) {
                        fillFromPin(result);
                    } else if (result.invalid) {
                        pinSay('We could not find this PIN code. Please check it.', true);
                    } else {
                        pinSay('Please enter your city and state.');
                    }
                })
                .catch(function () {
                    if (request === pinRequest) { pinSay('Please enter your city and state.'); }
                });
        });
    }

    var walletBox = document.getElementById('useWallet');
    function walletPreview() {
        if (!walletBox) return;
        var total = Number(walletBox.dataset.total), balance = Number(walletBox.dataset.balance);
        var used = walletBox.checked ? Math.min(balance, total) : 0;
        var due = total - used;
        if (used > 0 && due > 0 && due < 100) { used -= 100 - due; due = 100; }
        var full = walletBox.checked && due === 0;
        document.getElementById('remainingPaymentMethods').hidden = full;
        var cod = form.querySelector('input[name="payment"][value="cod"]');
        if (cod) {
            cod.disabled = used > 0 && due > 0;
            if (cod.disabled && cod.checked) {
                var online = form.querySelector('input[name="payment"]:not([value="cod"])');
                if (online) { online.checked = true; online.dispatchEvent(new Event('change', {bubbles:true})); }
            }
        }
        document.getElementById('walletPaymentPreview').textContent = 'Wallet: Rs ' + (used/100).toFixed(2) + ' | Remaining: Rs ' + (due/100).toFixed(2) + (full ? '  -  Your order will be paid and confirmed.' : (used > 0 ? (walletBox.dataset.online === '1' ? '  -  Pay the remainder through Cashfree.' : '  -  Online payments are unavailable; uncheck wallet or wait until online payments are enabled.') : ''));
    }
    if (walletBox) { walletBox.addEventListener('change', walletPreview); walletPreview(); }

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (savedCards.length > 0 && formWrap && formWrap.style.display === 'none') {
            var activeCard = document.querySelector('.checkout-address-card.is-selected');
            if (!activeCard) {
                say('Please choose a delivery address or enter a new one.', true);
                return;
            }
        }

        var missing = validate();
        if (missing.length) {
            if (formWrap && formWrap.style.display === 'none') {
                openNewAddressForm();
            }
            say('Please complete the highlighted fields before placing your order.', true);
            missing[0].focus();
            return;
        }

        if (placeBtn) {
            placeBtn.disabled = true;
            placeBtn.textContent = 'Placing order…';
        }

        var formData = new FormData(form);

        fetch('ajax-order', {
            method: 'POST',
            body: formData
        })
        .then(function (res) {
            return res.json();
        })
        .then(function (data) {
            if (data.success) {
                if (data.cashfree) {
                    say('Opening secure Cashfree payment…', false);
                    return window.rkOpenCashfree(data.cashfree).then(function (result) {
                        if (result && result.error) window.location.href = data.redirect;
                    }).catch(function () { window.location.href = data.redirect; });
                }
                say(data.message || 'Thank you — your order #' + data.order_number + ' is placed! Redirecting to your orders...', false);
                if (placeBtn) {
                    placeBtn.textContent = 'Order Placed ✓';
                }
                window.setTimeout(function () {
                    window.location.href = data.redirect || 'profile?tab=orders';
                }, 1200);
            } else {
                if (data.require_login && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                say(data.message || 'Unable to place order. Please try again.', true);
                if (placeBtn) {
                    placeBtn.disabled = false;
                    placeBtn.textContent = 'Place Order';
                }
            }
        })
        .catch(function () {
            say('An unexpected network error occurred. Please check your connection and try again.', true);
            if (placeBtn) {
                placeBtn.disabled = false;
                placeBtn.textContent = 'Place Order';
            }
        });
    });
}());

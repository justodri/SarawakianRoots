// checkout/assets/checkout.js (M5)
// Client-side checks for the checkout pages. The server checks everything again
// (checkout/_checkout.php validateShipping()), so this only gives faster feedback.
(function () {
    'use strict';

    // Same rules as the server (brief Section 5)
    var rules = {
        name: {
            test: function (v) { return /^[\p{L} '\-.@\/]{3,100}$/u.test(v.trim().replace(/\s+/g, ' ')); },
            msg: "Full name must be 3–100 characters: letters, spaces and ' - . @ / only."
        },
        phone: {
            test: function (v) {
                v = v.replace(/[\s-]/g, '');
                if (v.indexOf('+60') === 0) { v = '0' + v.slice(3); }
                return /^01\d{8,9}$/.test(v);
            },
            msg: 'Enter a Malaysian mobile number: 01 plus 8–9 digits (e.g. 0128765432).'
        },
        address: {
            test: function (v) { v = v.trim(); return v.length >= 10 && v.length <= 200; },
            msg: 'Address must be 10–200 characters.'
        },
        postcode: {
            test: function (v) { return /^\d{5}$/.test(v.trim()); },
            msg: 'Postcode must be exactly 5 digits.'
        },
        city: {
            test: function (v) { return /^[\p{L} .'-]{2,60}$/u.test(v.trim()); },
            msg: 'City must be 2–60 letters.'
        },
        state: {
            test: function (v) { return v !== ''; },
            msg: 'Please choose a state from the list.'
        }
    };

    function showError(field, message) {
        field.classList.toggle('is-invalid', !!message);
        var box = field.parentNode.querySelector('.invalid-feedback');
        if (message) {
            if (!box) {
                box = document.createElement('div');
                box.className = 'invalid-feedback';
                field.parentNode.appendChild(box);
            }
            box.textContent = message;
        } else if (box) {
            box.textContent = '';
        }
    }

    function checkField(field) {
        var rule = rules[field.name];
        if (!rule) { return true; }
        var ok = rule.test(field.value);
        showError(field, ok ? '' : rule.msg);
        return ok;
    }

    var form = document.getElementById('checkout-form');
    if (form) {
        var useSaved = document.getElementById('use_saved');
        var profile = useSaved ? JSON.parse(useSaved.getAttribute('data-profile') || '{}') : {};

        // "Use my saved profile address" fills the fields from the profile
        if (useSaved) {
            useSaved.addEventListener('change', function () {
                if (!useSaved.checked) { return; }
                Object.keys(profile).forEach(function (key) {
                    var field = form.elements[key];
                    if (field) { field.value = profile[key]; checkField(field); }
                });
            });
        }

        Object.keys(rules).forEach(function (key) {
            var field = form.elements[key];
            if (!field) { return; }
            field.addEventListener('blur', function () { checkField(field); });
            field.addEventListener('input', function () {
                if (useSaved && profile[key] !== undefined && field.value !== profile[key]) {
                    useSaved.checked = false; // the buyer is typing a different address
                }
                if (field.classList.contains('is-invalid')) { checkField(field); }
            });
        });

        form.addEventListener('submit', function (event) {
            var action = event.submitter ? event.submitter.value : 'place';
            if (action !== 'place') { return; } // Apply / Remove voucher skip the address check

            var ok = true;
            var first = null;
            Object.keys(rules).forEach(function (key) {
                var field = form.elements[key];
                if (field && !checkField(field)) {
                    ok = false;
                    first = first || field;
                }
            });
            if (!form.querySelector('input[name="method"]:checked')) {
                ok = false;
                alert('Please choose a payment method.');
            }
            if (!ok) {
                event.preventDefault();
                if (first) { first.focus(); }
                return;
            }
            lockButton(event.submitter);
        });
    }

    // Stop double clicks sending the same order twice
    function lockButton(button) {
        if (!button) { return; }
        setTimeout(function () {
            button.disabled = true;
            button.textContent = 'Please wait…';
        }, 0);
    }

    var payForm = document.getElementById('pay-form');
    if (payForm) {
        payForm.addEventListener('submit', function (event) {
            // Keep the clicked button's value: copy it into a hidden field before disabling
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'action';
            hidden.value = event.submitter ? event.submitter.value : 'pay';
            payForm.appendChild(hidden);
            payForm.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
            if (event.submitter) { event.submitter.textContent = 'Processing…'; }
        });
    }

    // Receipt "Print receipt" button
    var printBtn = document.getElementById('print-receipt');
    if (printBtn) {
        printBtn.addEventListener('click', function () { window.print(); });
    }

    // Confirm before cancelling an order
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (event) {
            if (!confirm(f.getAttribute('data-confirm'))) { event.preventDefault(); }
        });
    });
})();

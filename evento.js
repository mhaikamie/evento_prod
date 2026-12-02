
document.addEventListener('DOMContentLoaded', function () {

    var nav = document.querySelector('.nav');
    var burger = document.querySelector('.burger');
    var menu = document.getElementById('menu');

    if (burger && nav && menu) {

        burger.addEventListener('click', function () {

            var open = nav.classList.toggle('open');

            burger.setAttribute('aria-expanded', open ? 'true' : 'false');

        });

    }

    function syncQuantity(control) {
        var input = control.querySelector('input[name="qty"]');
        if (!input) return;

        var minimum = parseInt(input.min, 10) || 1;
        var maximum = parseInt(input.max, 10) || minimum;
        var value = parseInt(input.value, 10);
        if (isNaN(value)) value = minimum;
        value = Math.max(minimum, Math.min(maximum, value));
        input.value = value;

        var decrease = control.querySelector('[data-qty-step="-1"]');
        var increase = control.querySelector('[data-qty-step="1"]');
        if (decrease) decrease.disabled = input.disabled || value <= minimum;
        if (increase) increase.disabled = input.disabled || value >= maximum;
    }

    document.querySelectorAll('[data-qty-control]').forEach(function (control) {
        var input = control.querySelector('input[name="qty"]');
        if (!input) return;

        control.querySelectorAll('[data-qty-step]').forEach(function (button) {
            button.addEventListener('click', function () {
                input.value = parseInt(input.value, 10) + parseInt(button.getAttribute('data-qty-step'), 10);
                syncQuantity(control);
            });
        });

        input.addEventListener('input', function () {
            syncQuantity(control);
        });
        syncQuantity(control);
    });

    function updateAvailable(form, remaining) {
        var card = form.closest('.prod');
        var stock = card && card.querySelector('[data-stock]');
        var control = form.querySelector('[data-qty-control]');
        var input = control && control.querySelector('input[name="qty"]');
        var submit = form.querySelector('button[type="submit"]');

        remaining = Math.max(0, parseInt(remaining, 10) || 0);

        if (stock) {
            stock.textContent = remaining + ' available';
            stock.classList.toggle('in', remaining > 0);
            stock.classList.toggle('out', remaining === 0);
        }

        if (input) {
            input.max = Math.max(1, remaining);
            input.disabled = remaining === 0;
            syncQuantity(control);
        }

        if (submit && remaining === 0) submit.disabled = true;
    }

    function showCatalogFeedback(message, success) {
        var feedback = document.getElementById('catalog-feedback');
        if (!feedback) return;

        feedback.className = 'note ' + (success ? 'ok' : 'err');
        feedback.setAttribute('role', success ? 'status' : 'alert');
        feedback.textContent = message;
        feedback.hidden = false;
    }

    document.querySelectorAll('form[data-cart-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.fetch || !window.FormData) return;

            event.preventDefault();

            var submit = form.querySelector('button[type="submit"]');
            var label = submit && submit.querySelector('.submit-label');
            var quantityControl = form.querySelector('[data-qty-control]');
            var quantityInput = quantityControl && quantityControl.querySelector('input[name="qty"]');
            if (submit) submit.disabled = true;
            if (label) label.textContent = 'Adding...';

            fetch(form.getAttribute('action') || window.location.href, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json().catch(function () {
                    throw new Error('Could not add this item. Please try again.');
                }).then(function (data) {
                    if (typeof data.remaining === 'number') {
                        updateAvailable(form, data.remaining);
                    }
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Could not add this item. Please try again.');
                    }

                    var badge = document.querySelector('[data-cart-count]');
                    if (badge) {
                        badge.textContent = data.cart_count;
                        badge.hidden = data.cart_count < 1;
                        badge.setAttribute('aria-label', data.cart_count + ' items in rental list');
                    }

                    showCatalogFeedback(data.message, true);
                });
            }).catch(function (error) {
                showCatalogFeedback(error.message || 'Could not add this item. Please try again.', false);
            }).then(function () {
                var unavailable = quantityInput && quantityInput.disabled;
                if (submit) submit.disabled = unavailable;
                if (label) label.textContent = unavailable ? 'No quantity left' : 'Add to Rental List';
            });
        });
    });

    var observer = 'IntersectionObserver' in window
        ? new IntersectionObserver(function (entries) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {

                    entry.target.classList.add('in');

                    observer.unobserve(entry.target);

                }

            });

        }, { threshold: 0.12 })
        : null;

    document.querySelectorAll('.reveal').forEach(function (element) {

        if (observer) {
            observer.observe(element);
        } else {
            element.classList.add('in');
        }

    });

    window.addEventListener('scroll', function () {

        document.querySelector('.nav-wrap')?.classList.toggle('scrolled', window.scrollY > 20);

    }, { passive: true });

});

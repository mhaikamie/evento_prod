/* Contact page: validation, character counter, and reveal. Server validation remains authoritative. */
(function () {
    var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.documentElement.classList.add('js');

    var form = document.querySelector('.ct-form');
    if (!form) return;

    var message = form.elements.namedItem('message');
    var count = document.getElementById('count');

    function tick() {
        if (count && message) {
            count.textContent = message.value.length + ' / 2000';
        }
    }

    message.addEventListener('input', tick);
    tick();

    var rules = {
        name: function (value) {
            return value.length < 2 || value.length > 80
                ? 'Please enter your full name (2 to 80 characters).'
                : '';
        },
        email: function (value) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
                ? ''
                : 'Please enter a valid email address.';
        },
        phone: function (value) {
            return value === '' || /^[0-9+()\-\s]{7,20}$/.test(value)
                ? ''
                : 'Use 7 to 20 digits, spaces, + or -.';
        },
        subject: function (value) {
            return value.length < 3 || value.length > 120
                ? 'Please tell us what your inquiry is about.'
                : '';
        },
        message: function (value) {
            return value.length < 10 || value.length > 2000
                ? 'Your message should be 10 to 2000 characters.'
                : '';
        }
    };

    function check(key) {
        var field = form.elements.namedItem(key);
        var error = document.getElementById('e-' + key);
        if (!field || !error) return true;

        var text = rules[key](field.value.trim());
        error.textContent = text;
        field.classList.toggle('bad', !!text);
        field.setAttribute('aria-invalid', text ? 'true' : 'false');
        return !text;
    }

    Object.keys(rules).forEach(function (key) {
        var field = form.elements.namedItem(key);
        field.addEventListener('blur', function () {
            check(key);
        });
        field.addEventListener('input', function () {
            if (field.classList.contains('bad')) check(key);
        });
    });

    form.addEventListener('submit', function (event) {
        var firstInvalid = null;
        Object.keys(rules).forEach(function (key) {
            if (!check(key) && !firstInvalid) {
                firstInvalid = form.elements.namedItem(key);
            }
        });

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
            return;
        }

        var button = form.querySelector('button[type="submit"]');
        var label = button && button.querySelector('.submit-label');
        if (button) button.disabled = true;
        if (label) label.textContent = 'Sending...';
    });

    var box = document.getElementById('form');
    if (box && box.querySelector('.ct-note')) {
        box.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
    }

    var elements = document.querySelectorAll('.rv');
    if (calm || !('IntersectionObserver' in window)) {
        elements.forEach(function (element) {
            element.classList.add('in');
        });
        return;
    }

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('in');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });

    elements.forEach(function (element, index) {
        element.style.transitionDelay = (index % 3) * 90 + 'ms';
        observer.observe(element);
    });
})();

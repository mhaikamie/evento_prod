
/* =========================================
   LOGIN PAGE JAVASCRIPT
   Show/Hide Password, Form Validation,
   and Loading Feedback
   The server checks everything again.
========================================= */

(function () {

    var form = document.querySelector('.lg-form form');

    if (!form) return;

    var pw = form.password;
    var em = form.email;
    var btn = form.querySelector('button[type=submit]');
    var tg = document.getElementById('toggle');


    /* =====================================
       SHOW / HIDE PASSWORD
    ===================================== */

    tg.addEventListener('click', function () {

        var show = pw.type === 'password';

        pw.type = show ? 'text' : 'password';

        tg.setAttribute('aria-pressed', show);

        tg.setAttribute(
            'aria-label',
            show ? 'Hide password' : 'Show password'
        );

        tg.firstElementChild.className = show
            ? 'fa-regular fa-eye-slash'
            : 'fa-regular fa-eye';

        pw.focus();

    });


    /* =====================================
       FORM VALIDATION RULES
    ===================================== */

    var rules = {

        email: function (v) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)
                ? ''
                : 'Please enter a valid email address.';
        },

        password: function (v) {
            return v
                ? ''
                : 'Please enter your password.';
        }

    };


    /* =====================================
       VALIDATION FUNCTION
    ===================================== */

    function check(k) {

        var f = form[k];

        var m = rules[k](
            f.value.trim
                ? (k === 'password' ? f.value : f.value.trim())
                : f.value
        );

        document.getElementById('e-' + k).textContent = m;

        f.classList.toggle('bad', !!m);

        f.setAttribute(
            'aria-invalid',
            m ? 'true' : 'false'
        );

        return !m;

    }


    /* =====================================
       INPUT EVENTS
    ===================================== */

    ['email', 'password'].forEach(function (k) {

        // Validate when leaving the input
        form[k].addEventListener('blur', function () {
            check(k);
        });

        // Recheck when typing if input is invalid
        form[k].addEventListener('input', function () {

            if (form[k].classList.contains('bad')) {
                check(k);
            }

        });

    });


    /* =====================================
       FORM SUBMISSION
    ===================================== */

    form.addEventListener('submit', function (e) {

        var first = null;

        ['email', 'password'].forEach(function (k) {

            if (!check(k) && !first) {
                first = form[k];
            }

        });

        // Stop submission if validation fails
        if (first) {

            e.preventDefault();

            first.focus();

            return;

        }

        // Loading feedback and prevent double clicks
        btn.disabled = true;

        btn.classList.add('busy');

        btn.firstElementChild.textContent = 'Signing in...';

    });


    /* =====================================
       RESTORE BUTTON AFTER PAGE RELOAD
    ===================================== */

    window.addEventListener('pageshow', function (e) {

        if (e.persisted) {

            btn.disabled = false;

            btn.classList.remove('busy');

            btn.firstElementChild.textContent = 'Sign In';

        }

    });

})();

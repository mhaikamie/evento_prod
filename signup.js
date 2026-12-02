/* Sign up page: show/hide passwords, strength meter, quick checks, loading feedback. The server checks everything again. */
(function () {
  var form = document.querySelector('.lg-form form'); if (!form) return;
  var btn = form.querySelector('button[type=submit]'), meter = document.getElementById('meter');

  document.querySelectorAll('.lg-pw .tg').forEach(function (b) {                  // show / hide password
    b.addEventListener('click', function () {
      var i = document.getElementById(b.dataset.for), show = i.type === 'password'; i.type = show ? 'text' : 'password';
      b.setAttribute('aria-pressed', show); b.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + b.dataset.label);
      b.firstElementChild.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'; i.focus();
    });
  });
  function score(v) { var s = 0; if (v.length >= 8) s++; if (/[a-z]/i.test(v) && /\d/.test(v)) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (v.length >= 12 || /[^A-Za-z0-9]/.test(v)) s++; return v ? Math.max(1, s) : 0; }
  form.password.addEventListener('input', function () { meter.dataset.s = score(form.password.value); });

  var rules = {                                                                   // same rules as signup.php
    name: function (v) { return v.length >= 2 && v.length <= 80 && /^[\p{L}\p{M}\s.'\-]+$/u.test(v) ? '' : 'Please enter your full name (2 to 80 letters).'; },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : 'Please enter a valid email address.'; },
    password: function (v) { return v.length >= 8 && v.length <= 72 && /[A-Za-z]/.test(v) && /\d/.test(v) ? '' : 'Use 8 to 72 characters with at least one letter and one number.'; },
    confirm: function (v) { return v === form.password.value ? '' : 'The passwords do not match.'; }
  };
  function check(k) {
    var f = form[k], v = (k === 'password' || k === 'confirm') ? f.value : f.value.trim(), m = rules[k](v);
    document.getElementById('e-' + k).textContent = m; f.classList.toggle('bad', !!m); f.setAttribute('aria-invalid', m ? 'true' : 'false'); return !m;
  }
  Object.keys(rules).forEach(function (k) {
    form[k].addEventListener('blur', function () { check(k); });
    form[k].addEventListener('input', function () { if (form[k].classList.contains('bad')) check(k); });
  });
  form.password.addEventListener('input', function () { if (form.confirm.value) check('confirm'); });

  form.addEventListener('submit', function (e) {
    var first = null; Object.keys(rules).forEach(function (k) { if (!check(k) && !first) first = form[k]; });
    if (first) { e.preventDefault(); first.focus(); return; }
    btn.disabled = true; btn.classList.add('busy'); btn.firstElementChild.textContent = 'Creating account...';
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) { btn.disabled = false; btn.classList.remove('busy'); btn.firstElementChild.textContent = 'Create Account'; } });
})();

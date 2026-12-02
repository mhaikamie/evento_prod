/* Rental List: quantity buttons, remove with confirmation, date changes. Every change is saved by rental_list.php,
   and the page shows the prices and availability the server sends back. Forms still work without JavaScript. */
(function () {
  document.documentElement.classList.add('js');
  var grid = document.querySelector('.rl-grid'); if (!grid) return;
  var csrf = grid.dataset.csrf, msg = document.getElementById('rl-msg'), dlg = document.getElementById('rl-confirm');
  var $ = function (id) { return document.getElementById(id); };
  var peso = function (n) { return '\u20B1' + Number(n).toLocaleString('en-PH', { maximumFractionDigits: 2 }); };
  var labels = { ok: 'Available', low: 'Not enough stock', out: 'Unavailable for these dates', nodates: 'Select dates to check' };

  function say(text, bad) {
    msg.textContent = text || '';
    msg.classList.toggle('hide', !text);
    msg.classList.toggle('no', !!bad);
  }

  function post(data) {
    var formData = new FormData();
    formData.append('csrf', csrf);
    Object.keys(data).forEach(function (key) { formData.append(key, data[key]); });
    return fetch('rental_list.php', {
      method: 'POST',
      body: formData,
      headers: { Accept: 'application/json' },
      credentials: 'same-origin'
    }).then(function (response) {
      if (!response.ok) throw new Error('Rental list update failed.');
      return response.json();
    }).then(function (state) {
      if (!state || typeof state.ok !== 'boolean' || !Array.isArray(state.items)) {
        throw new Error('The server returned an invalid rental-list response.');
      }
      draw(state);
      say(state.message, !state.ok);
      return state;
    }).catch(function () {
      say('Something went wrong. Please check your connection and try again.', true);
    });
  }

  function draw(state) {
    if (!state.count) {
      location.reload();
      return;
    }

    document.querySelectorAll('.rl-item').forEach(function (row) {
      var item = state.items.filter(function (candidate) { return candidate.id === +row.dataset.id; })[0];
      if (!item) {
        row.classList.add('gone');
        setTimeout(function () { row.remove(); }, 250);
        return;
      }

      var quantity = row.querySelector('input[name=qty]');
      quantity.value = item.qty;
      quantity.max = Math.max(item.max, item.qty);
      row.querySelector('button[value=dec]').disabled = item.qty <= 1;
      row.querySelector('button[value=inc]').disabled = item.qty >= item.max;
      row.querySelector('.rl-sub strong').textContent = peso(item.subtotal);
      var status = row.querySelector('.rl-status');
      status.className = 'rl-status ' + item.status;
      status.textContent = labels[item.status] + (item.status === 'low' ? ' (' + item.available + ' left)' : '');
      row.classList.remove('busy');
    });

    $('s-count').textContent = state.count;
    $('s-qty').textContent = state.totalQty;
    $('s-days').textContent = state.hasDates ? state.days : '\u2013';
    $('s-total').textContent = peso(state.total);
    $('s-go').disabled = !state.canProceed;
    $('s-why').hidden = state.canProceed;
    var dates = grid.querySelector('.rl-dates');
    dates.querySelector('[name=from]').value = state.from || '';
    dates.querySelector('[name=to]').value = state.to || '';
  }

  grid.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.classList.contains('js-live')) return;
    event.preventDefault();

    var submitter = event.submitter;
    var hiddenOperation = form.querySelector('input[name=op]');
    var operationButton = form.querySelector('button[name=op]');
    var fallbackOperation = form.classList.contains('rl-qty')
      ? 'set'
      : (operationButton ? operationButton.value : '');
    var operation = submitter && submitter.name === 'op' ? submitter.value : '';
    operation = operation || (hiddenOperation && hiddenOperation.value) || fallbackOperation;
    if (operation === 'remove') {
      var removeButton = form.querySelector('.rl-remove');
      ask(submitter && submitter.dataset.name || (removeButton && removeButton.dataset.name) || 'This item', form.querySelector('input[name=id]').value);
      return;
    }
    if (operation === 'dates') {
      post({ op: 'dates', from: form.from.value, to: form.to.value });
      return;
    }

    var row = form.closest('.rl-item');
    row.classList.add('busy');
    post({ op: operation, id: form.querySelector('input[name=id]').value, qty: form.querySelector('input[name=qty]').value }).then(function () {
      row.classList.remove('busy');
    });
  });

  grid.addEventListener('change', function (event) {
    var element = event.target;
    if (element.name === 'qty') {
      var row = element.closest('.rl-item');
      row.classList.add('busy');
      post({
        op: 'set',
        id: element.form.querySelector('input[name=id]').value,
        qty: element.value
      }).then(function () {
        row.classList.remove('busy');
      });
    }
    if ((element.name === 'from' || element.name === 'to') && element.form.from.value && element.form.to.value) {
      element.form.requestSubmit();
    }
  });

  function ask(name, id) {
    $('rl-c-p').textContent = name + ' will be removed from your rental list.';
    dlg.returnValue = '';
    dlg.showModal();
    dlg.addEventListener('close', function once() {
      dlg.removeEventListener('close', once);
      if (dlg.returnValue === 'yes') post({ op: 'remove', id: id });
    });
  }
})();

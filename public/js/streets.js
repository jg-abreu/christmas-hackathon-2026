// Street suggestions for the "Área" field (ARIA 1.2 combobox with a listbox).
// Without JavaScript the field is plain free text, so nothing here is required.
(function () {
  var field = document.querySelector('.street-field[data-streets-url]');
  var input = field && field.querySelector('input[name="area_name"]');
  if (!input || !window.fetch) return;

  var url = field.getAttribute('data-streets-url');
  var MIN = 3;
  var options = [];
  var active = -1;
  var timer = null;
  var pending = null;
  var cache = {};

  var panel = document.createElement('div');
  panel.className = 'street-panel';
  panel.hidden = true;

  var list = document.createElement('ul');
  list.id = 'area-suggestions';
  list.className = 'street-list';
  list.setAttribute('role', 'listbox');
  list.setAttribute('aria-label', 'Ruas sugeridas');

  var credit = document.createElement('p');
  credit.className = 'street-credit';
  credit.innerHTML = 'Ruas: © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">colaboradores do OpenStreetMap</a>, via Photon';

  var status = document.createElement('p');
  status.className = 'sr-only';
  status.setAttribute('role', 'status');

  // Keep focus in the input when the panel is clicked (the credit link still opens).
  panel.addEventListener('mousedown', function (e) { e.preventDefault(); });
  panel.appendChild(list);
  panel.appendChild(credit);
  field.appendChild(panel);
  field.appendChild(status);

  input.setAttribute('role', 'combobox');
  input.setAttribute('aria-autocomplete', 'list');
  input.setAttribute('aria-expanded', 'false');
  input.setAttribute('aria-controls', list.id);
  input.setAttribute('autocomplete', 'off');

  function close() {
    panel.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
    active = -1;
  }

  function highlight(index) {
    var items = list.children;
    if (active >= 0 && items[active]) items[active].setAttribute('aria-selected', 'false');
    active = index;
    if (active >= 0 && items[active]) {
      items[active].setAttribute('aria-selected', 'true');
      input.setAttribute('aria-activedescendant', items[active].id);
      items[active].scrollIntoView({ block: 'nearest' });
    } else {
      input.removeAttribute('aria-activedescendant');
    }
  }

  function choose(index) {
    var street = options[index];
    if (!street) return;
    input.value = street.label;
    close();
    status.textContent = street.label + ' escolhida. Pode completar com o trecho.';
    input.focus();
    var end = input.value.length;
    input.setSelectionRange(end, end);
  }

  function render(streets) {
    options = streets;
    list.textContent = '';
    active = -1;
    if (!streets.length) {
      close();
      status.textContent = 'Nenhuma rua encontrada. Pode escrever do seu jeito.';
      return;
    }
    streets.forEach(function (street, i) {
      var li = document.createElement('li');
      li.id = 'area-suggestion-' + i;
      li.className = 'street-option';
      li.setAttribute('role', 'option');
      li.setAttribute('aria-selected', 'false');
      var name = document.createElement('span');
      name.className = 'street-name';
      name.textContent = street.name;
      li.appendChild(name);
      if (street.district) {
        var district = document.createElement('span');
        district.className = 'street-district';
        district.textContent = street.district;
        li.appendChild(district);
      }
      // mousedown, not click, so the input keeps focus.
      li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(i); });
      list.appendChild(li);
    });
    panel.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    status.textContent = streets.length === 1 ? '1 rua encontrada.' : streets.length + ' ruas encontradas.';
  }

  function search(query) {
    if (pending) pending.abort();
    pending = window.AbortController ? new AbortController() : null;
    var ctrl = pending;
    // Never leave the field waiting: give up after 4 s and stay with free text.
    if (ctrl) setTimeout(function () { ctrl.abort(); }, 4000);
    fetch(url + '?q=' + encodeURIComponent(query), {
      headers: { Accept: 'application/json' },
      signal: pending ? pending.signal : undefined
    })
      .then(function (r) { return r.ok ? r.json() : { streets: [] }; })
      .then(function (data) {
        cache[query.toLowerCase()] = data.streets || [];
        if (input.value.trim() === query) render(cache[query.toLowerCase()]);
      })
      .catch(function () { /* aborted or offline: free text still works */ });
  }

  input.addEventListener('input', function () {
    var query = input.value.trim();
    clearTimeout(timer);
    // Once there's a comma the person is typing the stretch, not the street.
    if (query.length < MIN || query.indexOf(',') !== -1) {
      if (pending) pending.abort();
      close();
      return;
    }
    if (cache[query.toLowerCase()]) { render(cache[query.toLowerCase()]); return; }
    timer = setTimeout(function () { search(query); }, 350);
  });

  input.addEventListener('keydown', function (e) {
    var open = !panel.hidden && options.length > 0;
    if (e.key === 'ArrowDown') {
      if (!open) { if (options.length) { panel.hidden = false; input.setAttribute('aria-expanded', 'true'); highlight(0); } return; }
      e.preventDefault();
      highlight((active + 1) % options.length);
    } else if (e.key === 'ArrowUp' && open) {
      e.preventDefault();
      highlight(active <= 0 ? options.length - 1 : active - 1);
    } else if (e.key === 'Enter' && open && active >= 0) {
      e.preventDefault();
      choose(active);
    } else if (e.key === 'Escape' && open) {
      e.preventDefault();
      close();
    }
  });

  input.addEventListener('blur', close);
})();

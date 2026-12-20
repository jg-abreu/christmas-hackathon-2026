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
  var asked = {};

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
  var loading = document.createElement('p');
  loading.className = 'street-loading';
  loading.textContent = 'Buscando ruas…';
  loading.hidden = true;

  panel.appendChild(list);
  panel.appendChild(loading);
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
    input.dispatchEvent(new Event('change'));
    close();
    say(street.label + ' escolhida. Pode completar com o trecho.');
    input.focus();
    var end = input.value.length;
    input.setSelectionRange(end, end);
  }

  function say(text) {
    if (status.textContent !== text) status.textContent = text;
  }

  function render(streets) {
    // Keep the highlighted street when a background answer redraws the list.
    var keep = active >= 0 && options[active] ? options[active].label : null;
    options = streets;
    list.textContent = '';
    active = -1;
    if (!streets.length) {
      close();
      say('Nenhuma rua encontrada. Pode escrever do seu jeito.');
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
    list.hidden = false;
    panel.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    say(streets.length === 1 ? '1 rua encontrada.' : streets.length + ' ruas encontradas.');
    if (keep) {
      for (var k = 0; k < streets.length; k++) if (streets[k].label === keep) { highlight(k); break; }
    }
  }

  // Every street seen in this visit, so each new letter filters at once while
  // the server looks for more in the background.
  var known = [];
  var seen = {};
  var inFlight = 0;
  var scheduled = false;

  function fold(text) {
    return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  function remember(streets) {
    streets.forEach(function (street) {
      if (seen[street.label]) return;
      seen[street.label] = true;
      street.folded = fold(street.label);
      known.push(street);
    });
  }

  function matches(query) {
    var words = fold(query).split(/\s+/).filter(Boolean);
    return known
      .filter(function (street) {
        return words.every(function (w) { return street.folded.indexOf(w) !== -1; });
      })
      .sort(function (a, b) {
        var first = fold(words[0] || '');
        var aStarts = fold(a.name).indexOf(first) === 0 || fold(a.name).indexOf(' ' + first) !== -1 ? 0 : 1;
        var bStarts = fold(b.name).indexOf(first) === 0 || fold(b.name).indexOf(' ' + first) !== -1 ? 0 : 1;
        return aStarts - bStarts;
      })
      .slice(0, 6);
  }

  function current() {
    var query = input.value.trim();
    return query.length >= MIN && query.indexOf(',') === -1 && document.activeElement === input ? query : null;
  }

  function refresh() {
    var query = current();
    if (query === null) { close(); return; }
    var found = matches(query);
    if (found.length) { loading.hidden = true; render(found); return; }
    if (inFlight > 0 || scheduled) {
      options = [];
      list.textContent = '';
      list.hidden = true;
      loading.hidden = false;
      panel.hidden = false;
      input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
      return;
    }
    render([]);
  }

  function search(query) {
    var key = fold(query);
    scheduled = false;
    if (asked[key]) { refresh(); return; }
    asked[key] = true;
    inFlight++;
    var ctrl = window.AbortController ? new AbortController() : null;
    // Never leave the field waiting: give up after 4 s and stay with free text.
    if (ctrl) setTimeout(function () { ctrl.abort(); }, 4000);
    fetch(url + '?q=' + encodeURIComponent(query), {
      headers: { Accept: 'application/json' },
      signal: ctrl ? ctrl.signal : undefined
    })
      .then(function (r) { return r.ok ? r.json() : { streets: [] }; })
      .then(function (data) { remember(data.streets || []); })
      .catch(function () { delete asked[key]; /* timed out or offline: free text still works */ })
      .then(function () { inFlight--; refresh(); });
  }

  input.addEventListener('input', function () {
    clearTimeout(timer);
    var query = current();
    // Once there's a comma the person is typing the stretch, not the street.
    if (query === null) { scheduled = false; close(); return; }
    scheduled = !asked[fold(query)];
    refresh();
    if (scheduled) timer = setTimeout(function () { search(query); }, 120);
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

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
  // What comes after the street name ("350", "do nº 100 ao 300"): kept out of the
  // search and shown in each suggestion, so the pick fills the whole address.
  var typedNumber = '';
  // The text of the last pick: no new suggestions while the person keeps typing after it.
  var picked = null;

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
  // Out of the Tab order: the panel closes on blur, so tabbing into it dropped the focus.
  credit.querySelector('a').setAttribute('tabindex', '-1');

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
    // The street goes in the address with a comma, ready for the house numbers
    // (the comma also stops new searches); the neighborhood fills itself.
    input.value = shown(street);
    picked = input.value;
    var neighborhood = document.getElementById('neighborhood');
    if (neighborhood && street.district) {
      neighborhood.value = street.district;
      neighborhood.dispatchEvent(new Event('change', { bubbles: true }));
    }
    input.dispatchEvent(new Event('change'));
    close();
    say(input.value + ' escolhida' + (street.district ? ', bairro ' + street.district : '') + '.' + (typedNumber ? '' : ' Escreva agora os números do trecho.'));
    input.focus();
    var end = input.value.length;
    input.setSelectionRange(end, end);
  }

  // The suggestion exactly as it goes into the field.
  function shown(street) {
    return typedNumber ? street.name + ', ' + typedNumber : street.name;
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
      name.textContent = shown(street);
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
      street.words = street.folded.split(/[\s,()-]+/).filter(Boolean);
      known.push(street);
    });
  }

  // Words people often leave out or abbreviate: they help when they match and
  // never rule a street out when they don't.
  var OPTIONAL = { r: 1, rua: 1, av: 1, avenida: 1, tv: 1, travessa: 1, estr: 1, estrada: 1,
    pca: 1, praca: 1, lgo: 1, largo: 1, da: 1, das: 1, de: 1, do: 1, dos: 1, e: 1 };

  // Edit distance between a typed word and the start of a street word, so
  // "voluntaros" still finds "Voluntários". Small words must match exactly.
  function close_enough(typed, word) {
    var allowed = typed.length >= 7 ? 2 : typed.length >= 4 ? 1 : 0;
    if (!allowed) return false;
    var a = typed;
    var b = word.slice(0, typed.length + allowed);
    var prev = [];
    for (var j = 0; j <= b.length; j++) prev[j] = j;
    var best = Infinity;
    for (var i = 1; i <= a.length; i++) {
      var cur = [i];
      for (var k = 1; k <= b.length; k++) {
        cur[k] = Math.min(prev[k] + 1, cur[k - 1] + 1, prev[k - 1] + (a[i - 1] === b[k - 1] ? 0 : 1));
      }
      prev = cur;
    }
    // Compare with every prefix length of the street word, so a typed word that is
    // still being written (a prefix with a typo) also counts.
    for (var m = Math.max(0, a.length - allowed); m <= b.length; m++) best = Math.min(best, prev[m]);
    return best <= allowed;
  }

  // 2 = the word is in the label as written, 1 = close enough, 0 = not there.
  function wordScore(typed, street) {
    if (street.folded.indexOf(typed) !== -1) return 2;
    for (var i = 0; i < street.words.length; i++) {
      if (close_enough(typed, street.words[i])) return 1;
    }
    return 0;
  }

  function matches(query) {
    var words = fold(query).split(/[\s,]+/).filter(Boolean);
    var needed = words.filter(function (w) { return !OPTIONAL[w]; });
    if (!needed.length) needed = words;
    var first = needed[0] || '';
    return known
      .map(function (street) {
        var score = 0;
        for (var i = 0; i < needed.length; i++) {
          var s = wordScore(needed[i], street);
          if (!s) return null;
          score += s;
        }
        var starts = street.words.some(function (w) { return w.indexOf(first) === 0; }) ? 1 : 0;
        return { street: street, rank: score * 2 + starts };
      })
      .filter(Boolean)
      .sort(function (a, b) { return b.rank - a.rank; })
      .slice(0, 6)
      .map(function (hit) { return hit.street; });
  }

  // "Rua Mirataia, 350" searches "Rua Mirataia" and keeps "350" for the suggestions.
  function current() {
    var query = input.value.trim();
    if (picked !== null && input.value.indexOf(picked) === 0) return null;
    picked = null;
    typedNumber = '';
    var digit = query.search(/\d/);
    if (digit > 0) {
      var base = query.slice(0, digit).replace(/[\s,]*(?:(?:do|da|de)\s+)?(?:n[º°o.]?|n[úu]mero)?\s*$/i, '').replace(/[\s,]+$/, '');
      var words = fold(base).split(/[\s,]+/).filter(function (w) { return w && !OPTIONAL[w]; });
      // Streets whose name has a number ("Rua 1º de Março") are searched whole.
      if (words.length) {
        typedNumber = query.slice(base.length).replace(/^[\s,]+/, '');
        query = base;
      }
    }
    return query.length >= MIN && document.activeElement === input ? query : null;
  }

  function refresh() {
    var query = current();
    if (query === null) { close(); return; }
    var found = matches(query);
    if (found.length) { loading.hidden = true; render(found); return; }
    if (inFlight > 0 || scheduled) {
      loading.hidden = false;
      if (options.length) { panel.hidden = false; return; }
      list.textContent = '';
      list.hidden = true;
      panel.hidden = false;
      input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
      return;
    }
    loading.hidden = true;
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
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      signal: ctrl ? ctrl.signal : undefined
    })
      .then(function (r) { return r.ok ? r.json() : { streets: [] }; })
      .then(function (data) { remember(data.streets || []); })
      .catch(function () { delete asked[key]; /* timed out or offline: free text still works */ })
      .then(function () { inFlight--; refresh(); });
  }

  // On a short phone screen the suggestions open under the keyboard: bring the field up first.
  input.addEventListener('focus', function () {
    if (window.innerHeight < 760) setTimeout(function () { input.scrollIntoView({ block: 'start', behavior: 'smooth' }); }, 300);
  });

  input.addEventListener('input', function () {
    clearTimeout(timer);
    var query = current();
    if (query === null) { scheduled = false; close(); return; }
    scheduled = !asked[fold(query)];
    refresh();
    // Ask the server only once typing pauses for a moment: each answer takes about a
    // second on the hosting, and asking on every letter queued them up.
    if (scheduled) timer = setTimeout(function () { search(query); }, 250);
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

// Once the person types a neighborhood, a street picked later doesn't overwrite it.
(function () {
  var neighborhood = document.getElementById('neighborhood');
  if (!neighborhood) return;
  neighborhood.addEventListener('input', function () { delete neighborhood.dataset.filled; });
})();

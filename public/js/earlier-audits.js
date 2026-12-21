// When the street typed in "Área" already has a published audit, offers to compare
// the new walk with it. Without JavaScript the form works as before.
(function () {
  var box = document.querySelector('.earlier-audits[data-earlier-url]');
  var input = document.getElementById('area_name');
  var place = document.getElementById('neighborhood');
  if (!box || !input || !window.fetch) return;

  var url = box.getAttribute('data-earlier-url');
  var timer = null;
  var lastKey = null;
  var controller = null;

  function streetKey(text) {
    var first = text.trim().split(/\s*(?:,|\s-\s|–|—)\s*/)[0] || '';
    return first.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' ');
  }

  function clear() {
    box.textContent = '';
    box.classList.remove('notice');
  }

  function render(audits) {
    clear();
    if (!audits.length) return;
    var latest = audits[0];
    box.classList.add('notice');

    var p = document.createElement('p');
    p.appendChild(document.createTextNode('Essa rua já tem uma auditoria publicada: '));
    var strong = document.createElement('strong');
    strong.textContent = latest.area;
    p.appendChild(strong);
    if (latest.neighborhood) p.appendChild(document.createTextNode(', em ' + latest.neighborhood));
    p.appendChild(document.createTextNode(', feita em ' + latest.date + '. Quer comparar a sua caminhada com ela?'));
    box.appendChild(p);

    var actions = document.createElement('p');
    actions.className = 'earlier-actions';
    var compare = document.createElement('a');
    compare.className = 'button pill primary';
    compare.href = latest.compare_url;
    compare.textContent = 'Comparar com ela';
    var report = document.createElement('a');
    report.href = latest.report_url;
    report.target = '_blank';
    report.rel = 'noopener';
    report.textContent = 'Ver o relatório dela';
    actions.appendChild(compare);
    actions.appendChild(document.createTextNode(' '));
    actions.appendChild(report);
    box.appendChild(actions);

    if (audits.length > 1) {
      var more = document.createElement('p');
      more.className = 'hint';
      more.textContent = 'Há ' + audits.length + ' auditorias publicadas nessa rua. A comparação usa a mais recente.';
      box.appendChild(more);
    }
  }

  function placeValue() { return place ? place.value.trim() : ''; }

  function check() {
    var key = streetKey(input.value) + '|' + streetKey(placeValue());
    if (key === lastKey) return;
    lastKey = key;
    if (controller) controller.abort();
    if (streetKey(input.value).length < 3) { clear(); return; }
    controller = window.AbortController ? new AbortController() : null;
    fetch(url + '?area=' + encodeURIComponent(input.value) + '&neighborhood=' + encodeURIComponent(placeValue()), {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      signal: controller ? controller.signal : undefined
    })
      .then(function (r) { return r.ok ? r.json() : { audits: [] }; })
      .then(function (data) { if (streetKey(input.value) + '|' + streetKey(placeValue()) === key) render(data.audits || []); })
      .catch(function () { /* no hint is fine */ });
  }

  function later() {
    clearTimeout(timer);
    timer = setTimeout(check, 500);
  }

  input.addEventListener('input', later);
  input.addEventListener('change', check);
  input.addEventListener('blur', check);
  if (place) { place.addEventListener('input', later); place.addEventListener('change', check); }
  if (input.value) check();
})();

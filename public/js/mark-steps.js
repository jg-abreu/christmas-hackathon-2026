// Turns the "mark a problem" form into one question per screen:
// category, then severity, then where, then the note. On the marking form a tap
// only picks the answer, so people can check what they tapped; "Continuar" moves on.
// On the finish form (data-auto-advance) a tap answers and moves on by itself. The phone's back button goes back one question, and the
// answers survive a reload. Without JavaScript the whole form shows at once.
(function () {
  var form = document.querySelector('.mark-form');
  if (!form) return;
  var steps = Array.prototype.slice.call(form.querySelectorAll('.mark-step'));
  if (steps.length < 2) return;

  var current = 0;

  var progress = document.createElement('div');
  progress.className = 'step-progress';
  // No "question 2 of 4" on screen: only screen readers hear which step this is.
  var label = document.createElement('p');
  label.className = 'step-label sr-only';
  label.setAttribute('aria-live', 'polite');
  progress.appendChild(label);
  form.insertBefore(progress, steps[0]);

  steps.forEach(function (step, i) {
    step.setAttribute('tabindex', '-1');
    var nav = document.createElement('div');
    nav.className = 'step-nav';
    if (i > 0) {
      var back = document.createElement('button');
      back.type = 'button';
      back.className = 'button pill ghost step-back';
      back.innerHTML = '<span aria-hidden="true">←</span> Voltar';
      back.addEventListener('click', function () { show(i - 1); });
      nav.appendChild(back);
    }
    if (i < steps.length - 1) {
      var next = document.createElement('button');
      next.type = 'button';
      next.className = 'button pill primary step-next';
      next.innerHTML = 'Continuar <span aria-hidden="true">→</span>';
      next.addEventListener('click', function () { advance(i); });
      nav.appendChild(next);
    }
    if (nav.children.length) step.appendChild(nav);

    step.addEventListener('keydown', function () { form.classList.add('uses-keyboard'); });
  });

  // Enter in a text field answers the step instead of sending the whole form early.
  form.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' || event.target.tagName !== 'INPUT') return;
    var i = steps.indexOf(event.target.closest('.mark-step'));
    if (i > -1 && i < steps.length - 1) {
      event.preventDefault();
      advance(i);
    }
  });

  // Finish questions: tapping an answer goes to the next question after a short
  // pause, so the choice is seen. Keyboard arrows only move the choice, so they wait.
  if (form.hasAttribute('data-auto-advance')) {
    var pointer = false;
    form.addEventListener('pointerdown', function () { pointer = true; });
    form.addEventListener('keydown', function () { pointer = false; });
    form.addEventListener('change', function (event) {
      if (!pointer || event.target.type !== 'radio') return;
      var i = steps.indexOf(event.target.closest('.mark-step'));
      if (i !== current || i >= steps.length - 1) return;
      setTimeout(function () { if (current === i) advance(i); }, 280);
    });
  }

  // Nothing is sent before the last step: Enter on a choice, or any implicit
  // submit, answers the current step instead (the last step says what happens).
  form.addEventListener('submit', function (event) {
    if (current < steps.length - 1) {
      event.preventDefault();
      advance(current);
    }
  });

  // Once the phone's location arrives, point to the reference: a number or a
  // corner is what lets the city find the spot, and GPS alone can miss by a block.
  form.addEventListener('located', function () {
    var ref = form.querySelector('#reference');
    if (ref && !ref.value.trim()) ref.focus();
  });

  var hint = document.createElement('small');
  hint.className = 'error step-error';
  hint.setAttribute('role', 'alert');
  form.addEventListener('input', function () { if (hint.parentNode) hint.remove(); });
  form.addEventListener('change', function () { if (hint.parentNode) hint.remove(); });

  function answered(step) {
    var radios = step.querySelectorAll('input[type=radio]');
    if (radios.length) {
      return Array.prototype.some.call(radios, function (r) { return r.checked; });
    }
    if (step.hasAttribute('data-needs-place')) {
      var lat = form.querySelector('#latitude');
      var ref = form.querySelector('#reference');
      return (lat && lat.value) || (ref && ref.value.trim());
    }
    return true;
  }

  function advance(i) {
    var step = steps[i];
    if (!answered(step)) {
      hint.textContent = step.hasAttribute('data-needs-place')
        ? 'Use a localização do celular ou escreva uma referência.'
        : 'Escolha uma opção para continuar.';
      step.querySelector('.step-nav').before(hint);
      return;
    }
    show(i + 1);
  }

  function show(i, quiet, fromHistory) {
    if (hint.parentNode) hint.remove();
    if (!fromHistory && i !== current && window.history.pushState) {
      history.pushState({ markStep: i }, '');
    }
    current = i;
    save();
    steps.forEach(function (step, n) {
      step.classList.toggle('is-current', n === i);
      step.hidden = n !== i;
    });
    var name = steps[i].getAttribute('data-step');
    // A step with data-label (the final confirmation) isn't a question, so it
    // shows its own label and stays out of the count.
    var questions = steps.filter(function (step) { return !step.hasAttribute('data-label'); }).length;
    var text = steps[i].getAttribute('data-label') || 'Pergunta ' + (i + 1) + ' de ' + questions;
    label.textContent = text;
    label.setAttribute('aria-label', text + ': ' + name);
    if (!quiet) steps[i].focus({ preventScroll: true });
    if (!quiet) progress.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  window.addEventListener('popstate', function (event) {
    var i = event.state && typeof event.state.markStep === 'number' ? event.state.markStep : 0;
    show(Math.min(i, steps.length - 1), false, true);
  });

  // Answers are kept on this phone until the form is sent, so a reload or a
  // phone call doesn't throw them away.
  var storeKey = 'draft:' + form.getAttribute('action');
  var restoring = false;
  function fields() {
    return Array.prototype.filter.call(form.elements, function (el) {
      return el.name && el.name !== '_token' && el.name !== 'website' && el.type !== 'submit' && el.type !== 'button';
    });
  }
  function save() {
    if (restoring) return;
    try {
      var data = { step: current, values: {} };
      fields().forEach(function (el) {
        if (el.type === 'radio') { if (el.checked) data.values[el.name] = el.value; }
        else data.values[el.name] = el.value;
      });
      sessionStorage.setItem(storeKey, JSON.stringify(data));
    } catch (e) { /* storage off */ }
  }
  function restore() {
    try {
      var data = JSON.parse(sessionStorage.getItem(storeKey) || 'null');
      if (!data) return 0;
      restoring = true;
      fields().forEach(function (el) {
        if (!(el.name in data.values)) return;
        if (el.type === 'radio') el.checked = el.value === data.values[el.name];
        else el.value = data.values[el.name];
      });
      restoring = false;
      return Math.min(data.step || 0, steps.length - 1);
    } catch (e) { restoring = false; return 0; }
  }
  form.addEventListener('input', save);
  form.addEventListener('change', save);
  form.addEventListener('submit', function () {
    try { sessionStorage.removeItem(storeKey); } catch (e) { /* storage off */ }
  });

  // After a failed save, open the first step that has an error; after a
  // reload, the step the person was on.
  var start = -1;
  for (var n = 0; n < steps.length; n++) {
    if (steps[n].querySelector('.error')) { start = n; break; }
  }
  if (start === -1) start = form.hasAttribute('data-fresh') ? 0 : restore();
  if (form.hasAttribute('data-fresh')) { try { sessionStorage.removeItem(storeKey); } catch (e) { /* storage off */ } }
  form.classList.add('is-stepped');
  current = start;
  if (history.replaceState) history.replaceState({ markStep: start }, '');
  show(start, start === 0, true);
})();

// "Concluir auditoria" while a mark is half filled in would leave it behind
// without a word. The first tap says so; a second one goes ahead.
(function () {
  var link = document.querySelector('[data-finish]');
  var form = document.querySelector('.mark-form');
  if (!link || !form || !form.elements.category) return;
  var warning = null;
  function started() {
    var category = Array.prototype.some.call(form.querySelectorAll('input[name=category]'), function (r) { return r.checked; });
    var typed = ['reference', 'note'].some(function (name) { return form.elements[name] && form.elements[name].value.trim() !== ''; });
    return category || typed;
  }
  link.addEventListener('click', function (event) {
    if (warning || !started()) return;
    event.preventDefault();
    warning = document.createElement('p');
    warning.className = 'error';
    warning.setAttribute('role', 'alert');
    warning.setAttribute('tabindex', '-1');
    warning.textContent = 'Você começou uma marcação e ainda não salvou. Volte e toque em "Salvar marcação", ou toque de novo em Concluir para deixá-la de fora.';
    link.parentNode.insertBefore(warning, link);
    warning.focus();
  });
})();

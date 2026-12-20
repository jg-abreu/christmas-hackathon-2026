// Turns the "mark a problem" form into one question per screen:
// category, then severity, then where, then the note. Tapping a choice moves
// on by itself; keyboard users get a "Continuar" button. Without JavaScript the
// whole form shows at once, as before.
(function () {
  var form = document.querySelector('.mark-form');
  if (!form) return;
  var steps = Array.prototype.slice.call(form.querySelectorAll('.mark-step'));
  if (steps.length < 2) return;

  var current = 0;
  var pointer = false;

  var progress = document.createElement('div');
  progress.className = 'step-progress';
  var label = document.createElement('p');
  label.className = 'step-label';
  label.setAttribute('aria-live', 'polite');
  var bar = document.createElement('div');
  bar.className = 'step-bar';
  bar.setAttribute('aria-hidden', 'true');
  var fill = document.createElement('span');
  bar.appendChild(fill);
  progress.appendChild(label);
  progress.appendChild(bar);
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
      next.className = 'button pill primary step-next' + (step.querySelector('input[type=radio]') ? ' only-keyboard' : '');
      next.innerHTML = 'Continuar <span aria-hidden="true">→</span>';
      next.addEventListener('click', function () { advance(i); });
      nav.appendChild(next);
    }
    if (nav.children.length) step.appendChild(nav);

    // A tap on a choice is the answer: move on. Arrow keys only change the choice.
    step.addEventListener('pointerdown', function () { pointer = true; });
    step.addEventListener('keydown', function () { pointer = false; form.classList.add('uses-keyboard'); });
    if (i < steps.length - 1 && step.querySelector('input[type=radio]')) {
      step.querySelectorAll('input[type=radio]').forEach(function (radio) {
        radio.addEventListener('click', function () {
          if (pointer) setTimeout(function () { advance(i); }, 180);
        });
      });
    }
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

  function show(i, quiet) {
    if (hint.parentNode) hint.remove();
    current = i;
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
    fill.style.width = ((i + 1) / steps.length * 100) + '%';
    if (!quiet) steps[i].focus({ preventScroll: true });
    if (!quiet) progress.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  // After a failed save, open the first step that has an error.
  var start = 0;
  for (var n = 0; n < steps.length; n++) {
    if (steps[n].querySelector('.error')) { start = n; break; }
  }
  form.classList.add('is-stepped');
  show(start, start === 0);
})();

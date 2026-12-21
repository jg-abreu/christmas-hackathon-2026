// Small helpers for every form in the app. Without JavaScript the forms still work.
(function () {
  // A form sends once: its submit button stays disabled while the request runs,
  // so a double tap on "Salvar marcação" doesn't save the same point twice.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (event.defaultPrevented || form.dataset.sending) return;
    form.dataset.sending = '1';
    form.setAttribute('aria-busy', 'true');
    form.querySelectorAll('button[type=submit], button:not([type])').forEach(function (button) {
      button.disabled = true;
    });
  });

  // Coming back with the browser's back button shows the page from cache: let it send again.
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-sending]').forEach(function (form) {
      delete form.dataset.sending;
      form.removeAttribute('aria-busy');
      form.querySelectorAll('button[disabled]').forEach(function (button) { button.disabled = false; });
    });
  });

  // A message the page arrived with ("Marcação salva") gets the focus, so a
  // screen reader reads it and it's on screen even after a jump to a section.
  // The redirect often ends in an anchor (#mark, #points), and the browser moves
  // the focus there right after load, so this waits for that first.
  var arrived = document.querySelector('.notice[role=status]');
  if (arrived) {
    arrived.setAttribute('tabindex', '-1');
    var focusNotice = function () { arrived.focus({ preventScroll: !!window.location.hash }); };
    focusNotice();
    window.addEventListener('load', function () { setTimeout(focusNotice, 60); });
  }

  // Same for a form error ("Este texto parece ter um telefone"): the page
  // reloads at the top, and an error below the fold reads as "saved".
  var failed = arrived ? null : document.querySelector('.error[role=alert]');
  if (failed) {
    failed.setAttribute('tabindex', '-1');
    var focusError = function () { failed.focus(); failed.scrollIntoView({ block: 'center' }); };
    focusError();
    window.addEventListener('load', function () { setTimeout(focusError, 60); });
  }

  // The phone's own share sheet (WhatsApp and the rest), where the browser has one.
  if (navigator.share) {
    document.querySelectorAll('button[data-share]').forEach(function (button) {
      button.hidden = false;
      button.addEventListener('click', function () {
        var url = document.getElementById(button.getAttribute('data-share')).value;
        navigator.share({ title: button.getAttribute('data-title'), url: url }).catch(function () { /* closed */ });
      });
    });
  }

  // "Atualizar a lista" reloads the page even when the URL didn't change.
  document.querySelectorAll('a[data-reload]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      event.preventDefault();
      sessionStorage.setItem('scrollTo', 'points');
      window.location.reload();
    });
  });
  try {
    if (sessionStorage.getItem('scrollTo') === 'points') {
      sessionStorage.removeItem('scrollTo');
      var list = document.getElementById('points');
      if (list) list.scrollIntoView();
    }
  } catch (e) { /* storage off */ }

  var live = null;
  function announce(text) {
    if (!live) {
      live = document.createElement('p');
      live.className = 'sr-only';
      live.setAttribute('role', 'status');
      document.body.appendChild(live);
    }
    live.textContent = '';
    setTimeout(function () { live.textContent = text; }, 50);
  }

  // Buttons with data-confirm ask for a second tap instead of a pop-up.
  document.querySelectorAll('button[data-confirm]').forEach(function (button) {
    var original = button.innerHTML;
    var timer = null;
    var armedAt = 0;
    button.addEventListener('click', function (event) {
      // A double tap is one tap: the second has to come a moment later.
      if (button.dataset.armed && Date.now() - armedAt > 600) return;
      event.preventDefault();
      if (button.dataset.armed) return;
      armedAt = Date.now();
      button.dataset.armed = '1';
      button.classList.add('is-armed');
      // Keeps the hidden part of the label ("a marcação 3") for screen readers.
      var extra = button.querySelector('.sr-only');
      button.textContent = button.getAttribute('data-confirm');
      if (extra) button.appendChild(extra.cloneNode(true));
      // Screen readers hear that a second press is needed; the label change alone is silent.
      announce(button.getAttribute('data-confirm'));
      clearTimeout(timer);
      timer = setTimeout(function () {
        delete button.dataset.armed;
        button.classList.remove('is-armed');
        button.innerHTML = original;
      }, 10000);
    });
  });

  // Remembers the audit being walked on this phone, so the home page can offer to go back to it.
  var open = document.querySelector('[data-resume-url]');
  try {
    if (open) {
      if (open.getAttribute('data-resume-done') === '1') {
        var saved = JSON.parse(localStorage.getItem('auditoria.open') || 'null');
        if (saved && saved.url === open.getAttribute('data-resume-url')) localStorage.removeItem('auditoria.open');
      } else {
        localStorage.setItem('auditoria.open', JSON.stringify({
          url: open.getAttribute('data-resume-url'),
          area: open.getAttribute('data-resume-area'),
          at: Date.now()
        }));
      }
    }
    var slot = document.querySelector('[data-resume-slot]');
    var item = JSON.parse(localStorage.getItem('auditoria.open') || 'null');
    // Two weeks is longer than any walk; after that the hint is just noise.
    if (slot && item && item.url && Date.now() - item.at < 14 * 24 * 3600 * 1000) {
      var link = slot.querySelector('a');
      link.href = item.url;
      slot.querySelector('[data-resume-area]').textContent = item.area;
      slot.hidden = false;
    }
  } catch (e) { /* private mode or storage off: no hint */ }
})();

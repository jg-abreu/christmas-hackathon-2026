// "Copiar" buttons for the city requests and the edit link. Without JS the text is still selectable.
(function () {
    if (!navigator.clipboard) {
        return;
    }
    document.querySelectorAll('button.copy').forEach(function (button) {
        button.hidden = false;
        const label = button.innerHTML;
        button.addEventListener('click', function () {
            const text = document.getElementById(button.dataset.target).value;
            navigator.clipboard.writeText(text).then(function () {
                button.textContent = 'Copiado';
                button.setAttribute('aria-live', 'polite');
                setTimeout(function () { button.innerHTML = label; button.removeAttribute('aria-live'); }, 2000);
            });
        });
    });
})();

// "Copiar e abrir no 1746": the link to the right 1746 service page, which also
// copies the request text so it only needs pasting there. The link opens on
// its own (no preventDefault), so a blocked clipboard never blocks the page.
(function () {
    if (!navigator.clipboard) {
        return;
    }
    document.querySelectorAll('a[data-copy-open]').forEach(function (link) {
        link.textContent = link.textContent.replace(/^Abrir no 1746/, 'Copiar e abrir no 1746');
        link.addEventListener('click', function () {
            const text = document.getElementById(link.dataset.copyOpen).value;
            navigator.clipboard.writeText(text).catch(function () { /* the page still opens */ });
            const hint = link.closest('.request').querySelector('[data-copy-open-hint]');
            if (hint) {
                hint.hidden = false;
                hint.setAttribute('role', 'status');
            }
        });
    });
})();

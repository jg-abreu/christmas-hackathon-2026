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

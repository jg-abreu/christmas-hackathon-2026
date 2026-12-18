// "Copiar texto" buttons for the city requests. Without JS the text is still selectable.
(function () {
    if (!navigator.clipboard) {
        return;
    }
    document.querySelectorAll('button.copy').forEach(function (button) {
        button.hidden = false;
        button.addEventListener('click', function () {
            const text = document.getElementById(button.dataset.target).value;
            navigator.clipboard.writeText(text).then(function () {
                button.textContent = 'Copiado';
                setTimeout(function () { button.textContent = 'Copiar texto'; }, 2000);
            });
        });
    });
})();

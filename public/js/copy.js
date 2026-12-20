// "Copiar" buttons for the city requests and the edit link. Without JS the text is still selectable.
(function () {
    if (!navigator.clipboard) {
        return;
    }
    document.querySelectorAll('button.copy').forEach(function (button) {
        button.hidden = false;
        const label = button.textContent;
        button.addEventListener('click', function () {
            const text = document.getElementById(button.dataset.target).value;
            navigator.clipboard.writeText(text).then(function () {
                button.textContent = 'Copiado';
                setTimeout(function () { button.textContent = label; }, 2000);
            });
        });
    });
})();

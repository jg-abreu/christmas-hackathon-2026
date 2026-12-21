// Fills the hidden latitude/longitude fields from the phone's location.
// The browser only allows this over HTTPS (or on localhost).
(function () {
    const button = document.getElementById('locate');
    if (!button || !('geolocation' in navigator)) {
        return;
    }
    const status = document.getElementById('location-status');
    const lat = document.getElementById('latitude');
    const lon = document.getElementById('longitude');

    button.hidden = false;
    if (lat.value && lon.value) {
        status.textContent = 'Localização capturada.';
    }

    button.addEventListener('click', function () {
        status.textContent = 'Buscando a localização…';
        navigator.geolocation.getCurrentPosition(
            function (position) {
                lat.value = position.coords.latitude.toFixed(6);
                lon.value = position.coords.longitude.toFixed(6);
                status.textContent = 'Localização capturada (precisão de ~'
                    + Math.round(position.coords.accuracy) + ' m).';
                if (lat.form) {
                    lat.form.dispatchEvent(new Event('change', {bubbles: true}));
                    lat.form.dispatchEvent(new CustomEvent('located', {bubbles: true}));
                }
            },
            function () {
                status.textContent = 'Não deu para pegar a localização. Escreva uma referência.';
            },
            {enableHighAccuracy: true, timeout: 15000, maximumAge: 0}
        );
    });
})();

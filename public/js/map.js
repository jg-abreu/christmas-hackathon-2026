// Draws the audit's GPS points on an OpenStreetMap map. The list below the
// map has the same points, so the map is a visual extra, not the only way in.
(function () {
    const el = document.getElementById('map');
    if (!el || !window.L) {
        return;
    }
    const points = JSON.parse(el.dataset.points || '[]');
    if (points.length === 0) {
        return;
    }
    el.hidden = false;

    const map = L.map(el, {scrollWheelZoom: false});
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        // The pages send no referrer, but OSM's tile servers require one.
        // The origin is enough, so the audit's address never leaves the page.
        referrerPolicy: 'strict-origin-when-cross-origin',
    }).addTo(map);

    const colors = {1: '#a3a8b8', 2: '#f5c542', 3: '#ff7a6b'};
    const markers = points.map(function (p) {
        return L.circleMarker([p.lat, p.lon], {
            radius: 9, weight: 2, color: '#11131a', fillColor: colors[p.severity], fillOpacity: 0.95,
        }).bindPopup(p.number + '. ' + p.label + ' · ' + ({1: 'incomoda', 2: 'preocupa', 3: 'evito passar'})[p.severity]);
    });
    const group = L.featureGroup(markers).addTo(map);
    // The list below has the same points; keep the zoom buttons out of the tab order.
    el.querySelectorAll('.leaflet-control-zoom a').forEach(function (a) { a.setAttribute('tabindex', '-1'); });
    map.fitBounds(group.getBounds().pad(0.3), {maxZoom: 18});
})();

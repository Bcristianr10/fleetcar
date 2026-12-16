// Mapa del taller: el pin fija latitud y longitud; los círculos muestran el radio y la tolerancia.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const pin = L.divIcon({ className: 'portal-map-pin', html: '<i class="fa-solid fa-location-dot"></i>', iconSize: [32, 40], iconAnchor: [16, 40] });

// Proveedor de las imágenes del mapa (config services.maps). Exige Referer, por eso la política explícita.
const addTiles = (map) => {
    const { content, dataset } = document.querySelector('meta[name="map-tiles"]');

    L.tileLayer(content, { maxZoom: 19, attribution: dataset.attribution, referrerPolicy: 'strict-origin-when-cross-origin' }).addTo(map);
};

export const initGeofence = (box) => {
    if (box.dataset.ready) {
        return;
    }

    box.dataset.ready = '1';

    const form = box.closest('form');
    const [latitude, longitude, radius, tolerance] = ['latitude', 'longitude', 'radius_meters', 'tolerance_meters'].map((name) => form.querySelector(`[name="${name}"]`));
    const slider = box.querySelector('[data-geofence-radius]');
    const label = box.querySelector('[data-geofence-label]');
    const query = box.querySelector('[data-geofence-query]');
    const error = box.querySelector('[data-geofence-error]');

    const map = L.map(box.querySelector('[data-geofence-map]'), { center: [8, -76], zoom: 5 });
    addTiles(map);

    const marker = L.marker([0, 0], { draggable: true, icon: pin, keyboard: true });
    const inner = L.circle([0, 0], { radius: 1, weight: 2 });
    const outer = L.circle([0, 0], { radius: 1, weight: 1, dashArray: '6', fill: false });

    const point = () => (latitude.value !== '' && longitude.value !== '' ? L.latLng(Number(latitude.value), Number(longitude.value)) : null);

    const draw = (fit = false) => {
        const meters = Number(radius.value || 0);
        slider.value = meters;
        label.textContent = `${meters} m`;
        const center = point();

        if (!center) {
            [marker, inner, outer].forEach((layer) => layer.remove());

            return;
        }

        marker.setLatLng(center).addTo(map);
        inner.setLatLng(center).setRadius(meters).addTo(map);
        outer.setLatLng(center).setRadius(meters + Number(tolerance.value || 0)).addTo(map);

        if (fit) {
            map.fitBounds(center.toBounds(Math.max(200, (meters + Number(tolerance.value || 0)) * 3)));
        }
    };

    const place = ({ lat, lng }, fit = false) => {
        latitude.value = lat.toFixed(6);
        longitude.value = L.latLng(lat, lng).wrap().lng.toFixed(6);
        radius.value ||= 100;
        tolerance.value ||= 50;
        error.classList.add('d-none');
        draw(fit);
    };

    const fail = (message) => {
        error.textContent = message;
        error.classList.remove('d-none');
    };

    // La búsqueda solo se envía al pulsar: así lo exige el servicio de OpenStreetMap.
    const search = async () => {
        if (!query.value.trim()) {
            return;
        }

        try {
            const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query.value.trim())}`;
            const [result] = await window.portalLoader.while(window.portalLoader.text('searching'), async () => (await fetch(url, { headers: { Accept: 'application/json' } })).json());

            if (!result) {
                fail(box.dataset.notFound);

                return;
            }

            place({ lat: Number(result.lat), lng: Number(result.lon) }, true);
        } catch {
            fail(box.dataset.searchFailed);
        }
    };

    map.on('click', ({ latlng }) => place(latlng));
    marker.on('dragend', () => place(marker.getLatLng()));
    slider.addEventListener('input', () => {
        radius.value = slider.value;
        draw();
    });
    [latitude, longitude].forEach((input) => input.addEventListener('change', () => draw(true)));
    [radius, tolerance].forEach((input) => input.addEventListener('input', () => draw()));
    box.querySelector('[data-geofence-search]').addEventListener('click', search);
    query.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            search();
        }
    });
    box.querySelector('[data-geofence-locate]').addEventListener('click', () => navigator.geolocation?.getCurrentPosition(
        ({ coords }) => place({ lat: coords.latitude, lng: coords.longitude }, true),
        () => fail(box.dataset.locationFailed),
        { enableHighAccuracy: true, timeout: 10000 },
    ));

    // Dentro del modal el mapa se mide cuando ya es visible.
    setTimeout(() => {
        map.invalidateSize();
        draw(true);
    }, 200);
};

// Detalle de la orden: área del taller y dónde se registró cada paso.
export const initOrderMap = (box) => {
    if (box.dataset.ready) {
        return;
    }

    box.dataset.ready = '1';
    const { workshop, points } = JSON.parse(box.dataset.orderMap);
    const map = L.map(box);
    addTiles(map);
    const bounds = L.latLngBounds([]);

    if (workshop) {
        const center = L.latLng(workshop.latitude, workshop.longitude);
        L.circle(center, { radius: workshop.radius, weight: 2 }).addTo(map);
        bounds.extend(center.toBounds(Math.max(200, workshop.radius * 3)));
    }

    // Los registros a menos de 15 m se abren en abanico para que ninguno tape a otro.
    const groups = [];

    points.forEach((point) => {
        const position = L.latLng(point.latitude, point.longitude);
        const group = groups.find((item) => map.distance(item.position, position) < 15);

        group ? group.points.push(point) : groups.push({ position, points: [point] });
        bounds.extend(position);
    });

    const markers = new Map();

    groups.forEach((group) => group.points.forEach((point, index) => {
        const spread = group.points.length > 1 ? 24 + group.points.length * 4 : 0;
        const angle = (index / group.points.length) * 2 * Math.PI - Math.PI / 2;
        const [x, y] = [Math.round(Math.cos(angle) * spread), Math.round(Math.sin(angle) * spread)];
        const position = L.latLng(point.latitude, point.longitude);
        const icon = L.divIcon({
            className: `portal-map-step text-bg-${point.color}`,
            html: `${point.number ?? ''}<i class="fa-solid ${point.icon}"></i>`,
            iconSize: [44, 32],
            iconAnchor: [22 - x, 16 - y],
            popupAnchor: [x, y - 16],
        });
        const text = document.createElement('span');
        text.textContent = point.label;

        // El punto marca el lugar real aunque la etiqueta se haya corrido.
        L.circleMarker(position, { radius: 4, weight: 2 }).addTo(map);
        const marker = L.marker(position, { icon, title: point.label }).addTo(map).bindPopup(text);

        point.id && markers.set(String(point.id), marker);
    }));

    map.fitBounds(bounds, { maxZoom: 18 });

    document.querySelectorAll('[data-map-point]').forEach((button) => button.addEventListener('click', () => {
        const marker = markers.get(button.dataset.mapPoint);

        box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        map.setView(marker.getLatLng(), 18);
        marker.openPopup();
    }));
};

// Leaflet-kaart met vaarroute, gevaren spoor, bootmarker en hotspots.
/* global L */
import { trailUntil } from './route.js';

export function createMap(el, { onSelect, label }) {
  const map = L.map(el, { zoomSnap: 0.5 }).setView([52.091, 5.119], 16);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    // OSM eist een Referer; alleen het domein, geen pad (de rest van de site blijft 'same-origin')
    referrerPolicy: 'strict-origin-when-cross-origin',
    maxZoom: 19,
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  const routeLine = L.polyline([], { color: '#008899', weight: 6, opacity: 0.6, dashArray: '2 10' }).addTo(map);
  const trail = L.polyline([], { color: '#010044', weight: 7 }).addTo(map);
  const boat = L.marker([52.091, 5.119], {
    icon: L.divIcon({ className: 'boat-icon', iconSize: [34, 34] }),
    interactive: false, keyboard: false, zIndexOffset: 1000,
  }).addTo(map);
  let markers = new Map();
  let route = [];
  let userMoved = false;   // heeft de bezoeker zelf gezoomd of geschoven? Dan niet terugspringen.
  el.addEventListener('pointerdown', () => { userMoved = true; });
  el.addEventListener('wheel', () => { userMoved = true; }, { passive: true });

  return {
    setData(newRoute, hotspots) {
      route = newRoute;
      routeLine.setLatLngs(route.map(p => [p[1], p[2]]));
      markers.forEach(m => m.remove());
      markers = new Map();
      hotspots.forEach((h, i) => {
        const m = L.marker([h.lat, h.lng], {
          icon: L.divIcon({ className: 'hotspot-icon', html: String(i + 1), iconSize: null }), // grootte via CSS (--touch)
          keyboard: true, riseOnHover: false,
        }).addTo(map);
        m.on('click', () => onSelect(h));
        const icon = m.getElement();
        icon.setAttribute('role', 'button');
        icon.setAttribute('aria-label', label(h));
        markers.set(h.id, m);
      });
      fit();
    },
    setBoat(pos, t) {
      if (!pos) return;
      boat.setLatLng(pos);
      trail.setLatLngs(trailUntil(route, t));
    },
    setActive(id) {
      markers.forEach((m, key) => m.getElement()?.classList.toggle('active', key === id));
    },
    resize: fit,
    // Kaart van grootte veranderd: opnieuw inpassen, tenzij de bezoeker zelf aan het kijken is.
    invalidate: () => (userMoved ? map.invalidateSize() : fit()),
    resetView: () => { userMoved = false; fit(); },
  };

  // Wacht op de layout voordat de route in beeld wordt gepast.
  function fit() {
    requestAnimationFrame(() => {
      map.invalidateSize();
      if (route.length) map.fitBounds(routeLine.getBounds(), {
        padding: [40, 40], maxZoom: 17,
      });
    });
  }
}

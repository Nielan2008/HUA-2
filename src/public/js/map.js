// Leaflet-kaart met vaarroute, gevaren spoor, bootmarker en hotspots.
// "Meevaren": de kaart schuift zo dat de boot steeds op hetzelfde punt naast het filmraampje staat.
/* global L */
import { trailUntil } from './route.js';

const FOLLOW_ZOOM = 17;

export function createMap(el, { onSelect, label, onFollowChange }) {
  const map = L.map(el, { zoomSnap: 0.5, zoomControl: false }).setView([52.094, 5.117], FOLLOW_ZOOM);
  L.control.zoom({ position: 'topright' }).addTo(map);   // linksboven staat het filmraampje
  const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    // OSM eist een Referer; alleen het domein, geen pad (de rest van de site blijft 'same-origin')
    referrerPolicy: 'strict-origin-when-cross-origin',
    maxZoom: 19,
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);
  let imageLayer = null;

  const routeLine = L.polyline([], { color: '#008899', weight: 6, opacity: 0.6, dashArray: '2 10' }).addTo(map);
  const trail = L.polyline([], { color: '#010044', weight: 7 }).addTo(map);
  const boat = L.marker([52.094, 5.117], {
    icon: L.divIcon({ className: 'boat-icon', iconSize: [34, 34] }),
    interactive: false, keyboard: false, zIndexOffset: 1000,
  }).addTo(map);
  let markers = new Map();
  let route = [];
  let following = true;
  let anchor = () => null;   // schermpunt (px in de kaart) waar de boot moet staan
  let lastPos = null;

  // Alleen zelf slepen stopt het meevaren; zoomen mag gewoon (de boot blijft dan op zijn plek).
  map.on('dragstart', () => setFollowing(false));

  function setFollowing(on) {
    if (following === on) return;
    following = on;
    onFollowChange?.(on);
  }

  function center() {
    const a = anchor();
    if (!a || !lastPos) return;
    const size = map.getSize();
    const z = map.getZoom();
    const offset = L.point(a.x - size.x / 2, a.y - size.y / 2);
    map.setView(map.unproject(map.project(lastPos, z).subtract(offset), z), z, { animate: false });
  }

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
    },
    setBoat(pos, t) {
      if (!pos) return;
      lastPos = pos;
      boat.setLatLng(pos);
      trail.setLatLngs(trailUntil(route, t));
      if (following) center();
    },
    setActive(id) {
      markers.forEach((m, key) => m.getElement()?.classList.toggle('active', key === id));
    },
    setAnchor(fn) { anchor = fn; },
    /** Achtergrond kiezen: OpenStreetMap, of een eigen afbeelding (historische kaart) op vaste hoeken. */
    setBackground({ mode, url, bounds, credit }) {
      imageLayer?.remove();
      imageLayer = null;
      if (mode === 'image' && url && bounds) {
        tiles.remove();
        // Leaflet zet de bronvermelding als HTML neer; tekst uit het CMS daarom eerst escapen.
        const safe = String(credit || '').replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
        imageLayer = L.imageOverlay(url, bounds, { alt: '', attribution: safe }).addTo(map);
        map.setMaxBounds(L.latLngBounds(bounds).pad(0.25));   // niet wegschuiven van de afbeelding
        el.classList.add('own-image');
      } else {
        if (!map.hasLayer(tiles)) tiles.addTo(map);
        map.setMaxBounds(null);
        el.classList.remove('own-image');
      }
    },
    /** Boot weer volgen (knop "Volg de boot", na varen naar een plek, of in de attract-modus). */
    follow(resetZoom = false) {
      if (resetZoom) map.setZoom(FOLLOW_ZOOM, { animate: false });
      setFollowing(true);
      center();
    },
    get following() { return following; },
    /** Schermpositie van de boot (voor de stippellijn naar het raampje). */
    boatPoint: () => (lastPos ? map.latLngToContainerPoint(lastPos) : null),
    invalidate() { map.invalidateSize(); if (following) center(); },
  };
}

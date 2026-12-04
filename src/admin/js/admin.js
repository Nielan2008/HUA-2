// CMS: bevestigen bij verwijderen, kaart- en tijdkiezer, focus op foutmeldingen.
/* global L */
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', e => { if (!confirm(form.dataset.confirm)) e.preventDefault(); });
});

document.getElementById('error-summary')?.focus();

const mapEl = document.getElementById('picker-map');
if (mapEl && window.L) {
  const lat = document.getElementById('lat');
  const lng = document.getElementById('lng');
  const route = JSON.parse(mapEl.dataset.route || '[]').map(p => [Number(p[1]), Number(p[2])]);
  const map = L.map(mapEl).setView([52.091, 5.119], 15);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    // OSM eist een Referer; alleen het domein, geen pad (de rest van de site blijft 'same-origin')
    referrerPolicy: 'strict-origin-when-cross-origin',
    maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);
  if (route.length) {
    const line = L.polyline(route, { color: '#247065', weight: 5 }).addTo(map);
    route.forEach(p => L.circleMarker(p, { radius: 5, color: '#d72f19' }).addTo(map));
    map.fitBounds(line.getBounds(), { padding: [30, 30] });
  }
  let marker = null;
  const place = (la, ln) => {
    if (marker) marker.setLatLng([la, ln]); else marker = L.marker([la, ln]).addTo(map);
  };
  if (lat.value && lng.value) place(Number(lat.value), Number(lng.value));
  map.on('click', e => {
    lat.value = e.latlng.lat.toFixed(6);
    lng.value = e.latlng.lng.toFixed(6);
    place(e.latlng.lat, e.latlng.lng);
  });
  [lat, lng].forEach(input => input.addEventListener('change', () => {
    if (Number(lat.value) && Number(lng.value)) place(Number(lat.value), Number(lng.value));
  }));

  // De boot zoals de app hem laat zien: zelfde rekenfunctie (route.js), dus het CMS toont precies wat de app doet.
  const filmEl = document.getElementById('picker-video');
  const saved = JSON.parse(mapEl.dataset.route || '[]').map(p => p.map(Number));
  if (filmEl && saved.length) {
    import('../../public/js/route.js').then(({ positionAt, trailUntil }) => {
      const timeEl = document.getElementById('video_time');
      const isRoutePage = mapEl.dataset.preview === '1';
      const trail = L.polyline([], { color: '#d72f19', weight: 6 }).addTo(map);
      const preview = L.polyline([], { color: '#455cc7', weight: 4, dashArray: '6 8' }).addTo(map);
      const boat = L.marker(saved[0].slice(1), {
        icon: L.divIcon({ className: 'cms-boat', iconSize: [26, 26] }), interactive: false, keyboard: false, zIndexOffset: 1000,
      }).addTo(map).bindTooltip('', { permanent: true, direction: 'right', offset: [14, 0], className: 'cms-boat-label' });
      // Op de routepagina: route inclusief het punt dat je nu invult (nog niet opgeslagen)
      const routeNow = () => {
        const t = Number(timeEl?.value), la = Number(lat.value), ln = Number(lng.value);
        if (!isRoutePage || timeEl.value === '' || !la || !ln || !Number.isFinite(t)) return saved;
        return [...saved.filter(p => p[0] !== t), [t, la, ln]].sort((a, b) => a[0] - b[0]);
      };
      const mmss = s => `${Math.floor(s / 60)}:${String(Math.floor(s % 60)).padStart(2, '0')}`;
      const draw = () => {
        const r = routeNow(), t = filmEl.currentTime;
        boat.setLatLng(positionAt(r, t));
        boat.setTooltipContent(`Boot op ${mmss(t)}`);
        trail.setLatLngs(trailUntil(r, t));
        preview.setLatLngs(r === saved ? [] : r.map(p => [p[1], p[2]]));
      };
      let raf = 0;
      const loop = () => { draw(); raf = filmEl.paused ? 0 : requestAnimationFrame(loop); };
      ['play', 'seeked', 'timeupdate', 'loadedmetadata'].forEach(ev => filmEl.addEventListener(ev, () => { if (!raf) loop(); }));
      [timeEl, lat, lng].forEach(el => el?.addEventListener('input', draw));
      map.on('click', () => setTimeout(draw));   // na het invullen van lat/lng hierboven
      document.getElementById('use-time')?.addEventListener('click', () => setTimeout(draw));
      draw();
    });
  }
}

const video = document.getElementById('picker-video');
document.getElementById('use-time')?.addEventListener('click', () => {
  document.getElementById('video_time').value = video.currentTime.toFixed(1);
});

// Punt in de film kiezen: tik in het beeld (niet op de bedieningsbalk onderin).
const overlay = document.getElementById('video-overlay');
if (overlay) {
  const vx = document.getElementById('video_x');
  const vy = document.getElementById('video_y');
  const marker = document.getElementById('video-marker');
  // Zichtbaar beeld bij object-fit: contain (zelfde berekening als containRect in de webapp)
  const rect = () => {
    const s = Math.min(video.clientWidth / (video.videoWidth || 4), video.clientHeight / (video.videoHeight || 3));
    const w = (video.videoWidth || 4) * s, h = (video.videoHeight || 3) * s;
    return { left: (video.clientWidth - w) / 2, top: (video.clientHeight - h) / 2, w, h };
  };
  const show = () => {
    marker.hidden = vx.value === '' || vy.value === '';
    if (marker.hidden) return;
    const r = rect();
    marker.style.left = `${r.left + (Number(vx.value) / 100) * r.w}px`;
    marker.style.top = `${r.top + (Number(vy.value) / 100) * r.h}px`;
  };
  overlay.addEventListener('click', e => {
    const r = rect();
    const box = overlay.getBoundingClientRect();
    const x = ((e.clientX - box.left - r.left) / r.w) * 100;
    const y = ((e.clientY - box.top - r.top) / r.h) * 100;
    if (x < 0 || x > 100 || y < 0 || y > 100) return; // tik op de zwarte balk
    vx.value = x.toFixed(1);
    vy.value = y.toFixed(1);
    video.pause();
    show();
  });
  document.getElementById('clear-point').addEventListener('click', () => { vx.value = ''; vy.value = ''; show(); });
  [vx, vy].forEach(i => i.addEventListener('change', show));
  video.addEventListener('loadedmetadata', show);
  new ResizeObserver(show).observe(video);
}

// QR-code voor de authenticator-app (bibliotheek lokaal, geen externe dienst die de sleutel ziet)
const qrEl = document.getElementById('totp-qr');
if (qrEl && window.qrcode) {
  const qr = window.qrcode(0, 'M');
  qr.addData(qrEl.dataset.uri);
  qr.make();
  const img = new Image();
  img.src = qr.createDataURL(5, 8);
  img.alt = '';
  qrEl.append(img);
}

// Eigen achtergrond (bijv. historische kaart) op de kaart leggen met twee versleepbare hoeken.
const bgEl = document.getElementById('bg-map');
if (bgEl && window.L) {
  const map = L.map(bgEl).setView([52.091, 5.119], 15);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    referrerPolicy: 'strict-origin-when-cross-origin', maxZoom: 19,
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);
  const route = JSON.parse(bgEl.dataset.route || '[]').map(p => [Number(p[1]), Number(p[2])]);
  const line = route.length ? L.polyline(route, { color: '#247065', weight: 5 }).addTo(map) : null;
  const input = document.getElementById('map_bounds');
  const opacity = document.getElementById('bg-opacity');
  const corner = L.divIcon({ className: 'bg-corner', iconSize: [28, 28] });
  let overlay = null, nw = null, se = null;

  const defaultBounds = () => (line ? line.getBounds().pad(0.3) : map.getBounds().pad(-0.2));
  const save = () => {
    const b = L.latLngBounds(nw.getLatLng(), se.getLatLng());
    overlay.setBounds(b);
    input.value = JSON.stringify([[b.getSouth(), b.getWest()], [b.getNorth(), b.getEast()]].map(p => p.map(n => +n.toFixed(6))));
  };
  const show = (url, bounds) => {
    const b = bounds || defaultBounds();
    if (overlay) overlay.setUrl(url); else overlay = L.imageOverlay(url, b, { opacity: opacity.value / 100 }).addTo(map);
    if (!nw) {
      nw = L.marker(b.getNorthWest(), { draggable: true, icon: corner, title: 'Hoek linksboven' }).addTo(map).on('drag', save);
      se = L.marker(b.getSouthEast(), { draggable: true, icon: corner, title: 'Hoek rechtsonder' }).addTo(map).on('drag', save);
    }
    save();
    map.fitBounds(L.latLngBounds(nw.getLatLng(), se.getLatLng()), { padding: [30, 30] });
  };

  let saved = null;
  try { const v = JSON.parse(bgEl.dataset.bounds || 'null'); if (v) saved = L.latLngBounds(v); } catch { /* geen geldige plaats */ }
  if (bgEl.dataset.image) show(bgEl.dataset.image, saved);
  else if (line) map.fitBounds(line.getBounds(), { padding: [30, 30] });

  // Gekozen bestand meteen laten zien, nog voor het opslaan
  document.getElementById('map_image').addEventListener('change', e => {
    const f = e.target.files[0];
    if (f) show(URL.createObjectURL(f), overlay ? overlay.getBounds() : null);
  });
  opacity.addEventListener('input', () => overlay?.setOpacity(opacity.value / 100));
}

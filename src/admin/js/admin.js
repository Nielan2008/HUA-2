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
    const line = L.polyline(route, { color: '#008899', weight: 5 }).addTo(map);
    route.forEach(p => L.circleMarker(p, { radius: 5, color: '#010044' }).addTo(map));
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

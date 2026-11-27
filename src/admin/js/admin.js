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

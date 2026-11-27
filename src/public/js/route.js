// Pure functies voor de koppeling film ↔ kaart. Getest in tests/route.test.mjs.

/** Bootpositie [lat, lng] op filmtijd t, lineair geïnterpoleerd tussen route-sleutelpunten [tijd, lat, lng]. */
export function positionAt(route, t) {
  if (!route.length) return null;
  if (t <= route[0][0]) return [route[0][1], route[0][2]];
  for (let i = 1; i < route.length; i++) {
    const [t1, lat1, lng1] = route[i];
    if (t <= t1) {
      const [t0, lat0, lng0] = route[i - 1];
      const f = (t - t0) / (t1 - t0 || 1);
      return [lat0 + (lat1 - lat0) * f, lng0 + (lng1 - lng0) * f];
    }
  }
  const last = route[route.length - 1];
  return [last[1], last[2]];
}

/** Route tot en met tijd t, voor het gevaren spoor. */
export function trailUntil(route, t) {
  const pts = route.filter(p => p[0] < t).map(p => [p[1], p[2]]);
  const pos = positionAt(route, t);
  return pos ? [...pts, pos] : pts;
}

/** Hotspot die actief is op tijd t; bij overlap de dichtstbijzijnde. */
export function activeHotspot(hotspots, t) {
  let best = null;
  for (const h of hotspots) {
    if (t < h.video_time - h.window_before || t > h.video_time + h.window_after) continue;
    if (!best || Math.abs(t - h.video_time) < Math.abs(t - best.video_time)) best = h;
  }
  return best;
}

/** Vorige of volgende hotspot ten opzichte van tijd t (dir = -1 of 1). */
export function neighbour(hotspots, t, dir) {
  const list = dir > 0 ? hotspots : [...hotspots].reverse();
  return list.find(h => (dir > 0 ? h.video_time > t + 1 : h.video_time < t - 1)) ?? null;
}

/** Zichtbaar beeldvlak van een video met object-fit: contain, voor het plaatsen van punten in de film. */
export function containRect(boxW, boxH, videoW, videoH) {
  const scale = Math.min(boxW / videoW, boxH / videoH);
  const width = videoW * scale, height = videoH * scale;
  return { left: (boxW - width) / 2, top: (boxH - height) / 2, width, height };
}

/** Zichtbaar deel van een video met object-fit: cover (beeld vult de box, randen vallen weg). */
export function coverRect(boxW, boxH, videoW, videoH) {
  const scale = Math.max(boxW / videoW, boxH / videoH);
  const width = videoW * scale, height = videoH * scale;
  return { left: (boxW - width) / 2, top: (boxH - height) / 2, width, height };
}

/** Punt binnen een cirkel houden (het ronde raampje); punten erbuiten schuiven naar de rand. */
export function clampToCircle(x, y, cx, cy, r) {
  const dx = x - cx, dy = y - cy, d = Math.hypot(dx, dy);
  return d <= r ? [x, y] : [cx + (dx / d) * r, cy + (dy / d) * r];
}

/** Punt binnen een rechthoek houden, met marge tot de rand. */
export function clampToRect(x, y, w, h, margin) {
  return [Math.min(Math.max(x, margin), w - margin), Math.min(Math.max(y, margin), h - margin)];
}

/** Waar een lijn vanuit het midden van een rechthoek (breedte w, hoogte h) richting (dx, dy) de rand raakt. */
export function rectExit(w, h, dx, dy) {
  const t = Math.min(dx ? (w / 2) / Math.abs(dx) : Infinity, dy ? (h / 2) / Math.abs(dy) : Infinity);
  return [dx * t, dy * t];
}

// Ontmoet de Oudegracht — hoofdscript van de webapp.
import { positionAt, activeHotspot, neighbour, coverRect, clampToRect, rectExit } from './route.js';
import { createMap } from './map.js';
import { createQuiz } from './quiz.js';

const $ = id => document.getElementById(id);
const UPLOADS = '../uploads/';
const RETRY_MS = 30000;
const SAIL_MS = 900;
const MAP_FRAME_MS = 40;    // meevaren: 25× per seconde, vloeiend en zuinig
const IDLE_MAP_MS = 250;    // film staat stil: zelden bijwerken
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

const video = $('video');
let lang = 'nl';
let content = null;
let strings = {};
let active = null;
let sail = null;          // { from, to, start } tijdens de vaar-animatie
let soundOn = true;
let audio = null;
let lastTouch = Date.now();
let attract = false;
let retryTimer = null;
let lastMapUpdate = 0;
let lastMapTime = -1;
let wantedLang = 'nl';  // taal die geladen moet worden, ook na een mislukte poging
let resumeAfterMore = false;   // speelde de film toen Lees meer openging?
let scrubHeld = false;         // vinger of muis op de schuifbalk: niet terugzetten tijdens het slepen

const t = (key, vars = {}) => (strings[key] ?? key).replace(/\{(\w+)\}/g, (_, k) => vars[k] ?? '');
const scrub = $('scrub');
const duration = () => video.duration || content?.route.at(-1)?.[0] || 1;

const nr = h => content.hotspots.indexOf(h) + 1;
$('map').setAttribute('role', 'group');
const map = createMap($('map'), {
  onSelect: goTo,
  label: h => t('goTo', { n: nr(h), title: h.title }),
  onFollowChange: on => { $('follow-btn').hidden = on; updateTether(); },
});
map.setAnchor(boatAnchor);
const quiz = createQuiz({
  getItems: () => content.quiz,
  t,
  onSeek: id => { const h = content.hotspots.find(x => x.id === id); if (h) goTo(h); },
  onEnd: () => showInfo(active),
});

// ---------- Laden en tekenen ----------

async function load(newLang) {
  clearTimeout(retryTimer);
  wantedLang = newLang;
  try {
    const [c, s] = await Promise.all([
      fetch(`../api/content.php?lang=${newLang}`).then(r => (r.ok ? r.json() : Promise.reject(new Error(r.status)))),
      fetch(`lang/${newLang}.json`).then(r => r.json()),
    ]);
    content = c;
    strings = s;
    lang = newLang;
    $('error').hidden = true;
    render();
    return true;
  } catch (err) {
    console.error(err);
    $('error').hidden = false;
    retryTimer = setTimeout(() => load(newLang), RETRY_MS);
    return false;
  }
}

function render() {
  document.documentElement.lang = lang;
  document.title = `${t('title')} · Het Utrechts Archief`;
  document.querySelectorAll('[data-i18n]').forEach(el => { el.textContent = t(el.dataset.i18n); });
  const [nl, en] = $('lang-btn').querySelectorAll('span');
  nl.classList.toggle('on', lang === 'nl');
  en.classList.toggle('on', lang === 'en');
  $('lang-btn').setAttribute('aria-label', t('langLabel'));
  $('prev-btn').setAttribute('aria-label', t('prev'));
  $('next-btn').setAttribute('aria-label', t('nextPlace'));
  $('compare-range').setAttribute('aria-label', t('compare'));
  $('map').setAttribute('aria-label', t('mapLabel'));   // Leaflet maakt de kaart focusbaar (pijltjes = schuiven) maar geeft geen naam
  scrub.setAttribute('aria-label', t('scrub'));
  $('move-btn').setAttribute('aria-label', t('moveFilm'));
  $('resize-btn').setAttribute('aria-label', t('resizeFilm'));
  updatePlayLabel();

  const s = content.settings;
  $('intro-title').textContent = s.intro_title;
  $('intro-text').textContent = s.intro_text;
  $('colofon-text').textContent = s.colofon_text;
  const src = UPLOADS + encodeURIComponent(s.video_file);
  if (video.getAttribute('src') !== src) video.setAttribute('src', src);

  map.setBackground({
    mode: s.map_mode, bounds: s.map_bounds, credit: s.map_credit,
    url: s.map_image ? UPLOADS + encodeURIComponent(s.map_image) : '',
  });
  map.setData(content.route, content.hotspots);
  renderStops();
  $('quiz-btn').hidden = !content.quiz.length;   // geen vragen bij zichtbare plekken: geen lege speurtocht
  active = null; // forceer opnieuw tonen in de nieuwe taal
  showInfo(null);
}

function renderStops() {
  const list = $('stops');
  list.replaceChildren();
  content.hotspots.forEach((h, i) => {
    const li = document.createElement('li');
    li.style.left = `${(h.video_time / duration()) * 100}%`;
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'stop';
    b.dataset.id = h.id;
    const dot = document.createElement('span');
    dot.className = 'dot';
    dot.textContent = i + 1;
    const name = document.createElement('span');
    name.className = 'name';
    name.textContent = h.title;
    b.append(dot, ' ', name, srOnly(t('sailThere')));
    b.addEventListener('click', () => goTo(h));
    li.append(b);
    list.append(li);
  });
}

// ---------- Film ↔ kaart ----------

function tick(now) {
  if (content) {
    let time = video.currentTime;
    if (sail) {
      const p = Math.min(1, (now - sail.start) / SAIL_MS);
      time = sail.from + (sail.to - sail.from) * (1 - (1 - p) ** 3);
      if (p === 1) sail = null;
    }
    const moved = time !== lastMapTime;
    if (sail || now - lastMapUpdate >= (moved ? MAP_FRAME_MS : IDLE_MAP_MS)) {
      map.setBoat(positionAt(content.route, time), time);
      lastMapUpdate = now;
      lastMapTime = time;
      updateTether();
    }
    $('progress').style.width = `${Math.min(100, (time / duration()) * 100)}%`;
    if (!scrubHeld) scrub.value = Math.round((video.currentTime / duration()) * 1000);
    const h = activeHotspot(content.hotspots, video.currentTime);
    if (h !== active) setActive(h);
  }
  requestAnimationFrame(tick);
}

function setActive(h) {
  active = h;
  map.setActive(h?.id);
  document.querySelectorAll('#stops .stop').forEach(b => b.setAttribute('aria-current', String(Number(b.dataset.id) === h?.id)));
  $('caption').textContent = h?.title ?? '';
  if (h) $('live').textContent = t('nowAt', { title: h.title });
  renderPin(h);
  if (!quiz.open) showInfo(h);
  playSound(h);
}

// Paneel blijft staan (kaart springt dan niet); zonder plek toont het uitleg.
function showInfo(h) {
  const panel = $('info');
  panel.hidden = false;
  $('info-title').textContent = h ? h.title : t('idleTitle');
  $('info-summary').textContent = h ? h.summary : t('idleText');
  $('more-btn').hidden = !h;
  // Eerste archieffoto van de plek in het kaartje, zodat de beelden tijdens het varen in beeld komen
  const img = $('info-img'), photo = h?.media.find(m => m.type === 'source');
  img.hidden = !photo;
  if (photo) { img.src = UPLOADS + encodeURIComponent(photo.file); img.alt = photo.alt; }
  // Web Animations API: geen geforceerde herberekening van de layout nodig
  if (!reducedMotion.matches) panel.animate([{ transform: 'translateY(15%)', opacity: 0 }, {}], { duration: 350, easing: 'ease-out' });
}

// Naam voor schermlezers = zichtbare tekst + actie (WCAG 2.5.3)
function srOnly(text) {
  const s = document.createElement('span');
  s.className = 'sr-only';
  s.textContent = `, ${text}`;
  return s;
}

// ---------- Klikbare punten in de film ----------

function renderPin(h) {
  const pins = $('pins');
  pins.replaceChildren();
  const hasPin = h && h.video_x !== null && h.video_y !== null;
  $('caption').classList.toggle('pinned', !!hasPin);
  if (!hasPin) return;
  const b = document.createElement('button');
  b.type = 'button';
  b.className = h.video_x > 60 ? 'pin flip' : 'pin'; // label naar links aan de rechterkant van het beeld
  b.dataset.x = h.video_x;
  b.dataset.y = h.video_y;
  const dot = document.createElement('span');
  dot.className = 'dot';
  dot.textContent = nr(h);
  const label = document.createElement('span');
  label.textContent = h.title;
  b.append(dot, ' ', label, srOnly(t('readMore')));
  b.addEventListener('click', () => openMore(h));
  pins.append(b);
  positionPins();
}

// Het raam toont de film (object-fit: cover, bij 4:3 valt er niets weg). Een punt komt op dezelfde
// plek in het beeld en blijft binnen het raam, zodat de bol altijd te zien en aan te tikken is.
function positionPins() {
  const w = video.clientWidth, h = video.clientHeight;
  Object.assign($('pins').style, { left: '0', top: '0', width: `${w}px`, height: `${h}px` });
  if (!video.videoWidth) return;
  const r = coverRect(w, h, video.videoWidth, video.videoHeight);
  $('pins').querySelectorAll('.pin').forEach(pin => {
    const [x, y] = clampToRect(r.left + (pin.dataset.x / 100) * r.width, r.top + (pin.dataset.y / 100) * r.height, w, h, 40);
    pin.style.left = `${x}px`;
    pin.style.top = `${y}px`;
  });
}

// ---------- Raampje en boot ----------

function stageRect(el) {
  const s = $('map').getBoundingClientRect(), r = el.getBoundingClientRect();
  return { x: r.left - s.left, y: r.top - s.top, w: r.width, h: r.height };
}

/** Waar de boot op het scherm moet staan: rechts naast het raam, of eronder op een staand scherm. */
function boatAnchor() {
  const p = stageRect(document.querySelector('.porthole'));
  const m = $('map');
  const portrait = m.clientHeight > m.clientWidth;
  return portrait
    ? { x: p.x + p.w / 2, y: Math.min(p.y + p.h + Math.max(60, m.clientHeight * 0.08), m.clientHeight * 0.7) }
    : p.x + p.w / 2 < m.clientWidth / 2
      ? { x: Math.min(p.x + p.w + Math.max(70, m.clientWidth * 0.07), m.clientWidth * 0.8), y: p.y + p.h * 0.4 }
      : { x: Math.max(p.x - Math.max(70, m.clientWidth * 0.07), m.clientWidth * 0.2), y: p.y + p.h * 0.4 };
}

/** Stippellijn van de rand van het raam naar de boot. */
function updateTether() {
  const el = $('tether');
  const b = map.boatPoint();
  const p = stageRect(document.querySelector('.porthole'));
  if (!b) { el.hidden = true; return; }
  const cx = p.x + p.w / 2, cy = p.y + p.h / 2;
  const dx = b.x - cx, dy = b.y - cy, d = Math.hypot(dx, dy);
  const [ex, ey] = rectExit(p.w + 28, p.h + 28, dx, dy);   // +28: buiten de rand en de schaduw
  const R = Math.hypot(ex, ey);
  el.hidden = d < R + 30;   // boot achter of vlak naast het raam: geen lijn
  if (el.hidden) return;
  Object.assign(el.style, {
    left: `${cx + ex}px`, top: `${cy + ey - 2}px`,
    width: `${d - R - 22}px`, transform: `rotate(${Math.atan2(dy, dx)}rad)`,
  });
}

function goTo(h) {
  map.follow();
  if (!reducedMotion.matches) sail = { from: video.currentTime, to: h.video_time, start: performance.now() };
  video.currentTime = h.video_time;
  video.play().catch(() => {});
}

function seekToFraction(clientX) {
  const r = $('track').getBoundingClientRect();
  video.currentTime = Math.max(0, Math.min(1, (clientX - r.left) / r.width)) * duration();
}

// ---------- Geluid (W1): zachte omgevingsgeluiden per plek ----------

function fade(el, to, done) {
  const step = (to - el.volume) / 15;
  let n = 0;
  const id = setInterval(() => {
    el.volume = Math.max(0, Math.min(1, el.volume + step));
    if (++n >= 15) { clearInterval(id); done?.(); }
  }, 40);
}

function playSound(h) {
  if (audio) { const old = audio; fade(old, 0, () => old.pause()); audio = null; }
  if (!soundOn || attract || !h?.sound_file) return;
  const a = new Audio(UPLOADS + encodeURIComponent(h.sound_file));
  a.loop = true;
  a.volume = 0;
  audio = a;
  a.play().then(() => { if (audio === a) fade(a, 0.6); }).catch(() => {});
}

// ---------- Lees meer + toen en nu (W7) ----------

function openMore(h = active) {
  if (!h) return;
  $('more-title').textContent = h.title;
  $('more-body').textContent = h.body;
  $('more-source').textContent = h.source_ref ? t('source', { source: h.source_ref }) : '';
  const then = h.media.find(m => m.type === 'then');
  const now = h.media.find(m => m.type === 'now');
  $('compare').hidden = !then && !now;
  $('compare').querySelector('.slider').hidden = !(then && now);
  for (const [img, m] of [[$('img-then'), then], [$('img-now'), now]]) {
    img.hidden = !m;
    if (m) { img.src = UPLOADS + encodeURIComponent(m.file); img.alt = m.alt; }
  }
  $('compare-credit').textContent = [then, now].filter(Boolean).map(m => m.credit).filter(Boolean).join(' · ');
  $('compare-range').value = 50;
  updateCompare();
  const photos = h.media.filter(m => m.type === 'source');
  $('gallery').hidden = !photos.length;
  $('gallery-list').replaceChildren(...photos.map(m => {
    const li = document.createElement('li'), fig = document.createElement('figure');
    const img = document.createElement('img'), cap = document.createElement('figcaption');
    img.src = UPLOADS + encodeURIComponent(m.file); img.alt = m.alt; img.loading = 'lazy';
    cap.textContent = m.credit;
    fig.append(img, cap); li.append(fig);
    return li;
  }));
  resumeAfterMore = !video.paused;
  video.pause(); // niet doorvaren tijdens het lezen
  $('more').showModal();
}

function updateCompare() {
  const v = $('compare-range').value;
  $('img-then').style.clipPath = $('img-now').hidden ? 'none' : `inset(0 ${100 - v}% 0 0)`;
}

// ---------- Attract-modus (M8, W8) ----------

function resetIdle() {
  lastTouch = Date.now();
  $('idle-warning').hidden = true;
}

function checkIdle() {
  if (attract || !content) return;
  const idle = (Date.now() - lastTouch) / 1000;
  const limit = content.settings.idle_timeout;
  $('idle-warning').hidden = idle < limit - 10;
  if (idle >= limit) enterAttract();
}

async function enterAttract() {
  attract = true;
  resetFilm();   // volgende bezoeker begint met de film op de standaardplek
  $('idle-warning').hidden = true;
  document.querySelectorAll('dialog[open]').forEach(d => d.close());
  quiz.stop();
  playSound(null);
  if (lang !== 'nl') await load('nl');
  video.play().catch(() => {});
  $('attract').hidden = false;
  document.body.classList.add('attract-on');
  map.follow(true); // volgende bezoeker begint weer met meevaren
}

function leaveAttract() {
  attract = false;
  $('attract').hidden = true;
  document.body.classList.remove('attract-on');
  resetIdle();
  playSound(active);
  $('intro').showModal();
}

function updatePlayLabel() {
  $('play-btn').classList.toggle('paused', video.paused);
  $('play-btn').setAttribute('aria-label', t(video.paused ? 'play' : 'pause'));
}

// ---------- Gebeurtenissen ----------

document.addEventListener('pointerdown', resetIdle, true);
document.addEventListener('keydown', resetIdle, true);
$('attract').addEventListener('pointerdown', e => { e.preventDefault(); leaveAttract(); });
setInterval(checkIdle, 1000);

document.querySelectorAll('[data-open]').forEach(b => b.addEventListener('click', () => $(b.dataset.open).showModal()));
document.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
document.querySelectorAll('dialog').forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));
$('intro').addEventListener('close', () => video.play().catch(() => {}));
$('more').addEventListener('close', () => { if (resumeAfterMore) video.play().catch(() => {}); });

$('more-btn').addEventListener('click', () => openMore());
$('compare-range').addEventListener('input', updateCompare);
$('play-btn').addEventListener('click', () => (video.paused ? video.play() : video.pause()));
video.addEventListener('play', updatePlayLabel);
video.addEventListener('pause', updatePlayLabel);
video.addEventListener('loadedmetadata', () => { positionPins(); if (content) renderStops(); });
new ResizeObserver(positionPins).observe(video);
document.addEventListener('contextmenu', e => e.preventDefault()); // lang drukken op touch opent geen menu

$('prev-btn').addEventListener('click', () => { const h = neighbour(content.hotspots, video.currentTime, -1); if (h) goTo(h); });
$('next-btn').addEventListener('click', () => { const h = neighbour(content.hotspots, video.currentTime, 1); if (h) goTo(h); });

const track = $('track');
track.addEventListener('pointerdown', e => {
  if (e.target.closest('.stop')) return;
  track.setPointerCapture(e.pointerId);
  sail = null;
  seekToFraction(e.clientX);
});
track.addEventListener('pointermove', e => { if (track.hasPointerCapture(e.pointerId)) seekToFraction(e.clientX); });

// Spoelen in de film: schuifbalk, slepen (veeg naar rechts = terug, zoals bij foto's) of scrollen
const film = document.querySelector('.film');
const seekTo = s => { sail = null; video.currentTime = Math.max(0, Math.min(duration() - 0.1, s)); };
scrub.addEventListener('input', () => seekTo((scrub.value / 1000) * duration()));
scrub.addEventListener('pointerdown', () => { scrubHeld = true; });
['pointerup', 'pointercancel', 'lostpointercapture', 'blur'].forEach(ev => scrub.addEventListener(ev, () => { scrubHeld = false; }));
// Lijst verplaatsen en groter/kleiner maken. Posities relatief aan het speelvlak.
function placeFilm(x, y, w) {
  const W = film.offsetParent.clientWidth, H = film.offsetParent.clientHeight, M = 24;   // M: ruimte voor de grepen
  const maxW = Math.min(W - 2 * M, ((H - 2 * M) * 4) / 3);
  w = Math.max(Math.min(260, maxW), Math.min(w, maxW));
  Object.assign(film.style, { width: `${w}px`, transform: 'none' });
  const left = Math.max(M, Math.min(W - film.offsetWidth - M, x));
  film.style.left = `${left}px`;
  film.style.top = `${Math.max(M, Math.min(H - film.offsetHeight - M, y))}px`;
  // infokaartje naar de kant waar de film niet staat
  document.body.classList.toggle('film-right', left + film.offsetWidth / 2 > W / 2);
  updateTether();
}
function filmBox() {
  const s = film.offsetParent.getBoundingClientRect(), r = film.getBoundingClientRect();
  return { left: r.left - s.left, top: r.top - s.top, w: r.width };
}

const narrow = matchMedia('(max-width: 600px)');   // telefoon: film is al schermbreed, niet verplaatsen
function resetFilm() { film.removeAttribute('style'); document.body.classList.remove('film-right'); }
// zelfde voorwaarde als de staande indeling in main.css
matchMedia('(max-aspect-ratio: 1/1), (max-width: 900px)').addEventListener('change', resetFilm);
let drag = null;
const capture = e => { try { film.setPointerCapture(e.pointerId); } catch { /* pointer al weg */ } };
film.addEventListener('pointerdown', e => {
  const resize = e.target.id === 'resize-btn';
  if (!narrow.matches && (resize || e.target === film || e.target.id === 'move-btn')) {   // e.target === film: de gouden lijst
    e.preventDefault();
    drag = { mode: resize ? 'resize' : 'move', x: e.clientX, y: e.clientY, ...filmBox() };
    capture(e);
    return;
  }
  if (e.target.closest('button, input')) return;   // punten en knoppen blijven gewoon tikbaar
  drag = { mode: 'scrub', x: e.clientX, t: video.currentTime, playing: !video.paused, on: false };
});
film.addEventListener('pointermove', e => {
  if (!drag) return;
  const dx = e.clientX - drag.x, dy = e.clientY - drag.y;
  if (drag.mode === 'move') return placeFilm(drag.left + dx, drag.top + dy, drag.w);
  if (drag.mode === 'resize') return placeFilm(drag.left, drag.top, drag.w + Math.max(dx, (dy * 4) / 3));
  if (!drag.on) {
    if (Math.abs(dx) < 10) return;   // klein bewegen telt als tik
    drag.on = true;
    capture(e);
    film.classList.add('scrubbing');
    video.pause();
  }
  seekTo(drag.t - (dx / film.clientWidth) * Math.min(duration(), 60));   // hele breedte = max. 1 minuut film
});
const endDrag = () => {
  if (drag?.on) { film.classList.remove('scrubbing'); if (drag.playing) video.play().catch(() => {}); }
  drag = null;
};
film.addEventListener('pointerup', endDrag);
film.addEventListener('pointercancel', endDrag);
// Toetsenbord: pijltjes op de grepen (zelfde functie zonder slepen)
$('move-btn').addEventListener('keydown', e => {
  const d = { ArrowLeft: [-30, 0], ArrowRight: [30, 0], ArrowUp: [0, -30], ArrowDown: [0, 30] }[e.key];
  if (!d) return;
  e.preventDefault();
  const b = filmBox();
  placeFilm(b.left + d[0], b.top + d[1], b.w);
});
$('resize-btn').addEventListener('keydown', e => {
  const d = { ArrowUp: 40, ArrowRight: 40, ArrowDown: -40, ArrowLeft: -40 }[e.key];
  if (!d) return;
  e.preventDefault();
  const b = filmBox();
  placeFilm(b.left, b.top, b.w + d);
});
film.addEventListener('wheel', e => { e.preventDefault(); seekTo(video.currentTime + (e.deltaY || e.deltaX) / 50); }, { passive: false });

$('quiz-btn').addEventListener('click', () => { $('info').hidden = true; quiz.start(); });
// Paneelhoogte verandert de kaartgrootte; Leaflet moet dat weten.
new ResizeObserver(() => {
  if (film.style.width) { const b = filmBox(); placeFilm(b.left, b.top, b.w); }   // verplaatste film binnen beeld houden
  map.invalidate(); positionPins(); updateTether();
}).observe($('map'));
$('follow-btn').addEventListener('click', () => map.follow());
$('sound-btn').addEventListener('click', () => {
  soundOn = !soundOn;
  $('sound-btn').setAttribute('aria-pressed', String(soundOn));
  playSound(soundOn ? active : null);
});
$('lang-btn').addEventListener('click', () => { quiz.stop(); load(lang === 'nl' ? 'en' : 'nl'); });
$('retry-btn').addEventListener('click', () => load(wantedLang));

// ---------- Start ----------

if (await load('nl')) $('intro').showModal();
requestAnimationFrame(tick);

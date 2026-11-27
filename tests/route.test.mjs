// node tests/route.test.mjs
import assert from 'node:assert/strict';
import { positionAt, trailUntil, activeHotspot, neighbour, containRect, coverRect, clampToCircle, clampToRect, rectExit } from '../src/public/js/route.js';

const route = [[0, 52.0, 5.0], [10, 52.1, 5.2], [20, 52.1, 5.4]];
assert.deepEqual(positionAt(route, -5), [52.0, 5.0], 'voor de start: eerste punt');
assert.deepEqual(positionAt(route, 99), [52.1, 5.4], 'na het einde: laatste punt');
const mid = positionAt(route, 5);
assert.ok(Math.abs(mid[0] - 52.05) < 1e-9 && Math.abs(mid[1] - 5.1) < 1e-9, 'halverwege interpoleert lineair');
assert.equal(positionAt([], 3), null, 'lege route');
assert.equal(trailUntil(route, 15).length, 3, 'spoor: twee gepasseerde punten + huidige positie');

const hs = [
  { id: 1, video_time: 10, window_before: 4, window_after: 8 },
  { id: 2, video_time: 20, window_before: 4, window_after: 8 },
];
assert.equal(activeHotspot(hs, 5), null, 'buiten venster');
assert.equal(activeHotspot(hs, 12).id, 1);
assert.equal(activeHotspot(hs, 17).id, 2, 'overlap: dichtstbijzijnde wint');
assert.equal(neighbour(hs, 10, 1).id, 2);
assert.equal(neighbour(hs, 10, -1), null);
assert.equal(neighbour(hs, 25, -1).id, 2);
assert.deepEqual(containRect(1600, 900, 4, 3), { left: 200, top: 0, width: 1200, height: 900 }, 'brede box: zwarte balken links/rechts');
assert.deepEqual(containRect(800, 900, 4, 3), { left: 0, top: 150, width: 800, height: 600 }, 'hoge box: balken boven/onder');
assert.deepEqual(coverRect(600, 600, 4, 3), { left: -100, top: 0, width: 800, height: 600 }, 'cover: randen links/rechts vallen weg');
assert.deepEqual(clampToCircle(50, 50, 50, 50, 10), [50, 50], 'midden blijft');
assert.deepEqual(clampToCircle(80, 50, 50, 50, 10), [60, 50], 'buiten de cirkel: naar de rand');
assert.deepEqual(clampToRect(-5, 50, 100, 80, 10), [10, 50], 'links buiten het beeld: naar de marge');
assert.deepEqual(clampToRect(200, 200, 100, 80, 10), [90, 70], 'rechtsonder buiten het beeld');
assert.deepEqual(rectExit(200, 100, 1, 0), [100, 0], 'naar rechts: rechterrand');
assert.deepEqual(rectExit(200, 100, 0, 1), [0, 50], 'naar beneden: onderrand');
console.log('route.test: alles goed');

<?php
// Vaarroute: koppelt filmtijd aan een plek op de kaart. Alleen voor beheerders.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$user = require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        query('DELETE FROM route_points WHERE id = ?', [(int)$_POST['id']]);
        audit('delete', 'route', (int)$_POST['id']);
        flash('Het routepunt is verwijderd.');
    } else {
        $time = number_in(post('video_time'), 0, 36000);
        $lat = number_in(post('lat'), ...UTRECHT_BOUNDS['lat']);
        $lng = number_in(post('lng'), ...UTRECHT_BOUNDS['lng']);
        if ($time === null || $lat === null || $lng === null) {
            flash('Pauzeer de film en tik op de kaart waar de boot op dat moment is. De plek moet in Utrecht liggen.', 'error');
        } else {
            // Zelfde tijd overschrijft het bestaande punt.
            query('INSERT INTO route_points (video_time, lat, lng) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE lat = VALUES(lat), lng = VALUES(lng)', [$time, $lat, $lng]);
            audit('save', 'route', (int)db()->lastInsertId());
            flash('Het routepunt is opgeslagen.');
        }
    }
    redirect('route.php');
}

$points = query('SELECT * FROM route_points ORDER BY video_time')->fetchAll();
$route = array_map(fn($p) => [(float)$p['video_time'], (float)$p['lat'], (float)$p['lng']], $points);

page_header('Vaarroute', $user);
?>
<p>De boot op de kaart beweegt tussen deze punten. Zo leg je een punt vast:</p>
<ol>
  <li>Speel de film af en pauzeer waar je de plek goed herkent.</li>
  <li>Tik op de kaart waar de boot op dat moment is.</li>
  <li>Kies "Punt opslaan". Meer punten maken de kaart nauwkeuriger.</li>
</ol>
<p class="hint">Op de kaart vaart de <strong>boot</strong> mee met de film, precies zoals in de app; de <strong>rode lijn</strong> is het stuk dat al gevaren is. Vul je een nieuw punt in, dan zie je met de <strong>blauwe stippellijn</strong> hoe de route wordt, nog voordat je opslaat.</p>

<form method="post" class="card" novalidate>
  <?= csrf_field() ?>
  <div class="picker">
    <video id="picker-video" src="../uploads/<?= e(rawurlencode(setting('video_file'))) ?>" controls muted preload="metadata"></video>
    <div id="picker-map" class="map" data-route="<?= e(json_encode($route)) ?>" data-preview="1" role="application" aria-label="Kaart: tik waar de boot nu is"></div>
  </div>
  <div class="grid">
    <div><label for="video_time">Filmtijd (seconden)</label><input id="video_time" name="video_time" inputmode="decimal"></div>
    <div><label for="lat">Breedtegraad</label><input id="lat" name="lat" inputmode="decimal"></div>
    <div><label for="lng">Lengtegraad</label><input id="lng" name="lng" inputmode="decimal"></div>
  </div>
  <button type="button" class="btn" id="use-time">Gebruik de huidige filmtijd</button>
  <button type="submit" class="btn primary">Punt opslaan</button>
</form>

<table>
  <caption>Routepunten (<?= count($points) ?>)</caption>
  <thead><tr><th scope="col">Filmtijd</th><th scope="col">Breedtegraad</th><th scope="col">Lengtegraad</th><th scope="col">Actie</th></tr></thead>
  <tbody>
  <?php foreach ($points as $p): ?>
    <tr>
      <td><?= e($p['video_time']) ?> s</td><td><?= e($p['lat']) ?></td><td><?= e($p['lng']) ?></td>
      <td>
        <form method="post" data-confirm="Dit routepunt verwijderen?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="btn small danger" name="action" value="delete">Verwijderen<span class="sr-only"> punt op <?= e($p['video_time']) ?> seconden</span></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<link rel="stylesheet" href="../public/vendor/leaflet/leaflet.css">
<script src="../public/vendor/leaflet/leaflet.js"></script>
<?php page_footer();

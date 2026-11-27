<?php
// Algemene instellingen: film, achtergrond van de kaart, attract-modus, teksten. Alleen voor beheerders.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$user = require_login('admin');

$texts = ['intro_title' => ['Titel van het introvenster', 120], 'intro_text' => ['Tekst van het introvenster', 1000], 'colofon_text' => ['Tekst van "Over deze app"', 2000]];
$langs = ['nl' => 'Nederlands', 'en' => 'Engels'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $idle = number_in(post('idle_timeout'), 20, 900);
    if ($idle === null) $errors['idle_timeout'] = 'Kies een tijd tussen 20 en 900 seconden.';
    foreach ($texts as $k => [$label, $max]) {
        foreach ($langs as $l => $name) {
            $v = post("{$k}_{$l}");
            if (($l === 'nl' && $v === '') || mb_strlen($v) > $max) $errors["{$k}_{$l}"] = "$label ($name): verplicht in het Nederlands, max. $max tekens.";
        }
    }

    // Achtergrond van de kaart: OpenStreetMap of een eigen afbeelding (bijv. een historische kaart).
    $mapMode = ($_POST['map_mode'] ?? '') === 'image' ? 'image' : 'osm';
    $mapCredit = post('map_credit');
    if (mb_strlen($mapCredit) > 250) $errors['map_credit'] = 'Maximaal 250 tekens.';
    $bounds = json_decode(post('map_bounds'), true);
    $boundsOk = is_array($bounds) && count($bounds) === 2
        && is_numeric($bounds[0][0] ?? null) && is_numeric($bounds[0][1] ?? null) && is_numeric($bounds[1][0] ?? null) && is_numeric($bounds[1][1] ?? null)
        && $bounds[0][0] < $bounds[1][0] && $bounds[0][1] < $bounds[1][1]
        && $bounds[0][0] > 51.9 && $bounds[1][0] < 52.3 && $bounds[0][1] > 4.8 && $bounds[1][1] < 5.5;   // ruim rond Utrecht
    if (post('map_bounds') !== '' && !$boundsOk) $errors['map_image'] = 'De plaats van de afbeelding klopt niet. Sleep de twee hoeken opnieuw.';

    [$video, $err] = $errors ? [null, ''] : handle_upload('video', 'video');
    if ($err) $errors['video'] = $err;
    [$mapImage, $err] = $errors ? [null, ''] : handle_upload('map_image', 'image');
    if ($err) $errors['map_image'] = $err;
    if (!$errors && $mapMode === 'image' && !$mapImage && setting('map_image') === '') {
        $errors['map_image'] = 'Upload eerst een afbeelding, of kies OpenStreetMap.';
    }
    if ($errors) { delete_upload($video); delete_upload($mapImage); }

    if (!$errors) {
        save_setting('idle_timeout', '', (string)(int)$idle);
        foreach ($texts as $k => $_) foreach ($langs as $l => $__) save_setting($k, $l, post("{$k}_{$l}"));
        if ($video) {
            $old = setting('video_file');
            save_setting('video_file', '', $video);
            if ($old !== 'film-1929.mp4') delete_upload($old); // voorbeeldfilm uit de repository laten staan
        }
        if ($mapImage) {
            delete_upload(setting('map_image'));
            save_setting('map_image', '', $mapImage);
        }
        save_setting('map_mode', '', $mapMode);
        save_setting('map_credit', '', $mapCredit);
        if ($boundsOk) {
            save_setting('map_bounds', '', json_encode([[(float)$bounds[0][0], (float)$bounds[0][1]], [(float)$bounds[1][0], (float)$bounds[1][1]]]));
        } elseif ($mapImage) {
            // Nieuwe afbeelding zonder plaats: eerst over de vaarroute leggen; daarna hoeken verslepen.
            $r = query('SELECT MIN(lat) s, MIN(lng) w, MAX(lat) n, MAX(lng) e FROM route_points')->fetch();
            $pl = ($r['n'] - $r['s']) * .3 ?: .005; $pw = ($r['e'] - $r['w']) * .3 ?: .005;
            save_setting('map_bounds', '', json_encode([[$r['s'] - $pl, $r['w'] - $pw], [$r['n'] + $pl, $r['e'] + $pw]]));
        }
        audit('update', 'settings');
        flash($mapImage ? 'Opgeslagen. Leg de afbeelding nu goed op de kaart door de twee hoeken te verslepen, en sla opnieuw op.' : 'De instellingen zijn opgeslagen.');
        redirect('settings.php');
    }
}

$value = fn(string $k, string $l = '') => $_SERVER['REQUEST_METHOD'] === 'POST' ? post($l ? "{$k}_{$l}" : $k) : setting($k, $l);

page_header('Instellingen', $user);
?>
<?php if ($errors): ?><p class="flash error" role="alert">Controleer de gemarkeerde velden.</p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card" novalidate>
  <?= csrf_field() ?>
  <fieldset>
    <legend>Film</legend>
    <p>Huidige film: <code><?= e(setting('video_file')) ?></code></p>
    <label for="video">Nieuwe film uploaden <span class="hint">(MP4, H.264, max. <?= (int)config('max_upload_mb') ?> MB)</span></label>
    <input type="file" id="video" name="video" accept="video/mp4"<?= invalid($errors, 'video') ?>>
    <?= field_error($errors, 'video') ?>
    <p class="hint">Na een nieuwe film moet je de vaarroute en de filmtijden van de hotspots controleren.</p>
  </fieldset>
  <fieldset id="achtergrond">
    <legend>Achtergrond van de kaart</legend>
    <?php $mode = $value('map_mode') ?: 'osm'; ?>
    <label class="check"><input type="radio" name="map_mode" value="osm"<?= $mode === 'osm' ? ' checked' : '' ?>> OpenStreetMap <span class="hint">(huidige kaart, altijd actueel)</span></label>
    <label class="check"><input type="radio" name="map_mode" value="image"<?= $mode === 'image' ? ' checked' : '' ?>> Eigen afbeelding <span class="hint">(bijvoorbeeld een historische kaart of luchtfoto)</span></label>

    <label for="map_image">Afbeelding uploaden <span class="hint">(JPG, PNG of WebP; liefst noord boven)</span></label>
    <input type="file" id="map_image" name="map_image" accept="image/jpeg,image/png,image/webp"<?= invalid($errors, 'map_image') ?>>
    <?= field_error($errors, 'map_image') ?>
    <label for="map_credit">Bron van de afbeelding <span class="hint">(komt rechtsonder op de kaart)</span></label>
    <input id="map_credit" name="map_credit" maxlength="250" value="<?= e($value('map_credit')) ?>"<?= invalid($errors, 'map_credit') ?>>
    <?= field_error($errors, 'map_credit') ?>

    <h3>Afbeelding op de kaart leggen</h3>
    <p class="hint">Sleep de twee gouden hoeken tot de straten en grachten op de afbeelding over de huidige kaart vallen. Gebruik het schuifje om door de afbeelding heen te kijken. De hotspots en de vaarroute blijven op hun plek.</p>
    <div id="bg-map" class="map" role="application" aria-label="Kaart om de afbeelding te plaatsen"
         data-image="<?= setting('map_image') !== '' ? e('../uploads/' . rawurlencode(setting('map_image'))) : '' ?>"
         data-bounds="<?= e(setting('map_bounds')) ?>"
         data-route="<?= e(json_encode(query('SELECT video_time, lat, lng FROM route_points ORDER BY video_time')->fetchAll(PDO::FETCH_NUM))) ?>"></div>
    <label for="bg-opacity">Doorzichtigheid tijdens het plaatsen</label>
    <input type="range" id="bg-opacity" min="10" max="100" value="60">
    <input type="hidden" name="map_bounds" id="map_bounds" value="<?= e(setting('map_bounds')) ?>">
  </fieldset>
  <fieldset>
    <legend>Attract-modus</legend>
    <label for="idle_timeout">Na hoeveel seconden zonder aanraking begint de app opnieuw?</label>
    <input id="idle_timeout" name="idle_timeout" type="number" min="20" max="900" value="<?= e($value('idle_timeout')) ?>"<?= invalid($errors, 'idle_timeout') ?>>
    <?= field_error($errors, 'idle_timeout') ?>
  </fieldset>
  <?php foreach ($langs as $l => $name): ?>
  <fieldset>
    <legend>Teksten in het <?= $name ?></legend>
    <?php foreach ($texts as $k => [$label, $max]): $f = "{$k}_{$l}"; ?>
      <label for="<?= $f ?>"><?= $label ?></label>
      <?php if ($k === 'intro_title'): ?>
        <input id="<?= $f ?>" name="<?= $f ?>" maxlength="<?= $max ?>" value="<?= e($value($k, $l)) ?>"<?= invalid($errors, $f) ?>>
      <?php else: ?>
        <textarea id="<?= $f ?>" name="<?= $f ?>" rows="4" maxlength="<?= $max ?>"<?= invalid($errors, $f) ?>><?= e($value($k, $l)) ?></textarea>
      <?php endif; ?>
      <?= field_error($errors, $f) ?>
    <?php endforeach; ?>
  </fieldset>
  <?php endforeach; ?>
  <button type="submit" class="btn primary">Opslaan</button>
</form>
<link rel="stylesheet" href="../public/vendor/leaflet/leaflet.css">
<script src="../public/vendor/leaflet/leaflet.js"></script>
<?php page_footer();

<?php
// Hotspot aanmaken of wijzigen: plek, filmtijd, teksten NL/EN, geluid en foto's.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$user = require_login();

$id = (int)($_GET['id'] ?? 0);
$hotspot = $id ? query('SELECT * FROM hotspots WHERE id = ?', [$id])->fetch() : null;
if ($id && !$hotspot) { flash('Deze hotspot bestaat niet (meer).', 'error'); redirect('index.php'); }

$tr = ['nl' => [], 'en' => []];
if ($id) foreach (query('SELECT * FROM hotspot_translations WHERE hotspot_id = ?', [$id]) as $row) $tr[$row['lang']] = $row;
$errors = [];
$langs = ['nl' => 'Nederlands', 'en' => 'Engels'];
$fields = ['title' => 120, 'summary' => 250, 'body' => 5000, 'source_ref' => 250];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'add_media' && $id) {
        $alt = post('alt_nl');
        $type = in_array($_POST['type'] ?? '', ['then', 'now', 'source'], true) ? $_POST['type'] : 'then';
        if ($alt === '') $errors['alt_nl'] = 'Beschrijf wat er op de foto staat (alt-tekst). Dat is nodig voor bezoekers die slecht zien.';
        [$file, $err] = $alt === '' ? [null, ''] : handle_upload('media', 'image');
        if ($err) $errors['media'] = $err;
        elseif (!$file && !$errors) $errors['media'] = 'Kies een foto.';
        if (!$errors) {
            query('INSERT INTO hotspot_media (hotspot_id, type, file, alt_nl, alt_en, credit) VALUES (?, ?, ?, ?, ?, ?)',
                [$id, $type, $file, mb_substr($alt, 0, 250), mb_substr(post('alt_en'), 0, 250), mb_substr(post('credit'), 0, 250)]);
            audit('create', 'media', (int)db()->lastInsertId());
            flash('De foto is toegevoegd.');
            redirect("hotspot-edit.php?id=$id#media");
        }
    } elseif ($action === 'delete_media' && $id) {
        $mid = (int)($_POST['media_id'] ?? 0);
        $file = query('SELECT file FROM hotspot_media WHERE id = ? AND hotspot_id = ?', [$mid, $id])->fetchColumn();
        if ($file !== false) {
            query('DELETE FROM hotspot_media WHERE id = ?', [$mid]);
            delete_upload($file);
            audit('delete', 'media', $mid);
            flash('De foto is verwijderd.');
        }
        redirect("hotspot-edit.php?id=$id#media");
    } else {
        // Plek en tijd
        $lat = number_in(post('lat'), ...UTRECHT_BOUNDS['lat']);
        $lng = number_in(post('lng'), ...UTRECHT_BOUNDS['lng']);
        $time = number_in(post('video_time'), 0, 36000);
        $before = number_in(post('window_before'), 0, 120);
        $after = number_in(post('window_after'), 0, 120);
        if ($lat === null || $lng === null) $errors['lat'] = 'Tik op de kaart om de plek te kiezen. De plek moet in de binnenstad van Utrecht liggen.';
        if ($time === null) $errors['video_time'] = 'Vul de filmtijd in seconden in (bijvoorbeeld 45).';
        if ($before === null) $errors['window_before'] = 'Vul een getal tussen 0 en 120 in.';
        if ($after === null) $errors['window_after'] = 'Vul een getal tussen 0 en 120 in.';
        // Punt in de film is optioneel: allebei leeg, of allebei 0–100 (%).
        $vx = post('video_x') === '' ? null : number_in(post('video_x'), 0, 100);
        $vy = post('video_y') === '' ? null : number_in(post('video_y'), 0, 100);
        if (($vx === null) !== ($vy === null) || (post('video_x') !== '' && $vx === null) || (post('video_y') !== '' && $vy === null)) {
            $errors['video_x'] = 'Tik in de film om het punt te kiezen, of maak beide velden leeg voor geen punt.';
        }

        // Teksten: NL verplicht; EN optioneel, maar als je begint dan compleet.
        $input = [];
        foreach ($langs as $l => $name) {
            foreach ($fields as $f => $max) {
                $input[$l][$f] = post("{$l}_{$f}");
                if (mb_strlen($input[$l][$f]) > $max) $errors["{$l}_{$f}"] = "Maximaal $max tekens.";
            }
            $filled = array_filter([$input[$l]['title'], $input[$l]['summary'], $input[$l]['body']], 'strlen');
            if ($l === 'nl' || $filled) {
                foreach (['title' => 'een titel', 'summary' => 'een korte tekst', 'body' => 'een lange tekst'] as $f => $label) {
                    if ($input[$l][$f] === '') $errors["{$l}_{$f}"] = "Vul $label in ($name).";
                }
            }
        }
        $tr = ['nl' => $input['nl'], 'en' => $input['en']];

        [$sound, $err] = handle_upload('sound', 'audio');
        if ($err) $errors['sound'] = $err;

        if ($errors) {
            delete_upload($sound);
            $hotspot = array_merge($hotspot ?: [], ['lat' => post('lat'), 'lng' => post('lng'), 'video_time' => post('video_time'),
                'window_before' => post('window_before'), 'window_after' => post('window_after'), 'is_published' => isset($_POST['is_published']),
                'video_x' => post('video_x'), 'video_y' => post('video_y')]);
        } else {
            $old_sound = $hotspot['sound_file'] ?? null;
            $new_sound = $sound ?? (isset($_POST['remove_sound']) ? null : $old_sound);
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $input['nl']['title']) ?: 'plek')), '-');
            $published = isset($_POST['is_published']) ? 1 : 0;

            db()->beginTransaction();
            if ($id) {
                query('UPDATE hotspots SET lat=?, lng=?, video_time=?, video_x=?, video_y=?, window_before=?, window_after=?, sound_file=?, is_published=? WHERE id=?',
                    [$lat, $lng, $time, $vx, $vy, $before, $after, $new_sound, $published, $id]);
            } else {
                $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 4); // slug is uniek
                query('INSERT INTO hotspots (slug, lat, lng, video_time, video_x, video_y, window_before, window_after, sound_file, is_published) VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [$slug, $lat, $lng, $time, $vx, $vy, $before, $after, $new_sound, $published]);
                $id = (int)db()->lastInsertId();
            }
            foreach ($langs as $l => $_) {
                if ($input[$l]['title'] === '') {
                    query('DELETE FROM hotspot_translations WHERE hotspot_id = ? AND lang = ?', [$id, $l]);
                    continue;
                }
                query('REPLACE INTO hotspot_translations (hotspot_id, lang, title, summary, body, source_ref) VALUES (?,?,?,?,?,?)',
                    [$id, $l, $input[$l]['title'], $input[$l]['summary'], $input[$l]['body'], $input[$l]['source_ref']]);
            }
            db()->commit();
            if ($old_sound && $old_sound !== $new_sound) delete_upload($old_sound);
            audit($hotspot ? 'update' : 'create', 'hotspot', $id);
            flash('De hotspot is opgeslagen.');
            redirect("hotspot-edit.php?id=$id");
        }
    }
}

$h = $hotspot ?: ['video_x' => '', 'video_y' => '', 'lat' => '', 'lng' => '', 'video_time' => '', 'window_before' => 4, 'window_after' => 8, 'is_published' => 1, 'sound_file' => null];
$media = $id ? query('SELECT * FROM hotspot_media WHERE hotspot_id = ? ORDER BY sort_order, id', [$id])->fetchAll() : [];
$route = query('SELECT video_time, lat, lng FROM route_points ORDER BY video_time')->fetchAll(PDO::FETCH_NUM);
$typeLabels = ['then' => 'Toen (1929)', 'now' => 'Nu', 'source' => 'Archiefbron'];

page_header($id ? 'Hotspot bewerken: ' . ($tr['nl']['title'] ?? '') : 'Nieuwe hotspot', $user);
?>
<p><a href="index.php">← Terug naar alle hotspots</a></p>
<?php if ($errors): ?>
  <div class="flash error" role="alert" tabindex="-1" id="error-summary">
    <p>Er ging iets mis. Controleer de gemarkeerde velden:</p>
    <ul><?php foreach ($errors as $f => $msg): ?><li><a href="#<?= e($f) ?>"><?= e($msg) ?></a></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">

  <fieldset>
    <legend>1. Waar en wanneer</legend>
    <div class="picker">
      <div>
        <div class="video-pick">
          <video id="picker-video" src="../uploads/<?= e(rawurlencode(setting('video_file'))) ?>" controls muted preload="metadata"></video>
          <div id="video-overlay" class="video-overlay" aria-hidden="true"><span id="video-marker" class="video-marker" hidden></span></div>
        </div>
        <p class="hint">Pauzeer de film en tik in het beeld om het klikbare punt in de film te plaatsen.</p>
        <button type="button" class="btn" id="use-time">Gebruik de huidige filmtijd</button>
        <button type="button" class="btn" id="clear-point">Geen punt in de film</button>
      </div>
      <div>
        <div id="picker-map" class="map" data-route="<?= e(json_encode($route)) ?>" role="application" aria-label="Kaart: tik om de plek van de hotspot te kiezen"></div>
        <p class="hint">Tik op de kaart om de plek te kiezen. Je kunt de coördinaten ook zelf invullen.</p>
      </div>
    </div>
    <div class="grid">
      <div>
        <label for="lat">Breedtegraad</label>
        <input id="lat" name="lat" inputmode="decimal" value="<?= e((string)$h['lat']) ?>"<?= invalid($errors, 'lat') ?>>
        <?= field_error($errors, 'lat') ?>
      </div>
      <div>
        <label for="lng">Lengtegraad</label>
        <input id="lng" name="lng" inputmode="decimal" value="<?= e((string)$h['lng']) ?>"<?= invalid($errors, 'lat') ?>>
      </div>
      <div>
        <label for="video_time">Filmtijd (seconden)</label>
        <input id="video_time" name="video_time" inputmode="decimal" value="<?= e((string)$h['video_time']) ?>"<?= invalid($errors, 'video_time') ?>>
        <?= field_error($errors, 'video_time') ?>
      </div>
      <div>
        <label for="video_x">Punt in film: van links (%)</label>
        <input id="video_x" name="video_x" inputmode="decimal" value="<?= e((string)($h['video_x'] ?? '')) ?>"<?= invalid($errors, 'video_x') ?>>
        <?= field_error($errors, 'video_x') ?>
      </div>
      <div>
        <label for="video_y">Punt in film: van boven (%)</label>
        <input id="video_y" name="video_y" inputmode="decimal" value="<?= e((string)($h['video_y'] ?? '')) ?>"<?= invalid($errors, 'video_x') ?>>
      </div>
      <div>
        <label for="window_before">Seconden vooraf tonen</label>
        <p class="hint" id="window-hint">Bepaalt hoe lang de plek in beeld is: het punt in de film, de tekst onder de kaart, het geluid en de rode marker. Standaard 4 seconden vóór en 8 seconden ná de filmtijd, dus 12 seconden.</p>
        <input id="window_before" name="window_before" inputmode="decimal" value="<?= e((string)$h['window_before']) ?>"<?= invalid($errors, 'window_before') ?>>
        <?= field_error($errors, 'window_before') ?>
      </div>
      <div>
        <label for="window_after">Seconden erna tonen</label>
        <input id="window_after" name="window_after" inputmode="decimal" value="<?= e((string)$h['window_after']) ?>"<?= invalid($errors, 'window_after') ?>>
        <?= field_error($errors, 'window_after') ?>
      </div>
    </div>
  </fieldset>

  <?php foreach ($langs as $l => $name): $t = $tr[$l]; ?>
  <fieldset>
    <legend>2<?= $l === 'nl' ? 'a' : 'b' ?>. Teksten in het <?= $name ?><?= $l === 'en' ? ' (optioneel)' : '' ?></legend>
    <?php if ($l === 'en'): ?><p class="hint">Laat je dit leeg, dan ziet een Engelstalige bezoeker de Nederlandse tekst.</p><?php endif; ?>
    <label for="<?= $l ?>_title">Titel</label>
    <input id="<?= $l ?>_title" name="<?= $l ?>_title" maxlength="120" value="<?= e($t['title'] ?? '') ?>"<?= invalid($errors, "{$l}_title") ?>>
    <?= field_error($errors, "{$l}_title") ?>
    <label for="<?= $l ?>_summary">Korte tekst <span class="hint">(voor iedereen, max. 250 tekens, taalniveau B1)</span></label>
    <textarea id="<?= $l ?>_summary" name="<?= $l ?>_summary" rows="2" maxlength="250" data-count<?= invalid($errors, "{$l}_summary") ?>><?= e($t['summary'] ?? '') ?></textarea>
    <?= field_error($errors, "{$l}_summary") ?>
    <label for="<?= $l ?>_body">Lange tekst <span class="hint">(achter de knop "Lees meer")</span></label>
    <textarea id="<?= $l ?>_body" name="<?= $l ?>_body" rows="6"<?= invalid($errors, "{$l}_body") ?>><?= e($t['body'] ?? '') ?></textarea>
    <?= field_error($errors, "{$l}_body") ?>
    <label for="<?= $l ?>_source_ref">Bron <span class="hint">(bijv. catalogusnummer)</span></label>
    <input id="<?= $l ?>_source_ref" name="<?= $l ?>_source_ref" maxlength="250" value="<?= e($t['source_ref'] ?? '') ?>"<?= invalid($errors, "{$l}_source_ref") ?>>
    <?= field_error($errors, "{$l}_source_ref") ?>
  </fieldset>
  <?php endforeach; ?>

  <fieldset>
    <legend>3. Geluid en zichtbaarheid</legend>
    <?php if ($h['sound_file']): ?>
      <p>Huidig geluid: <audio controls src="../uploads/<?= e(rawurlencode($h['sound_file'])) ?>"></audio></p>
      <label class="check"><input type="checkbox" name="remove_sound"> Geluid verwijderen</label>
    <?php endif; ?>
    <label for="sound">Omgevingsgeluid <span class="hint">(MP3 of OGG, geen muziek)</span></label>
    <input type="file" id="sound" name="sound" accept="audio/mpeg,audio/ogg"<?= invalid($errors, 'sound') ?>>
    <?= field_error($errors, 'sound') ?>
    <label class="check"><input type="checkbox" name="is_published" <?= $h['is_published'] ? 'checked' : '' ?>> Zichtbaar in de app</label>
  </fieldset>

  <button type="submit" class="btn primary">Opslaan</button>
</form>

<?php if ($id): ?>
<section class="card" id="media" aria-labelledby="media-title">
  <h2 id="media-title">Foto's</h2>
  <p><strong>Archiefbron:</strong> foto's uit de beeldbank. De eerste staat in het kaartje tijdens het varen, alle foto's staan bij "Lees meer". Zet de beste foto bovenaan door hem als eerste toe te voegen.</p>
  <p><strong>Toen (1929) en Nu:</strong> voeg van allebei één foto toe, dan kan de bezoeker ze met een schuifje vergelijken.</p>
  <?php if ($media): ?>
  <ul class="media-list">
    <?php foreach ($media as $m): ?>
      <li>
        <img src="../uploads/<?= e(rawurlencode($m['file'])) ?>" alt="<?= e($m['alt_nl']) ?>" width="160">
        <div>
          <strong><?= $typeLabels[$m['type']] ?></strong>
          <p><?= e($m['alt_nl']) ?><?= $m['credit'] ? ' · ' . e($m['credit']) : '' ?></p>
          <form method="post" data-confirm="Deze foto verwijderen?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete_media"><input type="hidden" name="media_id" value="<?= (int)$m['id'] ?>">
            <button class="btn small danger">Verwijderen</button>
          </form>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <form method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="add_media">
    <div class="grid">
      <div>
        <label for="media">Foto <span class="hint">(JPG, PNG of WebP)</span></label>
        <input type="file" id="media" name="media" accept="image/jpeg,image/png,image/webp"<?= invalid($errors, 'media') ?>>
        <?= field_error($errors, 'media') ?>
      </div>
      <div>
        <label for="type">Soort</label>
        <select id="type" name="type"><?php foreach ($typeLabels as $v => $lbl): ?><option value="<?= $v ?>"><?= $lbl ?></option><?php endforeach; ?></select>
      </div>
    </div>
    <label for="alt_nl">Wat staat er op de foto? (Nederlands, verplicht)</label>
    <input id="alt_nl" name="alt_nl" maxlength="250" value="<?= e(post('alt_nl')) ?>"<?= invalid($errors, 'alt_nl') ?>>
    <?= field_error($errors, 'alt_nl') ?>
    <label for="alt_en">Wat staat er op de foto? (Engels)</label>
    <input id="alt_en" name="alt_en" maxlength="250" value="<?= e(post('alt_en')) ?>">
    <label for="credit">Maker of bron</label>
    <input id="credit" name="credit" maxlength="250" value="<?= e(post('credit')) ?>">
    <button type="submit" class="btn">Foto toevoegen</button>
  </form>
</section>
<?php endif; ?>

<link rel="stylesheet" href="../public/vendor/leaflet/leaflet.css">
<script src="../public/vendor/leaflet/leaflet.js"></script>
<?php page_footer();

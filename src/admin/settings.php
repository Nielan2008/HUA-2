<?php
// Algemene instellingen: film, attract-modus, intro- en colofontekst. Alleen voor beheerders.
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
    [$video, $err] = $errors ? [null, ''] : handle_upload('video', 'video');
    if ($err) $errors['video'] = $err;

    if (!$errors) {
        save_setting('idle_timeout', '', (string)(int)$idle);
        foreach ($texts as $k => $_) foreach ($langs as $l => $__) save_setting($k, $l, post("{$k}_{$l}"));
        if ($video) {
            $old = setting('video_file');
            save_setting('video_file', '', $video);
            if ($old !== 'film-1929.mp4') delete_upload($old); // voorbeeldfilm uit de repository laten staan
        }
        audit('update', 'settings');
        flash('De instellingen zijn opgeslagen.');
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
<?php page_footer();

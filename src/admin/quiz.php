<?php
// Speurtocht: zoekopdrachten en meerkeuzevragen bij hotspots.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$user = require_login();

$id = (int)($_GET['id'] ?? 0);
$errors = [];
$langs = ['nl' => 'Nederlands', 'en' => 'Engels'];
$item = ['hotspot_id' => 0, 'type' => 'find', 'correct_answer' => 0];
$tr = ['nl' => ['question' => '', 'options' => '', 'feedback' => ''], 'en' => ['question' => '', 'options' => '', 'feedback' => '']];

if ($id) {
    $item = query('SELECT * FROM quiz_items WHERE id = ?', [$id])->fetch();
    if (!$item) { flash('Deze vraag bestaat niet (meer).', 'error'); redirect('quiz.php'); }
    foreach (query('SELECT * FROM quiz_item_translations WHERE quiz_item_id = ?', [$id]) as $r) {
        $tr[$r['lang']] = ['question' => $r['question'], 'options' => implode("\n", json_decode($r['options_json'], true) ?: []), 'feedback' => $r['feedback']];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $del = (int)$_POST['id'];
        query('DELETE FROM quiz_items WHERE id = ?', [$del]);
        audit('delete', 'quiz', $del);
        flash('De vraag is verwijderd.');
        redirect('quiz.php');
    }

    $item = [
        'hotspot_id' => (int)($_POST['hotspot_id'] ?? 0),
        'type' => ($_POST['type'] ?? '') === 'choice' ? 'choice' : 'find',
        'correct_answer' => max(0, (int)($_POST['correct_answer'] ?? 1) - 1),
    ];
    if ($item['type'] === 'find') $item['correct_answer'] = 0;   // zoekopdracht heeft geen antwoordnummer
    if (!query('SELECT 1 FROM hotspots WHERE id = ?', [$item['hotspot_id']])->fetchColumn()) $errors['hotspot_id'] = 'Kies bij welke plek de vraag hoort.';

    $options = [];
    foreach ($langs as $l => $name) {
        $tr[$l] = ['question' => post("{$l}_question"), 'options' => post("{$l}_options"), 'feedback' => post("{$l}_feedback")];
        $options[$l] = array_values(array_filter(array_map('trim', explode("\n", $tr[$l]['options'])), 'strlen'));
        if ($l === 'en' && $tr['en']['question'] === '') continue;
        if ($tr[$l]['question'] === '' || mb_strlen($tr[$l]['question']) > 250) $errors["{$l}_question"] = "Vul een vraag of opdracht in ($name, max. 250 tekens).";
        if ($item['type'] === 'choice') {
            if (count($options[$l]) < 2) $errors["{$l}_options"] = "Vul minstens twee antwoorden in, elk op een eigen regel ($name).";
            elseif ($item['correct_answer'] >= count($options[$l])) $errors['correct_answer'] = 'Het nummer van het goede antwoord bestaat niet.';
        }
    }

    if (!$errors) {
        db()->beginTransaction();
        if ($id) {
            query('UPDATE quiz_items SET hotspot_id = ?, type = ?, correct_answer = ? WHERE id = ?', [$item['hotspot_id'], $item['type'], $item['correct_answer'], $id]);
        } else {
            query('INSERT INTO quiz_items (hotspot_id, type, correct_answer) VALUES (?, ?, ?)', [$item['hotspot_id'], $item['type'], $item['correct_answer']]);
            $id = (int)db()->lastInsertId();
        }
        query('DELETE FROM quiz_item_translations WHERE quiz_item_id = ?', [$id]);
        foreach ($langs as $l => $_) {
            if ($tr[$l]['question'] === '') continue;
            $opts = $item['type'] === 'choice' ? $options[$l] : [];
            query('INSERT INTO quiz_item_translations (quiz_item_id, lang, question, options_json, feedback) VALUES (?, ?, ?, ?, ?)',
                [$id, $l, $tr[$l]['question'], json_encode($opts, JSON_UNESCAPED_UNICODE), mb_substr($tr[$l]['feedback'], 0, 250)]);
        }
        db()->commit();
        audit('save', 'quiz', $id);
        flash('De vraag is opgeslagen.');
        redirect('quiz.php');
    }
}

$hotspots = query("SELECT h.id, t.title FROM hotspots h JOIN hotspot_translations t ON t.hotspot_id = h.id AND t.lang = 'nl' ORDER BY h.video_time")->fetchAll();
$items = query(
    "SELECT q.id, q.type, t.question, ht.title FROM quiz_items q
     JOIN hotspots h ON h.id = q.hotspot_id
     LEFT JOIN quiz_item_translations t ON t.quiz_item_id = q.id AND t.lang = 'nl'
     LEFT JOIN hotspot_translations ht ON ht.hotspot_id = h.id AND ht.lang = 'nl'
     ORDER BY h.video_time, q.id"
)->fetchAll();

page_header('Speurtocht', $user);
?>
<p>Kinderen krijgen deze vragen op volgorde van de film. De film springt naar de plek waar de vraag bij hoort.</p>

<table>
  <caption class="sr-only">Alle vragen</caption>
  <thead><tr><th scope="col">Plek</th><th scope="col">Soort</th><th scope="col">Vraag</th><th scope="col">Acties</th></tr></thead>
  <tbody>
  <?php foreach ($items as $q): ?>
    <tr>
      <td><?= e($q['title']) ?></td>
      <td><?= $q['type'] === 'choice' ? 'Meerkeuze' : 'Zoekopdracht' ?></td>
      <td><?= e($q['question']) ?></td>
      <td class="actions">
        <a class="btn small" href="quiz.php?id=<?= (int)$q['id'] ?>#form">Bewerken</a>
        <form method="post" data-confirm="Deze vraag verwijderen?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
          <button class="btn small danger" name="action" value="delete">Verwijderen</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="4">Er zijn nog geen vragen.</td></tr><?php endif; ?>
  </tbody>
</table>

<form method="post" class="card" id="form" novalidate action="quiz.php<?= $id ? "?id=$id" : '' ?>">
  <h2><?= $id ? 'Vraag bewerken' : 'Nieuwe vraag' ?></h2>
  <?php if ($errors): ?><p class="flash error" role="alert">Controleer de gemarkeerde velden.</p><?php endif; ?>
  <?= csrf_field() ?>
  <div class="grid">
    <div>
      <label for="hotspot_id">Bij welke plek?</label>
      <select id="hotspot_id" name="hotspot_id"<?= invalid($errors, 'hotspot_id') ?>>
        <option value="">Kies een plek</option>
        <?php foreach ($hotspots as $h): ?><option value="<?= (int)$h['id'] ?>"<?= (int)$item['hotspot_id'] === (int)$h['id'] ? ' selected' : '' ?>><?= e($h['title']) ?></option><?php endforeach; ?>
      </select>
      <?= field_error($errors, 'hotspot_id') ?>
    </div>
    <div>
      <label for="type">Soort vraag</label>
      <select id="type" name="type">
        <option value="find"<?= $item['type'] === 'find' ? ' selected' : '' ?>>Zoekopdracht (knop "Gevonden!")</option>
        <option value="choice"<?= $item['type'] === 'choice' ? ' selected' : '' ?>>Meerkeuze</option>
      </select>
    </div>
    <div>
      <label for="correct_answer">Nummer van het goede antwoord <span class="hint">(alleen meerkeuze)</span></label>
      <input id="correct_answer" name="correct_answer" type="number" min="1" value="<?= (int)$item['correct_answer'] + 1 ?>"<?= invalid($errors, 'correct_answer') ?>>
      <?= field_error($errors, 'correct_answer') ?>
    </div>
  </div>
  <?php foreach ($langs as $l => $name): ?>
  <fieldset>
    <legend><?= $name ?><?= $l === 'en' ? ' (optioneel)' : '' ?></legend>
    <label for="<?= $l ?>_question">Vraag of opdracht</label>
    <input id="<?= $l ?>_question" name="<?= $l ?>_question" maxlength="250" value="<?= e($tr[$l]['question']) ?>"<?= invalid($errors, "{$l}_question") ?>>
    <?= field_error($errors, "{$l}_question") ?>
    <label for="<?= $l ?>_options">Antwoorden <span class="hint">(één per regel, alleen meerkeuze)</span></label>
    <textarea id="<?= $l ?>_options" name="<?= $l ?>_options" rows="3"<?= invalid($errors, "{$l}_options") ?>><?= e($tr[$l]['options']) ?></textarea>
    <?= field_error($errors, "{$l}_options") ?>
    <label for="<?= $l ?>_feedback">Reactie bij goed antwoord</label>
    <input id="<?= $l ?>_feedback" name="<?= $l ?>_feedback" maxlength="250" value="<?= e($tr[$l]['feedback']) ?>">
  </fieldset>
  <?php endforeach; ?>
  <button type="submit" class="btn primary">Opslaan</button>
  <?php if ($id): ?><a href="quiz.php" class="btn">Annuleren</a><?php endif; ?>
</form>
<?php page_footer();

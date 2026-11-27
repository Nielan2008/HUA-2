<?php
// Overzicht van alle hotspots, met publiceren en verwijderen.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $files = query("SELECT file FROM hotspot_media WHERE hotspot_id = ? UNION SELECT sound_file FROM hotspots WHERE id = ?", [$id, $id])->fetchAll(PDO::FETCH_COLUMN);
        query('DELETE FROM hotspots WHERE id = ?', [$id]);
        array_map('delete_upload', $files);
        audit('delete', 'hotspot', $id);
        flash('De hotspot is verwijderd.');
    } elseif (($_POST['action'] ?? '') === 'toggle') {
        query('UPDATE hotspots SET is_published = 1 - is_published WHERE id = ?', [$id]);
        audit('publish', 'hotspot', $id);
        flash('De zichtbaarheid is aangepast.');
    }
    redirect('index.php');
}

$hotspots = query(
    "SELECT h.id, h.video_time, h.is_published, n.title, (e.hotspot_id IS NOT NULL) AS has_en,
            (SELECT COUNT(*) FROM hotspot_media m WHERE m.hotspot_id = h.id) AS media
     FROM hotspots h
     LEFT JOIN hotspot_translations n ON n.hotspot_id = h.id AND n.lang = 'nl'
     LEFT JOIN hotspot_translations e ON e.hotspot_id = h.id AND e.lang = 'en'
     ORDER BY h.video_time"
)->fetchAll();

function mmss(float $s): string { return sprintf('%d:%02d', intdiv((int)$s, 60), (int)$s % 60); }

page_header('Hotspots', $user);
?>
<p>Een hotspot is een plek langs de gracht. Komt de boot in de film langs die plek, dan ziet de bezoeker de tekst.</p>
<p><a class="btn primary" href="hotspot-edit.php">+ Nieuwe hotspot</a></p>

<table>
  <caption class="sr-only">Alle hotspots, op volgorde van de film</caption>
  <thead><tr><th scope="col">Tijd</th><th scope="col">Titel</th><th scope="col">Engels</th><th scope="col">Foto's</th><th scope="col">Zichtbaar</th><th scope="col">Acties</th></tr></thead>
  <tbody>
  <?php foreach ($hotspots as $h): ?>
    <tr>
      <td><?= mmss((float)$h['video_time']) ?></td>
      <td><a href="hotspot-edit.php?id=<?= (int)$h['id'] ?>"><?= e($h['title'] ?? '(zonder titel)') ?></a></td>
      <td><?= $h['has_en'] ? 'Ja' : '<strong class="warn">Ontbreekt</strong>' ?></td>
      <td><?= (int)$h['media'] ?></td>
      <td>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
          <button class="btn small" name="action" value="toggle" aria-label="<?= $h['is_published'] ? 'Verberg' : 'Toon' ?> <?= e($h['title']) ?>"><?= $h['is_published'] ? 'Ja, verbergen' : 'Nee, tonen' ?></button>
        </form>
      </td>
      <td class="actions">
        <a class="btn small" href="hotspot-edit.php?id=<?= (int)$h['id'] ?>">Bewerken<span class="sr-only"> <?= e($h['title']) ?></span></a>
        <form method="post" data-confirm="Weet je zeker dat je '<?= e($h['title']) ?>' wilt verwijderen? Foto's en vragen bij deze plek worden ook verwijderd.">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
          <button class="btn small danger" name="action" value="delete">Verwijderen<span class="sr-only"> <?= e($h['title']) ?></span></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$hotspots): ?><tr><td colspan="6">Er zijn nog geen hotspots.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php page_footer();

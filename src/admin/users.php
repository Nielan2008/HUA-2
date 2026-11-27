<?php
// Gebruikersbeheer. Alleen voor beheerders.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$user = require_login('admin');

$errors = [];
$form = ['name' => '', 'email' => '', 'role' => 'editor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete' || $action === 'role') {
        if ($id === (int)$user['id']) {
            flash('Je kunt je eigen account niet verwijderen of je eigen rol wijzigen.', 'error');
        } elseif ($action === 'delete') {
            query('DELETE FROM users WHERE id = ?', [$id]);
            audit('delete', 'user', $id);
            flash('De gebruiker is verwijderd.');
        } else {
            query("UPDATE users SET role = IF(role = 'admin', 'editor', 'admin') WHERE id = ?", [$id]);
            audit('role', 'user', $id);
            flash('De rol is aangepast.');
        }
        redirect('users.php');
    }

    if ($action === 'password') {
        $pw = (string)($_POST['password'] ?? '');
        if (mb_strlen($pw) < 12) {
            flash('Een wachtwoord moet minstens 12 tekens hebben.', 'error');
        } else {
            query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            audit('password', 'user', $id);
            flash('Het wachtwoord is gewijzigd.');
        }
        redirect('users.php');
    }

    // nieuwe gebruiker
    $form = ['name' => post('name'), 'email' => post('email'), 'role' => ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'editor'];
    $pw = (string)($_POST['password'] ?? '');
    if ($form['name'] === '' || mb_strlen($form['name']) > 100) $errors['name'] = 'Vul een naam in.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Vul een geldig e-mailadres in, zoals naam@hetutrechtsarchief.nl.';
    elseif (query('SELECT 1 FROM users WHERE email = ?', [$form['email']])->fetchColumn()) $errors['email'] = 'Er is al een account met dit e-mailadres.';
    if (mb_strlen($pw) < 12) $errors['password'] = 'Een wachtwoord moet minstens 12 tekens hebben.';
    if (!$errors) {
        query('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)', [$form['name'], $form['email'], password_hash($pw, PASSWORD_DEFAULT), $form['role']]);
        audit('create', 'user', (int)db()->lastInsertId());
        flash('De gebruiker is aangemaakt.');
        redirect('users.php');
    }
}

$users = query('SELECT id, name, email, role, last_login FROM users ORDER BY name')->fetchAll();
$log = query('SELECT a.created_at, a.action, a.entity, a.entity_id, u.name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 20')->fetchAll();

page_header('Gebruikers', $user);
?>
<p>Een <strong>redacteur</strong> beheert hotspots, teksten, foto's en de speurtocht. Een <strong>beheerder</strong> kan daarnaast de vaarroute, de instellingen en de gebruikers beheren.</p>
<table>
  <caption class="sr-only">Gebruikers</caption>
  <thead><tr><th scope="col">Naam</th><th scope="col">E-mail</th><th scope="col">Rol</th><th scope="col">Laatst ingelogd</th><th scope="col">Acties</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$user['id']; ?>
    <tr>
      <td><?= e($u['name']) ?><?= $self ? ' (jij)' : '' ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= $u['role'] === 'admin' ? 'Beheerder' : 'Redacteur' ?></td>
      <td><?= e($u['last_login'] ?? 'nog nooit') ?></td>
      <td class="actions">
        <form method="post" class="inline">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="password">
          <label class="sr-only" for="pw-<?= (int)$u['id'] ?>">Nieuw wachtwoord voor <?= e($u['name']) ?></label>
          <input type="password" id="pw-<?= (int)$u['id'] ?>" name="password" placeholder="Nieuw wachtwoord" autocomplete="new-password" minlength="12">
          <button class="btn small">Wachtwoord wijzigen</button>
        </form>
        <?php if (!$self): ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="btn small" name="action" value="role">Maak <?= $u['role'] === 'admin' ? 'redacteur' : 'beheerder' ?></button>
        </form>
        <form method="post" data-confirm="<?= e($u['name']) ?> verwijderen?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="btn small danger" name="action" value="delete">Verwijderen<span class="sr-only"> <?= e($u['name']) ?></span></button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<form method="post" class="card" novalidate>
  <h2>Nieuwe gebruiker</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <label for="name">Naam</label>
  <input id="name" name="name" value="<?= e($form['name']) ?>" autocomplete="off"<?= invalid($errors, 'name') ?>>
  <?= field_error($errors, 'name') ?>
  <label for="email">E-mailadres</label>
  <input id="email" name="email" type="email" value="<?= e($form['email']) ?>" autocomplete="off"<?= invalid($errors, 'email') ?>>
  <?= field_error($errors, 'email') ?>
  <label for="password">Wachtwoord <span class="hint">(minstens 12 tekens)</span></label>
  <input id="password" name="password" type="password" autocomplete="new-password"<?= invalid($errors, 'password') ?>>
  <?= field_error($errors, 'password') ?>
  <label for="role">Rol</label>
  <select id="role" name="role">
    <option value="editor"<?= $form['role'] === 'editor' ? ' selected' : '' ?>>Redacteur</option>
    <option value="admin"<?= $form['role'] === 'admin' ? ' selected' : '' ?>>Beheerder</option>
  </select>
  <button type="submit" class="btn primary">Gebruiker aanmaken</button>
</form>

<section class="card" aria-labelledby="log-title">
  <h2 id="log-title">Laatste wijzigingen</h2>
  <table>
    <thead><tr><th scope="col">Wanneer</th><th scope="col">Wie</th><th scope="col">Wat</th></tr></thead>
    <tbody>
    <?php foreach ($log as $l): ?>
      <tr><td><?= e($l['created_at']) ?></td><td><?= e($l['name'] ?? 'verwijderde gebruiker') ?></td><td><?= e("{$l['action']} {$l['entity']}" . ($l['entity_id'] ? " #{$l['entity_id']}" : '')) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php page_footer();

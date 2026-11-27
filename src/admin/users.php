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

    if (in_array($action, ['delete', 'role', 'password', '2fa_reset'], true)) {
        if (!query('SELECT 1 FROM users WHERE id = ?', [$id])->fetchColumn()) {
            flash('Deze gebruiker bestaat niet (meer).', 'error');
            redirect('users.php');
        }
        if ($id === (int)$user['id']) {
            // Eigen account alleen via Mijn account, waar je huidige wachtwoord nodig is.
            flash('Je eigen account beheer je via Mijn account.', 'error');
            redirect('users.php');
        }
    }

    if ($action === 'delete') {
        query('DELETE FROM users WHERE id = ?', [$id]);
        audit('delete', 'user', $id);
        flash('De gebruiker is verwijderd.');
        redirect('users.php');
    }

    if ($action === 'role') {
        query("UPDATE users SET role = IF(role = 'admin', 'editor', 'admin') WHERE id = ?", [$id]);
        audit('role', 'user', $id);
        flash('De rol is aangepast.');
        redirect('users.php');
    }

    if ($action === 'password') {
        $pw = (string)($_POST['password'] ?? '');
        if ($problem = password_problem($pw)) {
            flash($problem, 'error');
        } else {
            set_password($id, $pw, true);   // tijdelijk: de gebruiker moet bij de volgende login een eigen wachtwoord kiezen
            audit('password', 'user', $id);
            flash('Het tijdelijke wachtwoord is ingesteld. De gebruiker is overal uitgelogd en kiest bij het inloggen een eigen wachtwoord.');
        }
        redirect('users.php');
    }

    if ($action === '2fa_reset') {
        query('UPDATE users SET totp_secret = NULL, totp_last_step = NULL WHERE id = ?', [$id]);
        audit('2fa_reset', 'user', $id);
        flash('Tweestapsverificatie is uitgezet voor deze gebruiker (bijvoorbeeld bij een verloren telefoon).');
        redirect('users.php');
    }

    // nieuwe gebruiker
    $form = ['name' => post('name'), 'email' => post('email'), 'role' => ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'editor'];
    $pw = (string)($_POST['password'] ?? '');
    if ($form['name'] === '' || mb_strlen($form['name']) > 100) $errors['name'] = 'Vul een naam in.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 190) $errors['email'] = 'Vul een geldig e-mailadres in, zoals naam@hetutrechtsarchief.nl.';
    elseif (query('SELECT 1 FROM users WHERE email = ?', [$form['email']])->fetchColumn()) $errors['email'] = 'Er is al een account met dit e-mailadres.';
    if ($problem = password_problem($pw, $form['email'])) $errors['password'] = $problem;
    if (!$errors) {
        // Tijdelijk wachtwoord: de nieuwe gebruiker kiest bij de eerste login een eigen wachtwoord.
        query('INSERT INTO users (name, email, password_hash, role, must_change_pw) VALUES (?, ?, ?, ?, 1)', [$form['name'], $form['email'], password_hash($pw, PASSWORD_DEFAULT), $form['role']]);
        audit('create', 'user', (int)db()->lastInsertId());
        flash('De gebruiker is aangemaakt.');
        redirect('users.php');
    }
}

$users = query('SELECT id, name, email, role, last_login, (totp_secret IS NOT NULL) AS has_2fa FROM users ORDER BY name')->fetchAll();
$log = query('SELECT a.created_at, a.action, a.entity, a.entity_id, u.name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 20')->fetchAll();

page_header('Gebruikers', $user);
?>
<p>Een <strong>redacteur</strong> beheert hotspots, teksten, foto's en de speurtocht. Een <strong>beheerder</strong> kan daarnaast de vaarroute, de instellingen en de gebruikers beheren.</p>
<table>
  <caption class="sr-only">Gebruikers</caption>
  <thead><tr><th scope="col">Naam</th><th scope="col">E-mail</th><th scope="col">Rol</th><th scope="col">2FA</th><th scope="col">Laatst ingelogd</th><th scope="col">Acties</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$user['id']; ?>
    <tr>
      <td><?= e($u['name']) ?><?= $self ? ' (jij)' : '' ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= $u['role'] === 'admin' ? 'Beheerder' : 'Redacteur' ?></td>
      <td><?= $u['has_2fa'] ? 'Aan' : '<strong class="warn">Uit</strong>' ?></td>
      <td><?= e($u['last_login'] ?? 'nog nooit') ?></td>
      <td class="actions">
        <?php if ($self): ?>
        <a class="btn small" href="account.php">Mijn account</a>
        <?php else: ?>
        <form method="post" class="inline">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="password">
          <label class="sr-only" for="pw-<?= (int)$u['id'] ?>">Nieuw wachtwoord voor <?= e($u['name']) ?></label>
          <input type="password" id="pw-<?= (int)$u['id'] ?>" name="password" placeholder="Nieuw wachtwoord" autocomplete="new-password" minlength="12">
          <button class="btn small">Tijdelijk wachtwoord</button>
        </form>
        <?php if ($u['has_2fa']): ?>
        <form method="post" data-confirm="2FA uitzetten voor <?= e($u['name']) ?>? Doe dit alleen als je zeker weet dat diegene het zelf vraagt.">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="btn small" name="action" value="2fa_reset">2FA uitzetten</button>
        </form>
        <?php endif; ?>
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

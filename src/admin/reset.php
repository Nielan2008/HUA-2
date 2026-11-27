<?php
// Nieuw wachtwoord kiezen via de link uit de e-mail.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$reset = preg_match('/^[A-Za-z0-9_-]{43}$/', $token)
    ? query('SELECT r.id, r.user_id, u.email FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.token_hash = ? AND r.expires_at > NOW()', [hash('sha256', $token)])->fetch()
    : false;

$error = '';
if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pw = (string)($_POST['password'] ?? '');
    $error = password_problem($pw, $reset['email']);
    if (!$error && $pw !== (string)($_POST['password2'] ?? '')) $error = 'De twee wachtwoorden zijn niet hetzelfde.';
    if (!$error) {
        set_password((int)$reset['user_id'], $pw);   // verwijdert ook de token: de link werkt maar één keer
        logout();                                    // eventuele andere sessie in deze browser beëindigen
        audit('reset_done', 'user', (int)$reset['user_id']);
        flash('Je wachtwoord is gewijzigd. Log in met je nieuwe wachtwoord.');
        redirect('login.php');
    }
}

page_header('Nieuw wachtwoord kiezen', null);
?>
<div class="card narrow">
<?php if (!$reset): ?>
  <p class="flash error" role="alert">Deze link is ongeldig of verlopen. Vraag een nieuwe link aan.</p>
  <p><a class="btn" href="forgot.php">Nieuwe link aanvragen</a></p>
<?php else: ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <?php if ($error): ?><p class="flash error" role="alert" id="pw-error"><?= e($error) ?></p><?php endif; ?>
    <input type="email" name="username" value="<?= e($reset['email']) ?>" autocomplete="username" hidden>
    <label for="password">Nieuw wachtwoord <span class="hint">(minstens 12 tekens; een zin werkt goed)</span></label>
    <input type="password" id="password" name="password" autocomplete="new-password" required <?= $error ? 'aria-describedby="pw-error"' : '' ?>>
    <label for="password2">Herhaal het nieuwe wachtwoord</label>
    <input type="password" id="password2" name="password2" autocomplete="new-password" required>
    <button type="submit" class="btn primary">Wachtwoord opslaan</button>
  </form>
<?php endif; ?>
</div>
<?php page_footer();

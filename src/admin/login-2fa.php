<?php
// Tweede inlogstap: code uit de authenticator-app.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';

if (current_user()) redirect('index.php');
if (empty($_SESSION['2fa_user'])) redirect('login.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $error = verify_2fa(post('code'));
    if ($error === '') redirect('index.php');
    if ($error === 'expired') {
        flash('Het inloggen duurde te lang. Log opnieuw in.', 'error');
        redirect('login.php');
    }
    if (empty($_SESSION['2fa_user'])) { // geblokkeerd na te veel foute codes
        flash($error, 'error');
        redirect('login.php');
    }
}

page_header('Inloggen: stap 2', null);
?>
<form method="post" class="card narrow" novalidate>
  <?= csrf_field() ?>
  <?php if ($error): ?><p class="flash error" role="alert" id="code-error"><?= e($error) ?></p><?php endif; ?>
  <p>Open je authenticator-app (bijvoorbeeld Google Authenticator of Microsoft Authenticator) en vul de code van 6 cijfers in voor <strong>HUA CMS</strong>.</p>
  <label for="code">Code</label>
  <input id="code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" required autofocus <?= $error ? 'aria-describedby="code-error"' : '' ?>>
  <button type="submit" class="btn primary">Bevestigen</button>
  <p class="hint">Telefoon kwijt? Vraag een beheerder om tweestapsverificatie voor je uit te zetten.</p>
</form>
<?php page_footer();

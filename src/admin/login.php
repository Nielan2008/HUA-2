<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';

if (current_user()) redirect('index.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = mb_substr(post('email'), 0, 190);
    $password = (string)($_POST['password'] ?? '');
    $result = ($email === '' || $password === '') ? 'Vul je e-mailadres en wachtwoord in.' : attempt_login($email, $password);
    if ($result === '') redirect('index.php');
    if ($result === '2fa') redirect('login-2fa.php');
    $error = $result;
}

page_header('Inloggen', null);
?>
<form method="post" class="card narrow" novalidate>
  <?= csrf_field() ?>
  <?php if ($error): ?><p class="flash error" role="alert" id="login-error"><?= e($error) ?></p><?php endif; ?>
  <label for="email">E-mailadres</label>
  <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" maxlength="190" required <?= $error ? 'aria-describedby="login-error"' : '' ?>>
  <label for="password">Wachtwoord</label>
  <input type="password" id="password" name="password" autocomplete="current-password" required>
  <button type="submit" class="btn primary">Inloggen</button>
  <p><a href="forgot.php">Wachtwoord vergeten?</a></p>
</form>
<?php page_footer();

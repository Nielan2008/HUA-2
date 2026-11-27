<?php
// Wachtwoord vergeten: stuurt een eenmalige link die 30 minuten geldig is.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';

if (current_user()) redirect('index.php');

$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = mb_substr(post('email'), 0, 190);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Vul een geldig e-mailadres in.';
    } elseif (is_throttled('reset', $email, 5, 3)) {
        $error = 'Te veel aanvragen. Probeer het over ' . LOCK_MINUTES . ' minuten opnieuw.';
    } else {
        record_attempt('reset', $email);
        $user = query('SELECT id, name, email FROM users WHERE email = ?', [$email])->fetch();
        if ($user) {
            $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            query('DELETE FROM password_resets WHERE user_id = ? OR expires_at < NOW()', [$user['id']]);
            query('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)', [$user['id'], hash('sha256', $token)]);
            send_mail($user['email'], 'Nieuw wachtwoord voor het CMS Ontmoet de Oudegracht',
                "Hallo {$user['name']},\n\nJe hebt een nieuw wachtwoord aangevraagd. Kies binnen 30 minuten een nieuw wachtwoord via deze link:\n\n"
                . config('base_url') . "reset.php?token=$token\n\nHeb je dit niet zelf aangevraagd? Dan kun je deze e-mail negeren; je wachtwoord blijft hetzelfde.");
            audit('reset_request', 'user', (int)$user['id']);
        }
        $sent = true; // altijd dezelfde melding: verraadt niet of het adres bestaat
    }
}

page_header('Wachtwoord vergeten', null);
?>
<div class="card narrow">
<?php if ($sent): ?>
  <p class="flash" role="status">Als dit e-mailadres bij ons bekend is, ontvang je binnen een paar minuten een e-mail met een link. De link is 30 minuten geldig.</p>
  <p><a href="login.php">Terug naar inloggen</a></p>
<?php else: ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <?php if ($error): ?><p class="flash error" role="alert" id="forgot-error"><?= e($error) ?></p><?php endif; ?>
    <p>Vul je e-mailadres in. Je krijgt een link om een nieuw wachtwoord te kiezen.</p>
    <label for="email">E-mailadres</label>
    <input type="email" id="email" name="email" autocomplete="username" maxlength="190" required <?= $error ? 'aria-describedby="forgot-error"' : '' ?>>
    <button type="submit" class="btn primary">Stuur link</button>
    <p><a href="login.php">Terug naar inloggen</a></p>
  </form>
<?php endif; ?>
</div>
<?php page_footer();

<?php
// Mijn account: eigen wachtwoord wijzigen en tweestapsverificatie (2FA) beheren.
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$user = require_login();
$id = (int)$user['id'];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    // Wachtwoord en codes hier net zo begrensd als bij het inloggen: een overgenomen sessie mag
    // niet ongelimiteerd het wachtwoord raden of 2FA uitzetten. Bij te veel fouten: uitloggen.
    $locked = fn() => is_throttled('login', $user['email'], config('max_login_attempts'), config('max_account_attempts'))
        || is_throttled('2fa', $user['email'], config('max_login_attempts'), config('max_login_attempts'));
    if ($locked()) {
        logout();
        flash('Te veel foute pogingen. Je bent uitgelogd; probeer het over ' . LOCK_MINUTES . ' minuten opnieuw.', 'error');
        redirect('login.php');
    }
    $current = (string)($_POST['current'] ?? '');
    $hash = query('SELECT password_hash FROM users WHERE id = ?', [$id])->fetchColumn();
    $needsPassword = in_array($action, ['password', '2fa_confirm', '2fa_off'], true);
    $currentOk = $needsPassword && password_verify($current, $hash);
    if ($needsPassword && !$currentOk) record_attempt('login', $user['email']);

    if ($action === 'password') {
        $pw = (string)($_POST['password'] ?? '');
        if (!$currentOk) $errors['current'] = 'Je huidige wachtwoord klopt niet.';
        elseif ($problem = password_problem($pw, $user['email'])) $errors['password'] = $problem;
        elseif ($pw !== (string)($_POST['password2'] ?? '')) $errors['password2'] = 'De twee wachtwoorden zijn niet hetzelfde.';
        elseif (password_verify($pw, $hash)) $errors['password'] = 'Kies een ander wachtwoord dan je huidige.';
        if (!$errors) {
            set_password($id, $pw);   // andere sessies van dit account vervallen
            audit('password', 'user', $id);
            flash('Je wachtwoord is gewijzigd. Op andere apparaten ben je uitgelogd.');
            redirect('account.php');
        }
    } elseif ($action === '2fa_start' && !$user['totp_secret']) {
        $_SESSION['totp_pending'] = totp_new_secret();
        redirect('account.php#twee-staps');
    } elseif ($action === '2fa_confirm' && !empty($_SESSION['totp_pending']) && !$user['totp_secret']) {
        $step = $currentOk ? totp_verify($_SESSION['totp_pending'], post('code'), null) : null;
        if (!$currentOk) {
            $errors['current_on'] = 'Je wachtwoord klopt niet.';
        } elseif ($step === null) {
            record_attempt('2fa', $user['email']);
            $errors['code'] = 'Deze code klopt niet. Controleer of de tijd op je telefoon goed staat en probeer het opnieuw.';
        } else {
            query('UPDATE users SET totp_secret = ?, totp_last_step = ? WHERE id = ?', [$_SESSION['totp_pending'], $step, $id]);
            unset($_SESSION['totp_pending']);
            audit('2fa_on', 'user', $id);
            flash('Tweestapsverificatie staat aan. Vanaf nu vragen we bij het inloggen ook een code.');
            redirect('account.php');
        }
    } elseif ($action === '2fa_cancel') {
        unset($_SESSION['totp_pending']);
        redirect('account.php');
    } elseif ($action === '2fa_off' && $user['totp_secret']) {
        // Uitzetten vraagt wachtwoord én een geldige code: een open laptop is niet genoeg.
        $last = query('SELECT totp_last_step FROM users WHERE id = ?', [$id])->fetchColumn();
        if (!$currentOk) $errors['current_off'] = 'Je wachtwoord klopt niet.';
        elseif (totp_verify($user['totp_secret'], post('code_off'), $last === null ? null : (int)$last) === null) {
            record_attempt('2fa', $user['email']);
            $errors['code_off'] = 'Deze code klopt niet.';
        }
        if (!$errors) {
            query('UPDATE users SET totp_secret = NULL, totp_last_step = NULL WHERE id = ?', [$id]);
            audit('2fa_off', 'user', $id);
            flash('Tweestapsverificatie staat uit.');
            redirect('account.php');
        }
    }
}

$pending = $_SESSION['totp_pending'] ?? null;
page_header('Mijn account', $user);
?>
<?php if ($user['must_change_pw']): ?>
  <p class="flash error" role="alert">Je gebruikt een tijdelijk wachtwoord. Kies hieronder een eigen wachtwoord om verder te gaan; daarna verschijnt het menu. Bij "Huidig wachtwoord" vul je het wachtwoord in waarmee je net bent ingelogd.</p>
<?php endif; ?>

<form method="post" class="card" novalidate aria-labelledby="pw-title">
  <h2 id="pw-title">Wachtwoord wijzigen</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="password">
  <input type="email" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden>
  <label for="current">Huidig wachtwoord</label>
  <input type="password" id="current" name="current" autocomplete="current-password"<?= invalid($errors, 'current') ?>>
  <?= field_error($errors, 'current') ?>
  <label for="password">Nieuw wachtwoord <span class="hint">(minstens 12 tekens; een zin werkt goed)</span></label>
  <input type="password" id="password" name="password" autocomplete="new-password"<?= invalid($errors, 'password') ?>>
  <?= field_error($errors, 'password') ?>
  <label for="password2">Herhaal het nieuwe wachtwoord</label>
  <input type="password" id="password2" name="password2" autocomplete="new-password"<?= invalid($errors, 'password2') ?>>
  <?= field_error($errors, 'password2') ?>
  <button type="submit" class="btn primary">Wachtwoord opslaan</button>
</form>

<?php if (!$user['must_change_pw']): ?>
<section class="card" id="twee-staps" aria-labelledby="tfa-title">
  <h2 id="tfa-title">Tweestapsverificatie (2FA)</h2>
  <p>Met tweestapsverificatie heb je bij het inloggen ook een code van je telefoon nodig. Een gestolen wachtwoord is dan niet genoeg.</p>

  <?php if ($user['totp_secret']): ?>
    <p class="flash" role="status"><strong>Staat aan.</strong></p>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="2fa_off">
      <h3>Uitzetten</h3>
      <label for="current_off">Wachtwoord</label>
      <input type="password" id="current_off" name="current" autocomplete="current-password"<?= invalid($errors, 'current_off') ?>>
      <?= field_error($errors, 'current_off') ?>
      <label for="code_off">Code uit de app</label>
      <input id="code_off" name="code_off" inputmode="numeric" maxlength="7" autocomplete="one-time-code"<?= invalid($errors, 'code_off') ?>>
      <?= field_error($errors, 'code_off') ?>
      <button type="submit" class="btn danger">Tweestapsverificatie uitzetten</button>
    </form>

  <?php elseif ($pending): ?>
    <ol>
      <li>Installeer een authenticator-app, bijvoorbeeld Google Authenticator of Microsoft Authenticator.</li>
      <li>Scan deze QR-code met de app. Lukt scannen niet? Typ dan de sleutel over.</li>
    </ol>
    <div class="qr-wrap">
      <div id="totp-qr" class="qr" data-uri="<?= e(totp_uri($pending, $user['email'])) ?>" role="img" aria-label="QR-code voor de authenticator-app"></div>
      <p>Sleutel: <code class="secret"><?= e(implode(' ', str_split($pending, 4))) ?></code></p>
    </div>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="2fa_confirm">
      <label for="current_on">3. Je wachtwoord <span class="hint">(ter bevestiging)</span></label>
      <input type="password" id="current_on" name="current" autocomplete="current-password"<?= invalid($errors, 'current_on') ?>>
      <?= field_error($errors, 'current_on') ?>
      <label for="code">4. Vul de code van 6 cijfers uit de app in</label>
      <input id="code" name="code" inputmode="numeric" maxlength="7" autocomplete="one-time-code"<?= invalid($errors, 'code') ?>>
      <?= field_error($errors, 'code') ?>
      <button type="submit" class="btn primary">Aanzetten</button>
    </form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_cancel"><button class="btn">Annuleren</button></form>

  <?php else: ?>
    <p><strong>Staat uit.</strong></p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_start"><button class="btn primary">Tweestapsverificatie instellen</button></form>
  <?php endif; ?>
</section>
<?php endif; ?>
<script src="../public/vendor/qrcode/qrcode.min.js"></script>
<?php page_footer();

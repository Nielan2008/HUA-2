<?php
// Sessie, login (met 2FA), rollen, CSRF en beveiligingsheaders voor het CMS.
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/totp.php';

ini_set('session.use_strict_mode', '1');      // geen door een aanvaller gekozen sessie-ID accepteren
ini_set('session.use_only_cookies', '1');
session_name('hua_cms');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS']),
    'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',   // alleen geldig voor het CMS
]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https://tile.openstreetmap.org; media-src 'self'; "
    . "script-src 'self'; style-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('Cache-Control: no-store');            // na uitloggen geen CMS-pagina's uit de cache met de terugknop
if (!empty($_SERVER['HTTPS'])) header('Strict-Transport-Security: max-age=31536000');

const LOCK_MINUTES = 15;

/** Vingerafdruk van het wachtwoord: verandert het wachtwoord, dan vervallen alle andere sessies. */
function pw_fingerprint(string $hash): string
{
    return substr(hash('sha256', $hash), 0, 16);
}

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $user = null;
    if (empty($_SESSION['user_id'])) return null;
    if (time() - ($_SESSION['last_seen'] ?? 0) > config('session_timeout')) {
        logout();
        flash('Je bent uitgelogd na een half uur zonder activiteit. Log opnieuw in.', 'error');
        return null;
    }
    $row = query('SELECT id, name, email, role, password_hash, must_change_pw, totp_secret FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
    if (!$row || !hash_equals($_SESSION['pw'] ?? '', pw_fingerprint($row['password_hash']))) {
        logout();   // account verwijderd of wachtwoord elders gewijzigd
        flash('Je sessie is beëindigd. Log opnieuw in.', 'error');
        return null;
    }
    $_SESSION['last_seen'] = time();
    unset($row['password_hash']);
    return $user = $row;
}

/** Stuurt naar de loginpagina als er niemand is ingelogd; 403 als de rol niet past. */
function require_login(string $role = 'editor'): array
{
    $user = current_user();
    if (!$user) redirect('login.php');
    if ($user['must_change_pw'] && basename($_SERVER['SCRIPT_NAME']) !== 'account.php') {
        redirect('account.php');   // account.php toont zelf de uitleg
    }
    if ($role === 'admin' && $user['role'] !== 'admin') {
        http_response_code(403);
        exit('Geen toegang: alleen beheerders mogen deze pagina gebruiken.');
    }
    return $user;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '';   // bewust geen X-Forwarded-For: die kan iedereen meesturen
}

function record_attempt(string $kind, ?string $email = null): void
{
    query('INSERT INTO login_attempts (kind, ip, email) VALUES (?, ?, ?)', [$kind, client_ip(), $email ? mb_strtolower($email) : null]);
}

/** Te veel pogingen vanaf dit IP-adres óf op dit account in de laatste 15 minuten. */
function is_throttled(string $kind, ?string $email, int $perIp, int $perAccount): bool
{
    query('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL ' . LOCK_MINUTES . ' MINUTE');
    $byIp = query('SELECT COUNT(*) FROM login_attempts WHERE kind = ? AND ip = ?', [$kind, client_ip()])->fetchColumn();
    $byAccount = $email ? query('SELECT COUNT(*) FROM login_attempts WHERE kind = ? AND email = ?', [$kind, mb_strtolower($email)])->fetchColumn() : 0;
    return $byIp >= $perIp || $byAccount >= $perAccount;
}

/** Geeft '' (ingelogd), '2fa' (code nodig) of een foutmelding terug. */
function attempt_login(string $email, string $password): string
{
    $tooMany = 'Te veel inlogpogingen. Probeer het over ' . LOCK_MINUTES . ' minuten opnieuw.';
    if (is_throttled('login', $email, config('max_login_attempts'), config('max_account_attempts'))) return $tooMany;

    $user = query('SELECT id, password_hash, totp_secret FROM users WHERE email = ?', [$email])->fetch();
    // Ook zonder account een hash controleren, zodat de reactietijd niet verraadt of een e-mailadres bestaat.
    $hash = $user['password_hash'] ?? '$2y$12$5LHo7T2ia0Q8zltatzRAfeVRjua7i0J9lne5gOEOfQxhqwBSdG.OG';
    if (!password_verify($password, $hash) || !$user) {
        record_attempt('login', $email);
        return 'E-mailadres of wachtwoord klopt niet.';
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    if ($user['totp_secret']) {
        session_regenerate_id(true);
        $_SESSION['2fa_user'] = (int)$user['id'];
        $_SESSION['2fa_since'] = time();
        return '2fa';
    }
    complete_login((int)$user['id']);
    return '';
}

/** Tweede stap: code uit de authenticator-app. Geeft '' bij succes of een foutmelding. */
function verify_2fa(string $code): string
{
    $id = $_SESSION['2fa_user'] ?? 0;
    if (!$id || time() - ($_SESSION['2fa_since'] ?? 0) > 300) {
        unset($_SESSION['2fa_user'], $_SESSION['2fa_since']);
        return 'expired';
    }
    $user = query('SELECT id, email, totp_secret, totp_last_step FROM users WHERE id = ?', [$id])->fetch();
    if (!$user || !$user['totp_secret']) return 'expired';
    if (is_throttled('2fa', $user['email'], config('max_login_attempts'), config('max_login_attempts'))) {
        unset($_SESSION['2fa_user'], $_SESSION['2fa_since']);
        return 'Te veel foute codes. Log over ' . LOCK_MINUTES . ' minuten opnieuw in.';
    }
    $step = totp_verify($user['totp_secret'], $code, $user['totp_last_step'] === null ? null : (int)$user['totp_last_step']);
    if ($step === null) {
        record_attempt('2fa', $user['email']);
        return 'Deze code klopt niet. Kijk in je authenticator-app en probeer het opnieuw.';
    }
    // Atomair vastleggen: bij twee gelijktijdige verzoeken met dezelfde code wint er maar één.
    $claimed = query('UPDATE users SET totp_last_step = ? WHERE id = ? AND (totp_last_step IS NULL OR totp_last_step < ?)', [$step, $id, $step])->rowCount();
    if ($claimed === 0) {
        record_attempt('2fa', $user['email']);
        return 'Deze code is al gebruikt. Wacht op de volgende code in je app.';
    }
    unset($_SESSION['2fa_user'], $_SESSION['2fa_since']);
    complete_login((int)$id);
    return '';
}

function complete_login(int $id): void
{
    session_regenerate_id(true);   // tegen session fixation
    $hash = query('SELECT password_hash FROM users WHERE id = ?', [$id])->fetchColumn();
    $_SESSION['user_id'] = $id;
    $_SESSION['pw'] = pw_fingerprint($hash);
    $_SESSION['last_seen'] = time();
    // Alleen de pogingen op dít account wissen. Tellers per IP verlopen vanzelf, anders kan een aanvaller
    // ze op nul zetten door tussendoor met een eigen account in te loggen.
    query("DELETE FROM login_attempts WHERE kind IN ('login', '2fa') AND email = (SELECT LOWER(email) FROM users WHERE id = ?)", [$id]);
    query('UPDATE users SET last_login = NOW() WHERE id = ?', [$id]);
    audit('login', 'user', $id);
}

/** Na een eigen wachtwoordwijziging blijft deze sessie geldig; alle andere vervallen. */
function set_password(int $id, string $password, bool $mustChange = false): void
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    query('UPDATE users SET password_hash = ?, must_change_pw = ? WHERE id = ?', [$hash, (int)$mustChange, $id]);
    query('DELETE FROM password_resets WHERE user_id = ?', [$id]);
    if (($_SESSION['user_id'] ?? 0) === $id) $_SESSION['pw'] = pw_fingerprint($hash);
}

/** Wachtwoordeisen; geeft een foutmelding of ''. */
function password_problem(string $password, string $email = ''): string
{
    if (mb_strlen($password) < 12) return 'Een wachtwoord moet minstens 12 tekens hebben.';
    if (strlen($password) > 72) return 'Een wachtwoord mag maximaal 72 tekens hebben.';   // grens van bcrypt
    if ($email !== '' && stripos($password, strtok($email, '@')) !== false) return 'Gebruik je e-mailadres niet in je wachtwoord.';
    if (in_array(mb_strtolower($password), ['oudegracht-admin1', 'oudegracht-redactie1', 'wachtwoord1234', '123456789012'], true)) {
        return 'Dit wachtwoord is te bekend. Kies een ander.';
    }
    return '';
}

function logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);   // oude sessie wordt op de server verwijderd
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Op elke POST aanroepen. */
function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Het formulier is verlopen. Ga terug, vernieuw de pagina en probeer het opnieuw.');
    }
}

function audit(string $action, string $entity, ?int $id = null): void
{
    query('INSERT INTO audit_log (user_id, action, entity, entity_id) VALUES (?, ?, ?, ?)', [$_SESSION['user_id'] ?? null, $action, $entity, $id]);
}

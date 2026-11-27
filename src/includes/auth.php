<?php
// Sessie, login, rollen en CSRF voor het CMS.
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS']),
    'path' => '/',
]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    if (time() - ($_SESSION['last_seen'] ?? 0) > config('session_timeout')) {
        logout();
        flash('Je bent uitgelogd na een half uur zonder activiteit. Log opnieuw in.', 'error');
        return null;
    }
    $_SESSION['last_seen'] = time();
    static $user = null;
    return $user ??= query('SELECT id, name, email, role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
}

/** Stuurt naar de loginpagina als er niemand is ingelogd; 403 als de rol niet past. */
function require_login(string $role = 'editor'): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    if ($role === 'admin' && $user['role'] !== 'admin') {
        http_response_code(403);
        exit('Geen toegang: alleen beheerders mogen deze pagina gebruiken.');
    }
    return $user;
}

function too_many_attempts(string $ip): bool
{
    query('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 15 MINUTE');
    return query('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [$ip])->fetchColumn() >= config('max_login_attempts');
}

function attempt_login(string $email, string $password): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (too_many_attempts($ip)) return 'Te veel inlogpogingen. Probeer het over 15 minuten opnieuw.';

    $user = query('SELECT id, password_hash FROM users WHERE email = ?', [$email])->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        query('INSERT INTO login_attempts (ip) VALUES (?)', [$ip]);
        return 'E-mailadres of wachtwoord klopt niet.';
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['last_seen'] = time();
    query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
    query('UPDATE users SET last_login = NOW() WHERE id = ?', [$user['id']]);
    audit('login', 'user', (int)$user['id']);
    return '';
}

function logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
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

<?php
// Kleine hulpfuncties voor het CMS: uitvoer, meldingen, validatie, uploads en de paginalayout.
declare(strict_types=1);

const UPLOAD_DIR = __DIR__ . '/../uploads/';
const UPLOAD_TYPES = [
    'image' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
    'audio' => ['audio/mpeg' => 'mp3', 'audio/ogg' => 'ogg'],
    'video' => ['video/mp4' => 'mp4'],
];
// Grenzen van de binnenstad van Utrecht, om typefouten in coördinaten te vangen.
const UTRECHT_BOUNDS = ['lat' => [52.06, 52.12], 'lng' => [5.08, 5.16]];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = [$msg, $type];
}

function show_flash(): string
{
    if (empty($_SESSION['flash'])) return '';
    [$msg, $type] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<p class="flash ' . e($type) . '" role="' . ($type === 'error' ? 'alert' : 'status') . '">' . e($msg) . '</p>';
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function post(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

/** Getal binnen grenzen, of null. */
function number_in(string $value, float $min, float $max): ?float
{
    $value = str_replace(',', '.', $value);
    if (!is_numeric($value)) return null;
    $n = (float)$value;
    return $n >= $min && $n <= $max ? $n : null;
}

/**
 * Slaat een upload op onder een willekeurige naam. Geeft [bestandsnaam, fout] terug.
 * Lege upload geeft [null, ''] zodat velden optioneel kunnen zijn.
 */
function handle_upload(string $field, string $kind): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return [null, ''];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Het uploaden is mislukt. Is het bestand te groot?'];
    if ($f['size'] > config('max_upload_mb') * 1024 * 1024) return [null, 'Het bestand is groter dan ' . config('max_upload_mb') . ' MB.'];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = UPLOAD_TYPES[$kind][$mime] ?? null;
    if (!$ext) return [null, 'Dit bestandstype is niet toegestaan. Kies ' . strtoupper(implode(', ', UPLOAD_TYPES[$kind])) . '.'];

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) return [null, 'Het bestand kon niet worden opgeslagen.'];
    return [$name, ''];
}

function delete_upload(?string $name): void
{
    // basename voorkomt dat een naam uit de database buiten de map wijst
    $name = basename((string)$name);
    // Bestanden die met de repository meekomen (voorbeeldfilm, geluid, archieffoto's) nooit wissen:
    // seed.sql verwijst ernaar en ze staan in git.
    if ($name === '' || preg_match('/^(film-1929\.mp4|water\.mp3|archief-[a-z0-9-]+\.jpg)$/', $name)) return;
    if (is_file(UPLOAD_DIR . $name)) unlink(UPLOAD_DIR . $name);
}

/** Foutmelding bij een veld, gekoppeld via aria-describedby. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error" id="err-' . e($field) . '">' . e($errors[$field]) . '</p>' : '';
}

function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . e($field) . '"' : '';
}

function page_header(string $title, ?array $user): void
{
    $current = basename($_SERVER['SCRIPT_NAME']);
    $nav = ['index.php' => 'Hotspots', 'quiz.php' => 'Speurtocht'];
    if ($user && $user['role'] === 'admin') $nav += ['route.php' => 'Vaarroute', 'settings.php' => 'Instellingen', 'users.php' => 'Gebruikers'];
    ?>
<!doctype html>
<html lang="nl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · CMS Ontmoet de Oudegracht</title>
  <link rel="stylesheet" href="css/admin.css">
</head>
<body>
  <a class="skip" href="#main">Naar de inhoud</a>
  <header class="top">
    <img src="../public/img/logo-het-utrechts-archief.svg" alt="Het Utrechts Archief" width="48" height="48">
    <p class="app">CMS Ontmoet de Oudegracht</p>
    <?php if ($user && empty($user['must_change_pw'])): // met een tijdelijk wachtwoord leidt elke link terug naar Mijn account, dus geen menu ?>
      <nav aria-label="Hoofdmenu">
        <ul>
          <?php foreach ($nav as $href => $label): ?>
            <li><a href="<?= $href ?>"<?= ($current === $href || ($href === 'index.php' && $current === 'hotspot-edit.php')) ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
          <?php endforeach; ?>
          <li><a href="account.php"<?= $current === 'account.php' ? ' aria-current="page"' : '' ?>>Mijn account</a></li>
          <li><a href="../public/" target="_blank" rel="noopener">Bekijk de app</a></li>
        </ul>
      </nav>
    <?php endif; ?>
    <?php if ($user): ?>
      <form method="post" action="logout.php" class="logout">
        <?= csrf_field() ?>
        <span><?= e($user['name']) ?> (<?= $user['role'] === 'admin' ? 'beheerder' : 'redacteur' ?>)</span>
        <button type="submit" class="btn">Uitloggen</button>
      </form>
    <?php endif; ?>
  </header>
  <main id="main">
    <h1><?= e($title) ?></h1>
    <?= show_flash() ?>
<?php
}

function page_footer(): void
{
    echo "  </main>\n  <script src=\"js/admin.js\"></script>\n</body>\n</html>\n";
}

/** Stuurt een e-mail, of schrijft hem in het logbestand bij mail_mode 'log' (ontwikkelen zonder mailserver). */
function send_mail(string $to, string $subject, string $body): bool
{
    // Header-injectie voorkomen: geen regeleinden in adres of onderwerp
    if (preg_match('/[\r\n]/', $to . $subject) || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    if (config('mail_mode') === 'mail') {
        $headers = 'From: ' . config('mail_from') . "\r\nContent-Type: text/plain; charset=UTF-8";
        return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
    return file_put_contents(config('mail_log'), sprintf("[%s] Aan: %s\nOnderwerp: %s\n\n%s\n-----\n", date('c'), $to, $subject, $body), FILE_APPEND | LOCK_EX) !== false;
}

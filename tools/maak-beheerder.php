<?php
// Eerste beheerder aanmaken op een echte server (in plaats van demo-accounts.sql).
// Gebruik: php tools/maak-beheerder.php naam@hetutrechtsarchief.nl "Voornaam Achternaam"
// Toont één keer een willekeurig tijdelijk wachtwoord; bij de eerste login moet een eigen wachtwoord worden gekozen.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }   // nooit via de browser
require __DIR__ . '/../src/includes/db.php';

[$email, $name] = [$argv[1] ?? '', $argv[2] ?? 'Beheerder'];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Gebruik: php tools/maak-beheerder.php e-mailadres \"Naam\"\n");
    exit(1);
}
if (query('SELECT 1 FROM users WHERE email = ?', [$email])->fetchColumn()) {
    fwrite(STDERR, "Er bestaat al een account met dit e-mailadres.\n");
    exit(1);
}
$password = rtrim(strtr(base64_encode(random_bytes(15)), '+/', '-_'), '=');   // 120 bits
query("INSERT INTO users (name, email, password_hash, role, must_change_pw) VALUES (?, ?, ?, 'admin', 1)",
    [mb_substr($name, 0, 100), $email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Beheerder aangemaakt: $email\nTijdelijk wachtwoord (wordt niet opgeslagen, bewaar het nu): $password\n";

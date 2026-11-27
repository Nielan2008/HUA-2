<?php
// php tests/totp.test.php — testwaarden uit RFC 6238, bijlage B (SHA-1, 8 cijfers)
declare(strict_types=1);
require __DIR__ . '/../src/includes/totp.php';

$key = '12345678901234567890';
foreach ([59 => '94287082', 1111111109 => '07081804', 1234567890 => '89005924', 2000000000 => '69279037'] as $time => $expected) {
    $got = totp_code($key, intdiv($time, 30), 'sha1', 8, true);
    assert($got === $expected, "RFC 6238 t=$time: verwacht $expected, kreeg $got");
}

$secret = totp_new_secret();
assert(strlen($secret) === 32 && preg_match('/^[A-Z2-7]+$/', $secret), 'geheim is 32 tekens base32');
$now = 1_800_000_000;
$step = intdiv($now, 30);
$code = totp_code($secret, $step);
assert(totp_verify($secret, $code, null, $now) === $step, 'geldige code');
assert(totp_verify($secret, totp_code($secret, $step - 1), null, $now) === $step - 1, 'vorige stap mag (klokverschil)');
assert(totp_verify($secret, totp_code($secret, $step - 2), null, $now) === null, 'te oude code geweigerd');
assert(totp_verify($secret, $code, $step, $now) === null, 'hergebruik van dezelfde code geweigerd');
assert(totp_verify($secret, 'abcdef', null, $now) === null, 'geen cijfers geweigerd');
echo "totp.test: alles goed\n";

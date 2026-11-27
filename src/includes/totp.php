<?php
// Tijdgebonden codes (TOTP, RFC 6238) voor tweestapsverificatie. Werkt met elke authenticator-app.
declare(strict_types=1);

const TOTP_PERIOD = 30;
const TOTP_DIGITS = 6;
const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function totp_new_secret(): string
{
    $bytes = random_bytes(20); // 160 bits, zoals RFC 4226 aanbeveelt
    $bits = '';
    foreach (str_split($bytes) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 5) as $chunk) $out .= BASE32[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}

function base32_decode_secret(string $secret): string
{
    $bits = '';
    foreach (str_split(strtoupper($secret)) as $c) {
        $i = strpos(BASE32, $c);
        if ($i === false) continue;
        $bits .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
    return $out;
}

function totp_code(string $secret, int $step, string $algo = 'sha1', int $digits = TOTP_DIGITS, bool $rawKey = false): string
{
    $key = $rawKey ? $secret : base32_decode_secret($secret);
    $hash = hash_hmac($algo, pack('J', $step), $key, true);
    $o = ord($hash[strlen($hash) - 1]) & 0x0F;
    $n = ((ord($hash[$o]) & 0x7F) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
    return str_pad((string)($n % 10 ** $digits), $digits, '0', STR_PAD_LEFT);
}

/**
 * Controleert een code met ±1 stap speling (klokverschil). Geeft de gebruikte stap terug, of null.
 * Een stap die niet hoger is dan $lastStep wordt geweigerd, zodat een afgekeken code niet opnieuw werkt.
 */
function totp_verify(string $secret, string $code, ?int $lastStep, ?int $now = null): ?int
{
    $code = preg_replace('/\s+/', '', $code);
    if (!preg_match('/^\d{6}$/', $code)) return null;
    $current = intdiv($now ?? time(), TOTP_PERIOD);
    for ($step = $current - 1; $step <= $current + 1; $step++) {
        if ($lastStep !== null && $step <= $lastStep) continue;
        if (hash_equals(totp_code($secret, $step), $code)) return $step;
    }
    return null;
}

function totp_uri(string $secret, string $email): string
{
    $label = rawurlencode('HUA CMS:' . $email);
    return "otpauth://totp/$label?secret=$secret&issuer=" . rawurlencode('HUA CMS') . '&period=' . TOTP_PERIOD . '&digits=' . TOTP_DIGITS;
}

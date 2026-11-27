<?php
// Kopieer naar config.php en vul de gegevens van de server in. config.php staat niet in git.
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'oudegracht',
    'db_user' => 'root',
    'db_pass' => '',
    'session_timeout' => 1800,    // seconden zonder activiteit tot uitloggen
    'max_login_attempts' => 5,    // per IP per 15 minuten (ook voor 2FA-codes)
    'max_account_attempts' => 10, // per account per 15 minuten, ook als de aanvaller van IP wisselt
    'max_upload_mb' => 200,
    // Vast adres voor links in e-mails. Nooit de Host-header gebruiken: die kan een aanvaller vervalsen.
    'base_url' => 'http://localhost/HUA-2/src/admin/',
    'mail_from' => 'no-reply@hetutrechtsarchief.nl',
    // 'mail' = versturen met mail(); 'log' = alleen opslaan in mail_log (ontwikkelen zonder mailserver)
    'mail_mode' => 'log',
    'mail_log' => __DIR__ . '/../../mail.log',  // buiten de webmap
];

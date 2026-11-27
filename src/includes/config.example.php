<?php
// Kopieer naar config.php en vul de gegevens van de server in. config.php staat niet in git.
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'oudegracht',
    'db_user' => 'root',
    'db_pass' => '',
    'session_timeout' => 1800,   // seconden zonder activiteit tot uitloggen
    'max_login_attempts' => 5,   // per IP per 15 minuten
    'max_upload_mb' => 200,
];

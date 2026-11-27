<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    logout();
    flash('Je bent uitgelogd.');
}
redirect('login.php');

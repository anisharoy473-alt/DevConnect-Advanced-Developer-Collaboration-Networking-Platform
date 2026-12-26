<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
Auth::logout();
set_flash('info', 'You have been signed out.');
redirect('index.php');

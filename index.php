<?php
/**
 * Halaman masuk aplikasi: mengarahkan sesuai status session pengguna.
 */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/helper.php';

if (is_logged_in()) {
    redirect('dashboard/index.php');
}

redirect('auth/login.php');

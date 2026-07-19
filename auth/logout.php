<?php
/**
 * Mengakhiri session login pengguna dengan aman.
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/helper.php';

$_SESSION = array();

if (ini_get('session.use_cookies')) {
    $cookieParameters = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParameters['path'],
        $cookieParameters['domain'],
        $cookieParameters['secure'],
        $cookieParameters['httponly']
    );
}

session_destroy();
session_start();
set_flash('success', 'Anda telah keluar dari sistem.');

redirect('auth/login.php');

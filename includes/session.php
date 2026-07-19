<?php
/**
 * Inisialisasi dan pengamanan session aplikasi.
 */

require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_name('SMK_ICP_PAY_SESSION');
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    session_start();
}

if (!empty($_SESSION['login']) && !empty($_SESSION['last_activity'])) {
    if ((time() - (int) $_SESSION['last_activity']) > SESSION_TIMEOUT) {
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
        $_SESSION['flash'] = array(array(
            'type' => 'warning',
            'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
        ));
    }
}

if (!empty($_SESSION['login'])) {
    $_SESSION['last_activity'] = time();
}

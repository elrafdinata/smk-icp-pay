<?php
/**
 * Konfigurasi utama aplikasi SMK ICP PAY.
 * File ini mendeteksi alamat project secara otomatis saat berada di folder htdocs.
 */

date_default_timezone_set('Asia/Jakarta');

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/..'));
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'SMK ICP PAY');
}

if (!defined('APP_VERSION')) {
    define('APP_VERSION', '1.0.0');
}

/*
 * Contoh hasil otomatis pada XAMPP:
 * http://localhost/smk-icp-pay
 *
 * Jika project dipasang langsung di htdocs, APP_URL akan bernilai string kosong
 * sehingga URL tetap berjalan dari root localhost.
 */
$projectUrl = '';
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;

if ($documentRoot !== false && ROOT_PATH !== false) {
    $normalizedDocumentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
    $normalizedProjectPath = str_replace('\\', '/', ROOT_PATH);

    if (strpos($normalizedProjectPath, $normalizedDocumentRoot) === 0) {
        $projectUrl = substr($normalizedProjectPath, strlen($normalizedDocumentRoot));
    }
}

if (!defined('APP_URL')) {
    define('APP_URL', rtrim($projectUrl, '/'));
}

if (!defined('SESSION_TIMEOUT')) {
    define('SESSION_TIMEOUT', 7200);
}

if (!defined('DAILY_LATE_FEE')) {
    define('DAILY_LATE_FEE', 5000);
}

/**
 * Membuat URL aplikasi berdasarkan folder project saat ini.
 *
 * @param string $path Path relatif dari root aplikasi.
 * @return string
 */
function base_url($path = '')
{
    $path = ltrim((string) $path, '/');

    if ($path === '') {
        return APP_URL === '' ? '/' : APP_URL . '/';
    }

    return (APP_URL === '' ? '' : APP_URL) . '/' . $path;
}

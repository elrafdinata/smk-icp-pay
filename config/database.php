<?php
/**
 * Koneksi database MySQL/MariaDB menggunakan MySQLi.
 * Ubah konstanta di bawah hanya apabila konfigurasi XAMPP Anda berbeda.
 */

require_once __DIR__ . '/config.php';

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}

if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}

if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}

if (!defined('DB_NAME')) {
    define('DB_NAME', 'smk_icp_pay');
}

mysqli_report(MYSQLI_REPORT_OFF);

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL XAMPP aktif dan database smk_icp_pay sudah diimpor.');
}

if (!mysqli_set_charset($conn, 'utf8mb4')) {
    http_response_code(500);
    exit('Pengaturan karakter database gagal.');
}

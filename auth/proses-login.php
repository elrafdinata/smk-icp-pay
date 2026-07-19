<?php
/**
 * Memproses autentikasi pengguna menggunakan password_verify().
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('auth/login.php');
}

$csrfToken = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null;

if (!verify_csrf($csrfToken)) {
    set_flash('danger', 'Permintaan tidak valid. Silakan coba masuk kembali.');
    redirect('auth/login.php');
}

$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';

if ($username === '' || $password === '') {
    set_flash('warning', 'Username dan password wajib diisi.');
    redirect('auth/login.php');
}

$sql = 'SELECT id, username, password, nama, role, foto FROM users WHERE username = ? AND status = \'aktif\' LIMIT 1';
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    set_flash('danger', 'Sistem sedang mengalami gangguan. Silakan coba beberapa saat lagi.');
    redirect('auth/login.php');
}

mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$user || !password_verify($password, $user['password'])) {
    set_flash('danger', 'Username atau password tidak sesuai.');
    redirect('auth/login.php');
}

session_regenerate_id(true);

$_SESSION['login'] = true;
$_SESSION['id_user'] = (int) $user['id'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['role'] = $user['role'];
$_SESSION['foto'] = $user['foto'];
$_SESSION['last_activity'] = time();

$update = mysqli_prepare($conn, 'UPDATE users SET last_login = NOW() WHERE id = ?');
if ($update) {
    $idUser = (int) $user['id'];
    mysqli_stmt_bind_param($update, 'i', $idUser);
    mysqli_stmt_execute($update);
    mysqli_stmt_close($update);
}

set_flash('success', 'Selamat datang, ' . $user['nama'] . '. Anda berhasil masuk.');
redirect('dashboard/index.php');

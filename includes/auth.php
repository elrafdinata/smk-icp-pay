<?php
/**
 * Middleware sederhana untuk membatasi halaman yang memerlukan login/role tertentu.
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../config/helper.php';

/**
 * Memastikan pengunjung telah login.
 *
 * @return void
 */
function require_login()
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('auth/login.php');
    }
}

/**
 * Memastikan pengguna mempunyai salah satu role yang diizinkan.
 *
 * @param string|array $roles
 * @return void
 */
function require_role($roles)
{
    require_login();

    $allowedRoles = is_array($roles) ? $roles : array($roles);
    $currentRole = isset($_SESSION['role']) ? $_SESSION['role'] : '';

    if (!in_array($currentRole, $allowedRoles, true)) {
        set_flash('danger', 'Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
        redirect('dashboard/index.php');
    }
}

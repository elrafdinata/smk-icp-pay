<?php
/**
 * Memproses penghapusan siswa.
 * Hak akses: admin. Hanya menerima POST dengan token CSRF.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    set_flash('danger', 'Permintaan penghapusan tidak valid.');
    redirect('siswa/index.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) { set_flash('danger', 'Data siswa tidak valid.'); redirect('siswa/index.php'); }

$delete = mysqli_prepare($conn, 'DELETE FROM siswa WHERE id = ?');
if ($delete) {
    mysqli_stmt_bind_param($delete, 'i', $id);
    $deleted = mysqli_stmt_execute($delete);
    $affected = mysqli_stmt_affected_rows($delete);
    mysqli_stmt_close($delete);
    if ($deleted && $affected > 0) { set_flash('success', 'Data siswa berhasil dihapus.'); } else { set_flash('warning', 'Data siswa tidak ditemukan atau sudah dihapus.'); }
} else {
    set_flash('danger', 'Data siswa gagal dihapus.');
}
redirect('siswa/index.php');

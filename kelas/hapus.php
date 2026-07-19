<?php
/**
 * Memproses penghapusan kelas secara aman.
 * Kelas tidak dapat dihapus bila masih dipakai siswa atau tarif SPP.
 */

require_once __DIR__ . '/../includes/auth.php'; require_role('admin'); require_once __DIR__ . '/../config/database.php'; require_once __DIR__ . '/../config/helper.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) { set_flash('danger', 'Permintaan penghapusan tidak valid.'); redirect('kelas/index.php'); }
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0; if ($id <= 0) { set_flash('danger', 'Data kelas tidak valid.'); redirect('kelas/index.php'); }
$studentCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM siswa WHERE id_kelas = ' . $id); $tarifCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM tarif_spp WHERE id_kelas = ' . $id);
if ($studentCount > 0 || $tarifCount > 0) { set_flash('warning', 'Kelas tidak dapat dihapus karena masih dipakai oleh ' . $studentCount . ' siswa dan ' . $tarifCount . ' tarif SPP.'); redirect('kelas/index.php'); }
$delete = mysqli_prepare($conn, 'DELETE FROM kelas WHERE id = ?'); if ($delete) { mysqli_stmt_bind_param($delete, 'i', $id); $deleted = mysqli_stmt_execute($delete); $affected = mysqli_stmt_affected_rows($delete); mysqli_stmt_close($delete); if ($deleted && $affected > 0) { set_flash('success', 'Data kelas berhasil dihapus.'); } else { set_flash('warning', 'Data kelas tidak ditemukan atau sudah dihapus.'); } } else { set_flash('danger', 'Data kelas gagal dihapus.'); }
redirect('kelas/index.php');

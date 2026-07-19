<?php
/**
 * Memproses penghapusan tarif SPP.
 * Tarif yang telah dipakai transaksi tidak dapat dihapus agar riwayat aman.
 */

require_once __DIR__ . '/../includes/auth.php'; require_role('admin'); require_once __DIR__ . '/../config/database.php'; require_once __DIR__ . '/../config/helper.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) { set_flash('danger', 'Permintaan penghapusan tidak valid.'); redirect('tarif/index.php'); }
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0; if ($id <= 0) { set_flash('danger', 'Data tarif tidak valid.'); redirect('tarif/index.php'); }
$usageCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM pembayaran_spp WHERE id_tarif = ' . $id); if ($usageCount > 0) { set_flash('warning', 'Tarif tidak dapat dihapus karena sudah dipakai oleh ' . $usageCount . ' transaksi pembayaran. Nonaktifkan tarif jika tidak ingin digunakan lagi.'); redirect('tarif/index.php'); }
$delete = mysqli_prepare($conn, 'DELETE FROM tarif_spp WHERE id = ?'); if ($delete) { mysqli_stmt_bind_param($delete, 'i', $id); $deleted = mysqli_stmt_execute($delete); $affected = mysqli_stmt_affected_rows($delete); mysqli_stmt_close($delete); if ($deleted && $affected > 0) { set_flash('success', 'Tarif SPP berhasil dihapus.'); } else { set_flash('warning', 'Tarif SPP tidak ditemukan atau sudah dihapus.'); } } else { set_flash('danger', 'Tarif SPP gagal dihapus.'); }
redirect('tarif/index.php');

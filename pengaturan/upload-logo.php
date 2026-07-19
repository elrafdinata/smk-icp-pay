<?php
/**
 * Upload dan ganti logo sekolah.
 * Hak akses: admin.
 */

require_once __DIR__ . '/../includes/auth.php'; require_role('admin'); require_once __DIR__ . '/../config/database.php'; require_once __DIR__ . '/../config/helper.php'; require_once __DIR__ . '/../includes/alert.php';
$schoolResult = mysqli_query($conn, 'SELECT * FROM pengaturan ORDER BY id ASC LIMIT 1'); $schoolSetting = $schoolResult ? mysqli_fetch_assoc($schoolResult) : null; if (!$schoolSetting) { exit('Data pengaturan sekolah belum tersedia.'); }
$pageTitle = 'Upload Logo Sekolah'; $breadcrumb = 'Pengaturan'; $activeMenu = 'pengaturan';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) { set_flash('danger', 'Permintaan upload logo tidak valid.'); redirect('pengaturan/upload-logo.php'); }
    $upload = upload_school_logo(isset($_FILES['logo']) ? $_FILES['logo'] : null);
    if (!$upload['success']) { set_flash('danger', $upload['error']); redirect('pengaturan/upload-logo.php'); }
    $update = mysqli_prepare($conn, 'UPDATE pengaturan SET logo = ? WHERE id = ?');
    if ($update) { mysqli_stmt_bind_param($update, 'si', $upload['filename'], $schoolSetting['id']); $saved = mysqli_stmt_execute($update); mysqli_stmt_close($update); if ($saved) { if ($schoolSetting['logo'] && $schoolSetting['logo'] !== $upload['filename']) { remove_school_logo($schoolSetting['logo']); } set_flash('success', 'Logo sekolah berhasil diperbarui.'); redirect('pengaturan/index.php'); } }
    remove_school_logo($upload['filename']); set_flash('danger', 'Logo sekolah gagal diperbarui.'); redirect('pengaturan/upload-logo.php');
}
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><section class="page-heading"><div><h2>Upload Logo Sekolah</h2><p>Gunakan logo resmi untuk tampilan aplikasi dan dokumen cetak.</p></div><div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('pengaturan/index.php')); ?>"><?php echo ui_icon('back'); ?>Kembali</a></div></section><?php render_alerts(); ?><section class="module-card logo-upload-card"><div class="logo-preview-panel"><img src="<?php echo e(school_logo_url($schoolSetting['logo'])); ?>" alt="Logo <?php echo e($schoolSetting['nama_sekolah']); ?>"><div><span>LOGO SAAT INI</span><h3><?php echo e($schoolSetting['nama_sekolah']); ?></h3><p>Logo ini akan digunakan pada halaman login, dashboard, laporan, dan bukti pembayaran.</p></div></div><form method="post" action="<?php echo e(base_url('pengaturan/upload-logo.php')); ?>" enctype="multipart/form-data" class="module-card-body"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><div class="row g-3 align-items-end"><div class="col-md-8"><label class="form-label" for="logo">Pilih File Logo <span class="required-mark">*</span></label><input class="form-control" type="file" id="logo" name="logo" accept="image/jpeg,image/png" required><div class="form-text">Format JPG atau PNG, ukuran maksimal 2 MB. Disarankan gambar persegi dengan latar transparan atau putih.</div></div><div class="col-md-4"><button class="btn btn-primary btn-module w-100" type="submit"><?php echo ui_icon('info'); ?>Upload Logo</button></div></div></form></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

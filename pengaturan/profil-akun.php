<?php
/**
 * Profil akun pengguna aktif: ubah nama, email, password, dan avatar.
 */

require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$idUser = (int) $_SESSION['id_user'];
$userResult = mysqli_query($conn, 'SELECT * FROM users WHERE id = ' . $idUser . ' LIMIT 1');
$user = $userResult ? mysqli_fetch_assoc($userResult) : null;
if (!$user) { set_flash('danger', 'Akun pengguna tidak ditemukan.'); redirect('auth/logout.php'); }
$pageTitle = 'Profil Saya'; $breadcrumb = 'Profil Saya'; $activeMenu = 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $passwordLama = isset($_POST['password_lama']) ? $_POST['password_lama'] : '';
    $passwordBaru = isset($_POST['password_baru']) ? $_POST['password_baru'] : '';
    $errors = array();
    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) { $errors[] = 'Permintaan tidak valid.'; }
    if ($nama === '' || strlen($nama) > 100) { $errors[] = 'Nama wajib diisi maksimal 100 karakter.'; }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Format email tidak valid.'; }
    $newHash = null;
    if ($passwordLama !== '' || $passwordBaru !== '') {
        if (!password_verify($passwordLama, $user['password'])) { $errors[] = 'Password lama tidak sesuai.'; }
        if (strlen($passwordBaru) < 6) { $errors[] = 'Password baru minimal 6 karakter.'; }
        if (empty($errors)) { $newHash = password_hash($passwordBaru, PASSWORD_DEFAULT); }
    }
    if (empty($errors)) {
        if ($newHash) { $statement = mysqli_prepare($conn, 'UPDATE users SET nama = ?, email = ?, password = ? WHERE id = ?'); mysqli_stmt_bind_param($statement, 'sssi', $nama, $email, $newHash, $idUser); }
        else { $statement = mysqli_prepare($conn, 'UPDATE users SET nama = ?, email = ? WHERE id = ?'); mysqli_stmt_bind_param($statement, 'ssi', $nama, $email, $idUser); }
        $saved = $statement && mysqli_stmt_execute($statement); if ($statement) { mysqli_stmt_close($statement); }
        if ($saved) { $_SESSION['nama'] = $nama; log_activity($conn, $idUser, 'Memperbarui profil akun', 'Pengguna memperbarui informasi profil'); set_flash('success', 'Profil akun berhasil diperbarui.'); redirect('pengaturan/profil-akun.php'); }
        $errors[] = 'Profil akun gagal diperbarui.';
    }
    foreach ($errors as $error) { set_flash('danger', $error); }
}

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><section class="page-heading"><div><h2>Profil Saya</h2><p>Kelola informasi dan keamanan akun Anda.</p></div><div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('dashboard/index.php')); ?>"><?php echo ui_icon('back'); ?>Kembali</a></div></section><?php render_alerts(); ?><section class="account-profile-layout"><aside class="module-card account-summary"><span class="profile-avatar-xl"><?php echo e(initials($user['nama'])); ?></span><h3><?php echo e($user['nama']); ?></h3><p><?php echo e($user['username']); ?></p><span class="status-pill status-active"><?php echo e(role_label($user['role'])); ?></span><dl class="detail-list mt-3"><div><dt>Status Akun</dt><dd><?php echo e(ucfirst($user['status'])); ?></dd></div><div><dt>Login Terakhir</dt><dd><?php echo e(format_tanggal_indonesia($user['last_login'], true)); ?></dd></div></dl></aside><form method="post" class="module-card form-card account-profile-form"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('user'); ?>Informasi Akun</h3><div class="row g-3"><div class="col-md-6"><label class="form-label">Username</label><input class="form-control bg-light" value="<?php echo e($user['username']); ?>" readonly></div><div class="col-md-6"><label class="form-label" for="nama">Nama Lengkap</label><input class="form-control" id="nama" name="nama" value="<?php echo e($user['nama']); ?>" required></div><div class="col-12"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="<?php echo e($user['email']); ?>"></div></div></section><section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('key'); ?>Ubah Password <span class="text-secondary fw-normal">(opsional)</span></h3><div class="row g-3"><div class="col-md-6"><label class="form-label" for="password_lama">Password Lama</label><input class="form-control" type="password" id="password_lama" name="password_lama"></div><div class="col-md-6"><label class="form-label" for="password_baru">Password Baru</label><input class="form-control" type="password" id="password_baru" name="password_baru" minlength="6"><div class="form-text">Minimal 6 karakter.</div></div></div></section><div class="form-actions"><button class="btn btn-primary btn-module" type="submit"><?php echo ui_icon('edit'); ?>Simpan Profil</button></div></form></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

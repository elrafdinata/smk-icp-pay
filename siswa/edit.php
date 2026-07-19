<?php
/**
 * Form edit data siswa.
 * Hak akses: admin.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) { set_flash('danger', 'Data siswa tidak valid.'); redirect('siswa/index.php'); }

$studentResult = mysqli_query($conn, 'SELECT * FROM siswa WHERE id = ' . $id . ' LIMIT 1');
$student = $studentResult ? mysqli_fetch_assoc($studentResult) : null;
if (!$student) { set_flash('danger', 'Data siswa tidak ditemukan.'); redirect('siswa/index.php'); }

$pageTitle = 'Edit Siswa'; $breadcrumb = 'Data Siswa'; $activeMenu = 'siswa';
$classes = array();
$classResult = mysqli_query($conn, "SELECT k.id, k.nama_kelas, j.nama_jurusan FROM kelas k INNER JOIN jurusan j ON j.id = k.id_jurusan WHERE k.status = 'aktif' OR k.id = " . (int) $student['id_kelas'] . " ORDER BY k.tingkat DESC, k.nama_kelas ASC");
if ($classResult) { while ($class = mysqli_fetch_assoc($classResult)) { $classes[] = $class; } }
$form = $student;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = array('nis', 'nisn', 'nama_siswa', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'no_telepon', 'email', 'nama_wali', 'no_telepon_wali', 'id_kelas', 'tanggal_masuk', 'status');
    foreach ($fields as $field) { if (isset($_POST[$field])) { $form[$field] = is_string($_POST[$field]) ? trim($_POST[$field]) : $_POST[$field]; } }
    $errors = array();
    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) { $errors[] = 'Permintaan tidak valid. Silakan ulangi pengisian form.'; }
    if ($form['nis'] === '' || !preg_match('/^[A-Za-z0-9._-]{3,20}$/', $form['nis'])) { $errors[] = 'NIS wajib diisi dengan format yang valid.'; }
    if ($form['nama_siswa'] === '') { $errors[] = 'Nama siswa wajib diisi.'; }
    if (!in_array($form['jenis_kelamin'], array('Laki-laki', 'Perempuan'), true)) { $errors[] = 'Jenis kelamin tidak valid.'; }
    if ((int) $form['id_kelas'] <= 0) { $errors[] = 'Kelas wajib dipilih.'; }
    if (!in_array($form['status'], array('aktif', 'nonaktif', 'lulus', 'pindah'), true)) { $errors[] = 'Status siswa tidak valid.'; }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Format email siswa tidak valid.'; }

    $check = mysqli_prepare($conn, 'SELECT id FROM siswa WHERE nis = ? AND id != ? LIMIT 1');
    if ($check) { mysqli_stmt_bind_param($check, 'si', $form['nis'], $id); mysqli_stmt_execute($check); $checkResult = mysqli_stmt_get_result($check); if ($checkResult && mysqli_fetch_assoc($checkResult)) { $errors[] = 'NIS sudah digunakan oleh siswa lain.'; } mysqli_stmt_close($check); }

    if (empty($errors)) {
        $idKelas = (int) $form['id_kelas'];
        $nisn = $form['nisn'] !== '' ? $form['nisn'] : null; $tempat = $form['tempat_lahir'] !== '' ? $form['tempat_lahir'] : null; $tanggalLahir = $form['tanggal_lahir'] !== '' ? $form['tanggal_lahir'] : null; $alamat = $form['alamat'] !== '' ? $form['alamat'] : null; $telepon = $form['no_telepon'] !== '' ? $form['no_telepon'] : null; $email = $form['email'] !== '' ? $form['email'] : null; $wali = $form['nama_wali'] !== '' ? $form['nama_wali'] : null; $teleponWali = $form['no_telepon_wali'] !== '' ? $form['no_telepon_wali'] : null; $tanggalMasuk = $form['tanggal_masuk'] !== '' ? $form['tanggal_masuk'] : null;
        $update = mysqli_prepare($conn, 'UPDATE siswa SET nis = ?, nisn = ?, nama_siswa = ?, jenis_kelamin = ?, tempat_lahir = ?, tanggal_lahir = ?, alamat = ?, no_telepon = ?, email = ?, nama_wali = ?, no_telepon_wali = ?, id_kelas = ?, tanggal_masuk = ?, status = ? WHERE id = ?');
        if ($update) {
            mysqli_stmt_bind_param($update, str_repeat('s', 11) . 'issi', $form['nis'], $nisn, $form['nama_siswa'], $form['jenis_kelamin'], $tempat, $tanggalLahir, $alamat, $telepon, $email, $wali, $teleponWali, $idKelas, $tanggalMasuk, $form['status'], $id);
            $saved = mysqli_stmt_execute($update); mysqli_stmt_close($update);
            if ($saved) { set_flash('success', 'Data siswa berhasil diperbarui.'); redirect('siswa/detail.php?id=' . $id); }
        }
        $errors[] = 'Data siswa gagal diperbarui. Silakan coba kembali.';
    }
    foreach ($errors as $error) { set_flash('danger', $error); }
}

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><section class="page-heading"><div><h2>Edit Siswa</h2><p>Perbarui informasi <?php echo e($student['nama_siswa']); ?>.</p></div><div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('siswa/detail.php?id=' . $id)); ?>"><?php echo ui_icon('back'); ?>Kembali</a></div></section><?php render_alerts(); ?>
<form method="post" action="<?php echo e(base_url('siswa/edit.php?id=' . $id)); ?>" class="module-card form-card"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
<section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('user'); ?>Identitas Siswa</h3><div class="row g-3"><div class="col-md-4"><label class="form-label" for="nis">NIS <span class="required-mark">*</span></label><input class="form-control" id="nis" name="nis" maxlength="20" value="<?php echo e($form['nis']); ?>" required></div><div class="col-md-4"><label class="form-label" for="nisn">NISN</label><input class="form-control" id="nisn" name="nisn" maxlength="20" value="<?php echo e($form['nisn']); ?>"></div><div class="col-md-4"><label class="form-label" for="nama_siswa">Nama Lengkap <span class="required-mark">*</span></label><input class="form-control" id="nama_siswa" name="nama_siswa" maxlength="100" value="<?php echo e($form['nama_siswa']); ?>" required></div><div class="col-md-4"><label class="form-label" for="jenis_kelamin">Jenis Kelamin <span class="required-mark">*</span></label><select class="form-select" id="jenis_kelamin" name="jenis_kelamin"><option value="Laki-laki" <?php echo $form['jenis_kelamin'] === 'Laki-laki' ? 'selected' : ''; ?>>Laki-laki</option><option value="Perempuan" <?php echo $form['jenis_kelamin'] === 'Perempuan' ? 'selected' : ''; ?>>Perempuan</option></select></div><div class="col-md-4"><label class="form-label" for="tempat_lahir">Tempat Lahir</label><input class="form-control" id="tempat_lahir" name="tempat_lahir" maxlength="50" value="<?php echo e($form['tempat_lahir']); ?>"></div><div class="col-md-4"><label class="form-label" for="tanggal_lahir">Tanggal Lahir</label><input class="form-control" type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo e($form['tanggal_lahir']); ?>"></div></div></section>
<section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('school'); ?>Data Akademik</h3><div class="row g-3"><div class="col-md-5"><label class="form-label" for="id_kelas">Kelas <span class="required-mark">*</span></label><select class="form-select" id="id_kelas" name="id_kelas"><option value="">Pilih kelas</option><?php foreach ($classes as $class) : ?><option value="<?php echo (int) $class['id']; ?>" <?php echo (int) $form['id_kelas'] === (int) $class['id'] ? 'selected' : ''; ?>><?php echo e($class['nama_kelas'] . ' — ' . $class['nama_jurusan']); ?></option><?php endforeach; ?></select></div><div class="col-md-4"><label class="form-label" for="tanggal_masuk">Tanggal Masuk</label><input class="form-control" type="date" id="tanggal_masuk" name="tanggal_masuk" value="<?php echo e($form['tanggal_masuk']); ?>"></div><div class="col-md-3"><label class="form-label" for="status">Status <span class="required-mark">*</span></label><select class="form-select" id="status" name="status"><option value="aktif" <?php echo $form['status'] === 'aktif' ? 'selected' : ''; ?>>Aktif</option><option value="nonaktif" <?php echo $form['status'] === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option><option value="lulus" <?php echo $form['status'] === 'lulus' ? 'selected' : ''; ?>>Lulus</option><option value="pindah" <?php echo $form['status'] === 'pindah' ? 'selected' : ''; ?>>Pindah</option></select></div></div></section>
<section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('contact'); ?>Kontak &amp; Wali</h3><div class="row g-3"><div class="col-md-6"><label class="form-label" for="email">Email Siswa</label><input class="form-control" type="email" id="email" name="email" maxlength="100" value="<?php echo e($form['email']); ?>"></div><div class="col-md-6"><label class="form-label" for="no_telepon">Nomor Telepon Siswa</label><input class="form-control" id="no_telepon" name="no_telepon" maxlength="20" value="<?php echo e($form['no_telepon']); ?>"></div><div class="col-md-6"><label class="form-label" for="nama_wali">Nama Wali</label><input class="form-control" id="nama_wali" name="nama_wali" maxlength="100" value="<?php echo e($form['nama_wali']); ?>"></div><div class="col-md-6"><label class="form-label" for="no_telepon_wali">Nomor Telepon Wali</label><input class="form-control" id="no_telepon_wali" name="no_telepon_wali" maxlength="20" value="<?php echo e($form['no_telepon_wali']); ?>"></div><div class="col-12"><label class="form-label" for="alamat">Alamat</label><textarea class="form-control" id="alamat" name="alamat" rows="3"><?php echo e($form['alamat']); ?></textarea></div></div></section>
<div class="form-actions"><a class="btn btn-light btn-module" href="<?php echo e(base_url('siswa/detail.php?id=' . $id)); ?>">Batal</a><button class="btn btn-primary btn-module" type="submit"><?php echo ui_icon('edit'); ?>Simpan Perubahan</button></div></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

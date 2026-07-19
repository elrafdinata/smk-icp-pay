<?php
/**
 * Form tambah siswa baru dan opsional pembuatan akun login siswa.
 * Hak akses: admin.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Tambah Siswa';
$breadcrumb = 'Data Siswa';
$activeMenu = 'siswa';
$classes = array();
$classResult = mysqli_query($conn, "SELECT k.id, k.nama_kelas, j.nama_jurusan FROM kelas k INNER JOIN jurusan j ON j.id = k.id_jurusan WHERE k.status = 'aktif' ORDER BY k.tingkat DESC, k.nama_kelas ASC");
if ($classResult) { while ($class = mysqli_fetch_assoc($classResult)) { $classes[] = $class; } }

$form = array('nis' => '', 'nisn' => '', 'nama_siswa' => '', 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => '', 'tanggal_lahir' => '', 'alamat' => '', 'no_telepon' => '', 'email' => '', 'nama_wali' => '', 'no_telepon_wali' => '', 'id_kelas' => '', 'tanggal_masuk' => date('Y-m-d'), 'status' => 'aktif', 'buat_akun' => '', 'username' => '', 'password' => '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) { if (isset($_POST[$key])) { $form[$key] = is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key]; } }
    $errors = array();
    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) { $errors[] = 'Permintaan tidak valid. Silakan ulangi pengisian form.'; }
    if ($form['nis'] === '' || !preg_match('/^[A-Za-z0-9._-]{3,20}$/', $form['nis'])) { $errors[] = 'NIS wajib diisi dengan 3–20 karakter huruf, angka, titik, garis bawah, atau tanda minus.'; }
    if ($form['nama_siswa'] === '') { $errors[] = 'Nama siswa wajib diisi.'; }
    if (!in_array($form['jenis_kelamin'], array('Laki-laki', 'Perempuan'), true)) { $errors[] = 'Jenis kelamin tidak valid.'; }
    if ((int) $form['id_kelas'] <= 0) { $errors[] = 'Kelas wajib dipilih.'; }
    if (!in_array($form['status'], array('aktif', 'nonaktif', 'lulus', 'pindah'), true)) { $errors[] = 'Status siswa tidak valid.'; }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Format email siswa tidak valid.'; }
    if ($form['buat_akun'] === '1') {
        if ($form['username'] === '') { $form['username'] = $form['nis']; }
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $form['username'])) { $errors[] = 'Username akun siswa tidak valid.'; }
        if (strlen($form['password']) < 6) { $errors[] = 'Password akun siswa minimal 6 karakter.'; }
    }

    $nisCheck = mysqli_prepare($conn, 'SELECT id FROM siswa WHERE nis = ? LIMIT 1');
    if ($nisCheck) { mysqli_stmt_bind_param($nisCheck, 's', $form['nis']); mysqli_stmt_execute($nisCheck); $nisExists = mysqli_stmt_get_result($nisCheck); if ($nisExists && mysqli_fetch_assoc($nisExists)) { $errors[] = 'NIS sudah digunakan oleh siswa lain.'; } mysqli_stmt_close($nisCheck); }
    if ($form['buat_akun'] === '1') { $userCheck = mysqli_prepare($conn, 'SELECT id FROM users WHERE username = ? LIMIT 1'); if ($userCheck) { mysqli_stmt_bind_param($userCheck, 's', $form['username']); mysqli_stmt_execute($userCheck); $userExists = mysqli_stmt_get_result($userCheck); if ($userExists && mysqli_fetch_assoc($userExists)) { $errors[] = 'Username akun sudah digunakan.'; } mysqli_stmt_close($userCheck); } }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        $idUser = null;
        $success = true;
        if ($form['buat_akun'] === '1') {
            $passwordHash = password_hash($form['password'], PASSWORD_DEFAULT);
            $accountStatement = mysqli_prepare($conn, "INSERT INTO users (username, password, nama, email, role, status) VALUES (?, ?, ?, ?, 'siswa', 'aktif')");
            if (!$accountStatement) { $success = false; } else { mysqli_stmt_bind_param($accountStatement, 'ssss', $form['username'], $passwordHash, $form['nama_siswa'], $form['email']); $success = mysqli_stmt_execute($accountStatement); $idUser = mysqli_insert_id($conn); mysqli_stmt_close($accountStatement); }
        }
        if ($success) {
            $idKelas = (int) $form['id_kelas'];
            $nisn = $form['nisn'] !== '' ? $form['nisn'] : null; $tempat = $form['tempat_lahir'] !== '' ? $form['tempat_lahir'] : null; $tanggalLahir = $form['tanggal_lahir'] !== '' ? $form['tanggal_lahir'] : null; $alamat = $form['alamat'] !== '' ? $form['alamat'] : null; $telepon = $form['no_telepon'] !== '' ? $form['no_telepon'] : null; $email = $form['email'] !== '' ? $form['email'] : null; $wali = $form['nama_wali'] !== '' ? $form['nama_wali'] : null; $teleponWali = $form['no_telepon_wali'] !== '' ? $form['no_telepon_wali'] : null; $tanggalMasuk = $form['tanggal_masuk'] !== '' ? $form['tanggal_masuk'] : null;
            $studentStatement = mysqli_prepare($conn, 'INSERT INTO siswa (nis, nisn, nama_siswa, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, no_telepon, email, nama_wali, no_telepon_wali, id_kelas, id_user, tanggal_masuk, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            if (!$studentStatement) { $success = false; } else { mysqli_stmt_bind_param($studentStatement, str_repeat('s', 11) . 'iiss', $form['nis'], $nisn, $form['nama_siswa'], $form['jenis_kelamin'], $tempat, $tanggalLahir, $alamat, $telepon, $email, $wali, $teleponWali, $idKelas, $idUser, $tanggalMasuk, $form['status']); $success = mysqli_stmt_execute($studentStatement); mysqli_stmt_close($studentStatement); }
        }
        if ($success) { mysqli_commit($conn); set_flash('success', 'Data siswa berhasil ditambahkan' . ($form['buat_akun'] === '1' ? ' beserta akun login.' : '.')); redirect('siswa/index.php'); }
        mysqli_rollback($conn); $errors[] = 'Data siswa gagal disimpan. Silakan coba kembali.';
    }
    foreach ($errors as $error) { set_flash('danger', $error); }
}

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><section class="page-heading"><div><h2>Tambah Siswa</h2><p>Lengkapi data siswa baru dengan benar.</p></div><div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('siswa/index.php')); ?>"><?php echo ui_icon('back'); ?>Kembali</a></div></section><?php render_alerts(); ?>
<form method="post" action="<?php echo e(base_url('siswa/tambah.php')); ?>" class="module-card form-card"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
<section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('user'); ?>Identitas Siswa</h3><div class="row g-3"><div class="col-md-4"><label class="form-label" for="nis">NIS <span class="required-mark">*</span></label><input class="form-control" id="nis" name="nis" maxlength="20" value="<?php echo e($form['nis']); ?>" required></div><div class="col-md-4"><label class="form-label" for="nisn">NISN</label><input class="form-control" id="nisn" name="nisn" maxlength="20" value="<?php echo e($form['nisn']); ?>"></div><div class="col-md-4"><label class="form-label" for="nama_siswa">Nama Lengkap <span class="required-mark">*</span></label><input class="form-control" id="nama_siswa" name="nama_siswa" maxlength="100" value="<?php echo e($form['nama_siswa']); ?>" required></div><div class="col-md-4"><label class="form-label" for="jenis_kelamin">Jenis Kelamin <span class="required-mark">*</span></label><select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required><option value="Laki-laki" <?php echo $form['jenis_kelamin'] === 'Laki-laki' ? 'selected' : ''; ?>>Laki-laki</option><option value="Perempuan" <?php echo $form['jenis_kelamin'] === 'Perempuan' ? 'selected' : ''; ?>>Perempuan</option></select></div><div class="col-md-4"><label class="form-label" for="tempat_lahir">Tempat Lahir</label><input class="form-control" id="tempat_lahir" name="tempat_lahir" maxlength="50" value="<?php echo e($form['tempat_lahir']); ?>"></div><div class="col-md-4"><label class="form-label" for="tanggal_lahir">Tanggal Lahir</label><input class="form-control" type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo e($form['tanggal_lahir']); ?>"></div></div></section>
<section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('school'); ?>Data Akademik</h3><div class="row g-3"><div class="col-md-5"><label class="form-label" for="id_kelas">Kelas <span class="required-mark">*</span></label><select class="form-select" id="id_kelas" name="id_kelas" required><option value="">Pilih kelas</option><?php foreach ($classes as $class) : ?><option value="<?php echo (int) $class['id']; ?>" <?php echo (int) $form['id_kelas'] === (int) $class['id'] ? 'selected' : ''; ?>><?php echo e($class['nama_kelas'] . ' — ' . $class['nama_jurusan']); ?></option><?php endforeach; ?></select></div><div class="col-md-4"><label class="form-label" for="tanggal_masuk">Tanggal Masuk</label><input class="form-control" type="date" id="tanggal_masuk" name="tanggal_masuk" value="<?php echo e($form['tanggal_masuk']); ?>"></div><div class="col-md-3"><label class="form-label" for="status">Status <span class="required-mark">*</span></label><select class="form-select" id="status" name="status"><option value="aktif" <?php echo $form['status'] === 'aktif' ? 'selected' : ''; ?>>Aktif</option><option value="nonaktif" <?php echo $form['status'] === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option><option value="lulus" <?php echo $form['status'] === 'lulus' ? 'selected' : ''; ?>>Lulus</option><option value="pindah" <?php echo $form['status'] === 'pindah' ? 'selected' : ''; ?>>Pindah</option></select></div></div></section>
<section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('contact'); ?>Kontak &amp; Wali</h3><div class="row g-3"><div class="col-md-6"><label class="form-label" for="email">Email Siswa</label><input class="form-control" type="email" id="email" name="email" maxlength="100" value="<?php echo e($form['email']); ?>"></div><div class="col-md-6"><label class="form-label" for="no_telepon">Nomor Telepon Siswa</label><input class="form-control" id="no_telepon" name="no_telepon" maxlength="20" value="<?php echo e($form['no_telepon']); ?>"></div><div class="col-md-6"><label class="form-label" for="nama_wali">Nama Wali</label><input class="form-control" id="nama_wali" name="nama_wali" maxlength="100" value="<?php echo e($form['nama_wali']); ?>"></div><div class="col-md-6"><label class="form-label" for="no_telepon_wali">Nomor Telepon Wali</label><input class="form-control" id="no_telepon_wali" name="no_telepon_wali" maxlength="20" value="<?php echo e($form['no_telepon_wali']); ?>"></div><div class="col-12"><label class="form-label" for="alamat">Alamat</label><textarea class="form-control" id="alamat" name="alamat" rows="3"><?php echo e($form['alamat']); ?></textarea></div></div></section>
<section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('key'); ?>Akun Login Siswa <span class="text-secondary fw-normal">(opsional)</span></h3><div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="buat_akun" name="buat_akun" value="1" <?php echo $form['buat_akun'] === '1' ? 'checked' : ''; ?>><label class="form-check-label" for="buat_akun">Buatkan akun agar siswa dapat login ke portal siswa.</label></div><div class="row g-3"><div class="col-md-6"><label class="form-label" for="username">Username</label><input class="form-control" id="username" name="username" maxlength="50" value="<?php echo e($form['username']); ?>" placeholder="Kosongkan untuk memakai NIS"></div><div class="col-md-6"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" minlength="6" placeholder="Minimal 6 karakter"><div class="form-text">Hanya diperlukan jika akun login dibuat.</div></div></div></section>
<div class="form-actions"><a class="btn btn-light btn-module" href="<?php echo e(base_url('siswa/index.php')); ?>">Batal</a><button class="btn btn-primary btn-module" type="submit"><?php echo ui_icon('plus'); ?>Simpan Siswa</button></div></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

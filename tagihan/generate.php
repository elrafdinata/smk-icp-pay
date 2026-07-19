<?php
/**
 * Generate tagihan bulanan untuk seluruh siswa aktif.
 * Hak akses: admin.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Generate Tagihan';
$breadcrumb = 'Tagihan SPP';
$activeMenu = 'tagihan';
$months = array('Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$activeYear = mysqli_query($conn, "SELECT * FROM tahun_ajaran WHERE status = 'aktif' ORDER BY id DESC LIMIT 1");
$yearData = $activeYear ? mysqli_fetch_assoc($activeYear) : null;
$form = array('bulan' => $months[(int) date('n') - 1], 'tahun' => date('Y'), 'jatuh_tempo' => date('Y-m-10'), 'keterangan' => 'Tagihan SPP bulanan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) { if (isset($_POST[$key])) { $form[$key] = trim((string) $_POST[$key]); } }
    $errors = array();
    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) { $errors[] = 'Permintaan tidak valid.'; }
    if (!$yearData) { $errors[] = 'Tidak ada tahun ajaran aktif. Atur terlebih dahulu pada halaman Pengaturan.'; }
    if (!in_array($form['bulan'], $months, true)) { $errors[] = 'Bulan tagihan tidak valid.'; }
    $year = (int) $form['tahun']; if ($year < 2000 || $year > 2100) { $errors[] = 'Tahun tagihan tidak valid.'; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['jatuh_tempo'])) { $errors[] = 'Tanggal jatuh tempo tidak valid.'; }

    if (empty($errors)) {
        $students = array();
        $studentQuery = "SELECT s.id, s.id_kelas, k.tingkat, k.id_jurusan FROM siswa s INNER JOIN kelas k ON k.id = s.id_kelas WHERE s.status = 'aktif' AND k.id_tahun_ajaran = " . (int) $yearData['id'];
        $studentResult = mysqli_query($conn, $studentQuery);
        if ($studentResult) { while ($student = mysqli_fetch_assoc($studentResult)) { $students[] = $student; } }
        mysqli_begin_transaction($conn);
        $created = 0; $skipped = 0; $withoutTariff = 0; $success = true;
        foreach ($students as $student) {
            $tariffQuery = "SELECT t.id, t.nominal FROM tarif_spp t WHERE t.status = 'aktif' AND t.id_tahun_ajaran = " . (int) $yearData['id'] . " AND t.tingkat = '" . mysqli_real_escape_string($conn, $student['tingkat']) . "' AND (t.id_kelas = " . (int) $student['id_kelas'] . " OR (t.id_kelas IS NULL AND t.id_jurusan = " . (int) $student['id_jurusan'] . ") OR (t.id_kelas IS NULL AND t.id_jurusan IS NULL)) ORDER BY CASE WHEN t.id_kelas = " . (int) $student['id_kelas'] . " THEN 1 WHEN t.id_jurusan = " . (int) $student['id_jurusan'] . " THEN 2 ELSE 3 END LIMIT 1";
            $tariffResult = mysqli_query($conn, $tariffQuery); $tariff = $tariffResult ? mysqli_fetch_assoc($tariffResult) : null;
            if (!$tariff) { $withoutTariff++; continue; }
            $exists = (int) db_scalar($conn, "SELECT COUNT(*) FROM tagihan_spp WHERE id_siswa = " . (int) $student['id'] . " AND bulan = '" . mysqli_real_escape_string($conn, $form['bulan']) . "' AND tahun = {$year} AND id_tahun_ajaran = " . (int) $yearData['id']);
            if ($exists > 0) { $skipped++; continue; }
            $noTagihan = generate_bill_number($conn, $form['bulan'], $year);
            $statement = mysqli_prepare($conn, "INSERT INTO tagihan_spp (no_tagihan, id_siswa, id_tarif, id_tahun_ajaran, bulan, tahun, jatuh_tempo, nominal, diskon, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$statement) { $success = false; break; }
            $studentId = (int) $student['id']; $tariffId = (int) $tariff['id']; $academicId = (int) $yearData['id']; $nominal = (float) $tariff['nominal']; $discountInfo = get_student_discount($conn, $studentId, $nominal, $form['jatuh_tempo']); $discount = (float) $discountInfo['amount'];
            mysqli_stmt_bind_param($statement, 'siiisisdds', $noTagihan, $studentId, $tariffId, $academicId, $form['bulan'], $year, $form['jatuh_tempo'], $nominal, $discount, $form['keterangan']);
            if (!mysqli_stmt_execute($statement)) { $success = false; mysqli_stmt_close($statement); break; }
            mysqli_stmt_close($statement); $created++;
        }
        if ($success) { mysqli_commit($conn); log_activity($conn, (int) $_SESSION['id_user'], 'Generate tagihan SPP', 'Membuat ' . $created . ' tagihan periode ' . $form['bulan'] . ' ' . $year); create_notification($conn, null, 'Tagihan SPP berhasil dibuat', $created . ' tagihan periode ' . $form['bulan'] . ' ' . $year . ' telah dibuat.', 'tagihan', 'tagihan/index.php'); set_flash('success', $created . ' tagihan berhasil dibuat. ' . $skipped . ' data dilewati karena sudah ada tagihan. ' . ($withoutTariff ? $withoutTariff . ' siswa belum memiliki tarif.' : '')); redirect('tagihan/index.php'); }
        mysqli_rollback($conn); $errors[] = 'Generate tagihan gagal. Tidak ada data yang disimpan.';
    }
    foreach ($errors as $error) { set_flash('danger', $error); }
}

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><section class="page-heading"><div><h2>Generate Tagihan SPP</h2><p>Buat tagihan otomatis untuk semua siswa aktif pada tahun ajaran aktif.</p></div><div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('tagihan/index.php')); ?>"><?php echo ui_icon('back'); ?>Kembali</a></div></section><?php render_alerts(); ?><form method="post" action="<?php echo e(base_url('tagihan/generate.php')); ?>" class="module-card form-card" data-confirm="Generate tagihan untuk seluruh siswa aktif? Data tagihan yang sudah ada tidak akan dibuat ulang."><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><section class="form-section"><h3 class="form-section-title"><?php echo ui_icon('money'); ?>Periode Tagihan</h3><div class="row g-3"><div class="col-md-4"><label class="form-label" for="bulan">Bulan <span class="required-mark">*</span></label><select class="form-select" id="bulan" name="bulan"><?php foreach ($months as $month) : ?><option value="<?php echo e($month); ?>" <?php echo $form['bulan'] === $month ? 'selected' : ''; ?>><?php echo e($month); ?></option><?php endforeach; ?></select></div><div class="col-md-4"><label class="form-label" for="tahun">Tahun <span class="required-mark">*</span></label><input class="form-control" type="number" min="2000" max="2100" id="tahun" name="tahun" value="<?php echo e($form['tahun']); ?>"></div><div class="col-md-4"><label class="form-label" for="jatuh_tempo">Jatuh Tempo <span class="required-mark">*</span></label><input class="form-control" type="date" id="jatuh_tempo" name="jatuh_tempo" value="<?php echo e($form['jatuh_tempo']); ?>"></div><div class="col-12"><label class="form-label">Tahun Ajaran Aktif</label><div class="form-control bg-light"><?php echo e($yearData ? $yearData['tahun_ajaran'] . ' · ' . ucfirst($yearData['semester']) : 'Belum ada tahun ajaran aktif'); ?></div></div><div class="col-12"><label class="form-label" for="keterangan">Keterangan</label><input class="form-control" id="keterangan" name="keterangan" maxlength="255" value="<?php echo e($form['keterangan']); ?>"></div></div></section><div class="form-actions"><a class="btn btn-light btn-module" href="<?php echo e(base_url('tagihan/index.php')); ?>">Batal</a><button class="btn btn-primary btn-module" type="submit"><?php echo ui_icon('plus'); ?>Generate Tagihan</button></div></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

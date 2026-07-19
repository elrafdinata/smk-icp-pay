<?php
/**
 * Form dan proses pencatatan pembayaran SPP.
 * Hak akses: admin dan petugas.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role(array('admin', 'petugas'));
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Input Pembayaran';
$breadcrumb = 'Pembayaran SPP';
$activeMenu = 'pembayaran';
$pageScript = 'pembayaran.js';
$currentUserId = (int) $_SESSION['id_user'];
$months = array('Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$selectedStudentId = isset($_GET['id_siswa']) ? (int) $_GET['id_siswa'] : (isset($_POST['id_siswa']) ? (int) $_POST['id_siswa'] : 0);

$students = array();
$studentsResult = mysqli_query($conn, "SELECT s.id, s.nis, s.nama_siswa, k.nama_kelas FROM siswa s INNER JOIN kelas k ON k.id = s.id_kelas WHERE s.status = 'aktif' ORDER BY s.nama_siswa ASC");
if ($studentsResult) { while ($studentItem = mysqli_fetch_assoc($studentsResult)) { $students[] = $studentItem; } }

$student = null;
$tariff = null;
if ($selectedStudentId > 0) {
    $studentQuery = "SELECT s.id, s.nis, s.nama_siswa, s.email, s.no_telepon, k.id AS id_kelas, k.nama_kelas, k.tingkat, k.id_jurusan, j.nama_jurusan, ta.id AS id_tahun_ajaran, ta.tahun_ajaran, ta.semester
                     FROM siswa s
                     INNER JOIN kelas k ON k.id = s.id_kelas
                     INNER JOIN jurusan j ON j.id = k.id_jurusan
                     INNER JOIN tahun_ajaran ta ON ta.id = k.id_tahun_ajaran
                     WHERE s.id = {$selectedStudentId} AND s.status = 'aktif' LIMIT 1";
    $studentResult = mysqli_query($conn, $studentQuery);
    $student = $studentResult ? mysqli_fetch_assoc($studentResult) : null;

    if ($student) {
        $tariffQuery = "SELECT t.*, k.nama_kelas AS tarif_kelas, j.nama_jurusan AS tarif_jurusan
                        FROM tarif_spp t
                        LEFT JOIN kelas k ON k.id = t.id_kelas
                        LEFT JOIN jurusan j ON j.id = t.id_jurusan
                        WHERE t.status = 'aktif'
                          AND t.id_tahun_ajaran = " . (int) $student['id_tahun_ajaran'] . "
                          AND t.tingkat = '" . mysqli_real_escape_string($conn, $student['tingkat']) . "'
                          AND (t.id_kelas = " . (int) $student['id_kelas'] . " OR (t.id_kelas IS NULL AND t.id_jurusan = " . (int) $student['id_jurusan'] . ") OR (t.id_kelas IS NULL AND t.id_jurusan IS NULL))
                        ORDER BY CASE WHEN t.id_kelas = " . (int) $student['id_kelas'] . " THEN 1 WHEN t.id_jurusan = " . (int) $student['id_jurusan'] . " THEN 2 ELSE 3 END, t.id DESC LIMIT 1";
        $tariffResult = mysqli_query($conn, $tariffQuery);
        $tariff = $tariffResult ? mysqli_fetch_assoc($tariffResult) : null;
    }
}

$requestedMonth = isset($_GET['bulan']) && in_array($_GET['bulan'], $months, true) ? $_GET['bulan'] : $months[(int) date('n') - 1];
$requestedYear = isset($_GET['tahun']) && preg_match('/^\d{4}$/', $_GET['tahun']) ? $_GET['tahun'] : date('Y');
$form = array(
    'bulan' => $requestedMonth,
    'tahun' => $requestedYear,
    'denda' => '0',
    'metode_pembayaran' => 'tunai',
    'status' => 'lunas',
    'tanggal_bayar' => date('Y-m-d'),
    'keterangan' => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) {
        if (isset($_POST[$key])) { $form[$key] = trim((string) $_POST[$key]); }
    }
    $errors = array();
    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) { $errors[] = 'Permintaan tidak valid. Silakan ulangi pengisian pembayaran.'; }
    if (!$student) { $errors[] = 'Siswa tidak ditemukan atau tidak aktif.'; }
    if (!$tariff) { $errors[] = 'Tarif SPP aktif untuk siswa ini tidak ditemukan. Tambahkan tarif terlebih dahulu.'; }
    if (!in_array($form['bulan'], $months, true)) { $errors[] = 'Bulan pembayaran tidak valid.'; }
    $year = (int) $form['tahun']; if ($year < 2000 || $year > 2100) { $errors[] = 'Tahun pembayaran tidak valid.'; }
    if (!is_numeric($form['denda']) || (float) $form['denda'] < 0) { $errors[] = 'Denda harus berupa angka nol atau lebih.'; }
    if (!in_array($form['metode_pembayaran'], array('tunai', 'transfer_bank', 'qris'), true)) { $errors[] = 'Metode pembayaran tidak valid.'; }
    if (!in_array($form['status'], array('lunas', 'pending', 'terlambat'), true)) { $errors[] = 'Status pembayaran tidak valid.'; }
    if ($form['tanggal_bayar'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['tanggal_bayar'])) { $errors[] = 'Tanggal pembayaran tidak valid.'; }
    if ($form['metode_pembayaran'] !== 'tunai' && (!isset($_FILES['bukti_pembayaran']) || $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_NO_FILE)) { $errors[] = 'Bukti pembayaran wajib diunggah untuk metode transfer bank atau QRIS.'; }

    if ($student) {
        $duplicate = mysqli_prepare($conn, 'SELECT id FROM pembayaran_spp WHERE id_siswa = ? AND bulan = ? AND tahun = ? LIMIT 1');
        if ($duplicate) {
            mysqli_stmt_bind_param($duplicate, 'isi', $selectedStudentId, $form['bulan'], $year);
            mysqli_stmt_execute($duplicate);
            $duplicateResult = mysqli_stmt_get_result($duplicate);
            if ($duplicateResult && mysqli_fetch_assoc($duplicateResult)) { $errors[] = 'Siswa ini sudah memiliki transaksi untuk periode ' . $form['bulan'] . ' ' . $year . '.'; }
            mysqli_stmt_close($duplicate);
        }
    }

    $relatedBill = null;
    $automaticLateFee = 0;
    if (empty($errors) && $student) {
        $billResult = mysqli_query($conn, "SELECT * FROM tagihan_spp WHERE id_siswa = " . $selectedStudentId . " AND bulan = '" . mysqli_real_escape_string($conn, $form['bulan']) . "' AND tahun = " . $year . " AND id_tahun_ajaran = " . (int) $student['id_tahun_ajaran'] . " LIMIT 1");
        $relatedBill = $billResult ? mysqli_fetch_assoc($billResult) : null;
        if ($relatedBill) {
            $dailyFee = (float) get_system_setting($conn, 'denda_harian', DAILY_LATE_FEE); $feeEnabled = get_system_setting($conn, 'denda_aktif', '1') === '1'; $automaticLateFee = $feeEnabled ? calculate_late_fee($relatedBill['jatuh_tempo'], $form['tanggal_bayar'], $dailyFee) : 0; $maxFee = (float) get_system_setting($conn, 'denda_maksimal', 0); if ($maxFee > 0) { $automaticLateFee = min($automaticLateFee, $maxFee); }
        }
    }

    $uploadedProof = null;
    if (empty($errors)) {
        $upload = upload_payment_proof(isset($_FILES['bukti_pembayaran']) ? $_FILES['bukti_pembayaran'] : null);
        if (!$upload['success']) { $errors[] = $upload['error']; } else { $uploadedProof = $upload['filename']; }
    }

    if (empty($errors)) {
        $nominal = $relatedBill ? max(0, (float) $relatedBill['nominal'] - (float) $relatedBill['diskon']) : (float) $tariff['nominal'];
        $denda = max((float) $form['denda'], (float) $automaticLateFee);
        $totalBayar = $nominal + $denda;
        $isVerified = $form['status'] === 'lunas' || $form['status'] === 'terlambat';
        $idPetugas = $isVerified ? $currentUserId : null;
        $tanggalBayar = $isVerified ? $form['tanggal_bayar'] . ' ' . date('H:i:s') : null;
        $keterangan = $form['keterangan'] !== '' ? $form['keterangan'] : 'Pembayaran SPP bulan ' . $form['bulan'];
        $transactionNumber = generate_payment_number($conn, $form['metode_pembayaran']);

        mysqli_begin_transaction($conn);
        $insert = mysqli_prepare($conn, 'INSERT INTO pembayaran_spp (no_transaksi, id_siswa, id_tarif, id_tahun_ajaran, bulan, tahun, nominal, denda, total_bayar, metode_pembayaran, bukti_pembayaran, status, keterangan, id_petugas, tanggal_bayar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $saved = false;
        if ($insert) {
            $idTarif = (int) $tariff['id'];
            $idTahunAjaran = (int) $student['id_tahun_ajaran'];
            mysqli_stmt_bind_param($insert, 'siiisidddsssiss', $transactionNumber, $selectedStudentId, $idTarif, $idTahunAjaran, $form['bulan'], $year, $nominal, $denda, $totalBayar, $form['metode_pembayaran'], $uploadedProof, $form['status'], $keterangan, $idPetugas, $tanggalBayar);
            $saved = mysqli_stmt_execute($insert);
            $paymentId = mysqli_insert_id($conn);
            mysqli_stmt_close($insert);
        }

        if ($saved && $relatedBill) {
            $billStatus = $isVerified ? 'lunas' : 'pending';
            $billId = (int) $relatedBill['id'];
            $billUpdate = mysqli_prepare($conn, 'UPDATE tagihan_spp SET status = ?, denda = ? WHERE id = ?');
            if ($billUpdate) {
                mysqli_stmt_bind_param($billUpdate, 'sdi', $billStatus, $denda, $billId);
                $saved = mysqli_stmt_execute($billUpdate);
                mysqli_stmt_close($billUpdate);
            }
        }

        if ($saved) {
            mysqli_commit($conn);
            log_activity($conn, $currentUserId, 'Mencatat pembayaran SPP', 'Transaksi ' . $transactionNumber . ' untuk ' . $student['nama_siswa']);
            create_notification($conn, null, 'Pembayaran SPP baru', 'Transaksi ' . $transactionNumber . ' dari ' . $student['nama_siswa'] . ' telah dicatat.', 'pembayaran', 'pembayaran/detail.php?id=' . $paymentId);
            set_flash('success', 'Pembayaran berhasil disimpan dengan nomor transaksi ' . $transactionNumber . ($automaticLateFee > 0 ? ' termasuk denda otomatis ' . format_rupiah($automaticLateFee) . '.' : '.'));
            redirect('pembayaran/detail.php?id=' . $paymentId);
        }

        mysqli_rollback($conn);
        if ($uploadedProof) { remove_payment_proof($uploadedProof); }
        $errors[] = 'Pembayaran gagal disimpan. Silakan coba kembali.';
    }

    foreach ($errors as $error) { set_flash('danger', $error); }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page">
    <section class="page-heading">
        <div><h2>Input Pembayaran SPP</h2><p>Pilih siswa, periksa tarif, lalu simpan transaksi pembayaran.</p></div>
        <div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('pembayaran/index.php')); ?>"><?php echo ui_icon('back'); ?>Kembali</a></div>
    </section>
    <?php render_alerts(); ?>

    <?php if (!$student) : ?>
        <section class="module-card payment-select-card">
            <div class="module-card-header"><div><h3>Pilih Siswa</h3><p>Pilih siswa aktif untuk memuat kelas dan tarif SPP secara otomatis.</p></div></div>
            <form method="get" action="<?php echo e(base_url('pembayaran/proses.php')); ?>" class="module-card-body payment-student-select-form">
                <div class="row g-3 align-items-end"><div class="col-lg-9"><label class="form-label" for="id_siswa">Siswa <span class="required-mark">*</span></label><select class="form-select" id="id_siswa" name="id_siswa" required><option value="">Pilih siswa</option><?php foreach ($students as $studentItem) : ?><option value="<?php echo (int) $studentItem['id']; ?>"><?php echo e($studentItem['nama_siswa'] . ' — ' . $studentItem['nis'] . ' (' . $studentItem['nama_kelas'] . ')'); ?></option><?php endforeach; ?></select></div><div class="col-lg-3"><button class="btn btn-primary btn-module w-100" type="submit"><?php echo ui_icon('money'); ?>Lanjutkan</button></div></div>
            </form>
        </section>
    <?php elseif (!$tariff) : ?>
        <section class="module-card empty-profile-card text-center"><div class="empty-icon"><?php echo ui_icon('money'); ?></div><h2>Tarif SPP belum tersedia</h2><p>Belum ada tarif aktif yang cocok untuk <?php echo e($student['nama_siswa'] . ' (' . $student['nama_kelas'] . ')'); ?> pada tahun ajaran <?php echo e($student['tahun_ajaran']); ?>.</p><a class="btn btn-primary btn-module mt-3" href="<?php echo e(base_url('tarif/tambah.php')); ?>"><?php echo ui_icon('plus'); ?>Tambah Tarif SPP</a></section>
    <?php else : ?>
        <section class="payment-process-grid">
            <aside class="module-card payment-student-card"><div class="module-card-header"><div><h3>Data Siswa</h3><p>Siswa yang akan melakukan pembayaran.</p></div><a class="text-action" href="<?php echo e(base_url('pembayaran/proses.php')); ?>">Ganti</a></div><div class="module-card-body"><div class="student-payment-profile"><span class="profile-avatar-xl"><?php echo e(initials($student['nama_siswa'])); ?></span><div><h3><?php echo e($student['nama_siswa']); ?></h3><p><?php echo e($student['nis']); ?></p></div></div><dl class="detail-list"><div><dt>Kelas</dt><dd><?php echo e($student['nama_kelas']); ?></dd></div><div><dt>Jurusan</dt><dd><?php echo e($student['nama_jurusan']); ?></dd></div><div><dt>Tahun Ajaran</dt><dd><?php echo e($student['tahun_ajaran']); ?></dd></div><div><dt>Tarif Berlaku</dt><dd class="tarif-nominal"><?php echo e(format_rupiah($tariff['nominal'])); ?></dd></div></dl></div></aside>
            <form method="post" action="<?php echo e(base_url('pembayaran/proses.php')); ?>" enctype="multipart/form-data" class="module-card payment-form-card" id="paymentForm" data-nominal="<?php echo e((string) $tariff['nominal']); ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="id_siswa" value="<?php echo (int) $selectedStudentId; ?>"><div class="module-card-header"><div><h3>Rincian Pembayaran</h3><p>Nominal tarif ditentukan otomatis berdasarkan kelas siswa.</p></div></div><div class="module-card-body"><div class="row g-3"><div class="col-md-6"><label class="form-label" for="bulan">Bulan Pembayaran <span class="required-mark">*</span></label><select class="form-select" id="bulan" name="bulan"><?php foreach ($months as $month) : ?><option value="<?php echo e($month); ?>" <?php echo $form['bulan'] === $month ? 'selected' : ''; ?>><?php echo e($month); ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label" for="tahun">Tahun <span class="required-mark">*</span></label><input class="form-control" type="number" min="2000" max="2100" id="tahun" name="tahun" value="<?php echo e($form['tahun']); ?>"></div><div class="col-md-6"><label class="form-label" for="nominal_display">Nominal SPP</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control" id="nominal_display" value="<?php echo e(number_format((float) $tariff['nominal'], 0, ',', '.')); ?>" readonly></div></div><div class="col-md-6"><label class="form-label" for="denda">Denda</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control" type="number" min="0" step="1" id="denda" name="denda" value="<?php echo e($form['denda']); ?>"></div></div><div class="col-md-6"><label class="form-label" for="metode_pembayaran">Metode Pembayaran <span class="required-mark">*</span></label><select class="form-select" id="metode_pembayaran" name="metode_pembayaran"><option value="tunai" <?php echo $form['metode_pembayaran'] === 'tunai' ? 'selected' : ''; ?>>Tunai</option><option value="transfer_bank" <?php echo $form['metode_pembayaran'] === 'transfer_bank' ? 'selected' : ''; ?>>Transfer Bank</option><option value="qris" <?php echo $form['metode_pembayaran'] === 'qris' ? 'selected' : ''; ?>>QRIS</option></select></div><div class="col-md-6"><label class="form-label" for="status">Status Pembayaran <span class="required-mark">*</span></label><select class="form-select" id="status" name="status"><option value="lunas" <?php echo $form['status'] === 'lunas' ? 'selected' : ''; ?>>Lunas</option><option value="pending" <?php echo $form['status'] === 'pending' ? 'selected' : ''; ?>>Menunggu Verifikasi</option><option value="terlambat" <?php echo $form['status'] === 'terlambat' ? 'selected' : ''; ?>>Terlambat</option></select></div><div class="col-md-6"><label class="form-label" for="tanggal_bayar">Tanggal Pembayaran</label><input class="form-control" type="date" id="tanggal_bayar" name="tanggal_bayar" value="<?php echo e($form['tanggal_bayar']); ?>"><div class="form-text">Tanggal diabaikan sementara jika status masih pending.</div></div><div class="col-md-6"><label class="form-label" for="total_display">Total Dibayar</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control total-payment-input" id="total_display" value="" readonly></div></div><div class="col-12"><label class="form-label" for="bukti_pembayaran">Bukti Pembayaran</label><input class="form-control" type="file" id="bukti_pembayaran" name="bukti_pembayaran" accept="image/jpeg,image/png,application/pdf"><div class="form-text">Wajib untuk transfer/QRIS. Format JPG, PNG, atau PDF; maksimum 2 MB.</div></div><div class="col-12"><label class="form-label" for="keterangan">Keterangan</label><textarea class="form-control" id="keterangan" name="keterangan" rows="3" maxlength="1000" placeholder="Contoh: Pembayaran SPP bulan berjalan"><?php echo e($form['keterangan']); ?></textarea></div></div></div><div class="form-actions"><a class="btn btn-light btn-module" href="<?php echo e(base_url('pembayaran/index.php')); ?>">Batal</a><button class="btn btn-primary btn-module" type="submit"><?php echo ui_icon('money'); ?>Simpan Pembayaran</button></div></form>
        </section>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

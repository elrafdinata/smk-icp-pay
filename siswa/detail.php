<?php
/**
 * Detail profil siswa beserta ringkasan transaksi pembayaran.
 * Hak akses: admin dan petugas.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role(array('admin', 'petugas'));
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) { set_flash('danger', 'Data siswa tidak valid.'); redirect('siswa/index.php'); }

$studentQuery = "SELECT s.*, k.nama_kelas, k.wali_kelas, j.nama_jurusan, ta.tahun_ajaran, u.username
                 FROM siswa s
                 INNER JOIN kelas k ON k.id = s.id_kelas
                 INNER JOIN jurusan j ON j.id = k.id_jurusan
                 INNER JOIN tahun_ajaran ta ON ta.id = k.id_tahun_ajaran
                 LEFT JOIN users u ON u.id = s.id_user
                 WHERE s.id = {$id} LIMIT 1";
$studentResult = mysqli_query($conn, $studentQuery);
$student = $studentResult ? mysqli_fetch_assoc($studentResult) : null;
if (!$student) { set_flash('danger', 'Data siswa tidak ditemukan.'); redirect('siswa/index.php'); }

$pageTitle = 'Detail Siswa'; $breadcrumb = 'Data Siswa'; $activeMenu = 'siswa'; $currentRole = $_SESSION['role'];
$paymentSummary = array('total' => 0, 'lunas' => 0, 'nominal' => 0);
$paymentSummary['total'] = (int) db_scalar($conn, 'SELECT COUNT(*) FROM pembayaran_spp WHERE id_siswa = ' . $id);
$paymentSummary['lunas'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp WHERE id_siswa = {$id} AND status = 'lunas'");
$paymentSummary['nominal'] = (float) db_scalar($conn, "SELECT COALESCE(SUM(total_bayar), 0) FROM pembayaran_spp WHERE id_siswa = {$id} AND status IN ('lunas', 'terlambat')");
$payments = array();
$paymentResult = mysqli_query($conn, "SELECT * FROM pembayaran_spp WHERE id_siswa = {$id} ORDER BY COALESCE(tanggal_bayar, created_at) DESC, id DESC LIMIT 5");
if ($paymentResult) { while ($payment = mysqli_fetch_assoc($paymentResult)) { $payments[] = $payment; } }

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><section class="page-heading"><div><h2>Detail Siswa</h2><p>Informasi lengkap dan ringkasan pembayaran siswa.</p></div><div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('siswa/index.php')); ?>"><?php echo ui_icon('back'); ?>Kembali</a><?php if ($currentRole === 'admin') : ?><a class="btn btn-primary btn-module" href="<?php echo e(base_url('siswa/edit.php?id=' . $id)); ?>"><?php echo ui_icon('edit'); ?>Edit Siswa</a><?php endif; ?></div></section><?php render_alerts(); ?>
<section class="detail-grid"><aside class="module-card profile-summary"><span class="profile-avatar-xl"><?php echo e(initials($student['nama_siswa'])); ?></span><h3><?php echo e($student['nama_siswa']); ?></h3><p>NIS: <?php echo e($student['nis']); ?></p><span class="status-pill status-<?php echo e($student['status'] === 'aktif' ? 'active' : ($student['status'] === 'nonaktif' ? 'inactive' : ($student['status'] === 'lulus' ? 'graduated' : 'moved'))); ?>"><?php echo e(ucfirst($student['status'])); ?></span><div class="inline-stat-grid"><div class="inline-stat"><span>Transaksi</span><strong><?php echo $paymentSummary['total']; ?></strong></div><div class="inline-stat"><span>Lunas</span><strong><?php echo $paymentSummary['lunas']; ?></strong></div><div class="inline-stat"><span>Total Bayar</span><strong><?php echo e(format_rupiah($paymentSummary['nominal'])); ?></strong></div></div></aside>
<div class="module-card"><div class="module-card-header"><div><h3>Data Pribadi &amp; Akademik</h3><p>Informasi yang tersimpan pada sistem.</p></div></div><div class="module-card-body"><dl class="detail-list"><div><dt>NISN</dt><dd><?php echo e($student['nisn'] ?: '-'); ?></dd></div><div><dt>Jenis Kelamin</dt><dd><?php echo e($student['jenis_kelamin']); ?></dd></div><div><dt>Tempat, Tanggal Lahir</dt><dd><?php echo e(($student['tempat_lahir'] ?: '-') . ', ' . format_tanggal_indonesia($student['tanggal_lahir'])); ?></dd></div><div><dt>Kelas</dt><dd><?php echo e($student['nama_kelas']); ?></dd></div><div><dt>Jurusan</dt><dd><?php echo e($student['nama_jurusan']); ?></dd></div><div><dt>Tahun Ajaran</dt><dd><?php echo e($student['tahun_ajaran']); ?></dd></div><div><dt>Wali Kelas</dt><dd><?php echo e($student['wali_kelas'] ?: '-'); ?></dd></div><div><dt>Tanggal Masuk</dt><dd><?php echo e(format_tanggal_indonesia($student['tanggal_masuk'])); ?></dd></div><div><dt>Alamat</dt><dd><?php echo nl2br(e($student['alamat'] ?: '-')); ?></dd></div><div><dt>Kontak Siswa</dt><dd><?php echo e(($student['no_telepon'] ?: '-') . ' · ' . ($student['email'] ?: '-')); ?></dd></div><div><dt>Wali</dt><dd><?php echo e(($student['nama_wali'] ?: '-') . ' · ' . ($student['no_telepon_wali'] ?: '-')); ?></dd></div><div><dt>Akun Login</dt><dd><?php echo e($student['username'] ?: 'Belum dibuat'); ?></dd></div></dl></div></div></section>
<section class="module-card mt-3"><div class="module-card-header"><div><h3>Riwayat Pembayaran Terbaru</h3><p>Lima transaksi terbaru siswa ini.</p></div></div><div class="table-responsive module-table-wrap"><table class="table module-table align-middle mb-0"><thead><tr><th>No. Transaksi</th><th>Periode</th><th>Metode</th><th>Tanggal Bayar</th><th>Nominal</th><th>Status</th></tr></thead><tbody><?php if (!empty($payments)) : foreach ($payments as $payment) : ?><tr><td class="row-primary"><?php echo e($payment['no_transaksi']); ?></td><td><?php echo e($payment['bulan'] . ' ' . $payment['tahun']); ?></td><td><?php echo e(payment_method_label($payment['metode_pembayaran'])); ?></td><td><?php echo e(format_tanggal_indonesia($payment['tanggal_bayar'], true)); ?></td><td class="tarif-nominal"><?php echo e(format_rupiah($payment['total_bayar'])); ?></td><td><span class="status-pill status-<?php echo e(payment_status_class($payment['status'])); ?>"><?php echo e(payment_status_label($payment['status'])); ?></span></td></tr><?php endforeach; else : ?><tr><td colspan="6" class="empty-table"><?php echo ui_icon('money'); ?>Belum ada transaksi pembayaran.</td></tr><?php endif; ?></tbody></table></div></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

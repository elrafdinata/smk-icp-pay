<?php
/**
 * Pencarian global siswa, transaksi, dan tagihan.
 */

require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Pencarian Global';
$breadcrumb = 'Pencarian';
$activeMenu = 'dashboard';
$currentRole = $_SESSION['role'];
$currentUserId = (int) $_SESSION['id_user'];
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$students = array(); $payments = array(); $bills = array();

if ($keyword !== '') {
    $escaped = mysqli_real_escape_string($conn, $keyword);
    if ($currentRole !== 'siswa') {
        $studentResult = mysqli_query($conn, "SELECT s.id, s.nis, s.nama_siswa, k.nama_kelas FROM siswa s INNER JOIN kelas k ON k.id = s.id_kelas WHERE s.nis LIKE '%{$escaped}%' OR s.nama_siswa LIKE '%{$escaped}%' LIMIT 6");
        if ($studentResult) { while ($row = mysqli_fetch_assoc($studentResult)) { $students[] = $row; } }
        $paymentResult = mysqli_query($conn, "SELECT p.id, p.no_transaksi, p.total_bayar, p.status, s.nama_siswa FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE p.no_transaksi LIKE '%{$escaped}%' OR s.nama_siswa LIKE '%{$escaped}%' LIMIT 6");
        if ($paymentResult) { while ($row = mysqli_fetch_assoc($paymentResult)) { $payments[] = $row; } }
    } else {
        $studentId = (int) db_scalar($conn, 'SELECT id FROM siswa WHERE id_user = ' . $currentUserId . ' LIMIT 1', 0);
        $paymentResult = mysqli_query($conn, "SELECT id, no_transaksi, total_bayar, status, '' AS nama_siswa FROM pembayaran_spp WHERE id_siswa = {$studentId} AND no_transaksi LIKE '%{$escaped}%' LIMIT 6");
        if ($paymentResult) { while ($row = mysqli_fetch_assoc($paymentResult)) { $payments[] = $row; } }
    }
    $billScope = $currentRole === 'siswa' ? 't.id_siswa = ' . (int) db_scalar($conn, 'SELECT id FROM siswa WHERE id_user = ' . $currentUserId . ' LIMIT 1', 0) . ' AND ' : '';
    $billResult = @mysqli_query($conn, "SELECT t.id, t.no_tagihan, t.bulan, t.tahun, t.status, s.nama_siswa FROM tagihan_spp t INNER JOIN siswa s ON s.id = t.id_siswa WHERE {$billScope}(t.no_tagihan LIKE '%{$escaped}%' OR s.nama_siswa LIKE '%{$escaped}%') LIMIT 6");
    if ($billResult) { while ($row = mysqli_fetch_assoc($billResult)) { $bills[] = $row; } }
}

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><section class="page-heading"><div><h2>Pencarian Global</h2><p>Cari siswa, nomor transaksi pembayaran, atau nomor tagihan dalam satu tempat.</p></div></section><?php render_alerts(); ?><section class="module-card search-global-card"><form method="get" action="<?php echo e(base_url('pencarian/index.php')); ?>" class="global-search-form"><span><?php echo ui_icon('search'); ?></span><input type="search" name="q" value="<?php echo e($keyword); ?>" placeholder="Cari nama siswa, NIS, nomor transaksi, atau nomor tagihan..." autofocus><button class="btn btn-primary btn-module" type="submit">Cari Sekarang</button></form></section>
<?php if ($keyword !== '') : ?><section class="global-search-results"><div class="search-result-card module-card"><div class="module-card-header"><div><h3>Data Siswa</h3><p>Hasil berdasarkan nama atau NIS.</p></div></div><div class="module-card-body"><?php if ($students) : foreach ($students as $row) : ?><a class="search-result-item" href="<?php echo e(base_url('siswa/detail.php?id=' . (int) $row['id'])); ?>"><span class="search-result-icon"><?php echo ui_icon('user'); ?></span><span><strong><?php echo e($row['nama_siswa']); ?></strong><small><?php echo e($row['nis'] . ' · ' . $row['nama_kelas']); ?></small></span></a><?php endforeach; else : ?><p class="text-secondary small mb-0">Tidak ada data siswa yang sesuai.</p><?php endif; ?></div></div><div class="search-result-card module-card"><div class="module-card-header"><div><h3>Transaksi Pembayaran</h3><p>Hasil berdasarkan nomor transaksi atau nama siswa.</p></div></div><div class="module-card-body"><?php if ($payments) : foreach ($payments as $row) : ?><a class="search-result-item" href="<?php echo e(base_url('pembayaran/detail.php?id=' . (int) $row['id'])); ?>"><span class="search-result-icon"><?php echo ui_icon('money'); ?></span><span><strong><?php echo e($row['no_transaksi']); ?></strong><small><?php echo e(($row['nama_siswa'] ? $row['nama_siswa'] . ' · ' : '') . format_rupiah($row['total_bayar']) . ' · ' . payment_status_label($row['status'])); ?></small></span></a><?php endforeach; else : ?><p class="text-secondary small mb-0">Tidak ada transaksi yang sesuai.</p><?php endif; ?></div></div><div class="search-result-card module-card"><div class="module-card-header"><div><h3>Tagihan SPP</h3><p>Hasil berdasarkan nomor tagihan atau nama siswa.</p></div></div><div class="module-card-body"><?php if ($bills) : foreach ($bills as $row) : ?><a class="search-result-item" href="<?php echo e(base_url('tagihan/index.php')); ?>"><span class="search-result-icon"><?php echo ui_icon('info'); ?></span><span><strong><?php echo e($row['no_tagihan']); ?></strong><small><?php echo e(($row['nama_siswa'] ? $row['nama_siswa'] . ' · ' : '') . $row['bulan'] . ' ' . $row['tahun'] . ' · ' . bill_status_label($row['status'])); ?></small></span></a><?php endforeach; else : ?><p class="text-secondary small mb-0">Tidak ada tagihan yang sesuai.</p><?php endif; ?></div></div></section><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

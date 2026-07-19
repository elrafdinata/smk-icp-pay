<?php
/**
 * Riwayat pembayaran SPP.
 * Admin/petugas melihat seluruh transaksi; siswa hanya miliknya sendiri.
 */

require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Riwayat Pembayaran';
$breadcrumb = 'Riwayat Pembayaran';
$activeMenu = 'riwayat';
$currentRole = $_SESSION['role'];
$currentUserId = (int) $_SESSION['id_user'];
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$startDate = isset($_GET['mulai']) ? $_GET['mulai'] : '';
$endDate = isset($_GET['selesai']) ? $_GET['selesai'] : '';
$allowedStatuses = array('lunas', 'pending', 'terlambat', 'belum_bayar');
if (!in_array($status, $allowedStatuses, true)) { $status = ''; }
if ($startDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) { $startDate = ''; }
if ($endDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) { $endDate = ''; }

$studentId = 0;
if ($currentRole === 'siswa') {
    $studentId = (int) db_scalar($conn, 'SELECT id FROM siswa WHERE id_user = ' . $currentUserId . ' LIMIT 1', 0);
}

$conditions = array('1 = 1');
if ($currentRole === 'siswa') {
    $conditions[] = 'p.id_siswa = ' . $studentId;
} elseif ($search !== '') {
    $escaped = mysqli_real_escape_string($conn, $search);
    $conditions[] = "(p.no_transaksi LIKE '%{$escaped}%' OR s.nama_siswa LIKE '%{$escaped}%' OR s.nis LIKE '%{$escaped}%')";
}
if ($status !== '') { $conditions[] = "p.status = '" . mysqli_real_escape_string($conn, $status) . "'"; }
if ($startDate !== '') { $conditions[] = "DATE(COALESCE(p.tanggal_bayar, p.created_at)) >= '" . mysqli_real_escape_string($conn, $startDate) . "'"; }
if ($endDate !== '') { $conditions[] = "DATE(COALESCE(p.tanggal_bayar, p.created_at)) <= '" . mysqli_real_escape_string($conn, $endDate) . "'"; }
$whereSql = implode(' AND ', $conditions);

$totalRows = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE {$whereSql}");
$totalPages = max(1, (int) ceil($totalRows / $perPage)); if ($page > $totalPages) { $page = $totalPages; } $offset = ($page - 1) * $perPage;
$query = "SELECT p.*, s.nama_siswa, s.nis, k.nama_kelas, u.nama AS nama_petugas
          FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa INNER JOIN kelas k ON k.id = s.id_kelas LEFT JOIN users u ON u.id = p.id_petugas
          WHERE {$whereSql} ORDER BY COALESCE(p.tanggal_bayar, p.created_at) DESC, p.id DESC LIMIT {$perPage} OFFSET {$offset}";
$payments = array(); $result = mysqli_query($conn, $query); if ($result) { while ($payment = mysqli_fetch_assoc($result)) { $payments[] = $payment; } }
$summaryScope = $currentRole === 'siswa' ? ' WHERE id_siswa = ' . $studentId : '';
$summary = array('total' => (int) db_scalar($conn, 'SELECT COUNT(*) FROM pembayaran_spp' . $summaryScope), 'lunas' => (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp" . ($summaryScope ? $summaryScope . " AND status = 'lunas'" : " WHERE status = 'lunas'")), 'nominal' => (float) db_scalar($conn, "SELECT COALESCE(SUM(total_bayar), 0) FROM pembayaran_spp" . ($summaryScope ? $summaryScope . " AND status IN ('lunas','terlambat')" : " WHERE status IN ('lunas','terlambat')")));
function riwayat_index_url($params = array()) { $query = array_filter($params, function ($value) { return $value !== '' && $value !== null && $value !== 0; }); $url = base_url('riwayat/index.php'); return empty($query) ? $url : $url . '?' . http_build_query($query); }
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><?php render_alerts(); ?><section class="page-heading"><div><h2>Riwayat Pembayaran</h2><p><?php echo $currentRole === 'siswa' ? 'Pantau seluruh transaksi pembayaran SPP Anda.' : 'Arsip seluruh transaksi pembayaran SPP sekolah.'; ?></p></div><?php if ($currentRole !== 'siswa') : ?><div class="page-heading-actions"><a class="btn btn-primary btn-module" href="<?php echo e(base_url('pembayaran/proses.php')); ?>"><?php echo ui_icon('plus'); ?>Input Pembayaran</a></div><?php endif; ?></section>
<section class="stat-grid history-stat-grid"><article class="stat-card stat-blue"><div class="stat-icon"><?php echo ui_icon('money'); ?></div><div class="stat-content"><span>Total Transaksi</span><strong><?php echo number_format($summary['total'], 0, ',', '.'); ?></strong><small>Transaksi tercatat</small></div></article><article class="stat-card stat-green"><div class="stat-icon"><?php echo ui_icon('info'); ?></div><div class="stat-content"><span>Transaksi Lunas</span><strong><?php echo number_format($summary['lunas'], 0, ',', '.'); ?></strong><small>Sudah terverifikasi</small></div></article><article class="stat-card stat-purple"><div class="stat-icon"><?php echo ui_icon('money'); ?></div><div class="stat-content"><span>Total Pembayaran</span><strong><?php echo e(format_rupiah($summary['nominal'])); ?></strong><small>Akumulasi transaksi dibayar</small></div></article></section>
<section class="module-card"><form method="get" action="<?php echo e(base_url('riwayat/index.php')); ?>" class="filter-bar payment-filter-bar"><?php if ($currentRole !== 'siswa') : ?><div class="filter-search"><?php echo ui_icon('search'); ?><input type="search" class="form-control" name="q" value="<?php echo e($search); ?>" placeholder="Cari siswa atau nomor transaksi..."></div><?php endif; ?><select class="form-select filter-select" name="status"><option value="">Semua Status</option><?php foreach ($allowedStatuses as $itemStatus) : ?><option value="<?php echo e($itemStatus); ?>" <?php echo $status === $itemStatus ? 'selected' : ''; ?>><?php echo e(payment_status_label($itemStatus)); ?></option><?php endforeach; ?></select><input class="form-control date-filter" type="date" name="mulai" value="<?php echo e($startDate); ?>" aria-label="Tanggal mulai"><input class="form-control date-filter" type="date" name="selesai" value="<?php echo e($endDate); ?>" aria-label="Tanggal selesai"><button class="btn btn-primary filter-submit" type="submit"><?php echo ui_icon('filter'); ?>Filter</button><?php if ($search !== '' || $status !== '' || $startDate !== '' || $endDate !== '') : ?><a class="filter-reset" href="<?php echo e(base_url('riwayat/index.php')); ?>">Reset</a><?php endif; ?></form>
<div class="table-responsive module-table-wrap"><table class="table module-table payment-table align-middle mb-0"><thead><tr><th>No</th><th>Tanggal</th><?php if ($currentRole !== 'siswa') : ?><th>Siswa</th><th>Kelas</th><?php endif; ?><th>Periode</th><th>Nominal</th><th>Metode</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody><?php if (!empty($payments)) : foreach ($payments as $index => $payment) : ?><tr><td class="table-index"><?php echo $offset + $index + 1; ?></td><td class="cell-nowrap"><span class="row-primary"><?php echo e(format_tanggal_indonesia($payment['tanggal_bayar'] ?: $payment['created_at'])); ?></span><span class="row-secondary"><?php echo e($payment['no_transaksi']); ?></span></td><?php if ($currentRole !== 'siswa') : ?><td><span class="row-primary"><?php echo e($payment['nama_siswa']); ?></span><span class="row-secondary"><?php echo e($payment['nis']); ?></span></td><td><span class="class-badge"><?php echo e($payment['nama_kelas']); ?></span></td><?php endif; ?><td><?php echo e($payment['bulan'] . ' ' . $payment['tahun']); ?></td><td class="tarif-nominal"><?php echo e(format_rupiah($payment['total_bayar'])); ?></td><td><?php echo e(payment_method_label($payment['metode_pembayaran'])); ?></td><td><span class="status-pill status-<?php echo e(payment_status_class($payment['status'])); ?>"><?php echo e(payment_status_label($payment['status'])); ?></span></td><td><div class="action-group"><a class="action-button action-view" href="<?php echo e(base_url('riwayat/detail.php?id=' . (int) $payment['id'])); ?>" title="Detail pembayaran" aria-label="Detail pembayaran"><?php echo ui_icon('eye'); ?></a><a class="action-button action-edit" target="_blank" href="<?php echo e(base_url('pembayaran/cetak.php?id=' . (int) $payment['id'])); ?>" title="Cetak bukti" aria-label="Cetak bukti"><?php echo ui_icon('info'); ?></a></div></td></tr><?php endforeach; else : ?><tr><td colspan="<?php echo $currentRole === 'siswa' ? 7 : 9; ?>" class="empty-table"><?php echo ui_icon('money'); ?>Belum ada riwayat pembayaran.</td></tr><?php endif; ?></tbody></table></div>
<div class="module-card-footer"><span>Menampilkan <?php echo $totalRows > 0 ? $offset + 1 : 0; ?>–<?php echo min($offset + $perPage, $totalRows); ?> dari <?php echo number_format($totalRows, 0, ',', '.'); ?> transaksi</span><?php if ($totalPages > 1) : ?><nav aria-label="Pagination riwayat"><ul class="pagination"><li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo e(riwayat_index_url(array('q' => $search, 'status' => $status, 'mulai' => $startDate, 'selesai' => $endDate, 'page' => max(1, $page - 1)))); ?>">‹</a></li><?php for ($number = 1; $number <= $totalPages; $number++) : if ($number === 1 || $number === $totalPages || abs($number - $page) <= 1) : ?><li class="page-item <?php echo $number === $page ? 'active' : ''; ?>"><a class="page-link" href="<?php echo e(riwayat_index_url(array('q' => $search, 'status' => $status, 'mulai' => $startDate, 'selesai' => $endDate, 'page' => $number))); ?>"><?php echo $number; ?></a></li><?php endif; endfor; ?><li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo e(riwayat_index_url(array('q' => $search, 'status' => $status, 'mulai' => $startDate, 'selesai' => $endDate, 'page' => min($totalPages, $page + 1)))); ?>">›</a></li></ul></nav><?php endif; ?></div></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

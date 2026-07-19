<?php
/**
 * Dashboard laporan pembayaran SPP.
 * Hak akses: admin.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Laporan';
$breadcrumb = 'Laporan';
$activeMenu = 'laporan';
$pageScript = 'dashboard.js';
$startDate = isset($_GET['mulai']) ? $_GET['mulai'] : '';
$endDate = isset($_GET['selesai']) ? $_GET['selesai'] : '';
$idKelas = isset($_GET['kelas']) ? max(0, (int) $_GET['kelas']) : 0;
if ($startDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) { $startDate = ''; }
if ($endDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) { $endDate = ''; }

$classes = array();
$classResult = mysqli_query($conn, 'SELECT id, nama_kelas FROM kelas ORDER BY tingkat DESC, nama_kelas ASC');
if ($classResult) { while ($class = mysqli_fetch_assoc($classResult)) { $classes[] = $class; } }

$baseConditions = array('1 = 1');
if ($idKelas > 0) { $baseConditions[] = 's.id_kelas = ' . $idKelas; }
if ($startDate !== '') { $baseConditions[] = "DATE(COALESCE(p.tanggal_bayar, p.created_at)) >= '" . mysqli_real_escape_string($conn, $startDate) . "'"; }
if ($endDate !== '') { $baseConditions[] = "DATE(COALESCE(p.tanggal_bayar, p.created_at)) <= '" . mysqli_real_escape_string($conn, $endDate) . "'"; }
$whereBase = implode(' AND ', $baseConditions);
$whereRevenue = $whereBase . " AND p.status IN ('lunas', 'terlambat')";

$summary = array();
$summary['pemasukan'] = (float) db_scalar($conn, "SELECT COALESCE(SUM(p.total_bayar), 0) FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE {$whereRevenue}");
$summary['transaksi'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE {$whereBase}");
$summary['siswa_aktif'] = (int) db_scalar($conn, $idKelas > 0 ? 'SELECT COUNT(*) FROM siswa WHERE status = \'aktif\' AND id_kelas = ' . $idKelas : "SELECT COUNT(*) FROM siswa WHERE status = 'aktif'");
$summary['rata_rata'] = $summary['siswa_aktif'] > 0 ? $summary['pemasukan'] / $summary['siswa_aktif'] : 0;
$summary['denda'] = (float) db_scalar($conn, "SELECT COALESCE(SUM(p.denda),0) FROM pembayaran_spp p INNER JOIN siswa s ON s.id=p.id_siswa WHERE {$whereRevenue}");
$summary['diskon'] = (float) db_scalar($conn, "SELECT COALESCE(SUM(t.diskon),0) FROM tagihan_spp t INNER JOIN siswa s ON s.id=t.id_siswa WHERE " . str_replace('p.', 't.', $whereBase), 0);

$latestDate = db_scalar($conn, "SELECT MAX(COALESCE(p.tanggal_bayar, p.created_at)) FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE {$whereRevenue}", date('Y-m-d'));
$latestTimestamp = strtotime($latestDate) ?: time();
$chartValues = array();
$shortMonths = array('Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
for ($index = 5; $index >= 0; $index--) { $timestamp = strtotime('-' . $index . ' month', $latestTimestamp); $chartValues[date('Y-m', $timestamp)] = array('label' => $shortMonths[(int) date('n', $timestamp) - 1], 'value' => 0); }
$chartStart = date('Y-m-01 00:00:00', strtotime('-5 month', $latestTimestamp)); $chartEnd = date('Y-m-t 23:59:59', $latestTimestamp);
$chartConditions = $whereRevenue . " AND COALESCE(p.tanggal_bayar, p.created_at) BETWEEN '" . mysqli_real_escape_string($conn, $chartStart) . "' AND '" . mysqli_real_escape_string($conn, $chartEnd) . "'";
$monthlyResult = mysqli_query($conn, "SELECT DATE_FORMAT(COALESCE(p.tanggal_bayar, p.created_at), '%Y-%m') AS periode, COALESCE(SUM(p.total_bayar), 0) AS total FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE {$chartConditions} GROUP BY periode");
if ($monthlyResult) { while ($monthly = mysqli_fetch_assoc($monthlyResult)) { if (isset($chartValues[$monthly['periode']])) { $chartValues[$monthly['periode']]['value'] = (float) $monthly['total']; } } }
$chartData = array_values($chartValues); $chartMaximum = 0; foreach ($chartData as $chartItem) { $chartMaximum = max($chartMaximum, $chartItem['value']); }

$classRows = array();
$classQuery = "SELECT k.nama_kelas, COALESCE(SUM(p.total_bayar), 0) AS total, COUNT(p.id) AS transaksi
               FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa INNER JOIN kelas k ON k.id = s.id_kelas
               WHERE {$whereRevenue} GROUP BY k.id ORDER BY total DESC LIMIT 5";
$classResult = mysqli_query($conn, $classQuery); if ($classResult) { while ($classRow = mysqli_fetch_assoc($classResult)) { $classRows[] = $classRow; } }
$classTotal = 0; foreach ($classRows as $classRow) { $classTotal += (float) $classRow['total']; }

function laporan_url($path, $params = array()) { $query = array_filter($params, function ($value) { return $value !== '' && $value !== null && $value !== 0; }); $url = base_url($path); return empty($query) ? $url : $url . '?' . http_build_query($query); }
$reportParams = array('mulai' => $startDate, 'selesai' => $endDate, 'kelas' => $idKelas);
$reports = array(
    array('jenis' => 'pemasukan', 'nama' => 'Laporan Pemasukan SPP', 'deskripsi' => 'Total pemasukan pembayaran SPP berdasarkan periode.', 'kategori' => 'Pemasukan'),
    array('jenis' => 'transaksi', 'nama' => 'Laporan Transaksi Pembayaran', 'deskripsi' => 'Rincian seluruh transaksi pembayaran SPP.', 'kategori' => 'Pembayaran'),
    array('jenis' => 'kelas', 'nama' => 'Laporan Pembayaran per Kelas', 'deskripsi' => 'Rekap pemasukan dan transaksi dari setiap kelas.', 'kategori' => 'Rekapitulasi'),
    array('jenis' => 'status', 'nama' => 'Laporan Status Pembayaran', 'deskripsi' => 'Ringkasan transaksi berdasarkan status pembayaran.', 'kategori' => 'Status'),
);

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><?php render_alerts(); ?><section class="page-heading"><div><h2>Laporan Pembayaran</h2><p>Analisis pemasukan dan cetak laporan pembayaran SPP.</p></div><div class="page-heading-actions"><a class="btn btn-module btn-module-outline" target="_blank" href="<?php echo e(laporan_url('laporan/cetak.php', array_merge($reportParams, array('jenis' => 'pemasukan')))); ?>"><?php echo ui_icon('info'); ?>Cetak Ringkasan</a><a class="btn btn-primary btn-module" href="<?php echo e(laporan_url('laporan/export-pdf.php', array_merge($reportParams, array('jenis' => 'pemasukan')))); ?>"><?php echo ui_icon('money'); ?>Export PDF</a></div></section>
<section class="module-card report-filter-card"><form method="get" action="<?php echo e(base_url('laporan/index.php')); ?>" class="filter-bar"><input class="form-control date-filter" type="date" name="mulai" value="<?php echo e($startDate); ?>" aria-label="Tanggal mulai"><input class="form-control date-filter" type="date" name="selesai" value="<?php echo e($endDate); ?>" aria-label="Tanggal selesai"><select class="form-select filter-select" name="kelas"><option value="">Semua Kelas</option><?php foreach ($classes as $class) : ?><option value="<?php echo (int) $class['id']; ?>" <?php echo $idKelas === (int) $class['id'] ? 'selected' : ''; ?>><?php echo e($class['nama_kelas']); ?></option><?php endforeach; ?></select><button class="btn btn-primary filter-submit" type="submit"><?php echo ui_icon('filter'); ?>Terapkan Filter</button><?php if ($startDate !== '' || $endDate !== '' || $idKelas > 0) : ?><a class="filter-reset" href="<?php echo e(base_url('laporan/index.php')); ?>">Reset</a><?php endif; ?></form></section>
<section class="stat-grid report-stat-grid report-stat-grid-extended"><article class="stat-card stat-blue"><div class="stat-icon"><?php echo ui_icon('money'); ?></div><div class="stat-content"><span>Total Pemasukan</span><strong><?php echo e(format_rupiah($summary['pemasukan'])); ?></strong><small>Transaksi lunas dan terlambat</small></div></article><article class="stat-card stat-green"><div class="stat-icon"><?php echo ui_icon('info'); ?></div><div class="stat-content"><span>Jumlah Transaksi</span><strong><?php echo number_format($summary['transaksi'], 0, ',', '.'); ?></strong><small>Sesuai filter laporan</small></div></article><article class="stat-card stat-purple"><div class="stat-icon"><?php echo ui_icon('user'); ?></div><div class="stat-content"><span>Siswa Aktif</span><strong><?php echo number_format($summary['siswa_aktif'], 0, ',', '.'); ?></strong><small>Data siswa aktif</small></div></article><article class="stat-card stat-red"><div class="stat-icon"><?php echo ui_icon('money'); ?></div><div class="stat-content"><span>Rata-rata per Siswa</span><strong><?php echo e(format_rupiah($summary['rata_rata'])); ?></strong><small>Akumulasi pembayaran</small></div></article><article class="stat-card stat-orange"><div class="stat-icon"><?php echo ui_icon('money'); ?></div><div class="stat-content"><span>Denda Terkumpul</span><strong><?php echo e(format_rupiah($summary['denda'])); ?></strong><small>Dari pembayaran terlambat</small></div></article><article class="stat-card stat-green"><div class="stat-icon"><?php echo ui_icon('money'); ?></div><div class="stat-content"><span>Diskon & Beasiswa</span><strong><?php echo e(format_rupiah($summary['diskon'])); ?></strong><small>Keringanan tagihan siswa</small></div></article></section>
<section class="report-visual-grid"><article class="dashboard-card revenue-card report-chart-card"><div class="dashboard-card-header"><div><h3>Pemasukan per Periode</h3><p>Enam periode terakhir berdasarkan transaksi terverifikasi.</p></div></div><div class="bar-chart" data-chart><?php foreach ($chartData as $chartItem) : $height = $chartMaximum > 0 ? max(6, round(($chartItem['value'] / $chartMaximum) * 100)) : 6; ?><div class="bar-chart-column"><span class="bar-tooltip"><?php echo e(format_rupiah($chartItem['value'])); ?></span><span class="bar-chart-bar" style="--bar-height: <?php echo e((string) $height); ?>%"></span><small><?php echo e($chartItem['label']); ?></small></div><?php endforeach; ?></div></article><article class="dashboard-card top-class-card"><div class="dashboard-card-header"><div><h3>Pemasukan per Kelas</h3><p>Lima kelas dengan pemasukan tertinggi.</p></div></div><div class="top-class-list"><?php if (!empty($classRows)) : foreach ($classRows as $row) : $percent = $classTotal > 0 ? (($row['total'] / $classTotal) * 100) : 0; ?><div class="top-class-item"><div class="top-class-label"><strong><?php echo e($row['nama_kelas']); ?></strong><span><?php echo e(format_rupiah($row['total'])); ?></span></div><div class="top-class-track"><span style="--progress: <?php echo e((string) $percent); ?>%"></span></div><small><?php echo number_format($row['transaksi'], 0, ',', '.'); ?> transaksi · <?php echo number_format($percent, 1, ',', '.'); ?>%</small></div><?php endforeach; else : ?><p class="text-secondary small p-3">Belum ada pemasukan sesuai filter.</p><?php endif; ?></div></article></section>
<section class="module-card report-list-card"><div class="module-card-header"><div><h3>Daftar Laporan</h3><p>Pilih jenis laporan untuk tampilan cetak atau dokumen PDF.</p></div></div><div class="table-responsive module-table-wrap"><table class="table module-table align-middle mb-0"><thead><tr><th>No</th><th>Nama Laporan</th><th>Jenis</th><th>Periode Filter</th><th class="text-end">Aksi</th></tr></thead><tbody><?php foreach ($reports as $index => $report) : $parameters = array_merge($reportParams, array('jenis' => $report['jenis'])); ?><tr><td class="table-index"><?php echo $index + 1; ?></td><td><span class="row-primary"><?php echo e($report['nama']); ?></span><span class="row-secondary"><?php echo e($report['deskripsi']); ?></span></td><td><span class="class-badge"><?php echo e($report['kategori']); ?></span></td><td><?php echo e(($startDate ?: 'Semua tanggal') . ' — ' . ($endDate ?: 'Sekarang')); ?></td><td><div class="report-action-group"><a class="btn btn-module btn-module-outline" target="_blank" href="<?php echo e(laporan_url('laporan/cetak.php', $parameters)); ?>">Cetak</a><a class="btn btn-primary btn-module" href="<?php echo e(laporan_url('laporan/export-pdf.php', $parameters)); ?>">PDF</a></div></td></tr><?php endforeach; ?></tbody></table></div></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

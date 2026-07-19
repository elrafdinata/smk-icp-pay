<?php
/**
 * Daftar tagihan SPP berdasarkan role pengguna.
 * Admin/petugas melihat seluruh tagihan, siswa melihat tagihannya sendiri.
 */

require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Tagihan SPP';
$breadcrumb = 'Tagihan SPP';
$activeMenu = 'tagihan';
$currentRole = $_SESSION['role'];
$currentUserId = (int) $_SESSION['id_user'];
$status = isset($_GET['status']) ? $_GET['status'] : '';
$idKelas = isset($_GET['kelas']) ? max(0, (int) $_GET['kelas']) : 0;
$allowedStatuses = array('belum_bayar', 'pending', 'lunas', 'terlambat');
if (!in_array($status, $allowedStatuses, true)) { $status = ''; }

$studentId = 0;
if ($currentRole === 'siswa') {
    $studentId = (int) db_scalar($conn, 'SELECT id FROM siswa WHERE id_user = ' . $currentUserId . ' LIMIT 1', 0);
}

$classes = array();
if ($currentRole !== 'siswa') {
    $classResult = mysqli_query($conn, "SELECT id, nama_kelas FROM kelas WHERE status = 'aktif' ORDER BY tingkat DESC, nama_kelas ASC");
    if ($classResult) { while ($class = mysqli_fetch_assoc($classResult)) { $classes[] = $class; } }
}

$conditions = array('1 = 1');
if ($currentRole === 'siswa') { $conditions[] = 't.id_siswa = ' . $studentId; }
if ($idKelas > 0 && $currentRole !== 'siswa') { $conditions[] = 's.id_kelas = ' . $idKelas; }
if ($status !== '') { $conditions[] = "t.status = '" . mysqli_real_escape_string($conn, $status) . "'"; }
$whereSql = implode(' AND ', $conditions);

$summary = array(
    'total' => (int) db_scalar($conn, "SELECT COUNT(*) FROM tagihan_spp t INNER JOIN siswa s ON s.id = t.id_siswa WHERE {$whereSql}"),
    'lunas' => (int) db_scalar($conn, "SELECT COUNT(*) FROM tagihan_spp t INNER JOIN siswa s ON s.id = t.id_siswa WHERE {$whereSql} AND t.status = 'lunas'"),
    'belum' => (int) db_scalar($conn, "SELECT COUNT(*) FROM tagihan_spp t INNER JOIN siswa s ON s.id = t.id_siswa WHERE {$whereSql} AND t.status IN ('belum_bayar','pending','terlambat')"),
    'nominal' => (float) db_scalar($conn, "SELECT COALESCE(SUM(t.nominal + t.denda),0) FROM tagihan_spp t INNER JOIN siswa s ON s.id = t.id_siswa WHERE {$whereSql} AND t.status != 'lunas'"),
);

$query = "SELECT t.*, s.nama_siswa, s.nis, k.nama_kelas, ta.tahun_ajaran
          FROM tagihan_spp t
          INNER JOIN siswa s ON s.id = t.id_siswa
          INNER JOIN kelas k ON k.id = s.id_kelas
          INNER JOIN tahun_ajaran ta ON ta.id = t.id_tahun_ajaran
          WHERE {$whereSql}
          ORDER BY FIELD(t.status, 'terlambat', 'belum_bayar', 'pending', 'lunas'), t.jatuh_tempo ASC, t.id DESC";
$rows = array();
$result = mysqli_query($conn, $query);
if ($result) { while ($row = mysqli_fetch_assoc($result)) { $rows[] = $row; } }

function tagihan_status_effective($bill)
{
    if ($bill['status'] === 'belum_bayar' && strtotime($bill['jatuh_tempo']) < strtotime(date('Y-m-d'))) {
        return 'terlambat';
    }
    return $bill['status'];
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page">
    <?php render_alerts(); ?>
    <section class="page-heading">
        <div><h2>Tagihan SPP</h2><p><?php echo $currentRole === 'siswa' ? 'Pantau tagihan SPP dan status pembayaran Anda.' : 'Kelola tagihan bulanan, jatuh tempo, dan status pembayaran siswa.'; ?></p></div>
        <?php if ($currentRole === 'admin') : ?><div class="page-heading-actions"><a class="btn btn-primary btn-module" href="<?php echo e(base_url('tagihan/generate.php')); ?>"><?php echo ui_icon('plus'); ?>Generate Tagihan</a></div><?php endif; ?>
    </section>

    <section class="stat-grid history-stat-grid bill-stat-grid">
        <article class="stat-card stat-blue"><div class="stat-icon"><?php echo ui_icon('money'); ?></div><div class="stat-content"><span>Total Tagihan</span><strong><?php echo number_format($summary['total'], 0, ',', '.'); ?></strong><small>Tagihan dalam sistem</small></div></article>
        <article class="stat-card stat-green"><div class="stat-icon"><?php echo ui_icon('info'); ?></div><div class="stat-content"><span>Sudah Lunas</span><strong><?php echo number_format($summary['lunas'], 0, ',', '.'); ?></strong><small>Tagihan terverifikasi</small></div></article>
        <article class="stat-card stat-red"><div class="stat-icon"><?php echo ui_icon('info'); ?></div><div class="stat-content"><span>Belum Dibayar</span><strong><?php echo number_format($summary['belum'], 0, ',', '.'); ?></strong><small>Perlu ditindaklanjuti</small></div></article>
        <article class="stat-card stat-purple"><div class="stat-icon"><?php echo ui_icon('money'); ?></div><div class="stat-content"><span>Total Sisa Tagihan</span><strong><?php echo e(format_rupiah($summary['nominal'])); ?></strong><small>Nominal belum terbayar</small></div></article>
    </section>

    <section class="module-card">
        <form method="get" action="<?php echo e(base_url('tagihan/index.php')); ?>" class="filter-bar">
            <select class="form-select filter-select" name="status"><option value="">Semua Status</option><?php foreach ($allowedStatuses as $itemStatus) : ?><option value="<?php echo e($itemStatus); ?>" <?php echo $status === $itemStatus ? 'selected' : ''; ?>><?php echo e(bill_status_label($itemStatus)); ?></option><?php endforeach; ?></select>
            <?php if ($currentRole !== 'siswa') : ?><select class="form-select filter-select" name="kelas"><option value="">Semua Kelas</option><?php foreach ($classes as $class) : ?><option value="<?php echo (int) $class['id']; ?>" <?php echo $idKelas === (int) $class['id'] ? 'selected' : ''; ?>><?php echo e($class['nama_kelas']); ?></option><?php endforeach; ?></select><?php endif; ?>
            <button class="btn btn-primary filter-submit" type="submit"><?php echo ui_icon('filter'); ?>Filter</button>
            <?php if ($status !== '' || $idKelas > 0) : ?><a class="filter-reset" href="<?php echo e(base_url('tagihan/index.php')); ?>">Reset</a><?php endif; ?>
        </form>
        <div class="table-responsive module-table-wrap"><table class="table module-table align-middle mb-0"><thead><tr><th>No. Tagihan</th><?php if ($currentRole !== 'siswa') : ?><th>Siswa</th><th>Kelas</th><?php endif; ?><th>Periode</th><th>Jatuh Tempo</th><th>Nominal</th><th>Diskon</th><th>Denda Otomatis</th><th>Status</th><?php if ($currentRole !== 'siswa') : ?><th class="text-end">Aksi</th><?php endif; ?></tr></thead><tbody>
        <?php if (!empty($rows)) : foreach ($rows as $bill) : $effectiveStatus = tagihan_status_effective($bill); $autoFee = $effectiveStatus === 'terlambat' ? max((float) $bill['denda'], calculate_late_fee($bill['jatuh_tempo'])) : (float) $bill['denda']; ?><tr><td><span class="row-primary"><?php echo e($bill['no_tagihan']); ?></span><span class="row-secondary"><?php echo e($bill['tahun_ajaran']); ?></span></td><?php if ($currentRole !== 'siswa') : ?><td><span class="row-primary"><?php echo e($bill['nama_siswa']); ?></span><span class="row-secondary"><?php echo e($bill['nis']); ?></span></td><td><span class="class-badge"><?php echo e($bill['nama_kelas']); ?></span></td><?php endif; ?><td><?php echo e($bill['bulan'] . ' ' . $bill['tahun']); ?></td><td><?php echo e(format_tanggal_indonesia($bill['jatuh_tempo'])); ?></td><td class="tarif-nominal"><?php echo e(format_rupiah($bill['nominal'])); ?></td><td><?php echo e(format_rupiah($bill['diskon'])); ?></td><td><?php echo e(format_rupiah($autoFee)); ?></td><td><span class="status-pill status-<?php echo e(payment_status_class($effectiveStatus === 'belum_bayar' ? 'pending' : $effectiveStatus)); ?>" title="Status tagihan <?php echo e(bill_status_label($effectiveStatus)); ?>"><?php echo e(bill_status_label($effectiveStatus)); ?></span></td><?php if ($currentRole !== 'siswa') : ?><td><div class="action-group"><a class="action-button action-view" title="Kirim reminder" href="<?php echo e(base_url('tagihan/reminder.php?id=' . (int) $bill['id'])); ?>"><?php echo ui_icon('info'); ?></a><a class="action-button action-edit" title="Input pembayaran" href="<?php echo e(base_url('pembayaran/proses.php?id_siswa=' . (int) $bill['id_siswa'] . '&bulan=' . rawurlencode($bill['bulan']) . '&tahun=' . (int) $bill['tahun'])); ?>"><?php echo ui_icon('money'); ?></a><a class="action-button action-view" title="QRIS simulasi" target="_blank" href="<?php echo e(base_url('pembayaran/qris.php?id_tagihan=' . (int) $bill['id'])); ?>">QR</a></div></td><?php endif; ?></tr><?php endforeach; else : ?><tr><td colspan="<?php echo $currentRole === 'siswa' ? 8 : 11; ?>" class="empty-table"><?php echo ui_icon('money'); ?>Belum ada tagihan.<?php if ($currentRole === 'admin') : ?> Silakan generate tagihan terlebih dahulu.<?php endif; ?></td></tr><?php endif; ?></tbody></table></div>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

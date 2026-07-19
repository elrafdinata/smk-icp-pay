<?php
/**
 * Daftar dan pencarian data siswa.
 * Hak akses: admin dan petugas (petugas bersifat baca saja).
 */

require_once __DIR__ . '/../includes/auth.php';
require_role(array('admin', 'petugas'));
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Data Siswa';
$breadcrumb = 'Data Siswa';
$activeMenu = 'siswa';
$currentRole = $_SESSION['role'];
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$idKelas = isset($_GET['kelas']) ? max(0, (int) $_GET['kelas']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';
$allowedStatuses = array('aktif', 'nonaktif', 'lulus', 'pindah');
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$classes = array();
$classResult = mysqli_query($conn, "SELECT id, nama_kelas FROM kelas WHERE status = 'aktif' ORDER BY tingkat DESC, nama_kelas ASC");
if ($classResult) {
    while ($class = mysqli_fetch_assoc($classResult)) {
        $classes[] = $class;
    }
}

$conditions = array('1 = 1');
if ($search !== '') {
    $escapedSearch = mysqli_real_escape_string($conn, $search);
    $conditions[] = "(s.nis LIKE '%{$escapedSearch}%' OR s.nisn LIKE '%{$escapedSearch}%' OR s.nama_siswa LIKE '%{$escapedSearch}%' OR k.nama_kelas LIKE '%{$escapedSearch}%')";
}
if ($idKelas > 0) {
    $conditions[] = 's.id_kelas = ' . $idKelas;
}
if ($status !== '') {
    $conditions[] = "s.status = '" . mysqli_real_escape_string($conn, $status) . "'";
}
$whereSql = implode(' AND ', $conditions);
$totalRows = (int) db_scalar($conn, "SELECT COUNT(*) FROM siswa s INNER JOIN kelas k ON k.id = s.id_kelas WHERE {$whereSql}");
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$siswaQuery = "SELECT s.*, k.nama_kelas, k.tingkat, j.nama_jurusan
               FROM siswa s
               INNER JOIN kelas k ON k.id = s.id_kelas
               INNER JOIN jurusan j ON j.id = k.id_jurusan
               WHERE {$whereSql}
               ORDER BY s.nama_siswa ASC
               LIMIT {$perPage} OFFSET {$offset}";
$siswaRows = array();
$siswaResult = mysqli_query($conn, $siswaQuery);
if ($siswaResult) {
    while ($siswa = mysqli_fetch_assoc($siswaResult)) {
        $siswaRows[] = $siswa;
    }
}

function siswa_index_url($parameters = array())
{
    $query = array_filter($parameters, function ($value) {
        return $value !== '' && $value !== null && $value !== 0;
    });
    $url = base_url('siswa/index.php');
    return empty($query) ? $url : $url . '?' . http_build_query($query);
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page">
    <?php render_alerts(); ?>
    <section class="page-heading">
        <div><h2>Data Siswa</h2><p>Kelola informasi siswa dan status keaktifannya.</p></div>
        <?php if ($currentRole === 'admin') : ?>
            <div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('siswa/export-excel.php')); ?>">Export Excel</a><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('siswa/import.php')); ?>">Import CSV</a><a class="btn btn-primary btn-module" href="<?php echo e(base_url('siswa/tambah.php')); ?>"><?php echo ui_icon('plus'); ?>Tambah Siswa</a></div>
        <?php endif; ?>
    </section>

    <section class="module-card">
        <form method="get" action="<?php echo e(base_url('siswa/index.php')); ?>" class="filter-bar">
            <div class="filter-search"><?php echo ui_icon('search'); ?><input type="search" class="form-control" name="q" value="<?php echo e($search); ?>" placeholder="Cari nama, NIS, NISN, atau kelas..."></div>
            <select class="form-select filter-select" name="kelas" aria-label="Filter kelas"><option value="">Semua Kelas</option><?php foreach ($classes as $class) : ?><option value="<?php echo (int) $class['id']; ?>" <?php echo $idKelas === (int) $class['id'] ? 'selected' : ''; ?>><?php echo e($class['nama_kelas']); ?></option><?php endforeach; ?></select>
            <select class="form-select filter-select" name="status" aria-label="Filter status"><option value="">Semua Status</option><?php foreach ($allowedStatuses as $itemStatus) : ?><option value="<?php echo e($itemStatus); ?>" <?php echo $status === $itemStatus ? 'selected' : ''; ?>><?php echo e(ucfirst($itemStatus)); ?></option><?php endforeach; ?></select>
            <button class="btn btn-primary filter-submit" type="submit"><?php echo ui_icon('filter'); ?> Filter</button>
            <?php if ($search !== '' || $idKelas > 0 || $status !== '') : ?><a class="filter-reset" href="<?php echo e(base_url('siswa/index.php')); ?>">Reset</a><?php endif; ?>
        </form>

        <div class="table-responsive module-table-wrap">
            <table class="table module-table align-middle mb-0">
                <thead><tr><th>No</th><th>NIS / NISN</th><th>Nama Siswa</th><th>Kelas</th><th>Jenis Kelamin</th><th>Tanggal Masuk</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php if (!empty($siswaRows)) : ?>
                    <?php foreach ($siswaRows as $index => $siswa) : ?>
                        <tr>
                            <td class="table-index"><?php echo ($offset + $index + 1); ?></td>
                            <td><span class="row-primary"><?php echo e($siswa['nis']); ?></span><span class="row-secondary"><?php echo e($siswa['nisn'] ?: '-'); ?></span></td>
                            <td><span class="row-primary"><?php echo e($siswa['nama_siswa']); ?></span><span class="row-secondary"><?php echo e($siswa['email'] ?: 'Email belum diisi'); ?></span></td>
                            <td><span class="class-badge"><?php echo e($siswa['nama_kelas']); ?></span></td>
                            <td><span class="gender-icon <?php echo $siswa['jenis_kelamin'] === 'Perempuan' ? 'female' : ''; ?>"><?php echo ui_icon('user'); ?></span><?php echo e($siswa['jenis_kelamin']); ?></td>
                            <td class="cell-nowrap"><?php echo e(format_tanggal_indonesia($siswa['tanggal_masuk'])); ?></td>
                            <td><span class="status-pill status-<?php echo e($siswa['status'] === 'aktif' ? 'active' : ($siswa['status'] === 'nonaktif' ? 'inactive' : ($siswa['status'] === 'lulus' ? 'graduated' : 'moved'))); ?>"><?php echo e(ucfirst($siswa['status'])); ?></span></td>
                            <td><div class="action-group"><a class="action-button action-view" href="<?php echo e(base_url('siswa/detail.php?id=' . (int) $siswa['id'])); ?>" title="Detail siswa" aria-label="Detail <?php echo e($siswa['nama_siswa']); ?>"><?php echo ui_icon('eye'); ?></a><?php if ($currentRole === 'admin') : ?><a class="action-button action-edit" href="<?php echo e(base_url('siswa/edit.php?id=' . (int) $siswa['id'])); ?>" title="Edit siswa" aria-label="Edit <?php echo e($siswa['nama_siswa']); ?>"><?php echo ui_icon('edit'); ?></a><form action="<?php echo e(base_url('siswa/hapus.php')); ?>" method="post" data-confirm="Hapus data siswa <?php echo e($siswa['nama_siswa']); ?>? Data pembayaran terkait juga akan terhapus oleh database."><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo (int) $siswa['id']; ?>"><button class="action-button action-delete" type="submit" title="Hapus siswa" aria-label="Hapus <?php echo e($siswa['nama_siswa']); ?>"><?php echo ui_icon('delete'); ?></button></form><?php endif; ?></div></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="8" class="empty-table"><?php echo ui_icon('user'); ?>Data siswa tidak ditemukan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="module-card-footer">
            <span>Menampilkan <?php echo $totalRows > 0 ? ($offset + 1) : 0; ?>–<?php echo min($offset + $perPage, $totalRows); ?> dari <?php echo number_format($totalRows, 0, ',', '.'); ?> data siswa</span>
            <?php if ($totalPages > 1) : ?><nav aria-label="Pagination data siswa"><ul class="pagination"><li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo e(siswa_index_url(array('q' => $search, 'kelas' => $idKelas, 'status' => $status, 'page' => max(1, $page - 1)))); ?>">‹</a></li><?php for ($number = 1; $number <= $totalPages; $number++) : ?><?php if ($number === 1 || $number === $totalPages || abs($number - $page) <= 1) : ?><li class="page-item <?php echo $number === $page ? 'active' : ''; ?>"><a class="page-link" href="<?php echo e(siswa_index_url(array('q' => $search, 'kelas' => $idKelas, 'status' => $status, 'page' => $number))); ?>"><?php echo $number; ?></a></li><?php endif; ?><?php endfor; ?><li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo e(siswa_index_url(array('q' => $search, 'kelas' => $idKelas, 'status' => $status, 'page' => min($totalPages, $page + 1)))); ?>">›</a></li></ul></nav><?php endif; ?>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

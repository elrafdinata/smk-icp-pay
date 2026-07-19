<?php
/**
 * Daftar kelas dan informasi jumlah siswa.
 * Hak akses: admin.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Data Kelas'; $breadcrumb = 'Data Kelas'; $activeMenu = 'kelas';
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$idTahun = isset($_GET['tahun']) ? max(0, (int) $_GET['tahun']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';
if (!in_array($status, array('aktif', 'nonaktif'), true)) { $status = ''; }
$perPage = 10; $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

$years = array(); $yearResult = mysqli_query($conn, 'SELECT id, tahun_ajaran, semester, status FROM tahun_ajaran ORDER BY tahun_ajaran DESC, semester ASC'); if ($yearResult) { while ($year = mysqli_fetch_assoc($yearResult)) { $years[] = $year; } }
$conditions = array('1 = 1');
if ($search !== '') { $escaped = mysqli_real_escape_string($conn, $search); $conditions[] = "(k.nama_kelas LIKE '%{$escaped}%' OR j.nama_jurusan LIKE '%{$escaped}%' OR k.wali_kelas LIKE '%{$escaped}%')"; }
if ($idTahun > 0) { $conditions[] = 'k.id_tahun_ajaran = ' . $idTahun; }
if ($status !== '') { $conditions[] = "k.status = '" . mysqli_real_escape_string($conn, $status) . "'"; }
$whereSql = implode(' AND ', $conditions);
$totalRows = (int) db_scalar($conn, "SELECT COUNT(*) FROM kelas k INNER JOIN jurusan j ON j.id = k.id_jurusan WHERE {$whereSql}");
$totalPages = max(1, (int) ceil($totalRows / $perPage)); if ($page > $totalPages) { $page = $totalPages; } $offset = ($page - 1) * $perPage;
$query = "SELECT k.*, j.nama_jurusan, j.singkatan, ta.tahun_ajaran, ta.semester, COUNT(s.id) AS jumlah_siswa
          FROM kelas k
          INNER JOIN jurusan j ON j.id = k.id_jurusan
          INNER JOIN tahun_ajaran ta ON ta.id = k.id_tahun_ajaran
          LEFT JOIN siswa s ON s.id_kelas = k.id
          WHERE {$whereSql}
          GROUP BY k.id
          ORDER BY FIELD(k.tingkat, 'XII', 'XI', 'X'), k.nama_kelas ASC
          LIMIT {$perPage} OFFSET {$offset}";
$rows = array(); $result = mysqli_query($conn, $query); if ($result) { while ($row = mysqli_fetch_assoc($result)) { $rows[] = $row; } }
function kelas_index_url($params = array()) { $query = array_filter($params, function ($value) { return $value !== '' && $value !== null && $value !== 0; }); $url = base_url('kelas/index.php'); return empty($query) ? $url : $url . '?' . http_build_query($query); }

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><?php render_alerts(); ?><section class="page-heading"><div><h2>Data Kelas</h2><p>Atur kelas, jurusan, wali kelas, dan tahun ajaran.</p></div><div class="page-heading-actions"><a class="btn btn-primary btn-module" href="<?php echo e(base_url('kelas/tambah.php')); ?>"><?php echo ui_icon('plus'); ?>Tambah Kelas</a></div></section>
<section class="module-card"><form method="get" action="<?php echo e(base_url('kelas/index.php')); ?>" class="filter-bar"><div class="filter-search"><?php echo ui_icon('search'); ?><input class="form-control" type="search" name="q" value="<?php echo e($search); ?>" placeholder="Cari kelas, jurusan, atau wali kelas..."></div><select class="form-select filter-select" name="tahun"><option value="">Semua Tahun Ajaran</option><?php foreach ($years as $year) : ?><option value="<?php echo (int) $year['id']; ?>" <?php echo $idTahun === (int) $year['id'] ? 'selected' : ''; ?>><?php echo e($year['tahun_ajaran'] . ' · ' . ucfirst($year['semester'])); ?></option><?php endforeach; ?></select><select class="form-select filter-select" name="status"><option value="">Semua Status</option><option value="aktif" <?php echo $status === 'aktif' ? 'selected' : ''; ?>>Aktif</option><option value="nonaktif" <?php echo $status === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option></select><button class="btn btn-primary filter-submit" type="submit"><?php echo ui_icon('filter'); ?> Filter</button><?php if ($search !== '' || $idTahun > 0 || $status !== '') : ?><a class="filter-reset" href="<?php echo e(base_url('kelas/index.php')); ?>">Reset</a><?php endif; ?></form>
<div class="table-responsive module-table-wrap"><table class="table module-table align-middle mb-0"><thead><tr><th>No</th><th>Nama Kelas</th><th>Tingkat</th><th>Jurusan</th><th>Jumlah Siswa</th><th>Wali Kelas</th><th>Tahun Ajaran</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody><?php if (!empty($rows)) : foreach ($rows as $index => $row) : ?><tr><td class="table-index"><?php echo $offset + $index + 1; ?></td><td class="row-primary"><?php echo e($row['nama_kelas']); ?></td><td><span class="class-badge"><?php echo e($row['tingkat']); ?></span></td><td><span class="row-primary"><?php echo e($row['singkatan'] ?: $row['nama_jurusan']); ?></span><span class="row-secondary"><?php echo e($row['nama_jurusan']); ?></span></td><td class="cell-nowrap"><?php echo number_format($row['jumlah_siswa'], 0, ',', '.'); ?> siswa</td><td><?php echo e($row['wali_kelas'] ?: '-'); ?></td><td><span class="row-primary"><?php echo e($row['tahun_ajaran']); ?></span><span class="row-secondary"><?php echo e(ucfirst($row['semester'])); ?></span></td><td><span class="status-pill status-<?php echo $row['status'] === 'aktif' ? 'active' : 'inactive'; ?>"><?php echo e(ucfirst($row['status'])); ?></span></td><td><div class="action-group"><a class="action-button action-edit" href="<?php echo e(base_url('kelas/edit.php?id=' . (int) $row['id'])); ?>" title="Edit kelas" aria-label="Edit <?php echo e($row['nama_kelas']); ?>"><?php echo ui_icon('edit'); ?></a><form action="<?php echo e(base_url('kelas/hapus.php')); ?>" method="post" data-confirm="Hapus kelas <?php echo e($row['nama_kelas']); ?>? Kelas hanya dapat dihapus bila belum dipakai siswa atau tarif."><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="action-button action-delete" type="submit" title="Hapus kelas" aria-label="Hapus <?php echo e($row['nama_kelas']); ?>"><?php echo ui_icon('delete'); ?></button></form></div></td></tr><?php endforeach; else : ?><tr><td colspan="9" class="empty-table"><?php echo ui_icon('school'); ?>Data kelas tidak ditemukan.</td></tr><?php endif; ?></tbody></table></div>
<div class="module-card-footer"><span>Menampilkan <?php echo $totalRows > 0 ? $offset + 1 : 0; ?>–<?php echo min($offset + $perPage, $totalRows); ?> dari <?php echo number_format($totalRows, 0, ',', '.'); ?> kelas</span><?php if ($totalPages > 1) : ?><nav aria-label="Pagination kelas"><ul class="pagination"><li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo e(kelas_index_url(array('q' => $search, 'tahun' => $idTahun, 'status' => $status, 'page' => max(1, $page - 1)))); ?>">‹</a></li><?php for ($n = 1; $n <= $totalPages; $n++) : if ($n === 1 || $n === $totalPages || abs($n - $page) <= 1) : ?><li class="page-item <?php echo $n === $page ? 'active' : ''; ?>"><a class="page-link" href="<?php echo e(kelas_index_url(array('q' => $search, 'tahun' => $idTahun, 'status' => $status, 'page' => $n))); ?>"><?php echo $n; ?></a></li><?php endif; endfor; ?><li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo e(kelas_index_url(array('q' => $search, 'tahun' => $idTahun, 'status' => $status, 'page' => min($totalPages, $page + 1)))); ?>">›</a></li></ul></nav><?php endif; ?></div></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

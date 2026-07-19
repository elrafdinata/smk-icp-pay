<?php
/**
 * Halaman pusat pengaturan sekolah dan tahun ajaran.
 * Hak akses: admin.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Pengaturan';
$breadcrumb = 'Pengaturan';
$activeMenu = 'pengaturan';

$schoolResult = mysqli_query($conn, 'SELECT * FROM pengaturan ORDER BY id ASC LIMIT 1');
$schoolSetting = $schoolResult ? mysqli_fetch_assoc($schoolResult) : null;
if (!$schoolSetting) {
    exit('Data pengaturan sekolah belum tersedia. Impor file database smk_icp_pay.sql terlebih dahulu.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
        set_flash('danger', 'Permintaan pengaturan tidak valid.');
        redirect('pengaturan/index.php');
    }

    if ($action === 'tahun_ajaran') {
        $yearId = isset($_POST['id_tahun_ajaran']) ? (int) $_POST['id_tahun_ajaran'] : 0;
        $exists = (int) db_scalar($conn, 'SELECT COUNT(*) FROM tahun_ajaran WHERE id = ' . $yearId);

        if ($yearId <= 0 || $exists === 0) {
            set_flash('danger', 'Tahun ajaran yang dipilih tidak tersedia.');
            redirect('pengaturan/index.php');
        }

        mysqli_begin_transaction($conn);
        $first = mysqli_query($conn, "UPDATE tahun_ajaran SET status = 'nonaktif'");
        $second = mysqli_query($conn, "UPDATE tahun_ajaran SET status = 'aktif' WHERE id = {$yearId}");

        if ($first && $second) {
            mysqli_commit($conn);
            set_flash('success', 'Tahun ajaran aktif berhasil diperbarui.');
        } else {
            mysqli_rollback($conn);
            set_flash('danger', 'Tahun ajaran aktif gagal diperbarui.');
        }
        redirect('pengaturan/index.php');
    }

    if ($action === 'tambah_tahun_ajaran') {
        $tahunAjaran = isset($_POST['tahun_ajaran']) ? trim($_POST['tahun_ajaran']) : '';
        $semester = isset($_POST['semester']) ? $_POST['semester'] : '';
        $tanggalMulai = isset($_POST['tanggal_mulai']) ? $_POST['tanggal_mulai'] : '';
        $tanggalSelesai = isset($_POST['tanggal_selesai']) ? $_POST['tanggal_selesai'] : '';
        $setActive = isset($_POST['jadikan_aktif']) && $_POST['jadikan_aktif'] === '1';
        $errors = array();

        if (!preg_match('/^(\d{4})\/(\d{4})$/', $tahunAjaran, $matches) || (int) $matches[2] !== (int) $matches[1] + 1) {
            $errors[] = 'Tahun ajaran harus menggunakan format berurutan, contoh 2026/2027.';
        }
        if (!in_array($semester, array('ganjil', 'genap'), true)) {
            $errors[] = 'Semester tidak valid.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai) || strtotime($tanggalMulai) > strtotime($tanggalSelesai)) {
            $errors[] = 'Rentang tanggal tahun ajaran tidak valid.';
        }

        $duplicate = mysqli_prepare($conn, 'SELECT id FROM tahun_ajaran WHERE tahun_ajaran = ? AND semester = ? LIMIT 1');
        if ($duplicate) {
            mysqli_stmt_bind_param($duplicate, 'ss', $tahunAjaran, $semester);
            mysqli_stmt_execute($duplicate);
            $duplicateResult = mysqli_stmt_get_result($duplicate);
            if ($duplicateResult && mysqli_fetch_assoc($duplicateResult)) {
                $errors[] = 'Tahun ajaran dan semester tersebut sudah tersedia.';
            }
            mysqli_stmt_close($duplicate);
        }

        if (!empty($errors)) {
            foreach ($errors as $error) { set_flash('danger', $error); }
            redirect('pengaturan/index.php');
        }

        mysqli_begin_transaction($conn);
        $success = true;
        if ($setActive) {
            $success = mysqli_query($conn, "UPDATE tahun_ajaran SET status = 'nonaktif'") !== false;
        }
        if ($success) {
            $status = $setActive ? 'aktif' : 'nonaktif';
            $insert = mysqli_prepare($conn, 'INSERT INTO tahun_ajaran (tahun_ajaran, semester, tanggal_mulai, tanggal_selesai, status) VALUES (?, ?, ?, ?, ?)');
            if ($insert) {
                mysqli_stmt_bind_param($insert, 'sssss', $tahunAjaran, $semester, $tanggalMulai, $tanggalSelesai, $status);
                $success = mysqli_stmt_execute($insert);
                mysqli_stmt_close($insert);
            } else {
                $success = false;
            }
        }

        if ($success) {
            mysqli_commit($conn);
            set_flash('success', 'Tahun ajaran ' . $tahunAjaran . ' semester ' . ucfirst($semester) . ' berhasil ditambahkan.');
        } else {
            mysqli_rollback($conn);
            set_flash('danger', 'Tahun ajaran gagal ditambahkan.');
        }
        redirect('pengaturan/index.php');
    }
}

$years = array();
$yearResult = mysqli_query($conn, 'SELECT * FROM tahun_ajaran ORDER BY tahun_ajaran DESC, FIELD(semester, \'ganjil\', \'genap\') ASC');
if ($yearResult) {
    while ($year = mysqli_fetch_assoc($yearResult)) { $years[] = $year; }
}
$activeYear = null;
foreach ($years as $year) {
    if ($year['status'] === 'aktif') { $activeYear = $year; break; }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page">
    <?php render_alerts(); ?>
    <section class="page-heading">
        <div><h2>Pengaturan Sekolah</h2><p>Kelola identitas sekolah, logo, serta periode tahun ajaran.</p></div>
    </section>

    <section class="settings-grid">
        <article class="module-card school-overview-card">
            <div class="school-overview-top">
                <img src="<?php echo e(school_logo_url($schoolSetting['logo'])); ?>" alt="Logo <?php echo e($schoolSetting['nama_sekolah']); ?>">
                <div><span>PROFIL SEKOLAH</span><h3><?php echo e($schoolSetting['nama_sekolah']); ?></h3><p>NPSN: <?php echo e($schoolSetting['npsn'] ?: '-'); ?></p></div>
            </div>
            <div class="module-card-body">
                <dl class="detail-list">
                    <div><dt>Alamat</dt><dd><?php echo e($schoolSetting['alamat'] ?: '-'); ?></dd></div>
                    <div><dt>Telepon</dt><dd><?php echo e($schoolSetting['telepon'] ?: '-'); ?></dd></div>
                    <div><dt>Email</dt><dd><?php echo e($schoolSetting['email'] ?: '-'); ?></dd></div>
                    <div><dt>Website</dt><dd><?php echo e($schoolSetting['website'] ?: '-'); ?></dd></div>
                </dl>
                <div class="settings-card-actions">
                    <a class="btn btn-primary btn-module" href="<?php echo e(base_url('pengaturan/profil-sekolah.php')); ?>"><?php echo ui_icon('edit'); ?>Edit Profil</a>
                    <a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('pengaturan/upload-logo.php')); ?>"><?php echo ui_icon('info'); ?>Ganti Logo</a>
                </div>
            </div>
        </article>

        <aside class="settings-side-stack">
            <article class="module-card">
                <div class="module-card-header"><div><h3>Tahun Ajaran Aktif</h3><p>Periode yang digunakan oleh seluruh sistem.</p></div></div>
                <form method="post" action="<?php echo e(base_url('pengaturan/index.php')); ?>" class="module-card-body" data-confirm="Jadikan tahun ajaran yang dipilih sebagai periode aktif sistem?">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="action" value="tahun_ajaran">
                    <div class="active-year-display"><span><?php echo ui_icon('school'); ?></span><div><strong><?php echo e($activeYear ? $activeYear['tahun_ajaran'] : 'Belum ada periode aktif'); ?></strong><small><?php echo e($activeYear ? ucfirst($activeYear['semester']) . ' · ' . format_tanggal_indonesia($activeYear['tanggal_mulai']) . ' – ' . format_tanggal_indonesia($activeYear['tanggal_selesai']) : 'Tambahkan tahun ajaran terlebih dahulu.'); ?></small></div></div>
                    <label class="form-label mt-3" for="id_tahun_ajaran">Pilih Tahun Ajaran Aktif</label>
                    <select class="form-select" id="id_tahun_ajaran" name="id_tahun_ajaran" <?php echo empty($years) ? 'disabled' : ''; ?>>
                        <?php foreach ($years as $year) : ?><option value="<?php echo (int) $year['id']; ?>" <?php echo $year['status'] === 'aktif' ? 'selected' : ''; ?>><?php echo e($year['tahun_ajaran'] . ' · ' . ucfirst($year['semester'])); ?></option><?php endforeach; ?>
                    </select>
                    <div class="settings-inline-buttons"><button class="btn btn-primary btn-module flex-grow-1 mt-3" type="submit" <?php echo empty($years) ? 'disabled' : ''; ?>>Simpan Periode Aktif</button><button class="btn btn-module btn-module-outline mt-3" type="button" data-bs-toggle="modal" data-bs-target="#addAcademicYearModal"><?php echo ui_icon('plus'); ?>Tambah</button></div>
                </form>
            </article>

            <article class="module-card">
                <div class="module-card-header"><div><h3>Informasi Pimpinan</h3><p>Data kepala sekolah pada dokumen resmi.</p></div></div>
                <div class="module-card-body"><dl class="detail-list"><div><dt>Kepala Sekolah</dt><dd><?php echo e($schoolSetting['kepala_sekolah'] ?: '-'); ?></dd></div><div><dt>NIP</dt><dd><?php echo e($schoolSetting['nip_kepala_sekolah'] ?: '-'); ?></dd></div></dl><a class="text-action" href="<?php echo e(base_url('pengaturan/profil-sekolah.php')); ?>">Perbarui informasi <span>›</span></a></div>
            </article>
        </aside>
    </section>

    <section class="module-card academic-history-card">
        <div class="module-card-header"><div><h3>Daftar Tahun Ajaran</h3><p>Riwayat periode yang tersedia dalam sistem.</p></div><button class="btn btn-primary btn-module" type="button" data-bs-toggle="modal" data-bs-target="#addAcademicYearModal"><?php echo ui_icon('plus'); ?>Tambah Tahun Ajaran</button></div>
        <div class="academic-year-list">
            <?php if (!empty($years)) : ?>
                <?php foreach ($years as $year) : ?>
                    <div class="academic-year-item <?php echo $year['status'] === 'aktif' ? 'is-active' : ''; ?>">
                        <span class="academic-year-icon"><?php echo ui_icon('school'); ?></span>
                        <div><strong><?php echo e($year['tahun_ajaran']); ?></strong><small><?php echo e(ucfirst($year['semester']) . ' · ' . format_tanggal_indonesia($year['tanggal_mulai']) . ' – ' . format_tanggal_indonesia($year['tanggal_selesai'])); ?></small></div>
                        <span class="status-pill status-<?php echo $year['status'] === 'aktif' ? 'active' : 'inactive'; ?>"><?php echo e(ucfirst($year['status'])); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else : ?><p class="text-secondary small mb-0">Belum ada tahun ajaran. Tambahkan periode pertama melalui tombol di atas.</p><?php endif; ?>
        </div>
    </section>

    <section class="settings-feature-grid"><a class="module-card settings-feature-link" href="<?php echo e(base_url('pengaturan/akun-pengguna.php')); ?>"><span class="settings-info-icon"><?php echo ui_icon('user'); ?></span><span><strong>Manajemen Akun</strong><small>Kelola akun admin dan petugas SPP.</small></span><b>›</b></a><a class="module-card settings-feature-link" href="<?php echo e(base_url('pengaturan/log-aktivitas.php')); ?>"><span class="settings-info-icon"><?php echo ui_icon('info'); ?></span><span><strong>Log Aktivitas</strong><small>Pantau tindakan pengguna di sistem.</small></span><b>›</b></a><a class="module-card settings-feature-link" href="<?php echo e(base_url('pengaturan/kalender.php')); ?>"><span class="settings-info-icon"><?php echo ui_icon('school'); ?></span><span><strong>Kalender Akademik</strong><small>Atur agenda, libur, dan event pembayaran.</small></span><b>›</b></a><a class="module-card settings-feature-link" href="<?php echo e(base_url('pengaturan/denda.php')); ?>"><span class="settings-info-icon"><?php echo ui_icon('money'); ?></span><span><strong>Pengaturan Denda</strong><small>Atur jatuh tempo dan denda otomatis.</small></span><b>›</b></a><a class="module-card settings-feature-link" href="<?php echo e(base_url('pengaturan/backup-data.php')); ?>"><span class="settings-info-icon"><?php echo ui_icon('info'); ?></span><span><strong>Backup & Restore</strong><small>Amankan dan pulihkan database sistem.</small></span><b>›</b></a><a class="module-card settings-feature-link" href="<?php echo e(base_url('keringanan/index.php')); ?>"><span class="settings-info-icon"><?php echo ui_icon('money'); ?></span><span><strong>Diskon & Beasiswa</strong><small>Kelola keringanan dan cicilan SPP.</small></span><b>›</b></a></section>
    <section class="module-card settings-info-card"><div class="settings-info-icon"><?php echo ui_icon('info'); ?></div><div><h3>Pengaturan tersimpan aman</h3><p>Perubahan profil sekolah, logo, dan tahun ajaran aktif diterapkan otomatis pada login, dashboard, pembayaran, laporan, serta bukti pembayaran.</p></div></section>
</div>

<div class="modal fade" id="addAcademicYearModal" tabindex="-1" aria-labelledby="addAcademicYearModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="post" action="<?php echo e(base_url('pengaturan/index.php')); ?>" class="modal-content academic-modal-form">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="tambah_tahun_ajaran">
        <div class="modal-header"><div><h2 class="modal-title fs-6" id="addAcademicYearModalLabel">Tambah Tahun Ajaran</h2><p>Masukkan periode baru sesuai kebutuhan sekolah.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><div class="row g-3"><div class="col-12"><label class="form-label" for="tahun_ajaran">Tahun Ajaran <span class="required-mark">*</span></label><input class="form-control" id="tahun_ajaran" name="tahun_ajaran" placeholder="Contoh: 2026/2027" maxlength="20" required><div class="form-text">Gunakan format tahun berurutan: YYYY/YYYY.</div></div><div class="col-md-6"><label class="form-label" for="semester">Semester <span class="required-mark">*</span></label><select class="form-select" id="semester" name="semester"><option value="ganjil">Ganjil</option><option value="genap">Genap</option></select></div><div class="col-md-6 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="jadikan_aktif" name="jadikan_aktif" value="1"><label class="form-check-label" for="jadikan_aktif">Jadikan periode aktif</label></div></div><div class="col-md-6"><label class="form-label" for="tanggal_mulai">Tanggal Mulai <span class="required-mark">*</span></label><input class="form-control" type="date" id="tanggal_mulai" name="tanggal_mulai" required></div><div class="col-md-6"><label class="form-label" for="tanggal_selesai">Tanggal Selesai <span class="required-mark">*</span></label><input class="form-control" type="date" id="tanggal_selesai" name="tanggal_selesai" required></div></div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light btn-module" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary btn-module"><?php echo ui_icon('plus'); ?>Simpan Tahun Ajaran</button></div>
    </form></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Dashboard utama SMK ICP PAY untuk admin, petugas, dan siswa.
 * Tahap 2: layout sidebar, navbar, statistik, ringkasan transaksi, dan aksi cepat.
 */

require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$pageTitle = 'Dashboard';
$pageDescription = 'Dashboard Sistem Informasi Pembayaran SPP';
$breadcrumb = 'Dashboard';
$activeMenu = 'dashboard';
$pageScript = 'dashboard.js';
$currentRole = isset($_SESSION['role']) ? $_SESSION['role'] : 'siswa';
$currentUserId = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : 0;
$currentName = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Pengguna';

$schoolSetting = array(
    'nama_sekolah' => 'SMK Insan Cendekia Parung Panjang',
    'logo' => null,
);
$settingResult = mysqli_query($conn, 'SELECT * FROM pengaturan ORDER BY id ASC LIMIT 1');
if ($settingResult && ($settingData = mysqli_fetch_assoc($settingResult))) {
    $schoolSetting = $settingData;
}

$activeAcademicYear = mysqli_query($conn, "SELECT * FROM tahun_ajaran WHERE status = 'aktif' ORDER BY id DESC LIMIT 1");
$academicYear = $activeAcademicYear ? mysqli_fetch_assoc($activeAcademicYear) : null;
$academicYearLabel = $academicYear ? $academicYear['tahun_ajaran'] : '-';

/**
 * Ikon sederhana untuk ringkasan dashboard.
 *
 * @param string $name
 * @return string
 */
function dashboard_icon($name)
{
    $icons = array(
        'students' => '<path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3Zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3Zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5C15 14.17 10.33 13 8 13Zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5Z"/>',
        'wallet' => '<path d="M20 6h-2V4a2 2 0 0 0-2-2H4a3 3 0 0 0-3 3v14a3 3 0 0 0 3 3h16a3 3 0 0 0 3-3V9a3 3 0 0 0-3-3Zm-4-2v2H4a1 1 0 0 1 0-2h12Zm4 15H4a1 1 0 0 1-1-1V7.83c.31.11.65.17 1 .17h16a1 1 0 0 1 1 1v10Zm-4-3.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z"/>',
        'warning' => '<path d="M1 21h22L12 2 1 21Zm12-3h-2v-2h2v2Zm0-4h-2v-4h2v4Z"/>',
        'income' => '<path d="M3 3h18v18H3V3Zm2 2v14h14V5H5Zm2 10h2v2H7v-2Zm0-4h2v2H7V11Zm4 2h6v2h-6v-2Zm0-6h6v4h-6V7Z"/>',
        'add-user' => '<path d="M15 12c1.66 0 2.99-1.34 2.99-3S16.66 6 15 6s-3 1.34-3 3 1.34 3 3 3Zm-8-1V8H5V6h2V4h2v2h2v2H9v3H7Zm8 3c-2 0-6 1-6 3v2h12v-2c0-2-4-3-6-3Zm4.5-4v2H22v2h-2.5v2h-2v-2H15v-2h2.5v-2h2Z"/>',
        'payment' => '<path d="M20 5H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2ZM4 17V9h16v8H4Zm0-10V7h16v.01H4Zm3 7h5v2H7v-2Z"/>',
        'report' => '<path d="M4 20h16v-2H4v2ZM6 16h3V9H6v7Zm5 0h3V4h-3v12Zm5 0h3v-6h-3v6Z"/>',
        'history' => '<path d="M13 3a9 9 0 1 0 8.7 11.3l-1.94-.48A7 7 0 1 1 13 5V1l4 3-4 3V3Zm-1 4h2v5.2l3.6 2.1-1 1.72L12 13.35V7Z"/>',
        'calendar' => '<path d="M7 2h2v3H7V2Zm8 0h2v3h-2V2ZM4 5h2v2h12V5h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm0 6v9h16v-9H4Z"/>',
        'check' => '<path d="m9 16.2-3.5-3.5L4.1 14.1 9 19 20 8l-1.4-1.4L9 16.2Z"/>',
    );

    $path = isset($icons[$name]) ? $icons[$name] : $icons['income'];
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
}

$dashboardData = array();
$latestPayments = array();
$chartData = array();
$studentData = null;

if ($currentRole === 'admin' || $currentRole === 'petugas') {
    $dashboardData['total_siswa'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM siswa WHERE status = 'aktif'");
    $dashboardData['total_lunas'] = (int) db_scalar($conn, "SELECT COUNT(DISTINCT id_siswa) FROM pembayaran_spp WHERE status = 'lunas'");
    $dashboardData['belum_lunas'] = (int) db_scalar($conn, "SELECT COUNT(DISTINCT id_siswa) FROM pembayaran_spp WHERE status IN ('pending', 'terlambat', 'belum_bayar')");
    $dashboardData['total_pemasukan'] = (float) db_scalar($conn, "SELECT COALESCE(SUM(total_bayar), 0) FROM pembayaran_spp WHERE status IN ('lunas', 'terlambat')");
    $dashboardData['total_transaksi'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp");
    $dashboardData['pending'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp WHERE status = 'pending'");
    $dashboardData['terlambat'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp WHERE status = 'terlambat'");
    $dashboardData['kepatuhan'] = $dashboardData['total_siswa'] > 0
        ? round(($dashboardData['total_lunas'] / $dashboardData['total_siswa']) * 100, 1)
        : 0;

    $latestQuery = "SELECT p.id, p.no_transaksi, p.bulan, p.tahun, p.total_bayar, p.status, p.metode_pembayaran, p.tanggal_bayar,
                           s.nama_siswa, s.nis, k.nama_kelas
                    FROM pembayaran_spp p
                    INNER JOIN siswa s ON s.id = p.id_siswa
                    INNER JOIN kelas k ON k.id = s.id_kelas
                    ORDER BY COALESCE(p.tanggal_bayar, p.created_at) DESC, p.id DESC
                    LIMIT 5";
    $latestResult = mysqli_query($conn, $latestQuery);
    if ($latestResult) {
        while ($payment = mysqli_fetch_assoc($latestResult)) {
            $latestPayments[] = $payment;
        }
    }

    $latestDate = db_scalar($conn, "SELECT MAX(COALESCE(tanggal_bayar, created_at)) FROM pembayaran_spp", date('Y-m-d'));
    $latestTimestamp = strtotime($latestDate) ?: time();
    $chartValues = array();

    for ($index = 5; $index >= 0; $index--) {
        $monthTimestamp = strtotime('-' . $index . ' month', $latestTimestamp);
        $monthKey = date('Y-m', $monthTimestamp);
        $chartValues[$monthKey] = array(
            'label' => array('Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des')[(int) date('n', $monthTimestamp) - 1],
            'value' => 0,
        );
    }

    $startDate = date('Y-m-01 00:00:00', strtotime('-5 month', $latestTimestamp));
    $endDate = date('Y-m-t 23:59:59', $latestTimestamp);
    $monthlyQuery = "SELECT DATE_FORMAT(COALESCE(tanggal_bayar, created_at), '%Y-%m') AS periode,
                            COALESCE(SUM(total_bayar), 0) AS total
                     FROM pembayaran_spp
                     WHERE status IN ('lunas', 'terlambat')
                       AND COALESCE(tanggal_bayar, created_at) BETWEEN '" . mysqli_real_escape_string($conn, $startDate) . "' AND '" . mysqli_real_escape_string($conn, $endDate) . "'
                     GROUP BY periode";
    $monthlyResult = mysqli_query($conn, $monthlyQuery);
    if ($monthlyResult) {
        while ($monthly = mysqli_fetch_assoc($monthlyResult)) {
            if (isset($chartValues[$monthly['periode']])) {
                $chartValues[$monthly['periode']]['value'] = (float) $monthly['total'];
            }
        }
    }
    $chartData = array_values($chartValues);
    $dashboardData['tagihan_terlambat'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM tagihan_spp WHERE status IN ('belum_bayar','terlambat') AND jatuh_tempo < CURDATE()", 0);
    $dashboardData['tagihan_pending'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM tagihan_spp WHERE status = 'pending'", 0);
    $activityRows = array();
    $activityResult = @mysqli_query($conn, 'SELECT l.*, u.nama FROM log_aktivitas l LEFT JOIN users u ON u.id = l.id_user ORDER BY l.created_at DESC LIMIT 4');
    if ($activityResult) { while ($activity = mysqli_fetch_assoc($activityResult)) { $activityRows[] = $activity; } }
    $classProgressRows = array();
    $progressResult = @mysqli_query($conn, "SELECT k.nama_kelas, COUNT(DISTINCT s.id) AS total_siswa, COUNT(DISTINCT CASE WHEN t.status = 'lunas' THEN t.id_siswa END) AS lunas FROM kelas k LEFT JOIN siswa s ON s.id_kelas = k.id AND s.status = 'aktif' LEFT JOIN tagihan_spp t ON t.id_siswa = s.id WHERE k.status = 'aktif' GROUP BY k.id ORDER BY total_siswa DESC LIMIT 4");
    if ($progressResult) { while ($progress = mysqli_fetch_assoc($progressResult)) { $classProgressRows[] = $progress; } }
} else {
    $studentQuery = "SELECT s.*, k.nama_kelas, j.nama_jurusan
                     FROM siswa s
                     INNER JOIN kelas k ON k.id = s.id_kelas
                     INNER JOIN jurusan j ON j.id = k.id_jurusan
                     WHERE s.id_user = " . $currentUserId . " LIMIT 1";
    $studentResult = mysqli_query($conn, $studentQuery);
    $studentData = $studentResult ? mysqli_fetch_assoc($studentResult) : null;

    if ($studentData) {
        $studentId = (int) $studentData['id'];
        $dashboardData['total_bayar'] = (float) db_scalar($conn, "SELECT COALESCE(SUM(total_bayar), 0) FROM pembayaran_spp WHERE id_siswa = " . $studentId . " AND status IN ('lunas', 'terlambat')");
        $dashboardData['lunas'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp WHERE id_siswa = " . $studentId . " AND status = 'lunas'");
        $dashboardData['tagihan'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp WHERE id_siswa = " . $studentId . " AND status IN ('pending', 'terlambat', 'belum_bayar')");
        $dashboardData['total_transaksi'] = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp WHERE id_siswa = " . $studentId);

        $historyQuery = "SELECT p.* FROM pembayaran_spp p WHERE p.id_siswa = " . $studentId . " ORDER BY COALESCE(p.tanggal_bayar, p.created_at) DESC, p.id DESC LIMIT 5";
        $historyResult = mysqli_query($conn, $historyQuery);
        if ($historyResult) {
            while ($payment = mysqli_fetch_assoc($historyResult)) {
                $latestPayments[] = $payment;
            }
        }
    } else {
        $dashboardData = array('total_bayar' => 0, 'lunas' => 0, 'tagihan' => 0, 'total_transaksi' => 0);
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page">
    <?php render_alerts(); ?>
    <?php if ($currentRole === 'admin') : ?><div class="dashboard-customizer-wrap"><button class="btn btn-module btn-module-outline" type="button" id="dashboardCustomizerToggle">Atur Dashboard</button><div class="dashboard-customizer" id="dashboardCustomizer"><strong>Tampilan Dashboard</strong><label><input type="checkbox" data-widget-control="welcome" checked> Banner sambutan</label><label><input type="checkbox" data-widget-control="statistics" checked> Statistik</label><label><input type="checkbox" data-widget-control="insight" checked> Insight & progress kelas</label><label><input type="checkbox" data-widget-control="transactions" checked> Transaksi terbaru</label><label><input type="checkbox" data-widget-control="revenue" checked> Grafik pemasukan</label></div></div><?php endif; ?>

    <?php if ($currentRole === 'admin' || $currentRole === 'petugas') : ?>
        <section class="welcome-banner" data-dashboard-widget="welcome">
            <div class="welcome-banner-copy">
                <span class="welcome-kicker">SISTEM INFORMASI PEMBAYARAN SPP</span>
                <h2>Selamat datang, <?php echo e(explode(' ', trim($currentName))[0]); ?>! <span aria-hidden="true">👋</span></h2>
                <p>Kelola pembayaran SPP dengan mudah, cepat, dan akurat dalam satu sistem terintegrasi.</p>
                <span class="school-pill">
                    <?php echo dashboard_icon('calendar'); ?>
                    Tahun Ajaran <?php echo e($academicYearLabel); ?>
                </span>
            </div>
            <div class="welcome-illustration" aria-hidden="true">
                <div class="welcome-building">
                    <span class="building-roof"></span><span class="building-main"><i></i><i></i><i></i><i></i><i></i><i></i></span><span class="building-door"></span>
                </div>
                <div class="welcome-person person-one"><span></span><i></i></div>
                <div class="welcome-person person-two"><span></span><i></i></div>
                <div class="welcome-dots"></div>
            </div>
        </section>

        <section class="stat-grid" data-dashboard-widget="statistics" aria-label="Ringkasan statistik pembayaran">
            <article class="stat-card stat-blue">
                <div class="stat-icon"><?php echo dashboard_icon('students'); ?></div>
                <div class="stat-content"><span>Total Siswa</span><strong><?php echo number_format($dashboardData['total_siswa'], 0, ',', '.'); ?></strong><small>Data siswa aktif</small></div>
                <div class="stat-trend trend-up">↑ Data sekolah</div>
            </article>
            <article class="stat-card stat-green">
                <div class="stat-icon"><?php echo dashboard_icon('wallet'); ?></div>
                <div class="stat-content"><span>SPP Lunas</span><strong><?php echo number_format($dashboardData['total_lunas'], 0, ',', '.'); ?></strong><small><?php echo e(number_format($dashboardData['kepatuhan'], 1, ',', '.')); ?>% dari siswa aktif</small></div>
                <div class="stat-trend trend-up">↑ Terverifikasi</div>
            </article>
            <article class="stat-card stat-red">
                <div class="stat-icon"><?php echo dashboard_icon('warning'); ?></div>
                <div class="stat-content"><span>SPP Belum Lunas</span><strong><?php echo number_format($dashboardData['belum_lunas'], 0, ',', '.'); ?></strong><small>Perlu tindak lanjut</small></div>
                <div class="stat-trend trend-down">↓ Tagihan aktif</div>
            </article>
            <article class="stat-card stat-purple">
                <div class="stat-icon"><?php echo dashboard_icon('income'); ?></div>
                <div class="stat-content"><span>Total Pemasukan</span><strong><?php echo e(format_rupiah($dashboardData['total_pemasukan'])); ?></strong><small>Dari transaksi terverifikasi</small></div>
                <div class="stat-trend trend-up">↑ Pemasukan SPP</div>
            </article>
        </section>

        <section class="dashboard-insight-grid" data-dashboard-widget="insight">
            <article class="dashboard-card attention-card"><div class="dashboard-card-header"><div><h3>Perlu Perhatian</h3><p>Ringkasan yang membutuhkan tindak lanjut.</p></div><a class="text-action" href="<?php echo e(base_url('tagihan/index.php')); ?>">Lihat Tagihan <span>›</span></a></div><div class="attention-list"><div><span class="attention-icon warning"><?php echo dashboard_icon('warning'); ?></span><span><strong><?php echo number_format($dashboardData['tagihan_terlambat'], 0, ',', '.'); ?> tagihan melewati jatuh tempo</strong><small>Denda otomatis dihitung saat pembayaran dicatat.</small></span></div><div><span class="attention-icon blue"><?php echo dashboard_icon('wallet'); ?></span><span><strong><?php echo number_format($dashboardData['pending'], 0, ',', '.'); ?> pembayaran menunggu verifikasi</strong><small>Verifikasi transaksi agar status menjadi lunas.</small></span><div><span class="attention-icon blue"><?php echo dashboard_icon('income'); ?></span><span><strong>Smart Insight Keuangan</strong><small><?php echo e('Pemasukan terverifikasi saat ini ' . format_rupiah($dashboardData['total_pemasukan']) . ' dengan kepatuhan ' . number_format($dashboardData['kepatuhan'], 1, ',', '.') . '%.'); ?></small></span></div></div></article>
            <article class="dashboard-card class-progress-card"><div class="dashboard-card-header"><div><h3>Progress Pembayaran per Kelas</h3><p>Persentase siswa dengan tagihan lunas.</p></div></div><div class="class-progress-list"><?php if (!empty($classProgressRows)) : foreach ($classProgressRows as $progress) : $percentage = (int) $progress['total_siswa'] > 0 ? round(((int) $progress['lunas'] / (int) $progress['total_siswa']) * 100) : 0; ?><div><div class="class-progress-label"><strong><?php echo e($progress['nama_kelas']); ?></strong><span><?php echo $percentage; ?>%</span></div><div class="class-progress-track"><span style="--progress:<?php echo $percentage; ?>%"></span></div><small><?php echo number_format($progress['lunas'], 0, ',', '.'); ?> dari <?php echo number_format($progress['total_siswa'], 0, ',', '.'); ?> siswa lunas</small></div><?php endforeach; else : ?><p class="text-secondary small p-3">Progress akan tampil setelah tagihan SPP dibuat.</p><?php endif; ?></div></article>
            <article class="dashboard-card activity-card"><div class="dashboard-card-header"><div><h3>Aktivitas Terbaru</h3><p>Jejak tindakan pengguna sistem.</p></div><a class="text-action" href="<?php echo e(base_url('pengaturan/log-aktivitas.php')); ?>">Semua <span>›</span></a></div><div class="activity-list"><?php if (!empty($activityRows)) : foreach ($activityRows as $activity) : ?><div><span class="activity-dot"></span><span><strong><?php echo e($activity['aktivitas']); ?></strong><small><?php echo e(($activity['nama'] ?: 'Sistem') . ' · ' . format_tanggal_indonesia($activity['created_at'], true)); ?></small></span></div><?php endforeach; else : ?><p class="text-secondary small p-3">Aktivitas akan tercatat saat pengguna memakai sistem.</p><?php endif; ?></div></article>
        </section>

        <section class="dashboard-layout" data-dashboard-widget="transactions">
            <article class="dashboard-card transactions-card">
                <div class="dashboard-card-header">
                    <div><h3>Transaksi Pembayaran Terbaru</h3><p>Daftar pembayaran SPP terbaru dari seluruh siswa</p></div>
                    <a href="#" class="text-action" data-coming-soon="Riwayat pembayaran">Lihat Semua <span>›</span></a>
                </div>
                <div class="table-responsive dashboard-table-wrap">
                    <table class="table dashboard-table align-middle mb-0">
                        <thead><tr><th>Tanggal</th><th>Siswa</th><th>Kelas</th><th>Periode</th><th>Jumlah</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (!empty($latestPayments)) : ?>
                            <?php foreach ($latestPayments as $payment) : ?>
                                <tr>
                                    <td><?php echo e(format_tanggal_indonesia($payment['tanggal_bayar'], false)); ?></td>
                                    <td><div class="table-user"><span class="tiny-avatar"><?php echo e(initials($payment['nama_siswa'])); ?></span><span><strong><?php echo e($payment['nama_siswa']); ?></strong><small><?php echo e($payment['nis']); ?></small></span></div></td>
                                    <td><?php echo e($payment['nama_kelas']); ?></td>
                                    <td><?php echo e($payment['bulan'] . ' ' . $payment['tahun']); ?></td>
                                    <td class="amount-cell"><?php echo e(format_rupiah($payment['total_bayar'])); ?></td>
                                    <td><span class="status-pill status-<?php echo e(payment_status_class($payment['status'])); ?>"><?php echo e(payment_status_label($payment['status'])); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada transaksi pembayaran.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-bottom-note">Menampilkan <?php echo count($latestPayments); ?> transaksi terbaru dari <?php echo number_format($dashboardData['total_transaksi'], 0, ',', '.'); ?> transaksi.</div>
            </article>

            <aside class="dashboard-side-stack">
                <article class="dashboard-card quick-action-card">
                    <div class="dashboard-card-header"><div><h3>Aksi Cepat</h3><p>Pintasan aktivitas utama</p></div></div>
                    <div class="quick-action-grid">
                        <?php if ($currentRole === 'admin') : ?>
                            <a href="<?php echo e(base_url('siswa/tambah.php')); ?>" class="quick-action action-blue"><?php echo dashboard_icon('add-user'); ?><span>Tambah<br>Siswa</span></a>
                        <?php else : ?>
                            <a href="#" class="quick-action action-blue" data-coming-soon="Tambah Siswa"><?php echo dashboard_icon('add-user'); ?><span>Tambah<br>Siswa</span></a>
                        <?php endif; ?>
                        <a href="<?php echo e(base_url('pembayaran/proses.php')); ?>" class="quick-action action-green"><?php echo dashboard_icon('payment'); ?><span>Input<br>Pembayaran</span></a>
                        <?php if ($currentRole === 'admin') : ?><a href="<?php echo e(base_url('laporan/index.php')); ?>" class="quick-action action-purple"><?php echo dashboard_icon('report'); ?><span>Lihat<br>Laporan</span></a><?php else : ?><a href="#" class="quick-action action-purple" data-coming-soon="Laporan"><?php echo dashboard_icon('report'); ?><span>Lihat<br>Laporan</span></a><?php endif; ?>
                        <a href="<?php echo e(base_url('riwayat/index.php')); ?>" class="quick-action action-orange"><?php echo dashboard_icon('history'); ?><span>Riwayat<br>Bayar</span></a>
                    </div>
                </article>

                <article class="dashboard-card compliance-card">
                    <div class="dashboard-card-header"><div><h3>Ringkasan SPP</h3><p>Status pembayaran siswa aktif</p></div></div>
                    <div class="compliance-content">
                        <div class="compliance-donut" style="--paid-percent: <?php echo e((string) min(100, max(0, $dashboardData['kepatuhan']))); ?>"><div><strong><?php echo e(number_format($dashboardData['kepatuhan'], 1, ',', '.')); ?>%</strong><span>Lunas</span></div></div>
                        <ul class="compliance-list list-unstyled mb-0">
                            <li><span class="legend-dot legend-green"></span><span>Lunas</span><strong><?php echo number_format($dashboardData['total_lunas'], 0, ',', '.'); ?></strong></li>
                            <li><span class="legend-dot legend-red"></span><span>Belum Lunas</span><strong><?php echo number_format($dashboardData['belum_lunas'], 0, ',', '.'); ?></strong></li>
                            <li><span class="legend-dot legend-grey"></span><span>Total Siswa</span><strong><?php echo number_format($dashboardData['total_siswa'], 0, ',', '.'); ?></strong></li>
                        </ul>
                    </div>
                </article>
            </aside>
        </section>

        <section class="dashboard-card revenue-card" data-dashboard-widget="revenue">
            <div class="dashboard-card-header">
                <div><h3>Pemasukan per Periode</h3><p>Ringkasan pemasukan pembayaran yang sudah diproses</p></div>
                <span class="period-select">6 Bulan Terakhir</span>
            </div>
            <div class="bar-chart" data-chart>
                <?php $chartMaximum = 0; foreach ($chartData as $chartItem) { $chartMaximum = max($chartMaximum, $chartItem['value']); } ?>
                <?php foreach ($chartData as $chartItem) : ?>
                    <?php $height = $chartMaximum > 0 ? max(6, round(($chartItem['value'] / $chartMaximum) * 100)) : 6; ?>
                    <div class="bar-chart-column">
                        <span class="bar-tooltip"><?php echo e(format_rupiah($chartItem['value'])); ?></span>
                        <span class="bar-chart-bar" style="--bar-height: <?php echo e((string) $height); ?>%"></span>
                        <small><?php echo e($chartItem['label']); ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

    <?php else : ?>
        <section class="student-welcome-card">
            <div class="student-welcome-copy">
                <span class="welcome-kicker">PORTAL SISWA</span>
                <h2>Halo, <?php echo e(explode(' ', trim($currentName))[0]); ?>! 👋</h2>
                <p>Selamat datang di portal pembayaran SPP. Pantau status tagihan dan riwayat pembayaran Anda di sini.</p>
                <?php if ($studentData) : ?><span class="school-pill"><?php echo dashboard_icon('calendar'); ?><?php echo e($studentData['nama_kelas'] . ' · ' . $academicYearLabel); ?></span><?php endif; ?>
            </div>
            <div class="student-welcome-mark" aria-hidden="true"><?php echo e(initials($currentName)); ?></div>
        </section>

        <?php if (!$studentData) : ?>
            <div class="dashboard-card empty-profile-card text-center"><div class="empty-icon"><?php echo dashboard_icon('profile'); ?></div><h2>Profil siswa belum terhubung</h2><p>Silakan hubungi petugas SPP agar akun Anda dapat dikaitkan dengan data siswa.</p></div>
        <?php else : ?>
            <section class="stat-grid student-stat-grid">
                <article class="stat-card stat-blue"><div class="stat-icon"><?php echo dashboard_icon('check'); ?></div><div class="stat-content"><span>Pembayaran Lunas</span><strong><?php echo number_format($dashboardData['lunas'], 0, ',', '.'); ?></strong><small>Transaksi sudah terverifikasi</small></div></article>
                <article class="stat-card stat-red"><div class="stat-icon"><?php echo dashboard_icon('warning'); ?></div><div class="stat-content"><span>Perlu Dibayar</span><strong><?php echo number_format($dashboardData['tagihan'], 0, ',', '.'); ?></strong><small>Tagihan menunggu pembayaran</small></div></article>
                <article class="stat-card stat-purple"><div class="stat-icon"><?php echo dashboard_icon('income'); ?></div><div class="stat-content"><span>Total Dibayar</span><strong><?php echo e(format_rupiah($dashboardData['total_bayar'])); ?></strong><small>Akumulasi pembayaran SPP</small></div></article>
            </section>

            <section class="dashboard-layout student-dashboard-layout">
                <article class="dashboard-card transactions-card">
                    <div class="dashboard-card-header"><div><h3>Riwayat Pembayaran Terbaru</h3><p>Transaksi SPP milik <?php echo e($studentData['nama_siswa']); ?></p></div><a href="#" class="text-action" data-coming-soon="Riwayat pembayaran">Lihat Semua <span>›</span></a></div>
                    <div class="table-responsive dashboard-table-wrap">
                        <table class="table dashboard-table align-middle mb-0"><thead><tr><th>Tanggal</th><th>No. Transaksi</th><th>Periode</th><th>Metode</th><th>Jumlah</th><th>Status</th></tr></thead><tbody>
                        <?php if (!empty($latestPayments)) : foreach ($latestPayments as $payment) : ?>
                            <tr><td><?php echo e(format_tanggal_indonesia($payment['tanggal_bayar'], false)); ?></td><td><strong><?php echo e($payment['no_transaksi']); ?></strong></td><td><?php echo e($payment['bulan'] . ' ' . $payment['tahun']); ?></td><td><?php echo e(payment_method_label($payment['metode_pembayaran'])); ?></td><td class="amount-cell"><?php echo e(format_rupiah($payment['total_bayar'])); ?></td><td><span class="status-pill status-<?php echo e(payment_status_class($payment['status'])); ?>"><?php echo e(payment_status_label($payment['status'])); ?></span></td></tr>
                        <?php endforeach; else : ?>
                            <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada riwayat pembayaran.</td></tr>
                        <?php endif; ?>
                        </tbody></table>
                    </div>
                </article>
                <aside class="dashboard-card student-profile-card">
                    <div class="student-profile-heading"><span class="profile-avatar-large"><?php echo e(initials($studentData['nama_siswa'])); ?></span><div><h3><?php echo e($studentData['nama_siswa']); ?></h3><p><?php echo e($studentData['nis']); ?></p></div></div>
                    <dl class="profile-data"><div><dt>Kelas</dt><dd><?php echo e($studentData['nama_kelas']); ?></dd></div><div><dt>Jurusan</dt><dd><?php echo e($studentData['nama_jurusan']); ?></dd></div><div><dt>Status</dt><dd><span class="status-pill status-success"><?php echo e(ucfirst($studentData['status'])); ?></span></dd></div></dl>
                    <a href="#" class="btn btn-primary w-100 profile-action" data-coming-soon="Tagihan SPP">Lihat Tagihan SPP</a>
                </aside>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

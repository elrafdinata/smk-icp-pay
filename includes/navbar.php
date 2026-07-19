<?php
/**
 * Navbar utama non-overlay.
 * Panel notifikasi dan profil membuka area di bawah header agar tidak menutup konten halaman.
 */

require_once __DIR__ . '/../config/helper.php';

$pageTitle = isset($pageTitle) ? $pageTitle : 'Dashboard';
$breadcrumb = isset($breadcrumb) ? $breadcrumb : $pageTitle;
$currentName = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Pengguna';
$currentRole = isset($_SESSION['role']) ? $_SESSION['role'] : 'siswa';
$currentFoto = isset($_SESSION['foto']) ? basename((string) $_SESSION['foto']) : '';
$fotoPath = ROOT_PATH . '/assets/uploads/avatar/' . $currentFoto;
$hasFoto = $currentFoto !== '' && is_file($fotoPath);
$notificationUrl = $currentRole === 'siswa' ? base_url('riwayat/index.php') : base_url('pembayaran/index.php');

$notifications = array();
if (isset($conn) && $conn) {
    $notificationQuery = @mysqli_query($conn, 'SELECT * FROM notifikasi WHERE id_user IS NULL OR id_user = ' . $currentUserId . ' ORDER BY dibaca ASC, created_at DESC LIMIT 6');
    if ($notificationQuery) {
        while ($notification = mysqli_fetch_assoc($notificationQuery)) {
            $notifications[] = $notification;
        }
    }
}
$unreadNotificationCount = 0;
foreach ($notifications as $notification) {
    if (empty($notification['dibaca'])) { $unreadNotificationCount++; }
}
?>
<div class="app-main">
    <header class="app-navbar" id="appNavbar">
        <div class="navbar-left">
            <button type="button" class="btn navbar-icon-button desktop-sidebar-toggle d-none d-lg-inline-grid" id="sidebarToggle" aria-label="Kecilkan atau besarkan sidebar" title="Kecilkan sidebar">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v2H3V6Zm0 5h18v2H3v-2Zm0 5h18v2H3v-2Z"/></svg>
            </button>
            <button type="button" class="btn navbar-icon-button d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Buka menu">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v2H3V6Zm0 5h18v2H3v-2Zm0 5h18v2H3v-2Z"/></svg>
            </button>
            <div class="navbar-page-title">
                <span class="navbar-kicker">SMK ICP PAY</span>
                <h1><?php echo e($pageTitle); ?></h1>
                <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item">Dashboard</li><?php if ($breadcrumb !== 'Dashboard') : ?><li class="breadcrumb-item active" aria-current="page"><?php echo e($breadcrumb); ?></li><?php endif; ?></ol></nav>
            </div>
            <a class="navbar-search-shortcut d-none d-xl-flex" href="<?php echo e(base_url('pencarian/index.php')); ?>" aria-label="Buka pencarian global"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 3a6.5 6.5 0 0 0 0 13c1.61 0 3.08-.59 4.21-1.57L19.3 20 20.7 18.6l-5.57-5.59A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 0 0 9.5 3Zm0 2A4.5 4.5 0 1 1 5 9.5 4.5 4.5 0 0 1 9.5 5Z"/></svg><span>Cari data...</span><kbd>Ctrl K</kbd></a>
        </div>

        <div class="navbar-right">
            <button class="btn navbar-icon-button d-none d-lg-inline-grid" id="commandPaletteToggle" type="button" aria-label="Buka command palette" title="Perintah cepat (Ctrl + K)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18v16H3V4Zm2 2v12h14V6H5Zm2 3h2v2H7V9Zm4 0h6v2h-6V9Zm-4 4h2v2H7v-2Zm4 0h4v2h-4v-2Z"/></svg></button>
            <a class="btn navbar-icon-button d-xl-none" href="<?php echo e(base_url('pencarian/index.php')); ?>" aria-label="Pencarian global"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 3a6.5 6.5 0 0 0 0 13c1.61 0 3.08-.59 4.21-1.57L19.3 20 20.7 18.6l-5.57-5.59A6.47 6.47 0 0 0 9.5 3Zm0 2A4.5 4.5 0 1 1 5 9.5 4.5 4.5 0 0 1 9.5 5Z"/></svg></a>
            <button class="btn navbar-icon-button theme-toggle" id="themeToggle" type="button" aria-label="Aktifkan mode gelap" title="Aktifkan mode gelap"><svg class="theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4a8 8 0 1 0 8 8 6 6 0 0 1-8-8Zm0-2h2v3h-2V2Zm0 17h2v3h-2v-3ZM2 11h3v2H2v-2Zm17 0h3v2h-3v-2ZM4.22 3.81l2.12 2.12-1.42 1.42-2.12-2.12 1.42-1.42Zm14.02 14.02 2.12 2.12-1.42 1.42-2.12-2.12 1.42-1.42ZM18.36 3.8l1.42 1.42-2.12 2.12-1.42-1.42 2.12-2.12ZM4.22 18.36l1.42 1.42-2.12 2.12-1.42-1.42 2.12-2.12Z"/></svg></button>
            <button class="btn navbar-icon-button notification-button" id="notificationToggle" type="button" data-navbar-panel="notification" aria-expanded="false" aria-controls="navbarUtilityDrawer" aria-label="Buka notifikasi">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 12h4v-2h-4v2Z"/></svg>
                <span class="notification-count" id="notificationCount"<?php echo $unreadNotificationCount <= 0 ? ' style="display:none"' : ''; ?>><?php echo $unreadNotificationCount; ?></span>
            </button>
            <span class="navbar-divider d-none d-sm-block" aria-hidden="true"></span>
            <button class="btn user-menu-button" id="userMenuToggle" type="button" data-navbar-panel="profile" aria-expanded="false" aria-controls="navbarUtilityDrawer" aria-label="Buka panel profil">
                <span class="navbar-avatar">
                    <?php if ($hasFoto) : ?><img src="<?php echo e(base_url('assets/uploads/avatar/' . rawurlencode($currentFoto))); ?>" alt="Foto <?php echo e($currentName); ?>">
                    <?php else : ?><?php echo e(initials($currentName)); ?><?php endif; ?>
                </span>
                <span class="user-menu-info d-none d-sm-inline-block text-start"><strong><?php echo e($currentName); ?></strong><small><?php echo e(role_label($currentRole)); ?></small></span>
                <svg class="user-menu-chevron d-none d-sm-block" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5H7Z"/></svg>
            </button>
        </div>
    </header>

    <section class="navbar-utility-drawer" id="navbarUtilityDrawer" aria-live="polite" aria-hidden="true">
        <div class="navbar-utility-inner">
            <div class="utility-panel utility-notification-panel" data-utility-panel="notification">
                <div class="utility-panel-heading"><div><span class="menu-eyebrow">PEMBARUAN TERBARU</span><h2>Notifikasi</h2></div><button type="button" class="mark-read-button" id="markNotificationsRead" data-endpoint="<?php echo e(base_url('notifikasi/tandai-dibaca.php')); ?>" data-csrf="<?php echo e(csrf_token()); ?>">Tandai semua dibaca</button></div>
                <div class="utility-notification-grid">
                    <?php if (!empty($notifications)) : ?>
                        <?php foreach ($notifications as $notification) : ?>
                            <?php $target = !empty($notification['tautan']) ? base_url(ltrim($notification['tautan'], '/')) : $notificationUrl; $category = isset($notification['kategori']) ? $notification['kategori'] : 'sistem'; $iconClass = $category === 'tagihan' ? 'notification-icon-warning' : ($category === 'siswa' ? 'notification-icon-info' : 'notification-icon-success'); ?>
                            <a href="<?php echo e($target); ?>" class="utility-notification-item <?php echo empty($notification['dibaca']) ? 'is-unread' : 'is-read'; ?>">
                                <span class="notification-icon <?php echo e($iconClass); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 5H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2ZM4 17V9h16v8H4Zm3-3h5v2H7v-2Z"/></svg></span>
                                <span><strong><?php echo e($notification['judul']); ?></strong><small><?php echo e($notification['pesan']); ?></small><em><?php echo e(format_tanggal_indonesia($notification['created_at'], true)); ?></em></span>
                                <?php if (empty($notification['dibaca'])) : ?><i class="notification-unread-dot" aria-label="Belum dibaca"></i><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div class="utility-empty-notification"><span class="notification-icon notification-icon-info"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 17h2v-6h-2v6Zm1-15a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16Z"/></svg></span><div><strong>Belum ada notifikasi baru</strong><small>Informasi pembayaran dan tagihan akan tampil di area ini.</small></div></div>
                    <?php endif; ?>
                </div>
                <a class="utility-footer-link" href="<?php echo e($notificationUrl); ?>">Buka transaksi dan riwayat pembayaran <span>›</span></a>
            </div>

            <div class="utility-panel utility-profile-panel" data-utility-panel="profile">
                <div class="profile-panel-identity"><span class="profile-panel-avatar"><?php echo e(initials($currentName)); ?></span><div><span class="menu-eyebrow">AKUN YANG DIGUNAKAN</span><h2><?php echo e($currentName); ?></h2><p><?php echo e(role_label($currentRole)); ?></p></div></div>
                <div class="profile-panel-actions"><a href="<?php echo e(base_url('pengaturan/profil-akun.php')); ?>"><span class="profile-panel-action-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0-8a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm0 10c-4.6 0-8 2.2-8 5v2h16v-2c0-2.8-3.4-5-8-5Zm-5.8 5c.5-1.3 2.8-3 5.8-3s5.3 1.7 5.8 3H6.2Z"/></svg></span><span><strong>Profil Saya</strong><small>Lihat informasi akun dan akses</small></span></a><a href="<?php echo e(base_url('pengaturan/tampilan.php')); ?>"><span class="profile-panel-action-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 17h2v-6h-2v6Zm1-15a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16Zm-1-11h2V7h-2v2Z"/></svg></span><span><strong>Tampilan Aplikasi</strong><small>Atur tema warna dan mode gelap</small></span></a><button class="profile-panel-install" type="button" id="pwaInstallButton" hidden><span class="profile-panel-action-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 3h2v10.17l3.59-3.58L18 11l-6 6-6-6 1.41-1.41L11 13.17V3Zm-7 16h16v2H4v-2Z"/></svg></span><span><strong>Install Aplikasi</strong><small>Simpan SMK ICP PAY di perangkat</small></span></button><a class="profile-panel-logout" href="<?php echo e(base_url('auth/logout.php')); ?>"><span class="profile-panel-action-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4V2H4a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h6v-2H4V4h6Zm5.6 3.6L14.2 9l2 2H8v2h8.2l-2 2 1.4 1.4 4.4-4.4-4.4-4.4Z"/></svg></span><span><strong>Keluar dari Sistem</strong><small>Akhiri sesi akun saat ini</small></span></a></div>
            </div>
        </div>
    </section>
    <div class="command-palette" id="commandPalette" aria-hidden="true">
        <div class="command-palette-dialog" role="dialog" aria-modal="true" aria-label="Perintah cepat">
            <div class="command-palette-search"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 3a6.5 6.5 0 0 0 0 13c1.61 0 3.08-.59 4.21-1.57L19.3 20 20.7 18.6l-5.57-5.59A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 0 0 9.5 3Zm0 2A4.5 4.5 0 1 1 5 9.5 4.5 4.5 0 0 1 9.5 5Z"/></svg><input id="commandPaletteInput" type="search" placeholder="Cari perintah atau halaman..."><kbd>Esc</kbd></div>
            <div class="command-palette-list" id="commandPaletteList">
                <a href="<?php echo e(base_url('siswa/tambah.php')); ?>" data-command="tambah siswa data siswa">Tambah Siswa <span>Data Siswa</span></a>
                <a href="<?php echo e(base_url('pembayaran/proses.php')); ?>" data-command="input pembayaran transaksi spp">Input Pembayaran <span>Pembayaran SPP</span></a>
                <a href="<?php echo e(base_url('tagihan/generate.php')); ?>" data-command="generate tagihan spp">Generate Tagihan <span>Tagihan SPP</span></a>
                <a href="<?php echo e(base_url('laporan/index.php')); ?>" data-command="laporan report pemasukan">Buka Laporan <span>Laporan Pembayaran</span></a>
                <a href="<?php echo e(base_url('pengaturan/index.php')); ?>" data-command="pengaturan sekolah tahun ajaran">Pengaturan Sekolah <span>Pengaturan</span></a>
                <a href="<?php echo e(base_url('pencarian/index.php')); ?>" data-command="search cari global">Pencarian Global <span>Ctrl + K</span></a>
                <a href="<?php echo e(base_url('pengumuman/index.php')); ?>" data-command="pengumuman berita informasi sekolah">Pengumuman Sekolah <span>Informasi</span></a>
                <a href="<?php echo e(base_url('pengaturan/kalender.php')); ?>" data-command="kalender akademik agenda event">Kalender Akademik <span>Pengaturan</span></a>
                <a href="<?php echo e(base_url('keringanan/index.php')); ?>" data-command="diskon beasiswa cicilan keringanan">Diskon & Beasiswa <span>Tagihan</span></a>
            </div>
        </div>
    </div>
    <main class="app-content">

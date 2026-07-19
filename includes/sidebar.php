<?php
/**
 * Sidebar navigasi berdasarkan role login.
 * Variabel opsional: $activeMenu dan $schoolSetting.
 */

require_once __DIR__ . '/../config/helper.php';

if (!function_exists('sidebar_icon')) {
    /**
     * Mengembalikan SVG ikon sidebar tanpa dependensi pustaka eksternal.
     *
     * @param string $name
     * @return string
     */
    function sidebar_icon($name)
    {
        $icons = array(
            'dashboard' => '<path d="M4 13h6V4H4v9Zm0 7h6v-5H4v5Zm8 0h8v-9h-8v9Zm0-16v5h8V4h-8Z"/>',
            'siswa' => '<path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3Zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3Zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5C15 14.17 10.33 13 8 13Zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5Z"/>',
            'kelas' => '<path d="M4 6.5 12 3l8 3.5-8 3.5-6.13-2.68V12H4V6.5Zm3 5.67 5 2.18 5-2.18V16l-5 2.2L7 16v-3.83ZM2 14h2v5H2v-5Zm17-1.83 1-.44V17l-5 2.2v-2.18l4-1.75v-4.1Z"/>',
            'tarif' => '<path d="M11 2a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm1 15.8V19h-2v-1.2c-1.9-.36-3.08-1.53-3.16-3.24h2c.1.9.75 1.5 2.16 1.5 1.32 0 2-.48 2-1.27 0-.72-.56-1.1-2.2-1.45-1.92-.42-3.65-1.04-3.65-3.24 0-1.63 1.12-2.72 2.85-3.04V5h2v1.08c1.65.32 2.64 1.38 2.76 2.88h-2c-.1-.74-.68-1.25-1.82-1.25-1.2 0-1.74.5-1.74 1.2 0 .66.5 1.02 2.16 1.4 1.98.45 3.7 1.1 3.7 3.33 0 1.72-1.2 2.82-3.06 3.16Z"/>',
            'pembayaran' => '<path d="M20 5H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2ZM4 17V9h16v8H4Zm0-10V7h16v.01H4Zm3 7h5v2H7v-2Z"/>',
            'tagihan' => '<path d="M6 2h9l4 4v16H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm7 1.5V7h3.5L13 3.5ZM7 10h9v2H7v-2Zm0 4h9v2H7v-2Zm0 4h6v2H7v-2Z"/>',
            'riwayat' => '<path d="M13 3a9 9 0 1 0 8.7 11.3l-1.94-.48A7 7 0 1 1 13 5V1l4 3-4 3V3Zm-1 4h2v5.2l3.6 2.1-1 1.72L12 13.35V7Z"/>',
            'laporan' => '<path d="M4 20h16v-2H4v2ZM6 16h3V9H6v7Zm5 0h3V4h-3v12Zm5 0h3v-6h-3v6Z"/>',
            'pengaturan' => '<path d="M19.14 12.94c.04-.3.06-.62.06-.94s-.02-.64-.07-.94l2.03-1.58-1.92-3.32-2.39.96c-.5-.38-1.04-.7-1.64-.94L14.85 3h-3.7l-.36 2.18c-.6.24-1.15.56-1.64.94l-2.39-.96-1.92 3.32 2.03 1.58c-.04.3-.07.63-.07.94s.03.64.08.94l-2.04 1.58 1.92 3.32 2.4-.96c.48.38 1.03.69 1.63.93l.36 2.19h3.7l.36-2.19c.6-.24 1.15-.55 1.64-.93l2.39.96 1.92-3.32-2.02-1.58ZM13 15.5A3.5 3.5 0 1 1 13 8a3.5 3.5 0 0 1 0 7.5Z"/>',
            'logout' => '<path d="M10 4V2H4a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h6v-2H4V4h6Zm5.6 3.6L14.2 9l2 2H8v2h8.2l-2 2 1.4 1.4 4.4-4.4-4.4-4.4Z"/>',
            'profile' => '<path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0-8a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm0 10c-4.6 0-8 2.2-8 5v2h16v-2c0-2.8-3.4-5-8-5Zm-5.8 5c.5-1.3 2.8-3 5.8-3s5.3 1.7 5.8 3H6.2Z"/>',
        );

        $path = isset($icons[$name]) ? $icons[$name] : $icons['dashboard'];
        return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
    }
}

if (!function_exists('sidebar_navigation_items')) {
    /**
     * Daftar menu yang tersedia bagi role terkait.
     * Menu tahap berikutnya diberi atribut data-coming-soon agar tidak mengarah ke halaman kosong.
     *
     * @param string $role
     * @return array
     */
    function sidebar_navigation_items($role)
    {
        $adminItems = array(
            array('key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'href' => base_url('dashboard/index.php'), 'ready' => true),
            array('key' => 'siswa', 'label' => 'Data Siswa', 'icon' => 'siswa', 'href' => base_url('siswa/index.php'), 'ready' => true),
            array('key' => 'kelas', 'label' => 'Data Kelas', 'icon' => 'kelas', 'href' => base_url('kelas/index.php'), 'ready' => true),
            array('key' => 'tarif', 'label' => 'Tarif SPP', 'icon' => 'tarif', 'href' => base_url('tarif/index.php'), 'ready' => true),
            array('key' => 'tagihan', 'label' => 'Tagihan SPP', 'icon' => 'tagihan', 'href' => base_url('tagihan/index.php'), 'ready' => true),
            array('key' => 'pembayaran', 'label' => 'Pembayaran SPP', 'icon' => 'pembayaran', 'href' => base_url('pembayaran/index.php'), 'ready' => true),
            array('key' => 'riwayat', 'label' => 'Riwayat Pembayaran', 'icon' => 'riwayat', 'href' => base_url('riwayat/index.php'), 'ready' => true),
            array('key' => 'laporan', 'label' => 'Laporan', 'icon' => 'laporan', 'href' => base_url('laporan/index.php'), 'ready' => true),
            array('key' => 'pengaturan', 'label' => 'Pengaturan', 'icon' => 'pengaturan', 'href' => base_url('pengaturan/index.php'), 'ready' => true),
        );

        if ($role === 'petugas') {
            return array(
                $adminItems[0],
                $adminItems[1],
                $adminItems[4],
                $adminItems[5],
                $adminItems[6],
            );
        }

        if ($role === 'siswa') {
            return array(
                $adminItems[0],
                array('key' => 'profil', 'label' => 'Profil Saya', 'icon' => 'profile', 'href' => '#', 'ready' => false),
                array('key' => 'tagihan', 'label' => 'Tagihan SPP', 'icon' => 'tagihan', 'href' => base_url('tagihan/index.php'), 'ready' => true),
                $adminItems[6],
            );
        }

        return $adminItems;
    }
}

if (!function_exists('render_sidebar_navigation')) {
    /**
     * Merender isi sidebar dekstop atau sidebar mobile.
     *
     * @param bool $isMobile
     * @return void
     */
    function render_sidebar_navigation($isMobile = false)
    {
        global $activeMenu, $schoolSetting;

        $activeMenu = isset($activeMenu) ? $activeMenu : 'dashboard';
        $schoolName = isset($schoolSetting['nama_sekolah']) ? $schoolSetting['nama_sekolah'] : 'SMK Insan Cendekia Parung Panjang';
        $logo = isset($schoolSetting['logo']) ? $schoolSetting['logo'] : null;
        $role = isset($_SESSION['role']) ? $_SESSION['role'] : 'siswa';
        $navigation = sidebar_navigation_items($role);
        ?>
        <div class="sidebar-brand">
            <img src="<?php echo e(school_logo_url($logo)); ?>" alt="Logo <?php echo e($schoolName); ?>" class="sidebar-logo">
            <div class="sidebar-brand-text">
                <strong>SMK ICP <span>PAY</span></strong>
                <small>Sistem Pembayaran SPP</small>
                <small class="school-name"><?php echo e($schoolName); ?></small>
            </div>
        </div>

        <nav class="sidebar-nav" aria-label="Menu utama">
            <p class="sidebar-section-label">MENU UTAMA</p>
            <ul class="sidebar-menu list-unstyled mb-0">
                <?php foreach ($navigation as $item) : ?>
                    <?php $isActive = $activeMenu === $item['key']; ?>
                    <li>
                        <a href="<?php echo e($item['href']); ?>"
                           class="sidebar-link <?php echo $isActive ? 'active' : ''; ?>"
                           <?php echo !$item['ready'] ? 'data-coming-soon="' . e($item['label']) . '"' : ''; ?>
                           <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
                            <span class="sidebar-link-icon"><?php echo sidebar_icon($item['icon']); ?></span>
                            <span class="sidebar-link-label"><?php echo e($item['label']); ?></span>
                            <?php if (!$item['ready']) : ?><span class="sidebar-soon-dot" aria-label="Segera hadir"></span><?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="sidebar-bottom">
            <a class="sidebar-link sidebar-logout" href="<?php echo e(base_url('auth/logout.php')); ?>">
                <span class="sidebar-link-icon"><?php echo sidebar_icon('logout'); ?></span>
                <span class="sidebar-link-label">Logout</span>
            </a>
            <p class="sidebar-motto">Membangun Generasi Unggul<br>Berkarakter, Inovatif, dan<br>Berdaya Saing</p>
        </div>
        <?php
    }
}
?>
<aside class="app-sidebar" id="appSidebar">
    <?php render_sidebar_navigation(false); ?>
</aside>

<div class="offcanvas offcanvas-start mobile-sidebar" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header">
        <h2 class="visually-hidden" id="mobileSidebarLabel">Menu navigasi</h2>
        <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-column">
        <?php render_sidebar_navigation(true); ?>
    </div>
</div>

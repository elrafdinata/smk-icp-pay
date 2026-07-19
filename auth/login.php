<?php
/**
 * Halaman login multi-user SMK ICP PAY.
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/alert.php';

if (is_logged_in()) {
    redirect('dashboard/index.php');
}

$school = array(
    'nama_sekolah' => 'SMK Insan Cendekia Parung Panjang',
    'logo' => null,
);

$schoolResult = mysqli_query($conn, 'SELECT nama_sekolah, logo FROM pengaturan ORDER BY id ASC LIMIT 1');
if ($schoolResult) {
    $schoolData = mysqli_fetch_assoc($schoolResult);
    if ($schoolData) {
        $school = $schoolData;
    }
}

$logoUrl = school_logo_url(isset($school['logo']) ? $school['logo'] : null);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Halaman login Sistem Pembayaran SPP SMK ICP PAY">
    <title>Masuk | <?php echo e(APP_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(base_url('assets/images/logo/icp-logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/bootstrap.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/sweetalert2.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/style.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/login.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/responsive.css')); ?>">
</head>
<body class="login-page">
    <main class="login-shell container-fluid px-0">
        <div class="row min-vh-100 g-0">
            <section class="col-lg-7 login-hero d-none d-lg-flex">
                <div class="hero-grid"></div>
                <div class="hero-orb orb-one"></div>
                <div class="hero-orb orb-two"></div>
                <div class="hero-content">
                    <div class="brand-lockup">
                        <img src="<?php echo e($logoUrl); ?>" alt="Logo sekolah" class="brand-logo">
                        <div>
                            <span class="brand-name">SMK ICP <strong>PAY</strong></span>
                            <p>Sistem Pembayaran SPP</p>
                        </div>
                    </div>

                    <div class="hero-copy">
                        <span class="eyebrow">ADMINISTRASI SEKOLAH DIGITAL</span>
                        <h1>Pembayaran SPP yang lebih mudah, cepat, dan akurat.</h1>
                        <p>Kelola data siswa, transaksi, serta laporan pembayaran dalam satu sistem terintegrasi.</p>
                    </div>

                    <div class="feature-list">
                        <div class="feature-item">
                            <span class="feature-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 4.5 5v5.4c0 5 3.2 9.5 7.5 11.1 4.3-1.6 7.5-6.1 7.5-11.1V5L12 2Zm0 3.1 4.5 1.8v3.5c0 3.3-1.9 6.5-4.5 7.9-2.6-1.4-4.5-4.6-4.5-7.9V6.9L12 5.1Z"/></svg>
                            </span>
                            <div><strong>Aman &amp; Terpercaya</strong><small>Data dan transaksi tersimpan terlindungi.</small></div>
                        </div>
                        <div class="feature-item">
                            <span class="feature-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9h-2.2A6.8 6.8 0 1 1 12 5.2V9l4.2-3.5L12 2v1Zm-1 4v6l4.5 2.7 1-1.7-3.5-2.1V7H11Z"/></svg>
                            </span>
                            <div><strong>Mudah &amp; Efisien</strong><small>Proses administrasi jadi lebih praktis.</small></div>
                        </div>
                        <div class="feature-item">
                            <span class="feature-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v16H4V4Zm2 2v12h12V6H6Zm2 2h3v3H8V8Zm5 0h3v3h-3V8ZM8 13h3v3H8v-3Zm5 0h3v3h-3v-3Z"/></svg>
                            </span>
                            <div><strong>Data Terintegrasi</strong><small>Informasi pembayaran selalu terkini.</small></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="col-lg-5 login-panel d-flex align-items-center justify-content-center">
                <div class="login-panel-content w-100">
                    <div class="d-lg-none text-center mobile-brand mb-4">
                        <img src="<?php echo e($logoUrl); ?>" alt="Logo sekolah" class="mobile-logo">
                        <h1>SMK ICP <span>PAY</span></h1>
                        <p><?php echo e($school['nama_sekolah']); ?></p>
                    </div>

                    <article class="login-card">
                        <div class="login-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2Zm-7-2a2 2 0 1 1 4 0v2h-4V7Zm3 9.7V19h-2v-2.3a2 2 0 1 1 2 0Z"/></svg>
                        </div>
                        <div class="text-center mb-4">
                            <h2>Selamat Datang!</h2>
                            <p>Silakan masuk untuk melanjutkan</p>
                        </div>

                        <?php render_alerts(); ?>

                        <form action="<?php echo e(base_url('auth/proses-login.php')); ?>" method="post" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-group input-group-lg custom-input-group">
                                    <span class="input-group-text">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0-8a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm0 10c-4.6 0-8 2.2-8 5v2h16v-2c0-2.8-3.4-5-8-5Zm-5.8 5c.5-1.3 2.8-3 5.8-3s5.3 1.7 5.8 3H6.2Z"/></svg>
                                    </span>
                                    <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" autocomplete="username" autofocus required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group input-group-lg custom-input-group">
                                    <span class="input-group-text">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2Zm-7-2a2 2 0 1 1 4 0v2h-4V7Zm3 9.7V19h-2v-2.3a2 2 0 1 1 2 0Z"/></svg>
                                    </span>
                                    <input type="password" class="form-control border-end-0" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                                    <button class="input-group-text password-toggle" type="button" data-password-toggle="#password" aria-label="Tampilkan password">
                                        <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5c-5 0-9.3 3.1-11 7 1.7 3.9 6 7 11 7s9.3-3.1 11-7c-1.7-3.9-6-7-11-7Zm0 11.5A4.5 4.5 0 1 1 12 7a4.5 4.5 0 0 1 0 9.5Zm0-2A2.5 2.5 0 1 0 12 9a2.5 2.5 0 0 0 0 5.5Z"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4 small">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="ingat_saya" name="ingat_saya">
                                    <label class="form-check-label" for="ingat_saya">Ingat saya</label>
                                </div>
                                <span class="forgot-link">Lupa password? Hubungi admin</span>
                            </div>

                            <button type="submit" class="btn btn-primary btn-login w-100">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17.5 15.5 12 10 6.5l1.4-1.4 6.9 6.9-6.9 6.9-1.4-1.4ZM4 11h12v2H4v-2Z"/></svg>
                                Masuk ke Sistem
                            </button>
                        </form>
                    </article>

                    <p class="login-footer text-center">&copy; <?php echo date('Y'); ?> <?php echo e($school['nama_sekolah']); ?><br><span><?php echo e(APP_NAME); ?> &middot; Sistem Pembayaran SPP</span></p>
                </div>
            </section>
        </div>
    </main>

    <script src="<?php echo e(base_url('assets/js/bootstrap.bundle.min.js')); ?>"></script>
    <script src="<?php echo e(base_url('assets/js/sweetalert2.all.min.js')); ?>"></script>
    <script src="<?php echo e(base_url('assets/js/script.js')); ?>"></script>
</body>
</html>

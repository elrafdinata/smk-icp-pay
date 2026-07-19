<?php
/**
 * Pembuka layout utama aplikasi: meta, stylesheet, dan elemen body.
 * Variabel opsional: $pageTitle dan $pageDescription.
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../config/helper.php';

$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle : APP_NAME;
$pageDescription = isset($pageDescription) && $pageDescription !== ''
    ? $pageDescription
    : 'Sistem Informasi Pembayaran SPP Sekolah';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?php echo e($pageDescription); ?>">
    <meta name="theme-color" content="#075ff2">
    <link rel="manifest" href="<?php echo e(base_url('manifest.webmanifest')); ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title><?php echo e($pageTitle); ?> | <?php echo e(APP_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(base_url('assets/images/logo/icp-logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/bootstrap.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/sweetalert2.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/style.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/dashboard.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/table.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(base_url('assets/css/responsive.css')); ?>">
</head>
<body class="app-body">
<div class="app-shell">

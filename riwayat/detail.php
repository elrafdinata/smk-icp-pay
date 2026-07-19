<?php
/**
 * Pengarah detail riwayat ke halaman detail pembayaran.
 * Pemeriksaan hak akses tetap dilakukan penuh pada pembayaran/detail.php.
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/helper.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    set_flash('danger', 'Data riwayat pembayaran tidak valid.');
    redirect('riwayat/index.php');
}

redirect('pembayaran/detail.php?id=' . $id);

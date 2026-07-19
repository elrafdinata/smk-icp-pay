<?php
/**
 * Detail transaksi pembayaran serta verifikasi pembayaran pending.
 * Admin/petugas dapat melihat semua transaksi; siswa hanya transaksi miliknya.
 */

require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../includes/alert.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) { set_flash('danger', 'Data pembayaran tidak valid.'); redirect('pembayaran/index.php'); }
$currentRole = $_SESSION['role'];
$currentUserId = (int) $_SESSION['id_user'];

$paymentQuery = "SELECT p.*, s.nama_siswa, s.nis, s.email AS email_siswa, s.no_telepon, s.id_user AS siswa_user_id, k.nama_kelas, j.nama_jurusan, ta.tahun_ajaran, t.keterangan AS keterangan_tarif, u.nama AS nama_petugas
                 FROM pembayaran_spp p
                 INNER JOIN siswa s ON s.id = p.id_siswa
                 INNER JOIN kelas k ON k.id = s.id_kelas
                 INNER JOIN jurusan j ON j.id = k.id_jurusan
                 INNER JOIN tahun_ajaran ta ON ta.id = p.id_tahun_ajaran
                 INNER JOIN tarif_spp t ON t.id = p.id_tarif
                 LEFT JOIN users u ON u.id = p.id_petugas
                 WHERE p.id = {$id} LIMIT 1";
$paymentResult = mysqli_query($conn, $paymentQuery);
$payment = $paymentResult ? mysqli_fetch_assoc($paymentResult) : null;
if (!$payment) { set_flash('danger', 'Data pembayaran tidak ditemukan.'); redirect($currentRole === 'siswa' ? 'riwayat/index.php' : 'pembayaran/index.php'); }
if ($currentRole === 'siswa' && (int) $payment['siswa_user_id'] !== $currentUserId) { set_flash('danger', 'Anda tidak memiliki akses ke transaksi tersebut.'); redirect('riwayat/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null) || $currentRole === 'siswa') {
        set_flash('danger', 'Permintaan verifikasi tidak valid.');
        redirect('pembayaran/detail.php?id=' . $id);
    }

    if (isset($_POST['action']) && $_POST['action'] === 'verifikasi' && $payment['status'] === 'pending') {
        $verify = mysqli_prepare($conn, "UPDATE pembayaran_spp SET status = 'lunas', id_petugas = ?, tanggal_bayar = NOW(), keterangan = CONCAT(COALESCE(keterangan, ''), CASE WHEN keterangan IS NULL OR keterangan = '' THEN '' ELSE ' | ' END, 'Terverifikasi oleh petugas') WHERE id = ? AND status = 'pending'");
        if ($verify) {
            mysqli_stmt_bind_param($verify, 'ii', $currentUserId, $id);
            $saved = mysqli_stmt_execute($verify);
            mysqli_stmt_close($verify);
            if ($saved) {
                mysqli_query($conn, "UPDATE tagihan_spp SET status = 'lunas' WHERE id_siswa = " . (int) $payment['id_siswa'] . " AND bulan = '" . mysqli_real_escape_string($conn, $payment['bulan']) . "' AND tahun = " . (int) $payment['tahun'] . " AND id_tahun_ajaran = " . (int) $payment['id_tahun_ajaran']);
                log_activity($conn, $currentUserId, 'Verifikasi pembayaran SPP', 'Transaksi ' . $payment['no_transaksi'] . ' diverifikasi sebagai lunas');
                create_notification($conn, null, 'Pembayaran telah diverifikasi', 'Transaksi ' . $payment['no_transaksi'] . ' telah berubah menjadi lunas.', 'pembayaran', 'pembayaran/detail.php?id=' . $id);
            }
            set_flash($saved ? 'success' : 'danger', $saved ? 'Pembayaran berhasil diverifikasi sebagai lunas.' : 'Pembayaran gagal diverifikasi.');
        } else {
            set_flash('danger', 'Pembayaran gagal diverifikasi.');
        }
    }
    redirect('pembayaran/detail.php?id=' . $id);
}

$pageTitle = 'Detail Pembayaran';
$breadcrumb = $currentRole === 'siswa' ? 'Riwayat Pembayaran' : 'Pembayaran SPP';
$activeMenu = $currentRole === 'siswa' ? 'riwayat' : 'pembayaran';
$proofFilename = basename((string) $payment['bukti_pembayaran']);
$proofPath = ROOT_PATH . '/assets/uploads/bukti-pembayaran/' . $proofFilename;
$hasProof = $proofFilename !== '' && is_file($proofPath);
$isImageProof = $hasProof && in_array(strtolower(pathinfo($proofFilename, PATHINFO_EXTENSION)), array('jpg', 'jpeg', 'png'), true);
$backUrl = $currentRole === 'siswa' ? base_url('riwayat/index.php') : base_url('pembayaran/index.php');

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page">
    <section class="page-heading">
        <div><h2>Detail Pembayaran</h2><p>Informasi lengkap transaksi <?php echo e($payment['no_transaksi']); ?>.</p></div>
        <div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e($backUrl); ?>"><?php echo ui_icon('back'); ?>Kembali</a><a class="btn btn-primary btn-module" target="_blank" href="<?php echo e(base_url('pembayaran/cetak.php?id=' . $id)); ?>"><?php echo ui_icon('info'); ?>Cetak Bukti</a></div>
    </section>
    <?php render_alerts(); ?>

    <section class="payment-detail-grid">
        <article class="module-card payment-receipt-card">
            <div class="payment-receipt-header"><div><span class="receipt-label">STATUS PEMBAYARAN</span><h3><?php echo e($payment['no_transaksi']); ?></h3><p><?php echo e(format_tanggal_indonesia($payment['tanggal_bayar'] ?: $payment['created_at'], true)); ?></p></div><span class="status-pill status-<?php echo e(payment_status_class($payment['status'])); ?> payment-status-large"><?php echo e(payment_status_label($payment['status'])); ?></span></div>
            <div class="module-card-body"><div class="payment-detail-student"><span class="profile-avatar-xl"><?php echo e(initials($payment['nama_siswa'])); ?></span><div><span>Siswa</span><h3><?php echo e($payment['nama_siswa']); ?></h3><p><?php echo e($payment['nis'] . ' · ' . $payment['nama_kelas']); ?></p></div></div><div class="payment-detail-lines"><div><span>Periode Pembayaran</span><strong><?php echo e($payment['bulan'] . ' ' . $payment['tahun']); ?></strong></div><div><span>Tahun Ajaran</span><strong><?php echo e($payment['tahun_ajaran']); ?></strong></div><div><span>Metode Pembayaran</span><strong><?php echo e(payment_method_label($payment['metode_pembayaran'])); ?></strong></div><div><span>Nominal SPP</span><strong><?php echo e(format_rupiah($payment['nominal'])); ?></strong></div><div><span>Denda</span><strong><?php echo e(format_rupiah($payment['denda'])); ?></strong></div><div class="total-line"><span>Total Dibayar</span><strong><?php echo e(format_rupiah($payment['total_bayar'])); ?></strong></div></div><?php if ($payment['keterangan']) : ?><div class="payment-note"><strong>Keterangan</strong><p><?php echo nl2br(e($payment['keterangan'])); ?></p></div><?php endif; ?></div>
        </article>

        <aside class="payment-detail-side">
            <article class="module-card"><div class="module-card-header"><div><h3>Informasi Verifikasi</h3><p>Status pemrosesan transaksi.</p></div></div><div class="module-card-body"><dl class="detail-list"><div><dt>Status</dt><dd><span class="status-pill status-<?php echo e(payment_status_class($payment['status'])); ?>"><?php echo e(payment_status_label($payment['status'])); ?></span></dd></div><div><dt>Petugas</dt><dd><?php echo e($payment['nama_petugas'] ?: '-'); ?></dd></div><div><dt>Jurusan</dt><dd><?php echo e($payment['nama_jurusan']); ?></dd></div><div><dt>Tarif</dt><dd><?php echo e($payment['keterangan_tarif'] ?: '-'); ?></dd></div></dl><?php if ($currentRole !== 'siswa' && $payment['status'] === 'pending') : ?><form method="post" action="<?php echo e(base_url('pembayaran/detail.php?id=' . $id)); ?>" data-confirm="Verifikasi pembayaran ini sebagai lunas?"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="verifikasi"><button class="btn btn-success btn-module w-100" type="submit"><?php echo ui_icon('info'); ?>Verifikasi Pembayaran</button></form><?php endif; ?></div></article>
            <article class="module-card proof-card"><div class="module-card-header"><div><h3>Bukti Pembayaran</h3><p>Dokumen dari siswa atau petugas.</p></div></div><div class="module-card-body text-center"><?php if ($hasProof && $isImageProof) : ?><a target="_blank" href="<?php echo e(base_url('assets/uploads/bukti-pembayaran/' . rawurlencode($proofFilename))); ?>"><img class="payment-proof-preview" src="<?php echo e(base_url('assets/uploads/bukti-pembayaran/' . rawurlencode($proofFilename))); ?>" alt="Bukti pembayaran <?php echo e($payment['no_transaksi']); ?>"></a><a class="btn btn-module btn-module-outline mt-3" target="_blank" href="<?php echo e(base_url('assets/uploads/bukti-pembayaran/' . rawurlencode($proofFilename))); ?>">Buka Bukti</a><?php elseif ($hasProof) : ?><div class="proof-file-icon"><?php echo ui_icon('info'); ?></div><p class="proof-file-name"><?php echo e($proofFilename); ?></p><a class="btn btn-module btn-module-outline" target="_blank" href="<?php echo e(base_url('assets/uploads/bukti-pembayaran/' . rawurlencode($proofFilename))); ?>">Buka Dokumen</a><?php else : ?><div class="proof-file-icon empty"><?php echo ui_icon('info'); ?></div><p class="text-secondary small mb-0">Tidak ada bukti pembayaran yang diunggah.</p><?php endif; ?></div></article>
        </aside>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

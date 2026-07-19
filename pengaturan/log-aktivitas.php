<?php
/**
 * Riwayat aktivitas pengguna pada aplikasi.
 * Hak akses: admin.
 */
require_once __DIR__ . '/../includes/auth.php';require_role('admin');require_once __DIR__ . '/../config/database.php';require_once __DIR__ . '/../config/helper.php';require_once __DIR__ . '/../includes/alert.php';
$pageTitle='Log Aktivitas';$breadcrumb='Pengaturan';$activeMenu='pengaturan';
$rows=array();$result=@mysqli_query($conn,'SELECT l.*,u.nama,u.role FROM log_aktivitas l LEFT JOIN users u ON u.id=l.id_user ORDER BY l.created_at DESC LIMIT 200');if($result){while($row=mysqli_fetch_assoc($result)){$rows[]=$row;}}
include __DIR__ . '/../includes/header.php';include __DIR__ . '/../includes/sidebar.php';include __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-page"><section class="page-heading"><div><h2>Log Aktivitas</h2><p>Jejak tindakan pengguna untuk keamanan dan audit sistem.</p></div><div class="page-heading-actions"><a class="btn btn-module btn-module-outline" href="<?php echo e(base_url('pengaturan/index.php')); ?>"><?php echo ui_icon('back'); ?>Kembali</a></div></section><?php render_alerts(); ?><section class="module-card"><div class="table-responsive module-table-wrap"><table class="table module-table align-middle mb-0"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Deskripsi</th><th>IP Address</th></tr></thead><tbody><?php if($rows):foreach($rows as $row):?><tr><td><?php echo e(format_tanggal_indonesia($row['created_at'],true)); ?></td><td><span class="row-primary"><?php echo e($row['nama']?:'Sistem'); ?></span><span class="row-secondary"><?php echo e($row['role']?role_label($row['role']):'-'); ?></span></td><td class="row-primary"><?php echo e($row['aktivitas']); ?></td><td><?php echo e($row['deskripsi']?:'-'); ?></td><td><?php echo e($row['ip_address']?:'-'); ?></td></tr><?php endforeach;else:?><tr><td colspan="5" class="empty-table"><?php echo ui_icon('info'); ?>Belum ada aktivitas yang tercatat.</td></tr><?php endif;?></tbody></table></div></section></div><?php include __DIR__ . '/../includes/footer.php'; ?>

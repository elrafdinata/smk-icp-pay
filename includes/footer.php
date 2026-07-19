<?php
/**
 * Penutup layout utama dan pemanggilan JavaScript.
 * Variabel opsional: $pageScript.
 */
?>
    </main>
    <footer class="app-footer">
        <span>&copy; <?php echo date('Y'); ?> <?php echo e(isset($schoolSetting['nama_sekolah']) ? $schoolSetting['nama_sekolah'] : 'SMK Insan Cendekia Parung Panjang'); ?></span>
        <span><?php echo e(APP_NAME); ?> &middot; Sistem Pembayaran SPP</span>
    </footer>
</div>
</div>

<script src="<?php echo e(base_url('assets/js/bootstrap.bundle.min.js')); ?>"></script>
<script src="<?php echo e(base_url('assets/js/sweetalert2.all.min.js')); ?>"></script>
<script src="<?php echo e(base_url('assets/js/script.js')); ?>"></script>
<?php if (!empty($pageScript)) : ?>
<script src="<?php echo e(base_url('assets/js/' . basename($pageScript))); ?>"></script>
<?php endif; ?>
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () { navigator.serviceWorker.register('<?php echo e(base_url('sw.js')); ?>').catch(function () {}); });
}
</script>
</body>
</html>

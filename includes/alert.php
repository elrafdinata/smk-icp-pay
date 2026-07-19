<?php
/**
 * Menyediakan pesan flash untuk SweetAlert2.
 */

require_once __DIR__ . '/../config/helper.php';

/**
 * Menyalurkan seluruh flash message ke JavaScript tanpa menampilkan alert Bootstrap biasa.
 *
 * @return void
 */
function render_alerts()
{
    $alerts = get_flash();

    if (empty($alerts)) {
        return;
    }

    $safeAlerts = array();
    $allowedTypes = array('success', 'danger', 'warning', 'info', 'primary', 'secondary');

    foreach ($alerts as $alert) {
        $type = isset($alert['type']) && in_array($alert['type'], $allowedTypes, true) ? $alert['type'] : 'info';
        $safeAlerts[] = array(
            'type' => $type,
            'message' => isset($alert['message']) ? (string) $alert['message'] : '',
        );
    }
    ?>
    <script>
        window.SMK_ICP_ALERTS = (window.SMK_ICP_ALERTS || []).concat(<?php echo json_encode($safeAlerts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>);
    </script>
    <?php
}

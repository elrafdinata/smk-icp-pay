<?php
/**
 * Endpoint AJAX untuk menandai notifikasi pengguna sebagai telah dibaca.
 */

require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => 'Permintaan tidak valid.'));
    exit;
}

$idUser = (int) $_SESSION['id_user'];
$result = @mysqli_query($conn, 'UPDATE notifikasi SET dibaca = 1 WHERE id_user IS NULL OR id_user = ' . $idUser);

echo json_encode(array('success' => $result !== false));

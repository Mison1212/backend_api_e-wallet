<?php

require_once 'cors.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: GET');

require_once 'koneksi.php';
require_once 'auth_helper.php';

$user_id = validate_token($pdo);

try {
    $stmt = $pdo->prepare("SELECT id, nama, saldo FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user) {
        $user['saldo'] = (float) $user['saldo'];
        
        echo json_encode([
            'success' => true,
            'data' => $user
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User tidak ditemukan']);
    }

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
?>

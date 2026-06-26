<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

require_once 'koneksi.php';
require_once 'auth_helper.php';

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    $data = $_POST;
}

if (!isset($data['pin'])) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap (pin)']);
    exit();
}

$user_id = validate_token($pdo);
$pin = $data['pin'];

try {
    $stmt = $pdo->prepare("SELECT id, pin FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user) {
        if (password_verify($pin, $user['pin'])) {
            echo json_encode([
                'success' => true,
                'message' => 'PIN terverifikasi'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'PIN salah']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'User tidak ditemukan']);
    }

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
?>

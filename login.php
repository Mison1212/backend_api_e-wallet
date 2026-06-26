<?php
// login.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

require_once 'koneksi.php';

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    $data = $_POST;
}

if (!isset($data['email']) || !isset($data['pin'])) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap (email, pin)']);
    exit();
}

$email = trim($data['email']);
$pin = $data['pin'];

try {
    $stmt = $pdo->prepare("SELECT id, nama, email, pin, saldo FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Verifikasi PIN
        if (password_verify($pin, $user['pin'])) {
            $token = bin2hex(random_bytes(32));
            $update_stmt = $pdo->prepare("UPDATE users SET token = ? WHERE id = ?");
            $update_stmt->execute([$token, $user['id']]);

            echo json_encode([
                'success' => true,
                'message' => 'Login berhasil',
                'data' => [
                    'id' => $user['id'],
                    'nama' => $user['nama'],
                    'email' => $user['email'],
                    'saldo' => (float)$user['saldo'],
                    'token' => $token
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'PIN salah']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Email tidak terdaftar']);
    }

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
?>

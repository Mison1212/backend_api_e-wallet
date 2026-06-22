<?php
// register.php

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

if (!isset($data['nama']) || !isset($data['email']) || !isset($data['pin'])) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap (nama, email, pin)']);
    exit();
}

$nama = trim($data['nama']);
$email = trim($data['email']);
$pin = $data['pin'];

// Validasi sederhana
if (empty($nama) || empty($email) || empty($pin)) {
    echo json_encode(['success' => false, 'message' => 'Data tidak boleh kosong']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Format email tidak valid']);
    exit();
}

try {
    // Cek apakah email sudah terdaftar
    $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt_check->execute([$email]);
    if ($stmt_check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar. Silakan login.']);
        exit();
    }

    // Hash PIN demi keamanan
    $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);

    // Insert user baru dengan saldo 0
    $stmt = $pdo->prepare("INSERT INTO users (nama, email, pin, saldo) VALUES (?, ?, ?, 0.00)");
    $stmt->execute([$nama, $email, $hashed_pin]);

    echo json_encode([
        'success' => true,
        'message' => 'Registrasi berhasil. Silakan login.'
    ]);

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
?>

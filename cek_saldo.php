<?php
// cek_saldo.php

header('Content-Type: application/json');
// Mengizinkan akses dari semua origin (CORS) - sesuaikan untuk production
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: GET');

require_once 'koneksi.php';

// Cek apakah parameter user_id ada
if (!isset($_GET['user_id']) || empty($_GET['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Parameter user_id diperlukan']);
    exit();
}

$user_id = $_GET['user_id'];

try {
    // Mengambil data user berdasarkan ID
    $stmt = $pdo->prepare("SELECT id, nama, saldo FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user) {
        // Cast saldo ke float agar JSON membaca sebagai number (tergantung driver PDO)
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

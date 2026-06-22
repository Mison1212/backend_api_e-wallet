<?php
// topup.php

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
if (!$data) $data = $_POST;

if (!isset($data['user_id']) || !isset($data['amount'])) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap (user_id, amount)']);
    exit();
}

$user_id = $data['user_id'];
$amount = (float) $data['amount'];

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Nominal top up harus lebih dari 0']);
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, saldo FROM users WHERE id = ? FOR UPDATE");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'User tidak ditemukan']);
        exit();
    }

    $saldo_sekarang = (float) $user['saldo'];
    $saldo_baru = $saldo_sekarang + $amount;

    $stmt_update = $pdo->prepare("UPDATE users SET saldo = ? WHERE id = ?");
    $stmt_update->execute([$saldo_baru, $user_id]);

    $stmt_success = $pdo->prepare("INSERT INTO transactions (user_id, tipe, nominal, status, keterangan) VALUES (?, 'topup', ?, 'success', 'Top up saldo aplikasi')");
    $stmt_success->execute([$user_id, $amount]);

    $pdo->commit();

    echo json_encode([
        'success' => true, 
        'message' => 'Top up berhasil',
        'data' => [
            'sisa_saldo' => $saldo_baru
        ]
    ]);

} catch(PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
?>

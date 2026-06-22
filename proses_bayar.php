<?php
// proses_bayar.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Hanya menerima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Harus menggunakan POST.']);
    exit();
}

require_once 'koneksi.php';

// Mengambil data dari body request JSON
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Fallback ke form-data jika JSON tidak ada
if (!$data) {
    $data = $_POST;
}

// Validasi parameter
if (!isset($data['user_id']) || !isset($data['order_id']) || !isset($data['amount'])) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap (user_id, order_id, amount)']);
    exit();
}

$user_id = $data['user_id'];
$order_id = $data['order_id'];
$amount = (float) $data['amount'];

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Nominal harus lebih dari 0']);
    exit();
}

try {
    // Mulai database transaction untuk atomicity (memastikan saldo dan transaksi tersimpan bersamaan)
    $pdo->beginTransaction();

    // 1. Ambil data user dan kunci baris ini menggunakan FOR UPDATE 
    // agar tidak ada proses lain yang merubah saldo saat proses ini berjalan
    $stmt = $pdo->prepare("SELECT id, saldo FROM users WHERE id = ? FOR UPDATE");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'User tidak ditemukan']);
        exit();
    }

    $saldo_sekarang = (float) $user['saldo'];

    // Cek apakah order_id ini sudah pernah dibayar dengan sukses
    $stmt_check = $pdo->prepare("SELECT id FROM transactions WHERE order_id_marketplace = ? AND status = 'success'");
    $stmt_check->execute([$order_id]);
    if ($stmt_check->fetch()) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Pembayaran gagal: Order ini sudah lunas dibayar sebelumnya.']);
        exit();
    }
    // 2. Cek apakah saldo mencukupi
    if ($saldo_sekarang < $amount) {
        // Catat transaksi gagal
        $stmt_failed = $pdo->prepare("INSERT INTO transactions (user_id, order_id_marketplace, tipe, nominal, status, keterangan) VALUES (?, ?, 'payment', ?, 'failed', 'Saldo tidak mencukupi')");
        $stmt_failed->execute([$user_id, $order_id, $amount]);
        
        $pdo->commit(); // Commit catatan gagal
        
        echo json_encode(['success' => false, 'message' => 'Saldo tidak mencukupi']);
        exit();
    }

    // 3. Saldo cukup, lakukan pengurangan
    $saldo_baru = $saldo_sekarang - $amount;
    
    // Update saldo user
    $stmt_update = $pdo->prepare("UPDATE users SET saldo = ? WHERE id = ?");
    $stmt_update->execute([$saldo_baru, $user_id]);

    // 4. Catat transaksi sukses
    $stmt_success = $pdo->prepare("INSERT INTO transactions (user_id, order_id_marketplace, tipe, nominal, status, keterangan) VALUES (?, ?, 'payment', ?, 'success', 'Pembayaran dari Marketplace')");
    $stmt_success->execute([$user_id, $order_id, $amount]);

    // Selesaikan transaction
    $pdo->commit();

    echo json_encode([
        'success' => true, 
        'message' => 'Pembayaran berhasil',
        'data' => [
            'order_id' => $order_id,
            'sisa_saldo' => $saldo_baru
        ]
    ]);

} catch(PDOException $e) {
    // Batalkan semua perubahan jika ada error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
?>

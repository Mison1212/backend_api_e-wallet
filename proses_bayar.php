<?php
require_once 'cors.php';


header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Harus menggunakan POST.']);
    exit();
}
require_once 'koneksi.php';
require_once 'auth_helper.php';

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    $data = $_POST;
}

if (!isset($data['order_id']) || !isset($data['amount'])) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap (order_id, amount)']);
    exit();
}

$user_id = validate_token($pdo);
$order_id = $data['order_id'];
$amount = (float) $data['amount'];

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Nominal harus lebih dari 0']);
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

    $stmt_check = $pdo->prepare("SELECT id FROM transactions WHERE order_id_marketplace = ? AND status = 'success'");
    $stmt_check->execute([$order_id]);
    if ($stmt_check->fetch()) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Pembayaran gagal: Order ini sudah lunas dibayar sebelumnya.']);
        exit();
    }
    if ($saldo_sekarang < $amount) {
        $stmt_failed = $pdo->prepare("INSERT INTO transactions (user_id, order_id_marketplace, tipe, nominal, status, keterangan) VALUES (?, ?, 'payment', ?, 'failed', 'Saldo tidak mencukupi')");
        $stmt_failed->execute([$user_id, $order_id, $amount]);
        
        $pdo->commit(); 
        
        echo json_encode(['success' => false, 'message' => 'Saldo tidak mencukupi']);
        exit();
    }

    $saldo_baru = $saldo_sekarang - $amount;
    
    $stmt_update = $pdo->prepare("UPDATE users SET saldo = ? WHERE id = ?");
    $stmt_update->execute([$saldo_baru, $user_id]);

    $stmt_success = $pdo->prepare("INSERT INTO transactions (user_id, order_id_marketplace, tipe, nominal, status, keterangan) VALUES (?, ?, 'payment', ?, 'success', 'Pembayaran dari Marketplace')");
    $stmt_success->execute([$user_id, $order_id, $amount]);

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
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
?>

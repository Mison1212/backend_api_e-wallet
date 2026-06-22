<?php
// koneksi.php

$host = 'localhost';
$dbname = 'db_ewallet';
$username = 'root'; // Sesuaikan dengan user database Anda
$password = '';     // Sesuaikan dengan password database Anda

try {
    // Membuat koneksi PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Set PDO error mode ke exception agar error mudah di-catch
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Mengatur default fetch mode ke associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    // Mengembalikan response JSON jika koneksi gagal (agar Frontend tahu format errornya)
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal: ' . $e->getMessage()
    ]);
    exit();
}
?>

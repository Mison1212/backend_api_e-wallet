<?php
require_once 'koneksi.php';
try {
    $sql = "ALTER TABLE users ADD COLUMN token VARCHAR(255) DEFAULT NULL;";
    $pdo->exec($sql);
    echo "Migration Success: Token column added.";
} catch(PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Token column already exists.";
    } else {
        echo "Migration Error: " . $e->getMessage();
    }
}
?>

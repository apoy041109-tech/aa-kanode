<?php
require_once 'config/database.php';

// Hash baru untuk password "operator123"
$new_password = password_hash("operator123", PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'spentu'");
    $stmt->execute([$new_password]);
    echo "Password operator berhasil direset! Silakan login dengan password: operator123";
} catch (PDOException $e) {
    echo "Gagal mereset: " . $e->getMessage();
}
?>
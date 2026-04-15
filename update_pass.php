<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=stockmaster;charset=utf8mb4", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->query("UPDATE users SET password = '$hash'");
    echo "Password updated successfully!\n";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}

<?php
session_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Change if not root
define('DB_PASS', '');     // Change if password exists
define('DB_NAME', 'stockmaster');
define('BASE_URL', 'http://localhost/StockMaster/');

// Store Details (Change these before giving to client)
define('STORE_NAME', 'StockMaster');
define('STORE_ADDRESS', 'Karachi, Pakistan');
define('STORE_PHONE', '+9233271349');
define('STORE_EMAIL', 'ghulamhussainbantwa@gmail.com');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Fetch an associative array by default
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}

// Global utility functions
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function has_permission($required_roles) {
    if(!isset($_SESSION['user_role'])) return false;
    if(is_array($required_roles)){
        return in_array($_SESSION['user_role'], $required_roles);
    }
    return $_SESSION['user_role'] === $required_roles;
}
?>

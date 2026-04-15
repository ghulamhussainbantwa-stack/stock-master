<?php
require_once '../config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['Admin', 'Store Manager'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action == 'list') {
    $stmt = $pdo->query("
        SELECT p.*, pr.name as product_name, s.name as supplier_name 
        FROM purchases p 
        JOIN products pr ON p.product_id = pr.id 
        JOIN suppliers s ON p.supplier_id = s.id 
        ORDER BY p.purchase_date DESC, p.id DESC
    ");
    echo json_encode(['data' => $stmt->fetchAll()]);
} 
elseif ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = $_POST['product_id'];
    $supplier_id = $_POST['supplier_id'];
    $quantity = $_POST['quantity'];
    $purchase_price = $_POST['purchase_price'];
    $purchase_date = sanitize($_POST['purchase_date']);
    $total_cost = $quantity * $purchase_price;

    try {
        $pdo->beginTransaction();

        // Insert purchase
        $stmt = $pdo->prepare("INSERT INTO purchases (product_id, supplier_id, quantity, purchase_price, total_cost, purchase_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$product_id, $supplier_id, $quantity, $purchase_price, $total_cost, $purchase_date]);

        // Update product stock
        $stmtStock = $pdo->prepare("UPDATE products SET quantity = quantity + ?, purchase_price = ? WHERE id = ?");
        $stmtStock->execute([$quantity, $purchase_price, $product_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Purchase recorded and stock updated!']);
    } catch(PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Transaction failed.']);
    }
}
?>

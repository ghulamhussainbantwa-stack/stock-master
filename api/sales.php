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
        SELECT s.*, u.name as created_by_name 
        FROM sales s 
        JOIN users u ON s.created_by = u.id 
        ORDER BY s.sale_date DESC, s.id DESC
    ");
    echo json_encode(['data' => $stmt->fetchAll()]);
} 
elseif ($action == 'checkout' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = sanitize($_POST['customer_name'] ?? '');
    $sale_date = $_POST['sale_date'] ?? date('Y-m-d');
    $total_amount = $_POST['total_amount'] ?? 0;
    
    $product_ids = $_POST['product_id'] ?? []; // Array
    $quantities = $_POST['quantity'] ?? [];     // Array
    $prices = $_POST['price'] ?? [];            // Array

    if (empty($product_ids)) {
        echo json_encode(['status'=>'error', 'message'=>'Cart is empty']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Check stock before proceeding
        foreach ($product_ids as $index => $pid) {
            $qty = $quantities[$index];
            $stmtCheck = $pdo->prepare("SELECT quantity, name FROM products WHERE id = ?");
            $stmtCheck->execute([$pid]);
            $prod = $stmtCheck->fetch();
            if ($prod['quantity'] < $qty) {
                throw new Exception("Not enough stock for " . $prod['name']);
            }
        }

        // 1. Insert Sales Record
        $stmt = $pdo->prepare("INSERT INTO sales (customer_name, total_amount, sale_date, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$customer_name, $total_amount, $sale_date, $_SESSION['user_id']]);
        $sale_id = $pdo->lastInsertId();

        // 2. Insert Items & Update Stock
        $stmtItem = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, selling_price, total) VALUES (?, ?, ?, ?, ?)");
        $stmtStock = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");

        foreach ($product_ids as $index => $pid) {
            $qty = $quantities[$index];
            $price = $prices[$index];
            $total = $qty * $price;
            
            $stmtItem->execute([$sale_id, $pid, $qty, $price, $total]);
            $stmtStock->execute([$qty, $pid]);
        }

        $pdo->commit();
        echo json_encode(['status' => 'success', 'sale_id' => $sale_id]);
    } catch(Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
elseif ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    try {
        $pdo->beginTransaction();

        // 1. Fetch sale items to restore stock
        $stmtItems = $pdo->prepare("SELECT product_id, quantity FROM sale_items WHERE sale_id = ?");
        $stmtItems->execute([$id]);
        $items = $stmtItems->fetchAll();

        // 2. Restore stock for each item
        $stmtRestore = $pdo->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
        foreach($items as $item){
            $stmtRestore->execute([$item['quantity'], $item['product_id']]);
        }

        // 3. Delete the sale (sale_items should automatically delete if CASCADE is set, but let's be safe and delete them first)
        $stmtDelItems = $pdo->prepare("DELETE FROM sale_items WHERE sale_id = ?");
        $stmtDelItems->execute([$id]);

        $stmtDelSale = $pdo->prepare("DELETE FROM sales WHERE id = ?");
        $stmtDelSale->execute([$id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Invoice deleted and stock restored successfully!']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete sale or restore stock.']);
    }
}
?>

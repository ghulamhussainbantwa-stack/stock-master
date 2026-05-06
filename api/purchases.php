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
    $product_name = sanitize($_POST['product_name'] ?? '');
    $supplier_name = sanitize($_POST['supplier_name'] ?? '');
    $quantity = $_POST['quantity'] ?? 0;
    $purchase_price = $_POST['purchase_price'] ?? 0;
    $purchase_date = sanitize($_POST['purchase_date'] ?? '');
    $total_cost = $quantity * $purchase_price;

    try {
        $pdo->beginTransaction();

        // Auto-create Supplier
        $supplier_id = null;
        if(!empty($supplier_name)){
            $stmtSup = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");
            $stmtSup->execute([$supplier_name]);
            $supRow = $stmtSup->fetch();
            if($supRow) {
                $supplier_id = $supRow['id'];
            } else {
                $stmtInsertSup = $pdo->prepare("INSERT INTO suppliers (name, contact, address, gst) VALUES (?, '', '', '')");
                $stmtInsertSup->execute([$supplier_name]);
                $supplier_id = $pdo->lastInsertId();
            }
        }

        // Auto-create Product
        $product_id = null;
        if(!empty($product_name)){
            $stmtProd = $pdo->prepare("SELECT id FROM products WHERE name = ?");
            $stmtProd->execute([$product_name]);
            $prodRow = $stmtProd->fetch();
            if($prodRow) {
                $product_id = $prodRow['id'];
            } else {
                $sku = uniqid('SKU_');
                $stmtInsertProd = $pdo->prepare("INSERT INTO products (name, sku, purchase_price, selling_price, quantity, image) VALUES (?, ?, ?, ?, 0, 'default.png')");
                $stmtInsertProd->execute([$product_name, $sku, $purchase_price, $purchase_price]);
                $product_id = $pdo->lastInsertId();
            }
        }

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

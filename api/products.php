<?php
require_once '../config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['Admin', 'Store Manager'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Helper to upload image
function uploadImage($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) return 'default.png';
    $target_dir = "../assets/images/products/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) return 'default.png';
    
    $newname = uniqid('prod_') . '.' . $ext;
    
    if (move_uploaded_file($file['tmp_name'], $target_dir . $newname)) {
        return $newname;
    }
    return 'default.png';
}

if ($action == 'list') {
    $stmt = $pdo->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.id DESC
    ");
    echo json_encode(['data' => $stmt->fetchAll()]);
} 
elseif ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $sku = sanitize($_POST['sku'] ?? '');
    $category_name = sanitize($_POST['category_name'] ?? '');
    
    // Auto-create category if needed
    $cat_id = null;
    if(!empty($category_name)) {
        $stmtCat = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $stmtCat->execute([$category_name]);
        $catRow = $stmtCat->fetch();
        if($catRow) {
            $cat_id = $catRow['id'];
        } else {
            $stmtInsertCat = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, '')");
            $stmtInsertCat->execute([$category_name]);
            $cat_id = $pdo->lastInsertId();
        }
    }

    $purchase_price = $_POST['purchase_price'] ?? 0;
    $purchase_price = $_POST['purchase_price'] ?? 0;
    $selling_price = $_POST['selling_price'] ?? 0;
    $quantity = $_POST['quantity'] ?? 0;
    $image = 'default.png';

    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        $image = uploadImage($_FILES['image']);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, purchase_price, selling_price, quantity, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $sku, $cat_id, $purchase_price, $selling_price, $quantity, $image]);
        echo json_encode(['status' => 'success', 'message' => 'Product added successfully!']);
    } catch(PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            echo json_encode(['status' => 'error', 'message' => 'SKU already exists.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to add product.']);
        }
    }
} 
elseif ($action == 'get' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$_GET['id']]);
    echo json_encode($stmt->fetch());
} 
elseif ($action == 'edit' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    $name = sanitize($_POST['name'] ?? '');
    $sku = sanitize($_POST['sku'] ?? '');
    $category_name = sanitize($_POST['category_name'] ?? '');
    
    // Auto-create category if needed
    $cat_id = null;
    if(!empty($category_name)) {
        $stmtCat = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $stmtCat->execute([$category_name]);
        $catRow = $stmtCat->fetch();
        if($catRow) {
            $cat_id = $catRow['id'];
        } else {
            $stmtInsertCat = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, '')");
            $stmtInsertCat->execute([$category_name]);
            $cat_id = $pdo->lastInsertId();
        }
    }

    $purchase_price = $_POST['purchase_price'] ?? 0;
    $purchase_price = $_POST['purchase_price'] ?? 0;
    $selling_price = $_POST['selling_price'] ?? 0;
    $quantity = $_POST['quantity'] ?? 0;
    
    // fetch existing image
    $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    $image = $existing['image'];

    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        $newImg = uploadImage($_FILES['image']);
        if($newImg !== 'default.png') {
            $image = $newImg;
        }
    }

    try {
        $stmt = $pdo->prepare("UPDATE products SET name=?, sku=?, category_id=?, purchase_price=?, selling_price=?, quantity=?, image=? WHERE id=?");
        $stmt->execute([$name, $sku, $cat_id, $purchase_price, $selling_price, $quantity, $image, $id]);
        echo json_encode(['status' => 'success', 'message' => 'Product updated!']);
    } catch(PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            echo json_encode(['status' => 'error', 'message' => 'SKU already exists.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update.']);
        }
    }
} 
elseif ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Product deleted!']);
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete product linked to sales or purchases.']);
    }
}
?>

<?php
require_once '../config.php';
// We don't include auth_check.php redirect here, we just check session manually for API
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['Admin', 'Store Manager'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action == 'list') {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        ORDER BY c.id DESC
    ");
    echo json_encode(['data' => $stmt->fetchAll()]);
} 
elseif ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $desc = sanitize($_POST['description'] ?? '');
    $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
    if ($stmt->execute([$name, $desc])) echo json_encode(['status' => 'success', 'message' => 'Category added successfully!']);
    else echo json_encode(['status' => 'error', 'message' => 'Failed to add category.']);
} 
elseif ($action == 'get' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    echo json_encode($stmt->fetch());
} 
elseif ($action == 'edit' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    $name = sanitize($_POST['name'] ?? '');
    $desc = sanitize($_POST['description'] ?? '');
    $stmt = $pdo->prepare("UPDATE categories SET name=?, description=? WHERE id=?");
    if ($stmt->execute([$name, $desc, $id])) echo json_encode(['status' => 'success', 'message' => 'Category updated!']);
    else echo json_encode(['status' => 'error', 'message' => 'Failed to update.']);
} 
elseif ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Category deleted!']);
    } catch(PDOException $e) {
        // Likely foreign key constraint
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete because it contains products.']);
    }
}
?>

<?php
require_once '../config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['Admin', 'Store Manager'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action == 'list') {
    $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY id DESC");
    echo json_encode(['data' => $stmt->fetchAll()]);
} 
elseif ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $contact = sanitize($_POST['contact'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $gst = sanitize($_POST['gst'] ?? '');
    $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact, address, gst) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$name, $contact, $address, $gst])) echo json_encode(['status' => 'success', 'message' => 'Supplier added successfully!']);
    else echo json_encode(['status' => 'error', 'message' => 'Failed to add supplier.']);
} 
elseif ($action == 'get' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    echo json_encode($stmt->fetch());
} 
elseif ($action == 'edit' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    $name = sanitize($_POST['name'] ?? '');
    $contact = sanitize($_POST['contact'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $gst = sanitize($_POST['gst'] ?? '');
    $stmt = $pdo->prepare("UPDATE suppliers SET name=?, contact=?, address=?, gst=? WHERE id=?");
    if ($stmt->execute([$name, $contact, $address, $gst, $id])) echo json_encode(['status' => 'success', 'message' => 'Supplier updated!']);
    else echo json_encode(['status' => 'error', 'message' => 'Failed to update.']);
} 
elseif ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    try {
        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Supplier deleted!']);
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete supplier linked to purchases.']);
    }
}
?>

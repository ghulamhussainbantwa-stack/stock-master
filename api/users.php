<?php
require_once '../config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Only Admin can manage users
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action == 'list') {
    $stmt = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY id DESC");
    echo json_encode(['data' => $stmt->fetchAll()]);
} 
elseif ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Viewer';
    
    // Hash password
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$name, $email, $hashed, $role])) {
            echo json_encode(['status' => 'success', 'message' => 'User added successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to add user.']);
        }
    } catch(PDOException $e) {
        if ($e->errorInfo[1] == 1062) echo json_encode(['status' => 'error', 'message' => 'Email already exists.']);
        else echo json_encode(['status' => 'error', 'message' => 'Database error.']);
    }
} 
elseif ($action == 'get' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    echo json_encode($stmt->fetch());
} 
elseif ($action == 'edit' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'Viewer';
    $password = $_POST['password'] ?? '';
    
    try {
        if(!empty($password)){
            // update with password
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, password=? WHERE id=?");
            $stmt->execute([$name, $email, $role, $hashed, $id]);
        } else {
            // update without password
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=? WHERE id=?");
            $stmt->execute([$name, $email, $role, $id]);
        }
        echo json_encode(['status' => 'success', 'message' => 'User updated successfully!']);
    } catch(PDOException $e) {
        if ($e->errorInfo[1] == 1062) echo json_encode(['status' => 'error', 'message' => 'Email already exists.']);
        else echo json_encode(['status' => 'error', 'message' => 'Update failed.']);
    }
} 
elseif ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    if($id == $_SESSION['user_id']){
        echo json_encode(['status' => 'error', 'message' => 'You cannot delete your own account.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'User deleted!']);
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete user linked to sales.']);
    }
}
?>

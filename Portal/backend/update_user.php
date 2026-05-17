<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required']);
    exit;
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$type = isset($_POST['type']) ? trim($_POST['type']) : '';
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone_number']) ? trim($_POST['phone_number']) : '';
$status = isset($_POST['status']) ? trim($_POST['status']) : '';

if (!$id || !$name || !$email) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Only validate status if it was provided
if ($status && !in_array($status, ['active', 'inactive'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit;
}

$allowedTypes = ['resident' => 'residents', 'senior' => 'seniors', 'pwd' => 'pwds'];
if (!isset($allowedTypes[$type])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user type']);
    exit;
}
$table = $allowedTypes[$type];

// Build dynamic query based on whether status is provided
if ($status) {
    // Ensure status is always a valid string
    $status = in_array($status, ['active', 'inactive']) ? $status : 'active';
    $stmt = $conn->prepare("UPDATE $table SET name = ?, email = ?, phone_number = ?, status = ? WHERE id = ?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database prepare failed']);
        exit;
    }
    $stmt->bind_param('ssssi', $name, $email, $phone, $status, $id);
} else {
    // Status not provided, don't update it
    $stmt = $conn->prepare("UPDATE $table SET name = ?, email = ?, phone_number = ? WHERE id = ?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database prepare failed']);
        exit;
    }
    $stmt->bind_param('sssi', $name, $email, $phone, $id);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database update failed']);
}
$stmt->close();
$conn->close();
?>
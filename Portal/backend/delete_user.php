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

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

$allowedTypes = ['resident' => 'residents', 'senior' => 'seniors', 'pwd' => 'pwds'];
if (!isset($allowedTypes[$type])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user type']);
    exit;
}
$table = $allowedTypes[$type];

$stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database prepare failed']);
    exit;
}
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database delete failed']);
}

$stmt->close();
$conn->close();
?>
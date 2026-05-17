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

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

// Check if trying to delete self
if ($id == $_SESSION['admin_id']) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
    exit;
}

// Check if this is the last active admin
$result = $conn->query("SELECT COUNT(*) as count FROM admins WHERE status = 'active'");
if ($result && $result->fetch_assoc()['count'] <= 1) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete the last active admin']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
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
<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get all admins
$admins = array();
$result = $conn->query("SELECT id, name, email, status, created_at, updated_at FROM admins ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $admins[] = $row;
    }
}

$conn->close();

header('Content-Type: application/json');
echo json_encode(['success' => true, 'admins' => $admins]);
?>
<?php
session_name('user_session');
session_start();
include '../config/db_connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = intval($_SESSION['user_id']);
$userType = $_SESSION['user_type'];

$allowedTypes = ['resident' => 'residents', 'senior' => 'seniors', 'pwd' => 'pwds'];
if (!isset($allowedTypes[$userType])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user type']);
    exit;
}

$table = $allowedTypes[$userType];

if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['profile_picture'];
$allowedMimeTypes = ['image/jpeg', 'image/jpg', 'image/png'];
$fileInfo = getimagesize($file['tmp_name']);

if (!$fileInfo || !in_array($fileInfo['mime'], $allowedMimeTypes)) {
    echo json_encode(['success' => false, 'message' => 'Only JPG/PNG images are allowed']);
    exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File size must be under 5MB']);
    exit;
}

$uploadDir = __DIR__ . '/../uploads/profile_pics';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true)) {
        echo json_encode(['success' => false, 'message' => 'Unable to create upload directory']);
        exit;
    }
}

$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = $userType . '_' . $userId . '_' . time() . '.' . $extension;
$destination = $uploadDir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
    exit;
}

$profilePicPath = 'uploads/profile_pics/' . $filename;

$stmt = $conn->prepare("UPDATE $table SET profile_picture = ? WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param('si', $profilePicPath, $userId);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $stmt->error]);
    $stmt->close();
    $conn->close();
    exit;
}

$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'message' => 'Profile picture uploaded', 'profile_picture_url' => $profilePicPath]);
exit;

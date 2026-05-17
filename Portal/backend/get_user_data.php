<?php
// User dashboard - Fetch user data from database
session_name('user_session');
session_start();
include '../config/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];
$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];

// Determine table based on user type
$table = '';
switch($userType) {
    case 'resident':
        $table = 'residents';
        break;
    case 'senior':
        $table = 'seniors';
        break;
    case 'pwd':
        $table = 'pwds';
        break;
    default:
        header("Location: login.html");
        exit;
}

// Fetch complete user data from database
$sql = "SELECT * FROM $table WHERE id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    $response = array('success' => false, 'message' => 'Database error: ' . $conn->error);
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();
    
    $response = array(
        'success' => true,
        'user' => array(
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone_number' => $user['phone_number'],
            'status' => $user['status'],
            'user_type' => $userType
        )
    );
} else {
    $response = array('success' => false, 'message' => 'User not found');
}

$stmt->close();
$conn->close();

header('Content-Type: application/json');
echo json_encode($response);
?>

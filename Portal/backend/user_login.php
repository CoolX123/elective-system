<?php
session_name('user_session');
session_start();
include '../config/db_connection.php';

header('Content-Type: application/json');

$response = array(
    'success' => false,
    'message' => '',
    'user_type' => null,
    'user_id' => null
);

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

// Get and sanitize input
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

// Validate input
if (empty($email) || empty($password)) {
    $response['message'] = 'Email and password are required';
    echo json_encode($response);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response['message'] = 'Invalid email format';
    echo json_encode($response);
    exit;
}

// Array of tables to check
$tables = array('residents', 'seniors', 'pwds');
$typeMap = array('residents' => 'resident', 'seniors' => 'senior', 'pwds' => 'pwd');

$userFound = false;
$loginSuccess = false;
$userId = null;
$userName = null;
$userType = null;

// Check each table for the user
foreach ($tables as $table) {
    $sql = "SELECT id, name, email, phone_number, password, status FROM $table WHERE email = ?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        continue;
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $userFound = true;
        
        // Check if user is active
        if ($user['status'] !== 'active') {
            $response['message'] = 'Your account has been deactivated. Please contact the administrator.';
            $stmt->close();
            echo json_encode($response);
            exit;
        }
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            $loginSuccess = true;
            $userId = $user['id'];
            $userName = $user['name'];
            $userType = $typeMap[$table];
            
            // Set session variables
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $userName;
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_type'] = $userType;
            $_SESSION['user_phone'] = $user['phone_number'];
            
            // Update last login timestamp
            $updateSql = "UPDATE $table SET last_login = NOW() WHERE id = ?";
            $updateStmt = $conn->prepare($updateSql);
            if ($updateStmt) {
                $updateStmt->bind_param("i", $userId);
                $updateStmt->execute();
                $updateStmt->close();
            }
        }
        
        $stmt->close();
        break;
    }
    
    $stmt->close();
}

if ($loginSuccess) {
    $response['success'] = true;
    $response['message'] = 'Login successful';
    $response['user_type'] = $userType;
    $response['user_id'] = $userId;
} elseif ($userFound) {
    $response['message'] = 'Invalid email or password';
} else {
    $response['message'] = 'Invalid email or password';
}

$conn->close();

echo json_encode($response);
exit;
?>

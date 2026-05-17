<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

header('Content-Type: application/json');

$response = array(
    'success' => false,
    'message' => ''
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

// Check admin credentials
$sql = "SELECT id, name, email, password, status FROM admins WHERE email = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    $response['message'] = 'Database error';
    echo json_encode($response);
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $admin = $result->fetch_assoc();
    
    // Check if admin is active
    if ($admin['status'] !== 'active') {
        $response['message'] = 'Your account has been deactivated. Please contact the system administrator.';
        $stmt->close();
        echo json_encode($response);
        exit;
    }
    
    // Verify password
    if (password_verify($password, $admin['password'])) {
        // Set session variables
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        
        $response['success'] = true;
        $response['message'] = 'Login successful';
    } else {
        $response['message'] = 'Invalid email or password';
    }
} else {
    $response['message'] = 'Invalid email or password';
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>

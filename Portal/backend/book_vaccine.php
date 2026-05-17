<?php
// Book vaccination appointment
session_name('user_session');
session_start();
include '../config/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $response = array('success' => false, 'message' => 'Please log in to schedule an appointment.');
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];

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
        $response = array('success' => false, 'message' => 'Invalid user type.');
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
}

// Fetch user name from database
$sql = "SELECT name FROM $table WHERE id = ?";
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

if ($result->num_rows != 1) {
    $response = array('success' => false, 'message' => 'User not found.');
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

$userData = $result->fetch_assoc();
$userName = $userData['name'];

// Get JSON data from request
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    $response = array('success' => false, 'message' => 'Invalid request data.');
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Validate required fields
if (empty($data['vaccine_type']) || empty($data['appointment_date']) || empty($data['appointment_time'])) {
    $response = array('success' => false, 'message' => 'Please fill in all required fields.');
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Validate date is in the future
$appointmentDate = $data['appointment_date'];
$today = date('Y-m-d');
if ($appointmentDate < $today) {
    $response = array('success' => false, 'message' => 'Appointment date must be in the future.');
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Create vaccine_appointments table if it doesn't exist
$createTableSQL = "CREATE TABLE IF NOT EXISTS vaccine_appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    user_type VARCHAR(50) NOT NULL,
    user_name VARCHAR(255) NOT NULL,
    vaccine_type VARCHAR(100) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    notes TEXT,
    status VARCHAR(20) DEFAULT 'scheduled' COMMENT 'scheduled, completed, cancelled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX(user_id),
    INDEX(user_type),
    INDEX(appointment_date),
    INDEX(status)
)";

$conn->query($createTableSQL);

// Check if user already has an appointment on the same date and time
$checkSQL = "SELECT id FROM vaccine_appointments
             WHERE user_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'";
$stmt = $conn->prepare($checkSQL);
$stmt->bind_param("iss", $userId, $appointmentDate, $data['appointment_time']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $response = array('success' => false, 'message' => 'You already have an appointment at this date and time.');
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Insert the appointment
$insertSQL = "INSERT INTO vaccine_appointments (user_id, user_type, user_name, vaccine_type, appointment_date, appointment_time, notes)
              VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($insertSQL);

if (!$stmt) {
    $response = array('success' => false, 'message' => 'Database error: ' . $conn->error);
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

$notes = $data['notes'] ?? '';
$stmt->bind_param("issssss", $userId, $userType, $userName, $data['vaccine_type'], $appointmentDate, $data['appointment_time'], $notes);

if ($stmt->execute()) {
    $response = array(
        'success' => true,
        'message' => 'Appointment scheduled successfully!',
        'user_name' => $userName,
        'user_email' => isset($_SESSION['user_email']) ? $_SESSION['user_email'] : ''
    );
} else {
    $response = array('success' => false, 'message' => 'Failed to schedule appointment. Please try again.');
}

header('Content-Type: application/json');
echo json_encode($response);
?>
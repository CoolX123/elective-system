<?php
// API: Mark user as vaccinated
// Ensure no accidental HTML/output breaks JSON parsing
ob_start();
ini_set('display_errors', '0');
error_reporting(0);
session_name('admin_session');
session_start();
include '../config/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$postData = json_decode(file_get_contents('php://input'), true);

if (!$postData) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

$userId = intval($postData['user_id'] ?? 0);
$userType = trim($postData['user_type'] ?? '');
$userName = trim($postData['name'] ?? '');
$vaccineType = trim($postData['vaccine_type'] ?? 'Unknown');

if ($userId <= 0 || !$userType || !$userName) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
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

// Insert vaccination record with status 'completed'
$todayDate = date('Y-m-d');
$currentTime = date('H:i:s');

$insertSQL = "INSERT INTO vaccine_appointments (user_id, user_type, user_name, vaccine_type, appointment_date, appointment_time, status)
              VALUES (?, ?, ?, ?, ?, ?, 'completed')";

$stmt = $conn->prepare($insertSQL);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("isssss", $userId, $userType, $userName, $vaccineType, $todayDate, $currentTime);

if ($stmt->execute()) {
    // Send confirmation email
    $userEmail = $postData['email'] ?? '';
    if (filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        $subject = 'Vaccination Record Updated';
        $body = "Hello $userName,\n\n";
        $body .= "Your vaccination has been recorded in our system.\n";
        $body .= "Vaccine Type: $vaccineType\n";
        $body .= "Date: $todayDate\n\n";
        $body .= "Thank you,\nBarangay Health Portal";

        $headers = "From: no-reply@yourdomain.local\r\n";
        $headers .= "Reply-To: no-reply@yourdomain.local\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        mail($userEmail, $subject, $body, $headers);
    }

    @ob_end_clean();
    echo json_encode(['success' => true, 'message' => $userName . ' marked as vaccinated']);
    exit;
} else {
    @ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Failed to update vaccination record']);
    exit;
}

$stmt->close();
$conn->close();
?>

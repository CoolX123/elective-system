<?php
// API: Notify user about vaccination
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
$userEmail = filter_var($postData['email'] ?? '', FILTER_VALIDATE_EMAIL);
$userName = trim($postData['name'] ?? '');

if ($userId <= 0 || !$userType || !$userEmail || !$userName) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Send notification email
$subject = 'Reminder: Your Vaccination Appointment';
$body = "Hello $userName,\n\n";
$body .= "We would like to remind you to schedule your vaccination appointment.\n";
$body .= "Vaccination is an important step to protect your health and the health of the community.\n\n";
$body .= "Please visit your health portal or contact your barangay health center to schedule your appointment.\n\n";
$body .= "Thank you,\nBarangay Health Portal";

$headers = "From: no-reply@yourdomain.local\r\n";
$headers .= "Reply-To: no-reply@yourdomain.local\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

$sent = mail($userEmail, $subject, $body, $headers);

if ($sent) {
    // discard any buffered output and return JSON
    @ob_end_clean();
    echo json_encode(['success' => true, 'message' => 'Notification sent to ' . $userName]);
    exit;
} else {
    @ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Failed to send notification']);
    exit;
}
?>

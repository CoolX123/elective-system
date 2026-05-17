<?php
// API: Send vaccine appointment email
session_name('admin_session');
session_start();
include '../config/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$postData = json_decode(file_get_contents('php://input'), true);

if (!$postData) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

$userEmail = filter_var($postData['email'] ?? '', FILTER_VALIDATE_EMAIL);
$userName = trim($postData['name'] ?? '');
$type = trim($postData['type'] ?? '');
$appointmentDate = trim($postData['appointment_date'] ?? '');
$appointmentTime = trim($postData['appointment_time'] ?? '');

if (!$userEmail || !$userName || !$type) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

if ($type === 'scheduled') {
    $subject = 'Your Vaccine Appointment is Scheduled';
    $body = "Hello $userName,\n\nYour vaccination appointment has been scheduled.\n\nDate: $appointmentDate\nTime: $appointmentTime\n\nPlease arrive 10 minutes early and bring your ID.\n\nThank you,\nBarangay Health Portal";
} elseif ($type === 'completed') {
    $subject = 'Your Vaccine Appointment is Completed';
    $body = "Hello $userName,\n\nYour vaccination appointment on $appointmentDate at $appointmentTime has been marked completed.\n\nThank you for taking care of your health.\n\nRegards,\nBarangay Health Portal";
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid email type']);
    exit;
}

$headers = "From: no-reply@yourdomain.local\r\n";
$headers .= "Reply-To: no-reply@yourdomain.local\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

$sent = mail($userEmail, $subject, $body, $headers);

if ($sent) {
    echo json_encode(['success' => true, 'message' => 'Email sent']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send email']);
}

$conn->close();
?>
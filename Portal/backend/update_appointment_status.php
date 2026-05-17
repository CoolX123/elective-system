<?php
// API: Update appointment status
session_name('admin_session');
session_start();
require_once '../config/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST request required']);
    exit;
}

$appointmentId = isset($_POST['id']) ? intval($_POST['id']) : 0;
$status = isset($_POST['status']) ? trim($_POST['status']) : '';

if ($appointmentId <= 0 || !in_array($status, ['scheduled', 'completed', 'cancelled'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Fetch current appointment data so we can add a health record when completed.
$appointmentSql = "SELECT user_id, user_type, vaccine_type, appointment_date, appointment_time, notes, status FROM vaccine_appointments WHERE id = ?";
$appointmentStmt = $conn->prepare($appointmentSql);
$appointmentStmt->bind_param('i', $appointmentId);
$appointmentStmt->execute();
$appointmentResult = $appointmentStmt->get_result();

if ($appointmentResult->num_rows !== 1) {
    echo json_encode(['success' => false, 'message' => 'Appointment not found']);
    $appointmentStmt->close();
    $conn->close();
    exit;
}

$appointment = $appointmentResult->fetch_assoc();
$appointmentStmt->close();

$oldStatus = $appointment['status'];
$shouldCreateRecord = ($status === 'completed' && $oldStatus !== 'completed');

$sql = "UPDATE vaccine_appointments SET status = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $status, $appointmentId);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Error updating status']);
    $stmt->close();
    $conn->close();
    exit;
}

$stmt->close();

if ($shouldCreateRecord) {
    $createTableSQL = "CREATE TABLE IF NOT EXISTS health_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_type ENUM('resident','senior','pwd') NOT NULL,
        record_type VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        record_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        admin_id INT NULL,
        INDEX(user_id),
        INDEX(user_type),
        INDEX(record_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->query($createTableSQL);

    $recordType = 'Vaccination - ' . $appointment['vaccine_type'];
    $description = 'Vaccination appointment completed on ' . $appointment['appointment_date'] . ' at ' . $appointment['appointment_time'] . '.';
    if (!empty($appointment['notes'])) {
        $description .= ' Notes: ' . $appointment['notes'];
    }
    $recordDate = $appointment['appointment_date'];
    $adminId = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;

    $insertSql = "INSERT INTO health_records (user_id, user_type, record_type, description, record_date, admin_id) VALUES (?, ?, ?, ?, ?, ?)";
    $insertStmt = $conn->prepare($insertSql);
    if ($insertStmt) {
        $insertStmt->bind_param('issssi', $appointment['user_id'], $appointment['user_type'], $recordType, $description, $recordDate, $adminId);
        if (!$insertStmt->execute()) {
            echo json_encode(['success' => false, 'message' => 'Status updated, but failed to add health record']);
            $insertStmt->close();
            $conn->close();
            exit;
        }
        $insertStmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Status updated, but failed to prepare health record insert']);
        $conn->close();
        exit;
    }
}

    // Log the status update
    $adminName = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin';
    log_activity($conn, $adminName, 'Appointment Status Updated', "Appointment {$appointmentId} status changed to {$status} for {$appointment['user_type']} ID {$appointment['user_id']}", isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null);

    // If a health record was created, also log that
    if ($shouldCreateRecord) {
        log_activity($conn, $adminName, 'Health Record Added', "Health record added for {$appointment['user_type']} ID {$appointment['user_id']} (Appointment {$appointmentId})", isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null);
    }

    echo json_encode(['success' => true, 'message' => 'Status updated successfully']);

$conn->close();
?>

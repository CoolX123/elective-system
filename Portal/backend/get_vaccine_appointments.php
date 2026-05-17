<?php
// API: Get vaccine appointments
session_name('admin_session');
session_start();
require_once '../config/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$status = isset($_GET['status']) ? strtolower(trim($_GET['status'])) : '';
$date = isset($_GET['date']) ? trim($_GET['date']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT va.*, 
               CASE 
                   WHEN va.user_type = 'resident' THEN r.email
                   WHEN va.user_type = 'senior' THEN s.email  
                   WHEN va.user_type = 'pwd' THEN p.email
                   ELSE 'N/A'
               END as email,
               CASE 
                   WHEN va.user_type = 'resident' THEN r.phone_number
                   WHEN va.user_type = 'senior' THEN s.phone_number
                   WHEN va.user_type = 'pwd' THEN p.phone_number
                   ELSE 'N/A'
               END as phone_number
        FROM vaccine_appointments va
        LEFT JOIN residents r ON va.user_id = r.id AND va.user_type = 'resident'
        LEFT JOIN seniors s ON va.user_id = s.id AND va.user_type = 'senior'  
        LEFT JOIN pwds p ON va.user_id = p.id AND va.user_type = 'pwd'";

$conditions = [];

if (!empty($status)) {
    $escapedStatus = $conn->real_escape_string($status);
    $conditions[] = "va.status = '" . $escapedStatus . "'";
}

if (!empty($date)) {
    $escapedDate = $conn->real_escape_string($date);
    $conditions[] = "va.appointment_date = '" . $escapedDate . "'";
}

if (!empty($search)) {
    $escapedSearch = $conn->real_escape_string($search);
    $conditions[] = "(va.user_name LIKE '%" . $escapedSearch . "%' OR va.vaccine_type LIKE '%" . $escapedSearch . "%' OR 
                     CASE 
                         WHEN va.user_type = 'resident' THEN r.email
                         WHEN va.user_type = 'senior' THEN s.email  
                         WHEN va.user_type = 'pwd' THEN p.email
                         ELSE ''
                     END LIKE '%" . $escapedSearch . "%')";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY va.appointment_date DESC";

$result = $conn->query($sql);
$appointments = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
}

echo json_encode(['success' => true, 'appointments' => $appointments]);
$conn->close();
?>

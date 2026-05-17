<?php
// Ensure no accidental HTML/output breaks JSON parsing
ob_start();
ini_set('display_errors', '0');
error_reporting(0);
session_name('admin_session');
session_start();
include '../config/db_connection.php';

header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get all users
$allUsers = array();

$type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'all';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$sort = isset($_GET['sort']) ? strtolower(trim($_GET['sort'])) : 'name';

// Validate sort
switch ($sort) {
    case 'id':
        $orderBy = 'id';
        break;
    case 'email':
        $orderBy = 'email';
        break;
    case 'name':
    default:
        $orderBy = 'name';
        break;
}

// Build name filter
$nameFilter = '';
if ($q !== '') {
    $escapedQ = $conn->real_escape_string($q);
    $nameFilter = " AND name LIKE '%" . $escapedQ . "%'";
}

// Helper to fetch from a table
function fetch_from_table($conn, $table, $typeLabel, $nameFilter, &$allUsers, $orderBy) {
    $sql = "SELECT id, name, email, phone_number, status, '" . $typeLabel . "' as type FROM `" . $conn->real_escape_string($table) . "` WHERE 1" . $nameFilter . " ORDER BY " . $orderBy;
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $allUsers[] = $row;
        }
    }
}

if ($type === 'resident') {
    fetch_from_table($conn, 'residents', 'Resident', $nameFilter, $allUsers, $orderBy);
} elseif ($type === 'senior') {
    fetch_from_table($conn, 'seniors', 'Senior Citizen', $nameFilter, $allUsers, $orderBy);
} elseif ($type === 'pwd') {
    fetch_from_table($conn, 'pwds', 'PWD', $nameFilter, $allUsers, $orderBy);
} else {
    // all
    fetch_from_table($conn, 'residents', 'Resident', $nameFilter, $allUsers, $orderBy);
    fetch_from_table($conn, 'seniors', 'Senior Citizen', $nameFilter, $allUsers, $orderBy);
    fetch_from_table($conn, 'pwds', 'PWD', $nameFilter, $allUsers, $orderBy);
}

// Check vaccination status for each user
$unvaccinatedUsers = array();
$vaxStmt = $conn->prepare("SELECT COUNT(*) as c FROM vaccine_appointments WHERE user_id = ? AND user_type = ? AND status = 'completed'");

if ($vaxStmt) {
    foreach ($allUsers as $u) {
        $uid = intval($u['id']);
        $utype = strtolower(trim($u['type']));
        $vaxStmt->bind_param('is', $uid, $utype);
        $vaxStmt->execute();
        $res = $vaxStmt->get_result();
        $count = 0;
        if ($res && $row = $res->fetch_assoc()) $count = intval($row['c']);
        
        // Only add unvaccinated users (count = 0)
        if ($count == 0) {
            $u['vaccinated'] = 'no';
            $unvaccinatedUsers[] = $u;
        }
    }
    $vaxStmt->close();
}

$conn->close();

@ob_end_clean();
echo json_encode(['success' => true, 'users' => $unvaccinatedUsers]);
?>

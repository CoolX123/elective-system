<?php
// admin_dashboard_backend.php
// This file contains backend logic for admin_dashboard.php

session_name('admin_session');
session_start();
require_once '../config/db_connection.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];
$admin_id = $_SESSION['admin_id'];

// Fetch statistics helper function to reduce repetition
function count_users($conn, $table, $status = null, $gender = null) {
    $query = "SELECT COUNT(*) as count FROM $table";
    $conditions = [];
    if ($status) {
        $conditions[] = "status = '" . $conn->real_escape_string($status) . "'";
    }
    if ($gender) {
        $conditions[] = "gender = '" . $conn->real_escape_string($gender) . "'";
    }
    if (!empty($conditions)) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }
    $result = $conn->query($query);
    return $result ? (int)$result->fetch_assoc()['count'] : 0;
}

// initialize stats array
$stats = [];

// Count admins (separate table)
$result = $conn->query("SELECT COUNT(*) as count FROM admins WHERE status = 'active'");
$stats['admins'] = $result ? (int)$result->fetch_assoc()['count'] : 0;

// Count all users (not just active)
$stats['residents'] = count_users($conn, 'residents');
$stats['seniors']   = count_users($conn, 'seniors');
$stats['pwds']      = count_users($conn, 'pwds');

// inactive users across all user tables
$result = $conn->query("SELECT COUNT(*) as count FROM (
        SELECT id FROM residents WHERE status = 'inactive'
        UNION ALL
        SELECT id FROM seniors WHERE status = 'inactive'
        UNION ALL
        SELECT id FROM pwds WHERE status = 'inactive'
    ) as inactive_users");
$stats['inactive'] = $result ? (int)$result->fetch_assoc()['count'] : 0;

// active users count
$result = $conn->query("SELECT COUNT(*) as count FROM (
        SELECT id FROM residents WHERE status = 'active'
        UNION ALL
        SELECT id FROM seniors WHERE status = 'active'
        UNION ALL
        SELECT id FROM pwds WHERE status = 'active'
    ) as active_users");
$stats['active'] = $result ? (int)$result->fetch_assoc()['count'] : 0;

// total users
$stats['total_users'] = $stats['residents'] + $stats['seniors'] + $stats['pwds'];

// gender counts (all users)
$result = $conn->query("SELECT COUNT(*) as count FROM (
        SELECT id FROM residents WHERE gender = 'male'
        UNION ALL
        SELECT id FROM seniors WHERE gender = 'male'
        UNION ALL
        SELECT id FROM pwds WHERE gender = 'male'
    ) as male_users");
$stats['male'] = $result ? (int)$result->fetch_assoc()['count'] : 0;

$result = $conn->query("SELECT COUNT(*) as count FROM (
        SELECT id FROM residents WHERE gender = 'female'
        UNION ALL
        SELECT id FROM seniors WHERE gender = 'female'
        UNION ALL
        SELECT id FROM pwds WHERE gender = 'female'
    ) as female_users");
$stats['female'] = $result ? (int)$result->fetch_assoc()['count'] : 0;

// age groups helper
function count_age_group($conn, $min, $max = null) {
    $conditions = [];
    $tables = ['residents','seniors','pwds'];
    foreach ($tables as $table) {
        if ($max === null) {
            $conditions[] = "SELECT id FROM $table WHERE age >= $min";
        } else {
            $conditions[] = "SELECT id FROM $table WHERE age BETWEEN $min AND $max";
        }
    }
    $union = implode(" UNION ALL ", $conditions);
    $result = $conn->query("SELECT COUNT(*) as count FROM ($union) as age_group");
    return $result ? (int)$result->fetch_assoc()['count'] : 0;
}

$stats['age_0_12']   = count_age_group($conn, 0, 12);
$stats['age_13_19']  = count_age_group($conn, 13, 19);
$stats['age_20_40']  = count_age_group($conn, 20, 40);
$stats['age_41_60']  = count_age_group($conn, 41, 60);
$stats['age_61_plus'] = count_age_group($conn, 61);

// medical history stats
$result = $conn->query("SELECT COUNT(*) as count FROM health_records");
$stats['medical_records'] = $result ? (int)$result->fetch_assoc()['count'] : 0;

// recent medical records
$result = $conn->query("SELECT hr.*, COALESCE(r.name, s.name, p.name) AS user_name,
    COALESCE(r.email, s.email, p.email) AS user_email
    FROM health_records hr
    LEFT JOIN residents r ON hr.user_type = 'resident' AND hr.user_id = r.id
    LEFT JOIN seniors s ON hr.user_type = 'senior' AND hr.user_id = s.id
    LEFT JOIN pwds p ON hr.user_type = 'pwd' AND hr.user_id = p.id
    ORDER BY hr.record_date DESC, hr.created_at DESC LIMIT 10");
$stats['recent_records'] = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $stats['recent_records'][] = $row;
    }
}

// previous vaccine appointment logic removed

$conn->close();
?>
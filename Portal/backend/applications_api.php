<?php
header('Content-Type: application/json');
session_name('admin_session');
session_start();

require_once '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$admin_id = $_SESSION['admin_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_all':
        $status = $_GET['status'] ?? 'all';
        
        $query = "SELECT a.*, 
                  u.full_name as user_name, u.email as user_email, u.user_type,
                  b.benefit_name, b.benefit_type
                  FROM benefit_applications a
                  JOIN users u ON a.user_id = u.id
                  JOIN health_benefits b ON a.benefit_id = b.benefit_id";
        
        if ($status !== 'all') {
            $query .= " WHERE a.status = '" . $conn->real_escape_string($status) . "'";
        }
        
        $query .= " ORDER BY a.application_date DESC, a.created_at DESC";
        
        $result = $conn->query($query);
        $applications = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $applications[] = $row;
            }
        }
        
        echo json_encode(['success' => true, 'applications' => $applications]);
        break;

    case 'get_stats':
        $stats = [];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM benefit_applications");
        $stats['total'] = $result->fetch_assoc()['total'] ?? 0;
        
        $result = $conn->query("SELECT COUNT(*) as count FROM benefit_applications WHERE status = 'pending'");
        $stats['pending'] = $result->fetch_assoc()['count'] ?? 0;
        
        $result = $conn->query("SELECT COUNT(*) as count FROM benefit_applications WHERE status = 'approved'");
        $stats['approved'] = $result->fetch_assoc()['count'] ?? 0;
        
        $result = $conn->query("SELECT COUNT(*) as count FROM benefit_applications WHERE status = 'rejected'");
        $stats['rejected'] = $result->fetch_assoc()['count'] ?? 0;
        
        $result = $conn->query("SELECT COUNT(*) as count FROM benefit_applications WHERE status = 'completed'");
        $stats['completed'] = $result->fetch_assoc()['count'] ?? 0;
        
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;

    case 'update_status':
        $application_id = $_POST['application_id'] ?? 0;
        $new_status = $_POST['status'] ?? '';
        $notes = $_POST['notes'] ?? '';
        
        if (!in_array($new_status, ['pending', 'approved', 'rejected', 'completed'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE benefit_applications SET status = ?, notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE application_id = ?");
        $stmt->bind_param("ssii", $new_status, $notes, $admin_id, $application_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }
        break;

    case 'delete':
        $application_id = $_POST['application_id'] ?? 0;
        
        $stmt = $conn->prepare("DELETE FROM benefit_applications WHERE application_id = ?");
        $stmt->bind_param("i", $application_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Application deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }
        break;

    case 'get_users':
        $result = $conn->query("SELECT id, full_name, email, user_type FROM users ORDER BY full_name");
        $users = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
        }
        echo json_encode(['success' => true, 'users' => $users]);
        break;

    case 'get_benefits':
        $result = $conn->query("SELECT benefit_id, benefit_name, benefit_type FROM health_benefits WHERE status = 'active' ORDER BY benefit_name");
        $benefits = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $benefits[] = $row;
            }
        }
        echo json_encode(['success' => true, 'benefits' => $benefits]);
        break;

    case 'create':
        $user_id = $_POST['user_id'] ?? 0;
        $benefit_id = $_POST['benefit_id'] ?? 0;
        $notes = $_POST['notes'] ?? '';
        
        $stmt = $conn->prepare("INSERT INTO benefit_applications (user_id, benefit_id, notes) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $benefit_id, $notes);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Application created successfully', 'id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

$conn->close();
?>
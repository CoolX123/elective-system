<?php
header('Content-Type: application/json');
session_name('admin_session');
session_start();

require_once '../config/db_connection.php';
require_once 'benefits_manager.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$benefits_manager = new BenefitsManager($conn);
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_all':
        $type = $_GET['type'] ?? 'all';
        $benefits = $benefits_manager->getAllBenefits($type);
        echo json_encode(['success' => true, 'benefits' => $benefits]);
        break;

    case 'add':
        $name = $_POST['benefit_name'] ?? '';
        $type = $_POST['benefit_type'] ?? '';
        $description = $_POST['description'] ?? '';
        $valid_from = $_POST['valid_from'] ?? date('Y-01-01');
        $valid_to = $_POST['valid_to'] ?? date('Y-12-31');
        
        $result = $benefits_manager->addBenefit($name, $type, $description, $valid_from, $valid_to);
        echo json_encode($result);
        break;

    case 'update':
        $benefit_id = $_POST['benefit_id'] ?? 0;
        $name = $_POST['benefit_name'] ?? '';
        $type = $_POST['benefit_type'] ?? '';
        $description = $_POST['description'] ?? '';
        $valid_from = $_POST['valid_from'] ?? date('Y-01-01');
        $valid_to = $_POST['valid_to'] ?? date('Y-12-31');
        $status = $_POST['status'] ?? 'active';
        
        $result = $benefits_manager->updateBenefit($benefit_id, $name, $type, $description, $valid_from, $valid_to, $status);
        echo json_encode($result);
        break;

    case 'delete':
        $benefit_id = $_POST['benefit_id'] ?? $_GET['benefit_id'] ?? 0;
        $result = $benefits_manager->deleteBenefit($benefit_id);
        echo json_encode($result);
        break;

    case 'toggle_status':
    case 'update_status':
        $benefit_id = $_POST['benefit_id'] ?? 0;
        $new_status = $_POST['status'] ?? 'inactive';
        $result = $benefits_manager->updateBenefit($benefit_id, '', '', '', '', '', $new_status);
        echo json_encode($result);
        break;

    case 'get_stats':
        $stats = $benefits_manager->getBenefitStats();
        
        $conn_query = $conn->query("SELECT COUNT(*) as available FROM health_benefits WHERE status = 'active'");
        $stats['available'] = $conn_query->fetch_assoc()['available'] ?? 0;
        
        $conn_query = $conn->query("SELECT COUNT(*) as unavailable FROM health_benefits WHERE status = 'inactive'");
        $stats['unavailable'] = $conn_query->fetch_assoc()['unavailable'] ?? 0;
        
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

$conn->close();
?>
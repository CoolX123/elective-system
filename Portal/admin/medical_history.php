<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];

// Fetch medical history records
$medicalRecords = array();
$result = $conn->query("SELECT hr.*, 
    COALESCE(r.name, s.name, p.name) AS user_name,
    COALESCE(r.email, s.email, p.email) AS user_email
FROM health_records hr
LEFT JOIN residents r ON hr.user_type = 'resident' AND hr.user_id = r.id
LEFT JOIN seniors s ON hr.user_type = 'senior' AND hr.user_id = s.id
LEFT JOIN pwds p ON hr.user_type = 'pwd' AND hr.user_id = p.id
ORDER BY hr.record_date DESC, hr.created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $medicalRecords[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Medical History - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-file-medical" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>Medical History</h1>
        </div>
        <div class="user-info">
            <div>
                <p style="margin: 0 0 4px 0; font-size: 12px;">Logged in as:</p>
                <strong><?php echo htmlspecialchars($admin_name); ?></strong>
            </div>
            <a href="../backend/auth/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="dashboard-wrapper">
        <div class="admin-sidebar">
            <div class="sidebar-brand">
                <h3><i class="fas fa-stethoscope"></i> Health Portal</h3>
                <p>Admin Management System</p>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-title">Main</div>
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="statistics.php"><i class="fas fa-chart-line"></i> Statistics</a></li>
                </ul>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-title">User Management</div>
                <ul class="sidebar-menu">
                    <li><a href="user_management.php"><i class="fas fa-user-circle"></i> Manage Residents</a></li>
                    <li><a href="manage_admins.php"><i class="fas fa-user-shield"></i> Manage Admins</a></li>
                </ul>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-title">Health System</div>
                <ul class="sidebar-menu">
                    <li><a href="manage_health_records.php"><i class="fas fa-heartbeat"></i> Health Records</a></li>
                    <li><a href="manage_appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                    <li><a href="vaccination_records.php"><i class="fas fa-syringe"></i> Vaccinations</a></li>
                    <li><a href="medical_history.php" class="active"><i class="fas fa-file-medical"></i> Medical History</a></li>
                </ul>
            </div>

            <!-- Benefits Management -->
            <div class="sidebar-section">
                <div class="sidebar-section-title">Benefits</div>
                <ul class="sidebar-menu">
                    <li><a href="benefits_management.php"><i class="fas fa-gift"></i> Benefits Management</a></li>
                </ul>
            </div>

            <!-- Reports & Analytics -->
            <div class="sidebar-section">
                <div class="sidebar-section-title">Reports</div>
                <ul class="sidebar-menu">
                    <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Generate Reports</a></li>
                    <li><a href="analytics.php"><i class="fas fa-chart-pie"></i> Analytics</a></li>
                    <li><a href="user_statistics.php"><i class="fas fa-users-chart"></i> User Statistics</a></li>
                </ul>
            </div>



            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <div class="dashboard-content">
            <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h2>Medical History</h2>
                    <p style="color: #666;">View all medical records and health history for users.</p>
                </div>
                <a href="dashboard.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>

            <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 12px;">All Medical Records</h3>
                <?php if (empty($medicalRecords)): ?>
                    <p style="color: #666;">No medical records found.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background:#f8f8f8; color:#333;">
                                    <th style="padding:12px 14px; text-align:left;">User</th>
                                    <th style="padding:12px 14px; text-align:left;">Type</th>
                                    <th style="padding:12px 14px; text-align:left;">Record Type</th>
                                    <th style="padding:12px 14px; text-align:left;">Description</th>
                                    <th style="padding:12px 14px; text-align:left;">Date</th>
                                    <th style="padding:12px 14px; text-align:left;">Added</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($medicalRecords as $record): ?>
                                    <tr style="border-top:1px solid #eee;">
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($record['user_name'] ?: 'Deleted User'); ?></td>
                                        <td style="padding: 12px 14px; text-transform: capitalize;"><?php echo htmlspecialchars($record['user_type']); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($record['record_type']); ?></td>
                                        <td style="padding: 12px 14px; max-width: 300px; white-space: pre-wrap; word-break: break-word;">
                                            <?php echo nl2br(htmlspecialchars($record['description'])); ?>
                                        </td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($record['record_date']); ?></td>
                                        <td style="padding: 12px 14px;">
                                            <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($record['created_at']))); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
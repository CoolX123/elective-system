<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];

// Fetch vaccination records
$vaccinations = array();
$result = $conn->query("SELECT va.*, 
    COALESCE(r.name, s.name, p.name) AS user_name,
    COALESCE(r.email, s.email, p.email) AS user_email
FROM vaccine_appointments va
LEFT JOIN residents r ON (LOWER(va.user_type) LIKE '%resident%' AND va.user_id = r.id)
LEFT JOIN seniors s ON (LOWER(va.user_type) LIKE '%senior%' AND va.user_id = s.id)
LEFT JOIN pwds p ON (LOWER(va.user_type) LIKE '%pwd%' AND va.user_id = p.id)
WHERE va.status = 'completed'
ORDER BY va.appointment_date DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vaccinations[] = $row;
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
    <title>Vaccination Records - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-syringe" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>Vaccination Records</h1>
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
                    <li><a href="vaccination_records.php" class="active"><i class="fas fa-syringe"></i> Vaccinations</a></li>
                    <li><a href="medical_history.php"><i class="fas fa-file-medical"></i> Medical History</a></li>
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

            <!-- System Management -->


            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <div class="dashboard-content">
            <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h2>Vaccination Records</h2>
                    <p style="color: #666;">View completed vaccination records for all users.</p>
                </div>
                <a href="dashboard.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>

            <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 12px;">Completed Vaccinations</h3>
                <?php if (empty($vaccinations)): ?>
                    <p style="color: #666;">No vaccination records found.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background:#f8f8f8; color:#333;">
                                    <th style="padding:12px 14px; text-align:left;">User</th>
                                    <th style="padding:12px 14px; text-align:left;">Type</th>
                                    <th style="padding:12px 14px; text-align:left;">Vaccine</th>
                                    <th style="padding:12px 14px; text-align:left;">Date</th>
                                    <th style="padding:12px 14px; text-align:left;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vaccinations as $vaccination): ?>
                                    <tr style="border-top:1px solid #eee;">
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($vaccination['user_name'] ?: 'Unknown User'); ?></td>
                                        <td style="padding: 12px 14px; text-transform: capitalize;"><?php echo htmlspecialchars($vaccination['user_type']); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($vaccination['vaccine_type']); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($vaccination['appointment_date']); ?></td>
                                        <td style="padding: 12px 14px;">
                                            <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; background: #eafaf1; color: #2d7a4b;">
                                                Completed
                                            </span>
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
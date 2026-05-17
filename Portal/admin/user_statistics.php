<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];

// Get user statistics
$stats = [];

// User type breakdown
$result = $conn->query("SELECT 'residents' as type, COUNT(*) as count FROM residents UNION ALL SELECT 'seniors' as type, COUNT(*) as count FROM seniors UNION ALL SELECT 'pwds' as type, COUNT(*) as count FROM pwds");
while ($row = $result->fetch_assoc()) {
    $stats['user_types'][$row['type']] = $row['count'];
}

// Status breakdown
$result = $conn->query("SELECT status, COUNT(*) as count FROM (SELECT status FROM residents UNION ALL SELECT status FROM seniors UNION ALL SELECT status FROM pwds) as all_status GROUP BY status");
while ($row = $result->fetch_assoc()) {
    $stats['status_breakdown'][$row['status']] = $row['count'];
}

// Monthly registrations (last 6 months)
$result = $conn->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM (SELECT created_at FROM residents UNION ALL SELECT created_at FROM seniors UNION ALL SELECT created_at FROM pwds) as all_created WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY month");
$stats['monthly_registrations'] = [];
while ($row = $result->fetch_assoc()) {
    $stats['monthly_registrations'][] = $row;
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <title>User Statistics - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-users-chart" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>User Statistics</h1>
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
                    <li><a href="medical_history.php"><i class="fas fa-file-medical"></i> Medical History</a></li>
                </ul>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-title">Benefits</div>
                <ul class="sidebar-menu">
                    <li><a href="benefits_management.php"><i class="fas fa-gift"></i> Benefits Management</a></li>
                </ul>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-title">Reports</div>
                <ul class="sidebar-menu">
                    <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Generate Reports</a></li>
                    <li><a href="analytics.php"><i class="fas fa-chart-pie"></i> Analytics</a></li>
                    <li><a href="user_statistics.php" class="active"><i class="fas fa-users-chart"></i> User Statistics</a></li>
                </ul>
            </div>



            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <div class="dashboard-content">
            <div style="margin-bottom: 30px;">
                <h2>User Statistics</h2>
                <p style="color: #666;">Detailed statistics and analytics for user management.</p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px;">User Type Distribution</h3>
                    <canvas id="userTypeChart" width="250" height="200"></canvas>
                </div>

                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px;">User Status</h3>
                    <canvas id="userStatusChart" width="250" height="200"></canvas>
                </div>

                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px;">Monthly Registrations</h3>
                    <canvas id="registrationChart" width="250" height="200"></canvas>
                </div>
            </div>

            <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 16px;">Detailed Statistics</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div style="text-align: center; padding: 20px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <div style="font-size: 32px; font-weight: bold; color: #3498db; margin-bottom: 8px;">
                            <?php echo array_sum($stats['user_types'] ?? [0]); ?>
                        </div>
                        <div style="color: #666;">Total Users</div>
                    </div>
                    <div style="text-align: center; padding: 20px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <div style="font-size: 32px; font-weight: bold; color: #27ae60; margin-bottom: 8px;">
                            <?php echo $stats['status_breakdown']['active'] ?? 0; ?>
                        </div>
                        <div style="color: #666;">Active Users</div>
                    </div>
                    <div style="text-align: center; padding: 20px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <div style="font-size: 32px; font-weight: bold; color: #e74c3c; margin-bottom: 8px;">
                            <?php echo $stats['status_breakdown']['inactive'] ?? 0; ?>
                        </div>
                        <div style="color: #666;">Inactive Users</div>
                    </div>
                    <div style="text-align: center; padding: 20px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <div style="font-size: 32px; font-weight: bold; color: #9b59b6; margin-bottom: 8px;">
                            <?php echo $stats['user_types']['residents'] ?? 0; ?>
                        </div>
                        <div style="color: #666;">Residents</div>
                    </div>
                    <div style="text-align: center; padding: 20px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <div style="font-size: 32px; font-weight: bold; color: #e67e22; margin-bottom: 8px;">
                            <?php echo $stats['user_types']['seniors'] ?? 0; ?>
                        </div>
                        <div style="color: #666;">Senior Citizens</div>
                    </div>
                    <div style="text-align: center; padding: 20px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <div style="font-size: 32px; font-weight: bold; color: #1abc9c; margin-bottom: 8px;">
                            <?php echo $stats['user_types']['pwds'] ?? 0; ?>
                        </div>
                        <div style="color: #666;">PWDs</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // User Type Distribution
        const userTypeData = {
            labels: ['Residents', 'Senior Citizens', 'PWDs'],
            datasets: [{
                data: [
                    <?php echo $stats['user_types']['residents'] ?? 0; ?>,
                    <?php echo $stats['user_types']['seniors'] ?? 0; ?>,
                    <?php echo $stats['user_types']['pwds'] ?? 0; ?>
                ],
                backgroundColor: ['#3498db', '#e67e22', '#1abc9c'],
                borderWidth: 1
            }]
        };

        // User Status
        const userStatusData = {
            labels: ['Active', 'Inactive'],
            datasets: [{
                data: [
                    <?php echo $stats['status_breakdown']['active'] ?? 0; ?>,
                    <?php echo $stats['status_breakdown']['inactive'] ?? 0; ?>
                ],
                backgroundColor: ['#27ae60', '#e74c3c'],
                borderWidth: 1
            }]
        };

        // Monthly Registrations
        const registrationData = {
            labels: [<?php foreach ($stats['monthly_registrations'] as $reg) { echo "'" . $reg['month'] . "', "; } ?>],
            datasets: [{
                label: 'New Registrations',
                data: [<?php foreach ($stats['monthly_registrations'] as $reg) { echo $reg['count'] . ", "; } ?>],
                borderColor: '#9b59b6',
                backgroundColor: 'rgba(155, 89, 182, 0.1)',
                tension: 0.4
            }]
        };

        // Initialize charts
        new Chart(document.getElementById('userTypeChart'), {
            type: 'doughnut',
            data: userTypeData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        new Chart(document.getElementById('userStatusChart'), {
            type: 'pie',
            data: userStatusData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        new Chart(document.getElementById('registrationChart'), {
            type: 'line',
            data: registrationData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
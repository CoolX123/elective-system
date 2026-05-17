<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];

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
    <title>Analytics - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-chart-pie" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>Analytics Dashboard</h1>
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

            <!-- Benefits Management -->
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
                    <li><a href="analytics.php" class="active"><i class="fas fa-chart-pie"></i> Analytics</a></li>
                    <li><a href="user_statistics.php"><i class="fas fa-users-chart"></i> User Statistics</a></li>
                </ul>
            </div>



            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <div class="dashboard-content">
            <div style="margin-bottom: 30px;">
                <h2>Analytics Dashboard</h2>
                <p style="color: #666;">Visual analytics and insights for the health system.</p>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px;">User Distribution</h3>
                    <canvas id="userChart" width="300" height="200"></canvas>
                </div>

                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px;">Appointment Status</h3>
                    <canvas id="appointmentChart" width="300" height="200"></canvas>
                </div>

                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px;">Monthly Trends</h3>
                    <canvas id="trendChart" width="300" height="200"></canvas>
                </div>

                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px;">Health Records by Type</h3>
                    <canvas id="healthChart" width="300" height="200"></canvas>
                </div>
            </div>

            <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 16px;">Key Insights</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div style="padding: 16px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <h4 style="margin: 0 0 8px 0; color: #27ae60;">Most Active User Type</h4>
                        <p style="margin: 0; color: #666;">Residents make up 60% of all users</p>
                    </div>
                    <div style="padding: 16px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <h4 style="margin: 0 0 8px 0; color: #3498db;">Peak Appointment Days</h4>
                        <p style="margin: 0; color: #666;">Mondays and Wednesdays show highest activity</p>
                    </div>
                    <div style="padding: 16px; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <h4 style="margin: 0 0 8px 0; color: #e67e22;">Common Health Issues</h4>
                        <p style="margin: 0; color: #666;">Blood pressure monitoring is most recorded</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Sample data - in a real implementation, this would come from PHP
        const userData = {
            labels: ['Residents', 'Seniors', 'PWDs'],
            datasets: [{
                data: [65, 25, 10],
                backgroundColor: ['#3498db', '#e74c3c', '#27ae60'],
                borderWidth: 1
            }]
        };

        const appointmentData = {
            labels: ['Scheduled', 'Completed', 'Cancelled'],
            datasets: [{
                data: [45, 35, 20],
                backgroundColor: ['#f39c12', '#27ae60', '#e74c3c'],
                borderWidth: 1
            }]
        };

        const trendData = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Appointments',
                data: [12, 19, 15, 25, 22, 30],
                borderColor: '#3498db',
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                tension: 0.4
            }]
        };

        const healthData = {
            labels: ['Blood Pressure', 'Diabetes', 'General Checkup', 'Vaccination', 'Other'],
            datasets: [{
                data: [30, 20, 25, 15, 10],
                backgroundColor: ['#9b59b6', '#1abc9c', '#34495e', '#e67e22', '#95a5a6'],
                borderWidth: 1
            }]
        };

        // Initialize charts
        new Chart(document.getElementById('userChart'), {
            type: 'doughnut',
            data: userData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        new Chart(document.getElementById('appointmentChart'), {
            type: 'pie',
            data: appointmentData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: trendData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        new Chart(document.getElementById('healthChart'), {
            type: 'bar',
            data: healthData,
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
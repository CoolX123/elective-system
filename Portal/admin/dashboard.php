<?php
require_once '../backend/dashboard_backend.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <title>Admin Page - Barangay Health Record Portal</title>
</head>
<body class="dashboard-container">
    <!-- Admin Header -->
    <div class="admin-header">
        <div style="display: flex; align-items: center; gap: 10px;">
            <class="header-icon-container">
            <i class="fas fa-hospital header-icon"></i>
            <h1>Admin Dashboard</h1>
        </div>
        <div class="user-info">
            <div style="text-align: right;">
                <class="user-info-text">
                <p class="admin-name"><?php echo htmlspecialchars($admin_name); ?></p>
            </div>
            <a href="../backend/auth/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <!-- Dashboard Wrapper -->
    <div class="dashboard-wrapper">
        <!-- Admin Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-brand">
                <h3><i class="fas fa-stethoscope"></i> Health Portal</h3>
                <p>Admin Management System</p>
            </div>

            <!-- Main Navigation -->
            <div class="sidebar-section">
                <div class="sidebar-section-title">Main</div>
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="statistics.php"><i class="fas fa-chart-line"></i> Statistics</a></li>
                </ul>
            </div>

            <!-- User Management -->
            <div class="sidebar-section">
                <div class="sidebar-section-title">User Management</div>
                <ul class="sidebar-menu">
                    <li><a href="user_management.php"><i class="fas fa-user-circle"></i> Manage Residents</a></li>
                    <li><a href="manage_admins.php"><i class="fas fa-user-shield"></i> Manage Admins</a></li>
                </ul>
            </div>

            <!-- Health Records -->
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

        <!-- Main Content -->
        <div class="dashboard-content">
            <h2 class="dashboard-title">Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h2>
            <p style="color: #666; margin-bottom: 30px;">Here's an overview of your Barangay Health Record System</p>
            <!-- Statistics Section -->
            <div id="statistics" class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-user-shield"></i>
                    <h3>Total Admins</h3>
                    <div class="number"><?php echo $stats['admins']; ?></div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <h3>Total Users with "Resident" User Type</h3>
                    <div class="number"><?php echo $stats['residents']; ?></div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-user-friends"></i>
                    <h3>Total Users with "Senior" User Type</h3>
                    <div class="number"><?php echo $stats['seniors']; ?></div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-wheelchair"></i>
                    <h3>Total Users with "PWD" User Type</h3>
                    <div class="number"><?php echo $stats['pwds']; ?></div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-file-medical"></i>
                    <h3>Total Medical Records</h3>
                    <div class="number"><?php echo $stats['medical_records']; ?></div>
                </div>
            </div>

            <!-- Recent Medical History -->
            <div class="management-section">
                <h2><i class="fas fa-file-medical" style="margin-right: 12px; color: #0047AB;"></i>Recent Medical History</h2>
                <?php if (empty($stats['recent_records'])): ?>
                    <p style="color: #666; padding: 20px 0;">No medical records found.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: linear-gradient(135deg, #0047AB 0%, #003580 100%); color: white;">
                                    <th style="padding:14px 16px; text-align:left;">User</th>
                                    <th style="padding:14px 16px; text-align:left;">Type</th>
                                    <th style="padding:14px 16px; text-align:left;">Record Type</th>
                                    <th style="padding:14px 16px; text-align:left;">Description</th>
                                    <th style="padding:14px 16px; text-align:left;">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['recent_records'] as $record): ?>
                                    <tr style="border-top:1px solid #eee;">
                                        <td style="padding: 12px 16px; font-weight: 600;">
                                            <?php echo htmlspecialchars($record['user_name'] ?: 'Deleted User'); ?>
                                        </td>
                                        <td style="padding: 12px 16px; text-transform: capitalize;">
                                            <?php echo htmlspecialchars($record['user_type']); ?>
                                        </td>
                                        <td style="padding: 12px 16px;">
                                            <?php echo htmlspecialchars($record['record_type']); ?>
                                        </td>
                                        <td style="padding: 12px 16px; max-width: 350px; white-space: pre-wrap; word-break: break-word;">
                                            <?php echo nl2br(htmlspecialchars($record['description'])); ?>
                                        </td>
                                        <td style="padding: 12px 16px;">
                                            <?php echo htmlspecialchars($record['record_date']); ?>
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


    <script src="../script.js"></script>
</body>
</html>
<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];

// Get statistics
$stats = [];

// Total vaccinated users
$result = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM vaccine_appointments WHERE status = 'completed'");
$stats['vaccinated'] = $result->fetch_assoc()['count'];

// Get all users count
$allUsersCount = 0;
$usersResult = $conn->query("SELECT COUNT(*) as count FROM residents");
$allUsersCount += $usersResult->fetch_assoc()['count'];
$usersResult = $conn->query("SELECT COUNT(*) as count FROM seniors");
$allUsersCount += $usersResult->fetch_assoc()['count'];
$usersResult = $conn->query("SELECT COUNT(*) as count FROM pwds");
$allUsersCount += $usersResult->fetch_assoc()['count'];

// Total unvaccinated users
$stats['total_users'] = $allUsersCount;
$stats['unvaccinated'] = $allUsersCount - $stats['vaccinated'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../public/css/manage_appointments.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Manage Vaccinations - Admin Dashboard</title>
</head>
<body class="dashboard-container">
    <!-- Admin Header -->
    <div class="admin-header">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-hospital" style="font-size: 26px;"></i>
            <h1>Vaccination Management</h1>
        </div>
        <div class="user-info">
            <div style="text-align: right;">
                <p style="margin: 0; font-size: 12px;"><?php echo htmlspecialchars($admin_name); ?></p>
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
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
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
                    <li><a href="manage_appointments.php" class="active"><i class="fas fa-calendar-check"></i> Appointments</a></li>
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



            <!-- Footer -->
            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="dashboard-content">
            <!-- Statistics Section -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <h3>Total Users</h3>
                    <div class="number"><?php echo $stats['total_users']; ?></div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                    <h3>Vaccinated</h3>
                    <div class="number"><?php echo $stats['vaccinated']; ?></div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-exclamation-circle" style="color: #e74c3c;"></i>
                    <h3>Unvaccinated</h3>
                    <div class="number"><?php echo $stats['unvaccinated']; ?></div>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="search-filter-section">
                <h3>Unvaccinated Users</h3>
                <div class="filter-group">
                    <input type="text" id="searchInput" placeholder="Search by name or email...">
                    <select id="userTypeFilter">
                        <option value="all">All Types</option>
                        <option value="resident">Residents</option>
                        <option value="senior">Senior Citizens</option>
                        <option value="pwd">PWD</option>
                    </select>
                    <div class="button-group">
                        <button class="btn-search" onclick="filterUnvaccinatedUsers()"><i class="fas fa-search"></i> Search</button>
                        <button class="btn-reset" onclick="resetFilters()"><i class="fas fa-redo"></i> Reset</button>
                    </div>
                </div>
            </div>

            <!-- Users Table -->
            <div id="usersContainer" style="background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div class="no-appointments">
                    <i class="fas fa-spinner fa-spin" style="font-size: 32px; margin-bottom: 10px;"></i>
                    <p>Loading unvaccinated users...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Modal -->
    <div id="notificationModal" class="appointment-details-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Send Vaccination Notification</h2>
                <button class="modal-close" onclick="closeNotificationModal()">&times;</button>
            </div>
            <div id="notificationModalBody">
                <!-- Notification details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Mark Vaccinated Modal -->
    <div id="vaccinatedModal" class="appointment-details-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Mark User as Vaccinated</h2>
                <button class="modal-close" onclick="closeVaccinatedModal()">&times;</button>
            </div>
            <div id="vaccinatedModalBody">
                <!-- Mark vaccinated form will be loaded here -->
            </div>
        </div>
    </div>

    <script src="../public/js/manage_vaccinations.js"></script>
</body>
</html>
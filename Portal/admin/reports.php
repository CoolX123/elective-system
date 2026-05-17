<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];

// Get report data
$reportData = [];

// User statistics
$result = $conn->query("SELECT COUNT(*) as total_users FROM (
    SELECT id FROM residents UNION ALL
    SELECT id FROM seniors UNION ALL
    SELECT id FROM pwds
) as all_users");
$reportData['total_users'] = $result->fetch_assoc()['total_users'];

$result = $conn->query("SELECT COUNT(*) as active_users FROM (
    SELECT id FROM residents WHERE status = 'active' UNION ALL
    SELECT id FROM seniors WHERE status = 'active' UNION ALL
    SELECT id FROM pwds WHERE status = 'active'
) as active_users");
$reportData['active_users'] = $result->fetch_assoc()['active_users'];

// Appointment statistics
$result = $conn->query("SELECT COUNT(*) as total_appointments FROM vaccine_appointments");
$reportData['total_appointments'] = $result->fetch_assoc()['total_appointments'];

$result = $conn->query("SELECT COUNT(*) as completed_appointments FROM vaccine_appointments WHERE status = 'completed'");
$reportData['completed_appointments'] = $result->fetch_assoc()['completed_appointments'];

// Health records
$result = $conn->query("SELECT COUNT(*) as total_records FROM health_records");
$reportData['total_records'] = $result->fetch_assoc()['total_records'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Reports - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-chart-bar" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>Generate Reports</h1>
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
                    <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Generate Reports</a></li>
                    <li><a href="analytics.php"><i class="fas fa-chart-pie"></i> Analytics</a></li>
                    <li><a href="user_statistics.php"><i class="fas fa-users-chart"></i> User Statistics</a></li>
                </ul>
            </div>



            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <div class="dashboard-content">
            <div style="margin-bottom: 30px;">
                <h2>System Reports</h2>
                <p style="color: #666;">Generate and view comprehensive reports for the health system.</p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px; color: #2c3e50;">User Report</h3>
                    <div style="margin-bottom: 12px;">
                        <strong>Total Users:</strong> <?php echo $reportData['total_users']; ?>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <strong>Active Users:</strong> <?php echo $reportData['active_users']; ?>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <strong>Inactive Users:</strong> <?php echo $reportData['total_users'] - $reportData['active_users']; ?>
                    </div>
                    <button onclick="generateUserReport()" style="padding: 10px 16px; border: none; border-radius: 8px; background: #3498db; color: #fff; cursor: pointer; margin-right: 8px;">
                        <i class="fas fa-eye"></i> Preview
                    </button>
                    <button onclick="downloadUserReport()" style="padding: 10px 16px; border: none; border-radius: 8px; background: #3498db; color: #fff; cursor: pointer;">
                        <i class="fas fa-download"></i> Export User Report
                    </button>
                </div>

                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px; color: #2c3e50;">Appointment Report</h3>
                    <div style="margin-bottom: 12px;">
                        <strong>Total Appointments:</strong> <?php echo $reportData['total_appointments']; ?>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <strong>Completed:</strong> <?php echo $reportData['completed_appointments']; ?>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <strong>Pending:</strong> <?php echo $reportData['total_appointments'] - $reportData['completed_appointments']; ?>
                    </div>
                    <button onclick="generateAppointmentReport()" style="padding: 10px 16px; border: none; border-radius: 8px; background: #27ae60; color: #fff; cursor: pointer; margin-right: 8px;">
                        <i class="fas fa-eye"></i> Preview
                    </button>
                    <button onclick="downloadAppointmentReport()" style="padding: 10px 16px; border: none; border-radius: 8px; background: #27ae60; color: #fff; cursor: pointer;">
                        <i class="fas fa-download"></i> Export Appointment Report
                    </button>
                </div>

                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 16px; color: #2c3e50;">Health Records Report</h3>
                    <div style="margin-bottom: 12px;"> margin-right: 8px;">
                        <i class="fas fa-eye"></i> Preview
                    </button>
                    <button onclick="downloadHealthReport()" style="padding: 10px 16px; border: none; border-radius: 8px; background: #e67e22; color: #fff; cursor: pointer;
                        <strong>Total Records:</strong> <?php echo $reportData['total_records']; ?>
                    </div>
                    <button onclick="generateHealthReport()" style="padding: 10px 16px; border: none; border-radius: 8px; background: #e67e22; color: #fff; cursor: pointer;">
                        <i class="fas fa-download"></i> Export Health Report
                    </button>
                </div>
            </div>

            <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 16px;">Report Generation Options</h3>
                <form style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="report_type">Report Type</label>
                        <select id="report_type" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                            <option value="users">User Report</option>
                            <option value="appointments">Appointment Report</option>
                            <option value="health">Health Records Report</option>
                            <option value="comprehensive">Comprehensive Report</option>
                        </select>
                    </div>
                    <div>
                        <label for="date_from">From Date</label>
                        <input type="date" id="date_from" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                    </div>
                    <div>
                        <label for="date_to">To Date</label>
                        <input type="date" id="date_to" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                    </div>
                    <div>
                        <label for="format">Format</label>
                        <select id="format" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                            <option value="pdf">PDF</option>
                            <option value="csv">CSV</option>
                            <option value="excel">Excel</option>
                        </select>
                    </div>
                </form>
                <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                    <button onclick="previewCustomReport()" style="padding: 12px 24px; border: none; border-radius: 10px; background: #9b59b6; color: #fff; font-weight: 600; cursor: pointer;">
                        <i class="fas fa-eye"></i> Preview Report
                    </button>
                    <button onclick="downloadCustomReport()" style="padding: 12px 24px; border: none; border-radius: 10px; background: #8e44ad; color: #fff; font-weight: 600; cursor: pointer;">
                        <i class="fas fa-download"></i> Generate & Download
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function generateUserReport() {
            window.open(`report_preview.php?type=users`, '_blank', 'width=1000,height=600');
        }

        function downloadUserReport() {
            const format = document.getElementById('format').value;
            window.location.href = `../backend/export_reports.php?type=users&format=${format}`;
        }

        function generateAppointmentReport() {
            window.open(`report_preview.php?type=appointments`, '_blank', 'width=1000,height=600');
        }

        function downloadAppointmentReport() {
            const format = document.getElementById('format').value;
            window.location.href = `../backend/export_reports.php?type=appointments&format=${format}`;
        }

        function generateHealthReport() {
            window.open(`report_preview.php?type=health`, '_blank', 'width=1000,height=600');
        }

        function downloadHealthReport() {
            const format = document.getElementById('format').value;
            window.location.href = `../backend/export_reports.php?type=health&format=${format}`;
        }

        function previewCustomReport() {
            const reportType = document.getElementById('report_type').value;
            const dateFrom = document.getElementById('date_from').value;
            const dateTo = document.getElementById('date_to').value;
            
            if (!reportType) {
                alert('Please select a report type');
                return;
            }
            
            let url = `report_preview.php?type=${reportType}`;
            if (dateFrom) url += `&date_from=${dateFrom}`;
            if (dateTo) url += `&date_to=${dateTo}`;
            
            window.open(url, '_blank', 'width=1000,height=600');
        }

        function downloadCustomReport() {
            const reportType = document.getElementById('report_type').value;
            const format = document.getElementById('format').value;
            const dateFrom = document.getElementById('date_from').value;
            const dateTo = document.getElementById('date_to').value;
            
            if (!reportType || !format) {
                alert('Please select report type and format');
                return;
            }
            
            let url = `../backend/export_reports.php?type=${reportType}&format=${format}`;
            if (dateFrom) url += `&date_from=${dateFrom}`;
            if (dateTo) url += `&date_to=${dateTo}`;
            
            window.location.href = url;
        }
    </script>
</body>
</html>
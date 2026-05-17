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
    <title>User Statistics - Barangay Health Record Portal</title>
</head>
<body class="dashboard-container">
    <!-- Admin Header -->
    <div class="admin-header">
        <div class="header-icon-container">
            <i class="fas fa-chart-bar header-icon"></i>
            <h1>User Statistics</h1>
        </div>
        <div class="user-info">
            <div class="user-info-text">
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
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="statistics.php" class="active"><i class="fas fa-chart-line"></i> Statistics</a></li>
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



            <!-- Footer -->
            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="dashboard-content">
            <h2 class="dashboard-title">User Distribution Statistics</h2>
            <p style="color: #666; margin-bottom: 30px;">Detailed analysis of user demographics and distribution</p>

            <!-- Summary Statistics -->
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <h3>Total Users</h3>
                    <div class="number"><?php echo $stats['total_users']; ?></div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-user-friends" style="color: #3498db;"></i>
                    <h3>Residents</h3>
                    <div class="number" style="color: #3498db;"><?php echo $stats['residents']; ?></div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-user-check" style="color: #2ecc71;"></i>
                    <h3>Seniors</h3>
                    <div class="number" style="color: #2ecc71;"><?php echo $stats['seniors']; ?></div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-wheelchair" style="color: #e74c3c;"></i>
                    <h3>PWDs</h3>
                    <div class="number" style="color: #e74c3c;"><?php echo $stats['pwds']; ?></div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-venus" style="color: #e91e63;"></i>
                    <h3>Female</h3>
                    <div class="number" style="color: #e91e63;"><?php echo $stats['female']; ?></div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-mars" style="color: #3498db;"></i>
                    <h3>Male</h3>
                    <div class="number" style="color: #3498db;"><?php echo $stats['male']; ?></div>
                </div>
            </div>

            <!-- Age Group Summary Table -->
            <div class="management-section">
                <h2><i class="fas fa-table" style="margin-right: 12px; color: #0047AB;"></i>Age Group Breakdown</h2>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #0047AB 0%, #003580 100%); color: white;">
                                <th style="padding: 16px; text-align: left;">Age Group</th>
                                <th style="padding: 16px; text-align: left;">Count</th>
                                <th style="padding: 16px; text-align: left;">Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $total = $stats['total_users'] ?: 1;
                            $ageGroups = [
                                ['label' => '0-12 years', 'count' => $stats['age_0_12'], 'color' => '#9b59b6'],
                                ['label' => '13-19 years', 'count' => $stats['age_13_19'], 'color' => '#3498db'],
                                ['label' => '20-40 years', 'count' => $stats['age_20_40'], 'color' => '#2ecc71'],
                                ['label' => '41-60 years', 'count' => $stats['age_41_60'], 'color' => '#f39c12'],
                                ['label' => '61+ years', 'count' => $stats['age_61_plus'], 'color' => '#e74c3c'],
                            ];
                            foreach ($ageGroups as $group):
                                $pct = ($group['count'] / $total) * 100;
                            ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 14px 16px;">
                                    <span style="display: inline-block; width: 12px; height: 12px; background: <?php echo $group['color']; ?>; border-radius: 3px; margin-right: 8px;"></span>
                                    <?php echo $group['label']; ?>
                                </td>
                                <td style="padding: 14px 16px; font-weight: 600;"><?php echo $group['count']; ?></td>
                                <td style="padding: 14px 16px;">
                                    <div style="background: #f0f0f0; border-radius: 10px; height: 24px; position: relative; min-width: 150px;">
                                        <div style="background: <?php echo $group['color']; ?>; height: 100%; border-radius: 10px; width: <?php echo $pct; ?>%; transition: width 0.5s ease;"></div>
                                        <span style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-size: 12px; font-weight: 600;"><?php echo number_format($pct, 1); ?>%</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Medical History Summary -->
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="stat-card">
                    <i class="fas fa-file-medical" style="color: #8e44ad;"></i>
                    <h3>Total Medical Records</h3>
                    <div class="number" style="color: #8e44ad;"><?php echo $stats['medical_records']; ?></div>
                </div>
            </div>

            <!-- Recent Medical Records Table -->
            <div class="management-section">
                <h2><i class="fas fa-history" style="margin-right: 12px; color: #0047AB;"></i>Recent Medical Records</h2>
                <?php if (empty($stats['recent_records'])): ?>
                    <p style="color: #666; padding: 20px 0;">No medical records found.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden;">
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

            <!-- User Type Distribution Chart -->
            <div class="management-section">
                <h2><i class="fas fa-chart-pie" style="margin-right: 12px; color: #0047AB;"></i>User Distribution by Type</h2>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; align-items: center;">
                    <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <canvas id="userTypeChart"></canvas>
                    </div>
                    <div>
                        <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                            <thead>
                                <tr style="background: linear-gradient(135deg, #0047AB 0%, #003580 100%); color: white;">
                                    <th style="padding: 16px; text-align: left;">User Type</th>
                                    <th style="padding: 16px; text-align: left;">Count</th>
                                    <th style="padding: 16px; text-align: left;">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $typeTotal = ($stats['residents'] + $stats['seniors'] + $stats['pwds']) ?: 1;
                                $resPct = ($stats['residents'] / $typeTotal) * 100;
                                $senPct = ($stats['seniors'] / $typeTotal) * 100;
                                $pwdPct = ($stats['pwds'] / $typeTotal) * 100;
                                ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 14px 16px;">
                                        <span style="display: inline-block; width: 12px; height: 12px; background: #3498db; border-radius: 3px; margin-right: 8px;"></span>
                                        Residents
                                    </td>
                                    <td style="padding: 14px 16px; font-weight: 600;"><?php echo $stats['residents']; ?></td>
                                    <td style="padding: 14px 16px;"><?php echo number_format($resPct, 1); ?>%</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 14px 16px;">
                                        <span style="display: inline-block; width: 12px; height: 12px; background: #2ecc71; border-radius: 3px; margin-right: 8px;"></span>
                                        Senior Citizens
                                    </td>
                                    <td style="padding: 14px 16px; font-weight: 600;"><?php echo $stats['seniors']; ?></td>
                                    <td style="padding: 14px 16px;"><?php echo number_format($senPct, 1); ?>%</td>
                                </tr>
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <span style="display: inline-block; width: 12px; height: 12px; background: #e74c3c; border-radius: 3px; margin-right: 8px;"></span>
                                        PWD
                                    </td>
                                    <td style="padding: 14px 16px; font-weight: 600;"><?php echo $stats['pwds']; ?></td>
                                    <td style="padding: 14px 16px;"><?php echo number_format($pwdPct, 1); ?>%</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- User Age Group Distribution Chart -->
            <div class="management-section">
                <h2><i class="fas fa-calendar-alt" style="margin-right: 12px; color: #0047AB;"></i>User Distribution by Age Group</h2>
                <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <canvas id="ageGroupChart"></canvas>
                </div>
            </div>

            <!-- User Gender Distribution Chart -->
            <div class="management-section">
                <h2><i class="fas fa-venus-mars" style="margin-right: 12px; color: #0047AB;"></i>User Distribution by Gender</h2>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; align-items: center;">
                    <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <canvas id="genderChart"></canvas>
                    </div>
                    <div>
                        <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                            <thead>
                                <tr style="background: linear-gradient(135deg, #0047AB 0%, #003580 100%); color: white;">
                                    <th style="padding: 16px; text-align: left;">Gender</th>
                                    <th style="padding: 16px; text-align: left;">Count</th>
                                    <th style="padding: 16px; text-align: left;">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $genderTotal = ($stats['male'] + $stats['female']) ?: 1;
                                $malePct = ($stats['male'] / $genderTotal) * 100;
                                $femalePct = ($stats['female'] / $genderTotal) * 100;
                                ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 14px 16px;">
                                        <span style="display: inline-block; width: 12px; height: 12px; background: #3498db; border-radius: 3px; margin-right: 8px;"></span>
                                        Male
                                    </td>
                                    <td style="padding: 14px 16px; font-weight: 600;"><?php echo $stats['male']; ?></td>
                                    <td style="padding: 14px 16px;"><?php echo number_format($malePct, 1); ?>%</td>
                                </tr>
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <span style="display: inline-block; width: 12px; height: 12px; background: #e91e63; border-radius: 3px; margin-right: 8px;"></span>
                                        Female
                                    </td>
                                    <td style="padding: 14px 16px; font-weight: 600;"><?php echo $stats['female']; ?></td>
                                    <td style="padding: 14px 16px;"><?php echo number_format($femalePct, 1); ?>%</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        // Create User Type Distribution Chart
        const userTypeChartCanvas = document.getElementById('userTypeChart');
        if (userTypeChartCanvas) {
            const ctx = userTypeChartCanvas.getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Residents', 'Senior Citizens', 'PWD'],
                    datasets: [{
                        data: [<?php echo $stats['residents']; ?>, <?php echo $stats['seniors']; ?>, <?php echo $stats['pwds']; ?>],
                        backgroundColor: [
                            '#3498db', // Blue for Residents
                            '#2ecc71', // Green for Seniors
                            '#e74c3c'  // Red for PWDs
                        ],
                        borderColor: [
                            '#2980b9',
                            '#27ae60',
                            '#c0392b'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                font: {
                                    size: 14
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return label + ': ' + value + ' (' + percentage + '%)';
                                }
                            }
                        }
                    }
                }
            });
        }

        // Create Age Group Distribution Chart
        const ageGroupChartCanvas = document.getElementById('ageGroupChart');
        if (ageGroupChartCanvas) {
            const ctx = ageGroupChartCanvas.getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['0-12', '13-19', '20-40', '41-60', '61+'],
                    datasets: [{
                        label: 'Number of Users',
                        data: [<?php echo $stats['age_0_12']; ?>, <?php echo $stats['age_13_19']; ?>, <?php echo $stats['age_20_40']; ?>, <?php echo $stats['age_41_60']; ?>, <?php echo $stats['age_61_plus']; ?>],
                        backgroundColor: [
                            '#9b59b6', // Purple
                            '#3498db', // Blue
                            '#2ecc71', // Green
                            '#f39c12', // Orange
                            '#e74c3c'  // Red
                        ],
                        borderColor: [
                            '#8e44ad',
                            '#2980b9',
                            '#27ae60',
                            '#d68910',
                            '#c0392b'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                font: {
                                    size: 14
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Users: ' + context.parsed.y;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }

        // Create Gender Distribution Chart
        const genderChartCanvas = document.getElementById('genderChart');
        if (genderChartCanvas) {
            const ctx = genderChartCanvas.getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Male', 'Female'],
                    datasets: [{
                        data: [<?php echo $stats['male']; ?>, <?php echo $stats['female']; ?>],
                        backgroundColor: [
                            '#3498db', // Blue for Male
                            '#e91e63'  // Pink for Female
                        ],
                        borderColor: [
                            '#2980b9',
                            '#c2185b'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                font: {
                                    size: 14
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return label + ': ' + value + ' (' + percentage + '%)';
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
    <style>
        @media (max-width: 768px) {
            .management-section div[style*="grid-template-columns"] {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
    <script src="../script.js"></script>
</body>
</html>

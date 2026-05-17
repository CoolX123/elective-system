<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];
$success_message = '';
$error_message = '';


// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $user_type = isset($_POST['user_type']) ? trim($_POST['user_type']) : '';

    // Normalize user_type values coming from the frontend (could be labels like 'Resident' or 'Senior Citizen')
    $user_type_normalized = strtolower($user_type);
    if (strpos($user_type_normalized, 'resident') !== false) {
        $user_type = 'resident';
    } elseif (strpos($user_type_normalized, 'senior') !== false) {
        $user_type = 'senior';
    } elseif (strpos($user_type_normalized, 'pwd') !== false) {
        $user_type = 'pwd';
    }
    
    if ($user_id > 0 && in_array($user_type, ['resident', 'senior', 'pwd'])) {
        $table = '';
        switch ($user_type) {
            case 'resident':
                $table = 'residents';
                break;
            case 'senior':
                $table = 'seniors';
                break;
            case 'pwd':
                $table = 'pwds';
                break;
        }
        
        if ($table) {
            // Get user info first
            $getUserStmt = $conn->prepare("SELECT name FROM $table WHERE id = ?");
            $getUserStmt->bind_param('i', $user_id);
            $getUserStmt->execute();
            $userResult = $getUserStmt->get_result();
            
            if ($userResult->num_rows > 0) {
                $userRow = $userResult->fetch_assoc();
                $userName = $userRow['name'];
                
                // Use password provided by the admin (user-generated)
                $new_password_raw = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';

                if (empty($new_password_raw)) {
                    $error_message = 'Please provide a new password.';
                } elseif (strlen($new_password_raw) < 6) {
                    $error_message = 'Password must be at least 6 characters long.';
                } else {
                    $hashed_password = password_hash($new_password_raw, PASSWORD_DEFAULT);

                    // Update password
                    $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE id = ?");
                    if (!$stmt) {
                        $error_message = 'Database prepare failed: ' . $conn->error;
                    } else {
                        $stmt->bind_param('si', $hashed_password, $user_id);
                        if ($stmt->execute()) {
                            $success_message = "Password for '$userName' has been updated successfully.";
                        } else {
                            $error_message = 'Database execute failed: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            }
            $getUserStmt->close();
        }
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
    <title>Password Management - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-key" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>Password Management</h1>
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
            <?php if ($success_message): ?>
                <div class="alert success" style="margin-bottom: 20px; padding: 14px; border-radius: 8px; border: 1px solid #27ae60; background: #eafaf1; color: #2d7a4b;">
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert error" style="margin-bottom: 20px; padding: 14px; border-radius: 8px; border: 1px solid #e74c3c; background: #fdecea; color: #b03a2e;">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h2>Password Management</h2>
                    <p style="color: #666;">Reset user passwords when they are forgotten or need to change their credentials.</p>
                </div>
                <a href="user_management.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-arrow-left"></i> Back to User Management</a>
            </div>

            <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 20px;">Reset User Password</h3>
                <p style="color: #666; margin-bottom: 20px;"><i class="fas fa-info-circle"></i> This tool will create a new password for the selected user. The new password will be displayed here and should be securely shared with the user.</p>
                
                <form method="post" style="display: grid; gap: 15px;">
                    <div>
                        <label for="user_search" style="display: block; margin-bottom: 8px; font-weight: 600;">Search User</label>
                        <input type="text" id="user_search" placeholder="Search by name or email..." style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #dcdcdc; font-size: 14px;">
                    </div>
                    <div id="user_results" style="display: none; max-height: 300px; overflow-y: auto; border: 1px solid #dcdcdc; border-radius: 8px;"></div>
                    <input type="hidden" name="user_id" id="selected_user_id" value="">
                    <input type="hidden" name="user_type" id="selected_user_type" value="">
                    <input type="hidden" name="action" value="reset_password">

                    <div id="password_field" style="display: none;">
                        <label for="new_password" style="display: block; margin-bottom: 8px; font-weight: 600;">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password (min 6 chars)" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #dcdcdc; font-size: 14px;">
                    </div>

                    <button type="submit" id="reset_btn" disabled style="padding: 12px 22px; border: none; border-radius: 10px; background: #e74c3c; color: #fff; font-weight: 600; cursor: pointer; opacity: 0.5;">Set Password</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let allUsers = [];

        // Fetch all users on page load
        document.addEventListener('DOMContentLoaded', function() {
            fetch('../backend/get_all_users.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        allUsers = data.users;
                    }
                })
                .catch(error => console.error('Error:', error));
        });

        // Search users as user types
        document.getElementById('user_search').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const resultsDiv = document.getElementById('user_results');

            if (searchTerm.length < 2) {
                resultsDiv.style.display = 'none';
                return;
            }

            const filtered = allUsers.filter(user => 
                user.name.toLowerCase().includes(searchTerm) || 
                user.email.toLowerCase().includes(searchTerm)
            );

            if (filtered.length === 0) {
                resultsDiv.innerHTML = '<div style="padding: 12px; color: #999;">No users found</div>';
                resultsDiv.style.display = 'block';
                return;
            }

            resultsDiv.innerHTML = filtered.map(user => `
                <div onclick="selectUser('${user.id}', '${user.type}', '${user.name}')" style="padding: 12px; border-bottom: 1px solid #eee; cursor: pointer; hover: background: #f5f5f5;">
                    <strong>${user.name}</strong> (${user.type})<br>
                    <small style="color: #999;">${user.email}</small>
                </div>
            `).join('');
            resultsDiv.style.display = 'block';
        });

        function selectUser(userId, userType, userName) {
            document.getElementById('user_search').value = userName;
            document.getElementById('selected_user_id').value = userId;

            // Normalize type label to type code expected by backend
            const t = (userType || '').toLowerCase();
            let typeCode = '';
            if (t.indexOf('resident') !== -1) typeCode = 'resident';
            else if (t.indexOf('senior') !== -1) typeCode = 'senior';
            else if (t.indexOf('pwd') !== -1) typeCode = 'pwd';
            document.getElementById('selected_user_type').value = typeCode;

            document.getElementById('user_results').style.display = 'none';

            // Reveal password field and enable button only when password is provided
            document.getElementById('password_field').style.display = 'block';
            document.getElementById('new_password').value = '';
            document.getElementById('new_password').focus();
            updateResetButtonState();
        }

        // Enable/disable reset button based on whether a user is selected and password is filled
        function updateResetButtonState() {
            const userId = document.getElementById('selected_user_id').value;
            const pwd = document.getElementById('new_password').value;
            const btn = document.getElementById('reset_btn');

            if (userId && pwd && pwd.length >= 6) {
                btn.disabled = false;
                btn.style.opacity = '1';
            } else {
                btn.disabled = true;
                btn.style.opacity = '0.5';
            }
        }

        document.addEventListener('input', function(e) {
            if (e.target && e.target.id === 'new_password') {
                updateResetButtonState();
            }
        });
    </script>
</body>
</html>

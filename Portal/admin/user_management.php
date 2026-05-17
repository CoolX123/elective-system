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

// Handle password reset submitted from this page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_action']) && $_POST['reset_action'] === 'reset_password') {
    $reset_id = isset($_POST['reset_user_id']) ? intval($_POST['reset_user_id']) : 0;
    $reset_type = isset($_POST['reset_user_type']) ? trim($_POST['reset_user_type']) : '';
    $reset_pwd = isset($_POST['reset_new_password']) ? trim($_POST['reset_new_password']) : '';

    // Normalize type
    $rt = strtolower($reset_type);
    if (strpos($rt, 'resident') !== false) $reset_type = 'resident';
    elseif (strpos($rt, 'senior') !== false) $reset_type = 'senior';
    elseif (strpos($rt, 'pwd') !== false) $reset_type = 'pwd';

    if ($reset_id > 0 && in_array($reset_type, ['resident', 'senior', 'pwd'])) {
        if (empty($reset_pwd)) {
            $error_message = 'Please provide a new password.';
        } elseif (strlen($reset_pwd) < 6) {
            $error_message = 'Password must be at least 6 characters long.';
        } else {
            $table = '';
            switch ($reset_type) {
                case 'resident': $table = 'residents'; break;
                case 'senior': $table = 'seniors'; break;
                case 'pwd': $table = 'pwds'; break;
            }
            if ($table) {
                $hashed = password_hash($reset_pwd, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param('si', $hashed, $reset_id);
                    if ($stmt->execute()) {
                        $success_message = 'Password updated successfully.';
                    } else {
                        $error_message = 'Failed to update password: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error_message = 'Database error: ' . $conn->error;
                }
            }
        }
    }
}

// Helper function to generate random password


// Handle form submission for adding/editing users
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_user_id'])) {
    $action = isset($_POST['action']) ? $_POST['action'] : 'add';
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $user_type = isset($_POST['user_type']) ? trim($_POST['user_type']) : '';
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone_number']) ? trim($_POST['phone_number']) : '';
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $age = isset($_POST['age']) ? intval($_POST['age']) : 0;
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $status = (!empty($_POST['status']) && in_array($_POST['status'], ['active', 'inactive'])) ? trim($_POST['status']) : 'active';

    if (empty($name) || empty($email) || !in_array($user_type, ['resident', 'senior', 'pwd'])) {
        $error_message = 'Please fill in all required fields and select a valid user type.';
    } elseif ($action === 'add' && empty($password)) {
        $error_message = 'Password is required for new users.';
    } else {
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

        if ($action === 'add') {
            // Generate random password for new user
            
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Add new user with generated password
            $stmt = $conn->prepare("INSERT INTO $table (name, email, phone_number, gender, age, password, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param('ssssiss', $name, $email, $phone, $gender, $age, $hashed_password, $status);
                try {
                    if ($stmt->execute()) {
                        $success_message = "User '$name' added successfully! Generated password: <strong>$password</strong><br>Please share this password with the user and advise them to change it on first login.";
                    } else {
                        $error_message = 'Failed to add user.';
                    }
                } catch (mysqli_sql_exception $e) {
                    $error_message = 'Failed to add user.';
                }
                $stmt->close();
            } else {
                $error_message = 'Database error.';
            }
        } elseif ($action === 'edit' && $user_id > 0) {
            // Update existing user (without changing password)
            $stmt = $conn->prepare("UPDATE $table SET name = ?, email = ?, phone_number = ?, gender = ?, age = ?, status = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('ssssiis', $name, $email, $phone, $gender, $age, $status, $user_id);
                if ($stmt->execute()) {
                    $success_message = 'User updated successfully.';
                } else {
                    $error_message = 'Failed to update user.';
                }
                $stmt->close();
            } else {
                $error_message = 'Database error.';
            }
        }
    }
}

// Handle delete
if (isset($_POST['delete_user_id']) && isset($_POST['delete_user_type'])) {
    $delete_id = intval($_POST['delete_user_id']);
    $delete_type = trim($_POST['delete_user_type']);

    $table = '';
    switch ($delete_type) {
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
        $stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $delete_id);
            if ($stmt->execute()) {
                $success_message = 'User deleted successfully.';
            } else {
                $error_message = 'Failed to delete user.';
            }
            $stmt->close();
        }
    }
}

// Fetch all users
$users = array();
$result = $conn->query("SELECT id, name, email, phone_number, gender, age, status, 'resident' as type FROM residents UNION ALL SELECT id, name, email, phone_number, gender, age, status, 'senior' as type FROM seniors UNION ALL SELECT id, name, email, phone_number, gender, age, status, 'pwd' as type FROM pwds ORDER BY type, name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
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
    <title>Manage Users - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-users" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>Manage Users</h1>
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
                    <li><a href="user_management.php" class="active"><i class="fas fa-user-circle"></i> Manage Residents</a></li>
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
            <?php if ($success_message): ?>
                <div id="alert-success" class="alert success" style="margin-bottom: 20px; padding: 14px; border-radius: 8px; border: 1px solid #27ae60; background: #eafaf1; color: #2d7a4b;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div id="alert-error" class="alert error" style="margin-bottom: 20px; padding: 14px; border-radius: 8px; border: 1px solid #e74c3c; background: #fdecea; color: #b03a2e;">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h2>Manage Residents</h2>
                    <p style="color: #666;">Add, edit, or view user accounts and manage resident information.</p>
                </div>
                <div style="display: flex; gap: 8px;">
                    <a href="reset_password.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-key"></i> Password Management</a>
                    <a href="dashboard.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                </div>
            </div>

            <!-- Statistics Section -->
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 30px;">
                <div class="stat-box" style="background: #fff; padding: 20px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05); text-align: center;">
                    <i class="fas fa-users" style="font-size: 24px; color: #3498db; margin-bottom: 8px;"></i>
                    <h3 style="margin: 8px 0; font-size: 14px; color: #666;">Total Users</h3>
                    <div class="count" style="font-size: 28px; font-weight: bold; color: #333;" id="total-users-count">0</div>
                </div>
                <div class="stat-box" style="background: #fff; padding: 20px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05); text-align: center;">
                    <i class="fas fa-user-friends" style="font-size: 24px; color: #27ae60; margin-bottom: 8px;"></i>
                    <h3 style="margin: 8px 0; font-size: 14px; color: #666;">Residents</h3>
                    <div class="count" style="font-size: 28px; font-weight: bold; color: #333;" id="total-residents-count">0</div>
                </div>
                <div class="stat-box" style="background: #fff; padding: 20px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05); text-align: center;">
                    <i class="fas fa-user-check" style="font-size: 24px; color: #f39c12; margin-bottom: 8px;"></i>
                    <h3 style="margin: 8px 0; font-size: 14px; color: #666;">Seniors</h3>
                    <div class="count" style="font-size: 28px; font-weight: bold; color: #333;" id="total-seniors-count">0</div>
                </div>
                <div class="stat-box" style="background: #fff; padding: 20px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05); text-align: center;">
                    <i class="fas fa-wheelchair" style="font-size: 24px; color: #e74c3c; margin-bottom: 8px;"></i>
                    <h3 style="margin: 8px 0; font-size: 14px; color: #666;">PWDs</h3>
                    <div class="count" style="font-size: 28px; font-weight: bold; color: #333;" id="total-pwds-count">0</div>
                </div>
            </div>

            <!-- Tabs Section -->
            <div style="display: flex; border-bottom: 2px solid #eee; margin-bottom: 30px; gap: 0;">
                <button class="tab-btn" id="add-edit-tab" style="padding: 12px 24px; border: none; background: none; color: #333; font-weight: 600; cursor: pointer; border-bottom: 3px solid #3498db; margin-bottom: -2px;">Add/Edit User</button>
                <button class="tab-btn" id="view-users-tab" style="padding: 12px 24px; border: none; background: none; color: #999; font-weight: 500; cursor: pointer;">View All Users</button>
            </div>

            <!-- Add/Edit Section -->
            <div id="add-edit-section" style="display: block;">
                <form method="post" id="user-form" style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05); margin-bottom: 30px;">
                    <input type="hidden" name="action" id="form_action" value="add">
                    <input type="hidden" name="user_id" id="user_id" value="0">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div>
                            <label for="user_type">User Type</label>
                            <select name="user_type" id="user_type" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                                <option value="">Select Type</option>
                                <option value="resident">Resident</option>
                                <option value="senior">Senior Citizen</option>
                                <option value="pwd">PWD</option>
                            </select>
                        </div>
                        <div>
                            <label for="name">Full Name</label>
                            <input type="text" name="name" id="name" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                        </div>
                        <div>
                            <label for="email">Email</label>
                            <input type="email" name="email" id="email" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                        </div>
                        <div>
                            <label for="phone_number">Phone Number</label>
                            <input type="text" name="phone_number" id="phone_number" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                        </div>
                        <div>
                            <label for="gender">Gender</label>
                            <select name="gender" id="gender" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                                <option value="">Select Gender</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                        </div>
                        <div>
                            <label for="age">Age</label>
                            <input type="number" name="age" id="age" min="0" max="120" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                        </div>
                        <div id="password-field-group">
                            <label for="password">Password</label>
                            <input type="password" name="password" id="password" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                        </div>
                        <div>
                        <label for="status">Status</label>
                        <select name="status" id="status" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    </div>
                    <div style="margin-top: 20px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                        <button type="submit" id="submit-button" style="padding: 12px 22px; border: none; border-radius: 10px; background: #27ae60; color: #fff; font-weight: 600; cursor: pointer;">
                            Add User
                        </button>
                        <button type="button" id="cancel-edit-button" onclick="resetForm()" style="padding: 12px 22px; border: 1px solid #dcdcdc; border-radius: 10px; background: #fff; color: #333; cursor: pointer; display: none;">Cancel Edit</button>
                    </div>
                    </form>

                <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05); margin-top: 30px;">
                    <h3 style="margin-bottom: 12px;">Existing Users (Quick Add Form)</h3>
                <?php if (empty($users)): ?>
                    <p style="color: #666;">No users have been added yet.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background:#f8f8f8; color:#333;">
                                    <th style="padding:12px 14px; text-align:left;">Name</th>
                                    <th style="padding:12px 14px; text-align:left;">Type</th>
                                    <th style="padding:12px 14px; text-align:left;">Email</th>
                                    <th style="padding:12px 14px; text-align:left;">Phone</th>
                                    <th style="padding:12px 14px; text-align:left;">Gender</th>
                                    <th style="padding:12px 14px; text-align:left;">Age</th>
                                    <th style="padding:12px 14px; text-align:left;">Status</th>
                                    <th style="padding:12px 14px; text-align:left;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr style="border-top:1px solid #eee;">
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($user['name']); ?></td>
                                        <td style="padding: 12px 14px; text-transform: capitalize;"><?php echo htmlspecialchars($user['type']); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($user['phone_number'] ?? 'N/A'); ?></td>
                                        <td style="padding: 12px 14px; text-transform: capitalize;"><?php echo htmlspecialchars($user['gender'] ?? 'N/A'); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($user['age'] ?? 'N/A'); ?></td>
                                        <td style="padding: 12px 14px;">
                                            <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; <?php echo $user['status'] === 'active' ? 'background: #eafaf1; color: #2d7a4b;' : 'background: #fdecea; color: #b03a2e;'; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 12px 14px;">
                                            <button type="button" class="edit-user-btn" data-user-id="<?php echo $user['id']; ?>" data-user-type="<?php echo htmlspecialchars($user['type'] ?? ''); ?>" data-name="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" data-email="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" data-phone="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>" data-gender="<?php echo htmlspecialchars($user['gender'] ?? ''); ?>" data-age="<?php echo htmlspecialchars($user['age'] ?? ''); ?>" data-status="<?php echo htmlspecialchars($user['status'] ?? ''); ?>" style="margin-right: 8px; padding: 8px 12px; border:none; border-radius:8px; background:#3498db; color:#fff; cursor:pointer;">Edit</button>
                                            <button type="button" class="reset-user-btn" data-user-id="<?php echo $user['id']; ?>" data-user-type="<?php echo htmlspecialchars($user['type'] ?? ''); ?>" data-user-name="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" style="margin-right:8px; padding:8px 12px; border:none; border-radius:8px; background:#f39c12; color:#fff; cursor:pointer;">Reset</button>
                                            <form method="post" style="display:inline-block; margin:0;">
                                                <input type="hidden" name="delete_user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="delete_user_type" value="<?php echo $user['type']; ?>">
                                                <button type="submit" onclick="return confirm('Delete this user?');" style="padding: 8px 12px; border:none; border-radius:8px; background:#e74c3c; color:#fff; cursor:pointer;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                </div>
            </div>

            <!-- View All Users Section -->
            <div id="view-users-section" style="display: none;">
                <!-- Filter Controls -->
                <div style="margin: 20px 0; display:flex; gap:12px; align-items:center; flex-wrap:wrap; background: #fff; padding: 16px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                    <label style="font-weight:600; color:#333;">Filter:</label>
                    <select id="user-type-filter" style="padding:8px 10px; border-radius:6px; border:1px solid #ddd;">
                        <option value="all">All Users</option>
                        <option value="resident">Residents</option>
                        <option value="senior">Seniors</option>
                        <option value="pwd">PWDs</option>
                    </select>
                    <input id="user-search" type="search" placeholder="Search by name..." style="padding:8px 12px; border-radius:6px; border:1px solid #ddd; min-width:220px;">
                    <button id="clear-filters" style="background:#f1f3f5; border:1px solid #ddd; padding:8px 12px; border-radius:6px; cursor:pointer;">Clear</button>
                </div>

                <!-- Combined Users Section -->
                <div class="users-section" id="combined-users-section" style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                    <h3 class="section-title" style="margin-bottom: 16px;">
                        <i class="fas fa-list"></i> All Users
                    </h3>
                    <div class="users-table" id="combined-users-table" style="overflow-x: auto;">
                        <table style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background:#f8f8f8; color:#333;">
                                    <th style="padding:12px 14px; text-align:left;">Name</th>
                                    <th style="padding:12px 14px; text-align:left;">Email</th>
                                    <th style="padding:12px 14px; text-align:left;">Phone Number</th>
                                    <th style="padding:12px 14px; text-align:left;">Gender</th>
                                    <th style="padding:12px 14px; text-align:left;">Age</th>
                                    <th style="padding:12px 14px; text-align:left;">Type</th>
                                    <th style="padding:12px 14px; text-align:left;">Status</th>
                                    <th style="padding:12px 14px; text-align:left;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="combined-users-body">
                                <tr><td colspan="8" style="text-align:center; padding:30px; color:#777;">Click View All Users tab to see users</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        window.editUser = function(userId, userType, name, email, phone, gender, age, status) {
            document.getElementById('user_id').value = userId;
            document.getElementById('user_type').value = userType;
            document.getElementById('name').value = name;
            document.getElementById('email').value = email;
            document.getElementById('phone_number').value = phone;
            document.getElementById('gender').value = gender;
            document.getElementById('age').value = age;
            document.getElementById('status').value = status;
            document.getElementById('form_action').value = 'edit';
            document.getElementById('submit-button').textContent = 'Update User';
            document.getElementById('cancel-edit-button').style.display = 'inline-flex';
            // Hide password field when editing
            document.getElementById('password-field-group').style.display = 'none';
            document.getElementById('password').removeAttribute('required');
            // Switch to Add/Edit tab
            switchTab('add-edit');
            // Scroll to form
            document.getElementById('user-form').scrollIntoView({ behavior: 'smooth' });
        }

        function resetForm() {
            document.getElementById('user_id').value = '0';
            document.getElementById('user_type').value = '';
            document.getElementById('name').value = '';
            document.getElementById('email').value = '';
            document.getElementById('phone_number').value = '';
            document.getElementById('gender').value = '';
            document.getElementById('age').value = '';
            document.getElementById('password').value = '';
            document.getElementById('status').value = 'active';
            document.getElementById('form_action').value = 'add';
            document.getElementById('submit-button').textContent = 'Add User';
            document.getElementById('cancel-edit-button').style.display = 'none';
            // Show password field for new users
            document.getElementById('password-field-group').style.display = 'block';
            document.getElementById('password').setAttribute('required', 'required');
        }

        // Tab switching functionality
        function switchTab(tab) {
            const addEditSection = document.getElementById('add-edit-section');
            const viewUsersSection = document.getElementById('view-users-section');
            const addEditTab = document.getElementById('add-edit-tab');
            const viewUsersTab = document.getElementById('view-users-tab');

            if (tab === 'add-edit') {
                addEditSection.style.display = 'block';
                viewUsersSection.style.display = 'none';
                addEditTab.style.color = '#333';
                addEditTab.style.borderBottomColor = '#3498db';
                viewUsersTab.style.color = '#999';
                viewUsersTab.style.borderBottom = 'none';
            } else if (tab === 'view-users') {
                addEditSection.style.display = 'none';
                viewUsersSection.style.display = 'block';
                addEditTab.style.color = '#999';
                addEditTab.style.borderBottomColor = 'transparent';
                viewUsersTab.style.color = '#333';
                viewUsersTab.style.borderBottomColor = '#3498db';
                viewUsersTab.style.borderBottom = '3px solid #3498db';
                // Load users when switching to this tab
                viewUsers();
            }
        }

        // View Users functionality
        function viewUsers(){
            const typeSelect = document.getElementById('user-type-filter');
            const searchInput = document.getElementById('user-search');
            const clearBtn = document.getElementById('clear-filters');
            const tbody = document.getElementById('combined-users-body');

            let timeout = null;

            function fetchUsers() {
                const type = typeSelect.value;
                const q = searchInput.value.trim();
                const params = new URLSearchParams();
                if (type && type !== 'all') params.append('type', type);
                if (q) params.append('q', q);

                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px; color:#777;">Loading...</td></tr>';

                fetch('../backend/get_all_users.php?' + params.toString(), {credentials: 'same-origin'})
                    .then(r => r.json())
                    .then(data => {
                        if (!data.success) {
                            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px; color:#c0392b;">Error fetching users</td></tr>';
                            return;
                        }
                        const users = data.users || [];
                        // Ensure users are sorted by name (case-insensitive)
                        users.sort((a, b) => (a.name || '').toString().localeCompare((b.name || '').toString(), undefined, { sensitivity: 'base' }));
                        window.userList = users;
                        if (users.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px; color:#777;">No users found</td></tr>';
                            updateUserStats(users);
                            return;
                        }
                        const rows = users.map(u => {
                            const statusClass = (u.status && u.status.toLowerCase() === 'active') ? 'status-active' : 'status-inactive';
                            const typeClass = (u.type && u.type.toLowerCase().includes('resident')) ? 'type-resident' : (u.type && u.type.toLowerCase().includes('senior')) ? 'type-senior' : 'type-pwd';
                            return `<tr>
                                <td style="padding: 12px 14px;">${escapeHtml(u.name)}</td>
                                <td style="padding: 12px 14px;">${escapeHtml(u.email)}</td>
                                <td style="padding: 12px 14px;">${escapeHtml(u.phone_number)}</td>
                                <td style="padding: 12px 14px; text-transform: capitalize;">${escapeHtml(u.gender) || 'N/A'}</td>
                                <td style="padding: 12px 14px;">${escapeHtml(u.age) || 'N/A'}</td>
                                <td style="padding: 12px 14px;"><span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; text-transform: capitalize;" class="${typeClass}">${escapeHtml(u.type)}</span></td>
                                <td style="padding: 12px 14px;"><span style="padding: 4px 8px; border-radius: 4px; font-size: 12px;" class="${statusClass}">${escapeHtml(u.status)}</span></td>
                                <td style="padding: 12px 14px;">
                                    <button class="btn-small" onclick="editUserFromList(${u.id}, '${escapeHtml(u.type)}', '${escapeHtml(u.name)}', '${escapeHtml(u.email)}', '${escapeHtml(u.phone_number)}', '${escapeHtml(u.gender || '')}', '${escapeHtml(u.age || '')}', '${escapeHtml(u.status)}')" style="padding:6px 10px; border:none; border-radius:6px; background:#3498db; color:#fff; cursor:pointer; font-size:12px;"><i class="fas fa-edit"></i> Edit</button>
                                    <form method="post" style="display:inline-block; margin:0;">
                                        <input type="hidden" name="delete_user_id" value="${u.id}">
                                        <input type="hidden" name="delete_user_type" value="${u.type}">
                                        <button type="submit" onclick="return confirm('Delete this user?');" style="padding:6px 10px; border:none; border-radius:6px; background:#e74c3c; color:#fff; cursor:pointer; font-size:12px;"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>`;
                        }).join('');
                        tbody.innerHTML = rows;
                        updateUserStats(users);
                    })
                    .catch(err => {
                        console.error(err);
                        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px; color:#c0392b;">Error fetching users</td></tr>';
                    });
            }

            function escapeHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str).replace(/[&<>"']/g, function(m){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]); });
            }

            function updateUserStats(users) {
                const residents = users.filter(u => u.type && u.type.toLowerCase().includes('resident')).length;
                const seniors = users.filter(u => u.type && u.type.toLowerCase().includes('senior')).length;
                const pwds = users.filter(u => u.type && u.type.toLowerCase().includes('pwd')).length;
                document.getElementById('total-users-count').textContent = users.length;
                document.getElementById('total-residents-count').textContent = residents;
                document.getElementById('total-seniors-count').textContent = seniors;
                document.getElementById('total-pwds-count').textContent = pwds;
            }

            // debounce search
            searchInput.addEventListener('input', function(){
                clearTimeout(timeout);
                timeout = setTimeout(fetchUsers, 300);
            });

            typeSelect.addEventListener('change', fetchUsers);
            clearBtn.addEventListener('click', function(){ typeSelect.value = 'all'; searchInput.value = ''; fetchUsers(); });

            // initial load
            fetchUsers();
        }

        function editUserFromList(userId, userType, name, email, phone, gender, age, status) {
            window.editUser(userId, userType, name, email, phone, gender, age, status);
        }

        // Load initial stats
        function loadInitialStats() {
            fetch('../backend/get_all_users.php', {credentials: 'same-origin'})
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const users = data.users || [];
                        const residents = users.filter(u => u.type && u.type.toLowerCase().includes('resident')).length;
                        const seniors = users.filter(u => u.type && u.type.toLowerCase().includes('senior')).length;
                        const pwds = users.filter(u => u.type && u.type.toLowerCase().includes('pwd')).length;
                        document.getElementById('total-users-count').textContent = users.length;
                        document.getElementById('total-residents-count').textContent = residents;
                        document.getElementById('total-seniors-count').textContent = seniors;
                        document.getElementById('total-pwds-count').textContent = pwds;
                    }
                })
                .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss alerts after 5 seconds
            const successAlert = document.getElementById('alert-success');
            const errorAlert = document.getElementById('alert-error');
            if (successAlert) {
                setTimeout(function() {
                    successAlert.style.transition = 'opacity 0.5s ease';
                    successAlert.style.opacity = '0';
                    setTimeout(function() { successAlert.remove(); }, 500);
                }, 5000);
            }
            if (errorAlert) {
                setTimeout(function() {
                    errorAlert.style.transition = 'opacity 0.5s ease';
                    errorAlert.style.opacity = '0';
                    setTimeout(function() { errorAlert.remove(); }, 500);
                }, 5000);
            }

            // Tab switching event listeners
            document.getElementById('add-edit-tab').addEventListener('click', function() {
                switchTab('add-edit');
            });
            document.getElementById('view-users-tab').addEventListener('click', function() {
                switchTab('view-users');
            });

            // Edit user button listeners
            document.querySelectorAll('.edit-user-btn').forEach(function(button) {
                button.addEventListener('click', function() {
                    window.editUser(
                        this.dataset.userId,
                        this.dataset.userType,
                        this.dataset.name,
                        this.dataset.email,
                        this.dataset.phone,
                        this.dataset.gender,
                        this.dataset.age,
                        this.dataset.status
                    );
                });
            });

            // Load initial stats
            loadInitialStats();
        });
    </script>
</body>
</html>
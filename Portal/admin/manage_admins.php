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

// Handle form submission for adding/editing admins
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : 'add';
    $admin_id = isset($_POST['admin_id']) ? intval($_POST['admin_id']) : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'active';

    if (empty($name) || empty($email) || ($action === 'add' && empty($password))) {
        $error_message = 'Please fill in all required fields.';
    } elseif ($action === 'add') {
        // Add new admin
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admins (name, email, password, status) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('ssss', $name, $email, $hashedPassword, $status);
            if ($stmt->execute()) {
                $success_message = 'Admin added successfully.';
            } else {
                $error_message = 'Failed to add admin.';
            }
            $stmt->close();
        } else {
            $error_message = 'Database error.';
        }
    } elseif ($action === 'edit' && $admin_id > 0) {
        // Update existing admin
        if (!empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admins SET name = ?, email = ?, password = ?, status = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('ssssi', $name, $email, $hashedPassword, $status, $admin_id);
                if ($stmt->execute()) {
                    $success_message = 'Admin updated successfully.';
                } else {
                    $error_message = 'Failed to update admin.';
                }
                $stmt->close();
            } else {
                $error_message = 'Database error.';
            }
        } else {
            $stmt = $conn->prepare("UPDATE admins SET name = ?, email = ?, status = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('sssi', $name, $email, $status, $admin_id);
                if ($stmt->execute()) {
                    $success_message = 'Admin updated successfully.';
                } else {
                    $error_message = 'Failed to update admin.';
                }
                $stmt->close();
            } else {
                $error_message = 'Database error.';
            }
        }
    }
}

// Handle delete
if (isset($_POST['delete_admin_id'])) {
    $delete_id = intval($_POST['delete_admin_id']);
    
    // Check if trying to delete self
    if ($delete_id == $_SESSION['admin_id']) {
        $error_message = 'Cannot delete your own account.';
    } else {
        // Check if this is the last active admin
        $result = $conn->query("SELECT COUNT(*) as count FROM admins WHERE status = 'active'");
        if ($result && $result->fetch_assoc()['count'] <= 1) {
            $error_message = 'Cannot delete the last active admin.';
        } else {
            $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $delete_id);
                if ($stmt->execute()) {
                    $success_message = 'Admin deleted successfully.';
                } else {
                    $error_message = 'Failed to delete admin.';
                }
                $stmt->close();
            }
        }
    }
}

// Fetch all admins
$admins = array();
$result = $conn->query("SELECT id, name, email, status, created_at, updated_at FROM admins ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $admins[] = $row;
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
    <title>Manage Admins - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-user-shield" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>Manage Admins</h1>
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
                    <li><a href="manage_admins.php" class="active"><i class="fas fa-user-shield"></i> Manage Admins</a></li>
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
                <div class="alert success" style="margin-bottom: 20px; padding: 14px; border-radius: 8px; border: 1px solid #27ae60; background: #eafaf1; color: #2d7a4b;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert error" style="margin-bottom: 20px; padding: 14px; border-radius: 8px; border: 1px solid #e74c3c; background: #fdecea; color: #b03a2e;">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h2>Add/Edit Admin</h2>
                    <p style="color: #666;">Add new administrators or edit existing admin accounts.</p>
                </div>
                <a href="dashboard.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>

            <form method="post" id="admin-form" style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05); margin-bottom: 30px;">
                <input type="hidden" name="action" id="form_action" value="add">
                <input type="hidden" name="admin_id" id="admin_id" value="0">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="name">Full Name</label>
                        <input type="text" name="name" id="name" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                    </div>
                    <div>
                        <label for="email">Email</label>
                        <input type="email" name="email" id="email" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                    </div>
                    <div>
                        <label for="password">Password <?php echo (isset($_POST['action']) && $_POST['action'] === 'edit') ? '(leave blank to keep current)' : '' ?></label>
                        <input type="password" name="password" id="password" <?php echo (!isset($_POST['action']) || $_POST['action'] !== 'edit') ? 'required' : '' ?> style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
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
                        Add Admin
                    </button>
                    <button type="button" id="cancel-edit-button" onclick="resetForm()" style="padding: 12px 22px; border: 1px solid #dcdcdc; border-radius: 10px; background: #fff; color: #333; cursor: pointer; display: none;">Cancel Edit</button>
                </div>
            </form>

            <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 12px;">Existing Admins</h3>
                <?php if (empty($admins)): ?>
                    <p style="color: #666;">No admins have been added yet.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background:#f8f8f8; color:#333;">
                                    <th style="padding:12px 14px; text-align:left;">Name</th>
                                    <th style="padding:12px 14px; text-align:left;">Email</th>
                                    <th style="padding:12px 14px; text-align:left;">Status</th>
                                    <th style="padding:12px 14px; text-align:left;">Created</th>
                                    <th style="padding:12px 14px; text-align:left;">Last Updated</th>
                                    <th style="padding:12px 14px; text-align:left;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($admins as $admin): ?>
                                    <tr style="border-top:1px solid #eee;">
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($admin['name']); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($admin['email']); ?></td>
                                        <td style="padding: 12px 14px;">
                                            <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; <?php echo $admin['status'] === 'active' ? 'background: #eafaf1; color: #2d7a4b;' : 'background: #fdecea; color: #b03a2e;'; ?>">
                                                <?php echo ucfirst($admin['status']); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($admin['created_at']); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($admin['updated_at'] ?: 'Never'); ?></td>
                                        <td style="padding: 12px 14px;">
                                            <button type="button" class="edit-admin-btn" data-admin-id="<?php echo $admin['id']; ?>" data-name="<?php echo htmlspecialchars($admin['name']); ?>" data-email="<?php echo htmlspecialchars($admin['email']); ?>" data-status="<?php echo htmlspecialchars($admin['status']); ?>" style="margin-right: 8px; padding: 8px 12px; border:none; border-radius:8px; background:#3498db; color:#fff; cursor:pointer;">Edit</button>
                                            <?php if ($admin['id'] != $_SESSION['admin_id']): ?>
                                                <form method="post" style="display:inline-block; margin:0;">
                                                    <input type="hidden" name="delete_admin_id" value="<?php echo $admin['id']; ?>">
                                                    <button type="submit" onclick="return confirm('Delete this admin?');" style="padding: 8px 12px; border:none; border-radius:8px; background:#e74c3c; color:#fff; cursor:pointer;">Delete</button>
                                                </form>
                                            <?php endif; ?>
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
    <script>
        window.editAdmin = function(adminId, name, email, status) {
            document.getElementById('admin_id').value = adminId;
            document.getElementById('name').value = name;
            document.getElementById('email').value = email;
            document.getElementById('password').value = '';
            document.getElementById('status').value = status;
            document.getElementById('form_action').value = 'edit';
            document.getElementById('submit-button').textContent = 'Update Admin';
            document.getElementById('cancel-edit-button').style.display = 'inline-flex';
            document.querySelector('.dashboard-content h2').textContent = 'Edit Admin';
            document.getElementById('password').required = false;
        }

        function resetForm() {
            document.getElementById('admin_id').value = '0';
            document.getElementById('name').value = '';
            document.getElementById('email').value = '';
            document.getElementById('password').value = '';
            document.getElementById('status').value = 'active';
            document.getElementById('form_action').value = 'add';
            document.getElementById('submit-button').textContent = 'Add Admin';
            document.getElementById('cancel-edit-button').style.display = 'none';
            document.querySelector('.dashboard-content h2').textContent = 'Add/Edit Admin';
            document.getElementById('password').required = true;
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.edit-admin-btn').forEach(function(button) {
                button.addEventListener('click', function() {
                    window.editAdmin(
                        this.dataset.adminId,
                        this.dataset.name,
                        this.dataset.email,
                        this.dataset.status
                    );
                });
            });
        });
    </script>
</body>
</html>
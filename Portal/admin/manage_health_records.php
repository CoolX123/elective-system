<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin/login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];
$success_message = '';
$error_message = '';

// Ensure health_records table exists
$createTableSQL = "CREATE TABLE IF NOT EXISTS health_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('resident','senior','pwd') NOT NULL,
    record_type VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    record_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    admin_id INT NULL,
    INDEX(user_id),
    INDEX(user_type),
    INDEX(record_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($createTableSQL);

$currentUserValue = '';
$currentRecordType = '';
$currentDescription = '';
$currentRecordDate = date('Y-m-d');
$currentRecordId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : 'save';
    $currentRecordId = isset($_POST['record_id']) ? intval($_POST['record_id']) : 0;
    $userValue = isset($_POST['user_value']) ? trim($_POST['user_value']) : '';
    $recordType = isset($_POST['record_type']) ? trim($_POST['record_type']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $recordDate = isset($_POST['record_date']) && $_POST['record_date'] !== '' ? $_POST['record_date'] : date('Y-m-d');

    $currentUserValue = $userValue;
    $currentRecordType = $recordType;
    $currentDescription = $description;
    $currentRecordDate = $recordDate;

    if ($action === 'delete') {
        if ($currentRecordId > 0) {
            $deleteStmt = $conn->prepare("DELETE FROM health_records WHERE id = ?");
            if ($deleteStmt) {
                $deleteStmt->bind_param('i', $currentRecordId);
                if ($deleteStmt->execute()) {
                    $success_message = 'Health record deleted successfully.';
                    $currentUserValue = $currentRecordType = $currentDescription = '';
                    $currentRecordDate = date('Y-m-d');
                    $currentRecordId = 0;
                } else {
                    $error_message = 'Unable to delete the health record.';
                }
                $deleteStmt->close();
            } else {
                $error_message = 'Unable to prepare delete statement.';
            }
        } else {
            $error_message = 'Invalid record selected for deletion.';
        }
    } else {
        if (preg_match('/^(resident|senior|pwd)_(\d+)$/', $userValue, $matches)) {
            $userType = $matches[1];
            $userId = intval($matches[2]);
        } else {
            $userType = '';
            $userId = 0;
        }

        if (!$userId || !$userType || empty($recordType) || empty($description)) {
            $error_message = 'Please select a user and fill in all health record fields.';
        } else {
            $table = '';
            switch ($userType) {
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

            $checkStmt = $conn->prepare("SELECT id FROM $table WHERE id = ? AND status = 'active'");
            if ($checkStmt) {
                $checkStmt->bind_param('i', $userId);
                $checkStmt->execute();
                $checkStmt->store_result();

                if ($checkStmt->num_rows === 1) {
                    if ($currentRecordId > 0) {
                        $updateStmt = $conn->prepare("UPDATE health_records SET user_id = ?, user_type = ?, record_type = ?, description = ?, record_date = ? WHERE id = ?");
                        if ($updateStmt) {
                            $updateStmt->bind_param('issssi', $userId, $userType, $recordType, $description, $recordDate, $currentRecordId);
                            if ($updateStmt->execute()) {
                                $success_message = 'Health record updated successfully.';
                            } else {
                                $error_message = 'Unable to update the health record. Please try again.';
                            }
                            $updateStmt->close();
                        } else {
                            $error_message = 'Unable to prepare health record update statement.';
                        }
                    } else {
                        $insertStmt = $conn->prepare("INSERT INTO health_records (user_id, user_type, record_type, description, record_date, admin_id) VALUES (?, ?, ?, ?, ?, ?)");
                        if ($insertStmt) {
                            $adminId = $_SESSION['admin_id'];
                            $insertStmt->bind_param('issssi', $userId, $userType, $recordType, $description, $recordDate, $adminId);
                            if ($insertStmt->execute()) {
                                $success_message = 'Health record saved successfully.';
                            } else {
                                $error_message = 'Unable to save health record. Please try again.';
                            }
                            $insertStmt->close();
                        } else {
                            $error_message = 'Unable to prepare health record insert statement.';
                        }
                    }
                } else {
                    $error_message = 'Selected user was not found or is inactive.';
                }
                $checkStmt->close();
            } else {
                $error_message = 'Unable to verify user details.';
            }
        }
    }
}

// Fetch active users for the select dropdown
$users = array();
$sqlUsers = "SELECT id, name, 'resident' AS type FROM residents WHERE status = 'active' UNION ALL SELECT id, name, 'senior' AS type FROM seniors WHERE status = 'active' UNION ALL SELECT id, name, 'pwd' AS type FROM pwds WHERE status = 'active' ORDER BY type, name";
$resultUsers = $conn->query($sqlUsers);
if ($resultUsers) {
    while ($row = $resultUsers->fetch_assoc()) {
        $users[] = $row;
    }
}

// Fetch existing health records
$healthRecords = array();
$sqlRecords = "SELECT hr.*, 
    COALESCE(r.name, s.name, p.name) AS user_name,
    COALESCE(r.email, s.email, p.email) AS user_email
FROM health_records hr
LEFT JOIN residents r ON hr.user_type = 'resident' AND hr.user_id = r.id
LEFT JOIN seniors s ON hr.user_type = 'senior' AND hr.user_id = s.id
LEFT JOIN pwds p ON hr.user_type = 'pwd' AND hr.user_id = p.id
ORDER BY hr.record_date DESC, hr.created_at DESC";
$resultRecords = $conn->query($sqlRecords);
if ($resultRecords) {
    while ($row = $resultRecords->fetch_assoc()) {
        $healthRecords[] = $row;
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
    <title>Manage Health Records - Admin</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div>
            <i class="fas fa-heartbeat" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>Manage Health Records</h1>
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
                    <li><a href="manage_health_records.php" class="active"><i class="fas fa-heartbeat"></i> Health Records</a></li>
                    <li><a href="../manage_appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                    <li><a href="../vaccination_records.php"><i class="fas fa-syringe"></i> Vaccinations</a></li>
                    <li><a href="../medical_history.php"><i class="fas fa-file-medical"></i> Medical History</a></li>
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
                    <h2><?php echo $currentRecordId ? 'Edit Health Record' : 'Add Health Record'; ?></h2>
                    <p style="color: #666;">Create a new health record for a registered user.</p>
                </div>
                <a href="dashboard.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>

            <form method="post" id="health-record-form" style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05); margin-bottom: 30px;">
                <input type="hidden" name="record_id" id="record_id" value="<?php echo htmlspecialchars($currentRecordId); ?>">
                <input type="hidden" name="action" id="form_action" value="save">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="user_value">User</label>
                        <select name="user_value" id="user_value" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                            <option value="">Select a user</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo htmlspecialchars($user['type'] . '_' . $user['id']); ?>" <?php echo ($currentUserValue === $user['type'] . '_' . $user['id']) ? 'selected' : ''; ?> >
                                    <?php echo htmlspecialchars(ucfirst($user['type']) . ' - ' . $user['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="record_type">Record Type</label>
                        <input type="text" name="record_type" id="record_type" value="<?php echo htmlspecialchars($currentRecordType); ?>" placeholder="Example: Blood Pressure" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label for="description">Record Details</label>
                        <textarea name="description" id="description" rows="5" placeholder="Enter the user's health record details" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;"><?php echo htmlspecialchars($currentDescription); ?></textarea>
                    </div>
                    <div>
                        <label for="record_date">Record Date</label>
                        <input type="date" name="record_date" id="record_date" value="<?php echo htmlspecialchars($currentRecordDate); ?>" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #dcdcdc;">
                    </div>
                </div>
                <div style="margin-top: 20px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                    <button type="submit" id="submit-button" style="padding: 12px 22px; border: none; border-radius: 10px; background: #27ae60; color: #fff; font-weight: 600; cursor: pointer;">
                        <?php echo $currentRecordId ? 'Update Record' : 'Save Record'; ?>
                    </button>
                    <button type="button" id="cancel-edit-button" onclick="resetForm()" style="padding: 12px 22px; border: 1px solid #dcdcdc; border-radius: 10px; background: #fff; color: #333; cursor: pointer; <?php echo $currentRecordId ? 'display: inline-flex;' : 'display: none;'; ?>">Cancel Edit</button>
                </div>
            </form>

            <div style="background: #fff; padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 12px;">Existing Health Records</h3>
                <?php if (empty($healthRecords)): ?>
                    <p style="color: #666;">No health records have been created yet.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background:#f8f8f8; color:#333;">
                                    <th style="padding:12px 14px; text-align:left;">User</th>
                                    <th style="padding:12px 14px; text-align:left;">Type</th>
                                    <th style="padding:12px 14px; text-align:left;">Record</th>
                                    <th style="padding:12px 14px; text-align:left;">Details</th>
                                    <th style="padding:12px 14px; text-align:left;">Date</th>
                                    <th style="padding:12px 14px; text-align:left;">Added</th>
                                    <th style="padding:12px 14px; text-align:left;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($healthRecords as $record): ?>
                                    <tr style="border-top:1px solid #eee;">
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($record['user_name'] ?: 'Deleted User'); ?></td>
                                        <td style="padding: 12px 14px; text-transform: capitalize;"><?php echo htmlspecialchars($record['user_type']); ?></td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($record['record_type']); ?></td>
                                        <td style="padding: 12px 14px; max-width: 320px; white-space: pre-wrap; word-break: break-word;">
                                            <?php echo nl2br(htmlspecialchars($record['description'])); ?>
                                        </td>
                                        <td style="padding: 12px 14px;"><?php echo htmlspecialchars($record['record_date']); ?></td>
                                        <td style="padding: 12px 14px;">
                                            <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($record['created_at']))); ?>
                                        </td>
                                        <td style="padding: 12px 14px;">
                                            <button type="button" class="edit-record-btn" data-record-id="<?php echo $record['id']; ?>" data-user-value="<?php echo htmlspecialchars($record['user_type'] . '_' . $record['user_id'], ENT_QUOTES); ?>" data-record-type="<?php echo htmlspecialchars($record['record_type'], ENT_QUOTES); ?>" data-description="<?php echo htmlspecialchars($record['description'], ENT_QUOTES); ?>" data-record-date="<?php echo htmlspecialchars($record['record_date'], ENT_QUOTES); ?>" style="margin-right: 8px; padding: 8px 12px; border:none; border-radius:8px; background:#3498db; color:#fff; cursor:pointer;">Edit</button>
                                            <form method="post" style="display:inline-block; margin:0;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                                                <button type="submit" onclick="return confirm('Delete this health record?');" style="padding: 8px 12px; border:none; border-radius:8px; background:#e74c3c; color:#fff; cursor:pointer;">Delete</button>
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
    </div>
    <script>
        window.editRecord = function(recordId, userValue, recordType, description, recordDate) {
            document.getElementById('record_id').value = recordId;
            document.getElementById('user_value').value = userValue;
            document.getElementById('record_type').value = recordType;
            document.getElementById('description').value = description;
            document.getElementById('record_date').value = recordDate;
            document.getElementById('form_action').value = 'save';
            document.getElementById('submit-button').textContent = 'Update Record';
            document.getElementById('cancel-edit-button').style.display = 'inline-flex';
            document.querySelector('.dashboard-content h2').textContent = 'Edit Health Record';
        }

        function resetForm() {
            document.getElementById('record_id').value = '';
            document.getElementById('user_value').value = '';
            document.getElementById('record_type').value = '';
            document.getElementById('description').value = '';
            document.getElementById('record_date').value = '<?php echo date('Y-m-d'); ?>';
            document.getElementById('form_action').value = 'save';
            document.getElementById('submit-button').textContent = 'Save Record';
            document.getElementById('cancel-edit-button').style.display = 'none';
            document.querySelector('.dashboard-content h2').textContent = 'Add Health Record';
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.edit-record-btn').forEach(function(button) {
                button.addEventListener('click', function() {
                    window.editRecord(
                        this.dataset.recordId,
                        this.dataset.userValue,
                        this.dataset.recordType,
                        this.dataset.description,
                        this.dataset.recordDate
                    );
                });
            });
        });
    </script>
</body>
</html>

<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];

// Get all users from all three tables
$residents = array();
$seniors = array();
$pwds = array();

// Fetch residents
$result = $conn->query("SELECT id, name, email, phone_number, status, 'resident' as type FROM residents ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $residents[] = $row;
    }
}

// Fetch seniors
$result = $conn->query("SELECT id, name, email, phone_number, status, 'senior' as type FROM seniors ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $seniors[] = $row;
    }
}

// Fetch PWDs
$result = $conn->query("SELECT id, name, email, phone_number, status, 'pwd' as type FROM pwds ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $pwds[] = $row;
    }
}

$conn->close();

// Get total counts
$totalResidents = count($residents);
$totalSeniors = count($seniors);
$totalPwds = count($pwds);
$totalUsers = $totalResidents + $totalSeniors + $totalPwds;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>View All Users - Admin Dashboard</title>
</head>
<body class="dashboard-container">
    <!-- Admin Header -->
    <div class="admin-header">
        <div>
            <i class="fas fa-hospital" style="font-size: 28px; margin-right: 12px;"></i>
            <h1>View All Users</h1>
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

    <!-- Main Container (with sidebar) -->
    <div class="dashboard-wrapper">
        <!-- Admin Sidebar -->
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
                    <li><a href="view_users.php" class="active"><i class="fas fa-users"></i> View All Users</a></li>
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
                    <li><a href="analytics.php"><i class="fas fa-chart-pie"></i> Analytics</a></li>
                    <li><a href="user_statistics.php"><i class="fas fa-users-chart"></i> User Statistics</a></li>
                </ul>
            </div>

            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h2>All Users in System</h2>
            <a href="admin/dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-box">
                <i class="fas fa-users"></i>
                <h3>Total Users</h3>
                <div class="count"><?php echo $totalUsers; ?></div>
            </div>
            <div class="stat-box">
                <i class="fas fa-user-friends"></i>
                <h3>Residents</h3>
                <div class="count"><?php echo $totalResidents; ?></div>
            </div>
            <div class="stat-box">
                <i class="fas fa-user-check"></i>
                <h3>Seniors</h3>
                <div class="count"><?php echo $totalSeniors; ?></div>
            </div>
            <div class="stat-box">
                <i class="fas fa-wheelchair"></i>
                <h3>PWDs</h3>
                <div class="count"><?php echo $totalPwds; ?></div>
            </div>
        </div>

        <!-- Combined Users Controls -->
        <div style="margin: 20px 0; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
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
        <div class="users-section" id="combined-users-section">
            <h3 class="section-title">
                <i class="fas fa-list"></i> Users
            </h3>
            <div class="users-table" id="combined-users-table">
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="select-all-users" onchange="toggleSelectAllUsers(this)"></th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="combined-users-body">
                        <tr><td colspan="7" style="text-align:center; padding:30px; color:#777;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

<script>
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

            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:30px; color:#777;">Loading...</td></tr>';

            fetch('../backend/get_all_users.php?' + params.toString(), {credentials: 'same-origin'})
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:30px; color:#c0392b;">Error fetching users</td></tr>';
                        return;
                    }
                    const users = data.users || [];
                    // Ensure users are sorted by name (case-insensitive)
                    users.sort((a, b) => (a.name || '').toString().localeCompare((b.name || '').toString(), undefined, { sensitivity: 'base' }));
                    window.userList = users;
                    if (users.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:30px; color:#777;">No users found</td></tr>';
                        updateSelectedUserCount();
                        return;
                    }
                    const rows = users.map(u => {
                        const statusClass = (u.status && u.status.toLowerCase() === 'active') ? 'status-active' : 'status-inactive';
                        const typeClass = (u.type && u.type.toLowerCase().includes('resident')) ? 'type-resident' : (u.type && u.type.toLowerCase().includes('senior')) ? 'type-senior' : 'type-pwd';
                        const key = `${u.type}:${u.id}`;
                        const checked = (window.selectedUsers && window.selectedUsers[key]) ? 'checked' : '';
                        return `<tr>
                            <td><input type="checkbox" class="user-select-checkbox" data-user-id="${escapeHtml(u.id)}" data-user-type="${escapeHtml(u.type)}" ${checked} onchange="toggleUserSelection(event)"></td>
                            <td>${escapeHtml(u.name)}</td>
                            <td>${escapeHtml(u.email)}</td>
                            <td>${escapeHtml(u.phone_number)}</td>
                            <td><span class="type-badge ${typeClass}">${escapeHtml(u.type)}</span></td>
                            <td><span class="status-badge ${statusClass}">${escapeHtml(u.status)}</span></td>
                            <td>
                                <button class="btn-small btn-view" onclick="openEditUserModal(${u.id})"><i class="fas fa-edit"></i> Edit</button>
                                <button class="btn-small btn-cancel" onclick="confirmDeleteUser(${u.id}, '${escapeHtml(u.type)}')"><i class="fas fa-trash"></i> Delete</button>
                            </td>
                        </tr>`;
                    }).join('');
                    tbody.innerHTML = rows;
                    updateSelectedUserCount();
                })
                .catch(err => {
                    console.error(err);
                    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:30px; color:#c0392b;">Error fetching users</td></tr>';
                });
        }

        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str).replace(/[&<>"']/g, function(m){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]); });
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
</script>

<script>
    // Initialize view after the function is defined
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof viewUsers === 'function') viewUsers();
    });
</script>

<!-- Replace Vaccine Schedule Modal -->
<div id="replaceScheduleModal" class="appointment-details-modal" style="display:none;">
    <div class="modal-content" style="max-width: 520px;">
        <div class="modal-header">
            <h2>Replace Vaccine Schedule</h2>
            <button class="modal-close" onclick="closeReplaceScheduleModal()">&times;</button>
        </div>
        <div class="modal-body" style="padding: 16px;">
            <p id="replace-schedule-info" style="margin-bottom: 16px; color: #333;"></p>
            <label for="replace-vaccine-type">Vaccine Type</label>
            <select id="replace-vaccine-type" style="width: 100%; margin-bottom:12px; padding:8px;">
                <option value="">Select Vaccine Type</option>
                <option value="COVID-19">COVID-19 Vaccine</option>
                <option value="Flu">Flu Vaccine</option>
                <option value="Hepatitis B">Hepatitis B Vaccine</option>
                <option value="Tetanus">Tetanus Vaccine</option>
                <option value="Measles">Measles Vaccine</option>
                <option value="Polio">Polio Vaccine</option>
                <option value="Other">Other</option>
            </select>
            <label for="replace-appointment-date">Appointment Date</label>
            <input type="date" id="replace-appointment-date" style="width: 100%; margin-bottom:12px; padding:8px;" />
            <label for="replace-appointment-time">Appointment Time</label>
            <input type="time" id="replace-appointment-time" style="width: 100%; margin-bottom:12px; padding:8px;" />
            <label for="replace-notes">Notes</label>
            <textarea id="replace-notes" style="width: 100%; margin-bottom:12px; padding:8px; min-height:100px;" placeholder="Optional notes for the replacement schedule..."></textarea>
            <button id="submit-replace-schedule" style="background:#2a9d8f; color:#fff; border:none; padding:10px 14px; border-radius:6px; cursor:pointer; width:100%;">Save Replacement Schedule</button>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div id="userModal" class="appointment-details-modal" style="display:none;">
    <div class="modal-content" style="max-width: 480px;">
        <div class="modal-header">
            <h2>Edit User</h2>
            <button class="modal-close" onclick="closeUserModal()">&times;</button>
        </div>
        <div class="modal-body" style="padding: 16px;">
            <input type="hidden" id="edit-user-id">
            <label>Name</label>
            <input type="text" id="edit-user-name" style="width: 100%; margin-bottom:8px; padding:8px;" />
            <label>Email</label>
            <input type="email" id="edit-user-email" style="width: 100%; margin-bottom:8px; padding:8px;" />
            <label>Phone</label>
            <input type="text" id="edit-user-phone" style="width: 100%; margin-bottom:8px; padding:8px;" />
            <label>Status</label>
            <select id="edit-user-status" style="width: 100%; margin-bottom:12px; padding:8px;">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <button id="save-user-btn" style="background:#2a9d8f; color:#fff; border:none;padding:10px 14px; border-radius:6px;cursor:pointer;">Save changes</button>
        </div>
    </div>
</div>

<script src="../public/js/view_users.js">
</script>

</body>
</html>

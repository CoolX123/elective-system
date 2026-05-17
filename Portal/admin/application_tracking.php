<?php
session_name('admin_session');
session_start();
require_once '../backend/dashboard_backend.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? 'Administrator';

require_once '../config/db_connection.php';

$result = $conn->query("SELECT COUNT(*) as total FROM benefit_applications");
$total = $result->fetch_assoc()['total'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM benefit_applications WHERE status = 'pending'");
$pending = $result->fetch_assoc()['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM benefit_applications WHERE status = 'approved'");
$approved = $result->fetch_assoc()['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM benefit_applications WHERE status = 'rejected'");
$rejected = $result->fetch_assoc()['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM benefit_applications WHERE status = 'completed'");
$completed = $result->fetch_assoc()['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Application Tracking - Admin</title>
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: 700;
            color: #333;
        }

        .stat-card .label {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }

        .stat-card.pending { border-left: 4px solid #ffc107; }
        .stat-card.approved { border-left: 4px solid #27ae60; }
        .stat-card.rejected { border-left: 4px solid #e74c3c; }
        .stat-card.completed { border-left: 4px solid #3498db; }
        .stat-card.total { border-left: 4px solid #0047AB; }

        .filter-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-bar select, .filter-bar input {
            padding: 10px 14px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        .filter-bar input[type="search"] {
            min-width: 250px;
        }

        .add-btn {
            background: #0047AB;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .add-btn:hover {
            background: #003580;
        }

        .applications-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .applications-table th,
        .applications-table td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }

        .applications-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            font-size: 13px;
            text-transform: uppercase;
        }

        .applications-table tr:hover {
            background: #f8f9fa;
        }

        .applications-table tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-badge.approved {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .status-badge.completed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .user-type-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .user-type-badge.pwd {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .user-type-badge.senior {
            background: #fff3e0;
            color: #e65100;
        }

        .user-type-badge.regular {
            background: #e3f2fd;
            color: #1565c0;
        }

        .user-type-badge.all {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .action-btns {
            display: flex;
            gap: 6px;
        }

        .action-btns button {
            padding: 6px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.2s;
        }

        .action-btns .view-btn {
            background: #0047AB;
            color: white;
        }

        .action-btns .approve-btn {
            background: #27ae60;
            color: white;
        }

        .action-btns .reject-btn {
            background: #e74c3c;
            color: white;
        }

        .action-btns .delete-btn {
            background: #6c757d;
            color: white;
        }

        .action-btns button:hover {
            opacity: 0.85;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 8px;
            padding: 30px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            margin: 0;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #999;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #333;
        }

        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: inherit;
            box-sizing: border-box;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .form-actions button {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary {
            background: #0047AB;
            color: white;
        }

        .btn-secondary {
            background: #ddd;
            color: #333;
        }

        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 12px 24px;
            border-radius: 6px;
            color: white;
            font-weight: 500;
            z-index: 9999;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .toast.success { background: #27ae60; }
        .toast.error { background: #e74c3c; }
        .toast.show { opacity: 1; }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 64px;
            color: #ddd;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            margin: 0 0 10px;
            color: #333;
        }

        .empty-state p {
            margin: 0;
        }

        .detail-row {
            display: flex;
            border-bottom: 1px solid #f0f0f0;
            padding: 10px 0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            width: 140px;
            color: #666;
        }

        .detail-value {
            flex: 1;
        }
    </style>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-file-alt" style="font-size: 24px;"></i>
            <h1>Application Tracking</h1>
        </div>
        <div class="user-info">
            <div style="text-align: right;">
                <p class="admin-name"><?php echo htmlspecialchars($admin_name); ?></p>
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
                <div class="sidebar-section-title">Benefits</div>
                <ul class="sidebar-menu">
                    <li><a href="benefits_management.php"><i class="fas fa-gift"></i> Benefits Management</a></li>
                    <li><a href="application_tracking.php" class="active"><i class="fas fa-file-alt"></i> Applications</a></li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-section-title">Reports</div>
                <ul class="sidebar-menu">
                    <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Generate Reports</a></li>
                    <li><a href="analytics.php"><i class="fas fa-chart-pie"></i> Analytics</a></li>
                </ul>
            </div>

            <div class="sidebar-footer">
                <a href="../backend/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <div class="dashboard-content">
            <h2 class="dashboard-title">Benefit Applications</h2>
            <p style="color: #666; margin-bottom: 20px;">Track and manage health benefit applications from residents</p>

            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="number"><?php echo $total; ?></div>
                    <div class="label">Total Applications</div>
                </div>
                <div class="stat-card pending">
                    <div class="number"><?php echo $pending; ?></div>
                    <div class="label">Pending</div>
                </div>
                <div class="stat-card approved">
                    <div class="number"><?php echo $approved; ?></div>
                    <div class="label">Approved</div>
                </div>
                <div class="stat-card rejected">
                    <div class="number"><?php echo $rejected; ?></div>
                    <div class="label">Rejected</div>
                </div>
                <div class="stat-card completed">
                    <div class="number"><?php echo $completed; ?></div>
                    <div class="label">Completed</div>
                </div>
            </div>

            <div class="filter-bar">
                <select id="statusFilter" onchange="loadApplications()">
                    <option value="all">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="completed">Completed</option>
                </select>
                <input type="search" id="searchInput" placeholder="Search by name or benefit..." oninput="filterTable()">
                <button class="add-btn" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> New Application
                </button>
            </div>

            <div id="applicationsContainer">
                <table class="applications-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Applicant</th>
                            <th>Benefit</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="applicationsTableBody">
                    </tbody>
                </table>
                <div class="empty-state" id="emptyState" style="display: none;">
                    <i class="fas fa-inbox"></i>
                    <h3>No applications found</h3>
                    <p>Start by creating a new application</p>
                </div>
            </div>
        </div>
    </div>

    <div class="modal" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">New Application</h2>
                <button class="modal-close" onclick="closeAddModal()">&times;</button>
            </div>
            <form id="applicationForm">
                <div class="form-group">
                    <label for="userSelect">Select User *</label>
                    <select id="userSelect" required>
                        <option value="">Loading users...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="benefitSelect">Select Benefit *</label>
                    <select id="benefitSelect" required>
                        <option value="">Loading benefits...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="appNotes">Notes</label>
                    <textarea id="appNotes" placeholder="Optional notes about this application"></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Submit Application</button>
                    <button type="button" class="btn-secondary" onclick="closeAddModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="viewModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Application Details</h2>
                <button class="modal-close" onclick="closeViewModal()">&times;</button>
            </div>
            <div id="appDetails"></div>
        </div>
    </div>

    <div class="modal" id="statusModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Application Status</h2>
                <button class="modal-close" onclick="closeStatusModal()">&times;</button>
            </div>
            <form id="statusForm">
                <input type="hidden" id="statusAppId">
                <div class="form-group">
                    <label for="newStatus">New Status</label>
                    <select id="newStatus" required>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="statusNotes">Notes</label>
                    <textarea id="statusNotes" placeholder="Add notes about this status change"></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Update Status</button>
                    <button type="button" class="btn-secondary" onclick="closeStatusModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast" id="toast"></div>

    <script>
        let applications = [];
        let users = [];
        let benefits = [];
        let currentAppId = null;

        function formatDate(dateStr) {
            if (!dateStr) return 'N/A';
            const date = new Date(dateStr);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }

        function loadApplications() {
            const status = document.getElementById('statusFilter').value;
            
            fetch(`../backend/applications_api.php?action=get_all&status=${status}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        applications = data.applications;
                        renderTable();
                    }
                })
                .catch(err => console.error(err));
        }

        function renderTable() {
            const tbody = document.getElementById('applicationsTableBody');
            const emptyState = document.getElementById('emptyState');

            if (applications.length === 0) {
                tbody.innerHTML = '';
                emptyState.style.display = 'block';
                document.querySelector('.applications-table').style.display = 'none';
                return;
            }

            emptyState.style.display = 'none';
            document.querySelector('.applications-table').style.display = 'table';

            tbody.innerHTML = applications.map(app => `
                <tr>
                    <td>#${app.application_id}</td>
                    <td>
                        <strong>${app.user_name}</strong><br>
                        <small style="color: #666;">${app.user_email}</small><br>
                        <span class="user-type-badge ${app.user_type}">${app.user_type}</span>
                    </td>
                    <td>
                        <strong>${app.benefit_name}</strong><br>
                        <small style="color: #666;">${app.benefit_type === 'all' ? 'All Users' : app.benefit_type.toUpperCase()}</small>
                    </td>
                    <td>${formatDate(app.application_date)}</td>
                    <td><span class="status-badge ${app.status}">${app.status.charAt(0).toUpperCase() + app.status.slice(1)}</span></td>
                    <td>
                        <div class="action-btns">
                            <button class="view-btn" onclick="viewApplication(${app.application_id})"><i class="fas fa-eye"></i></button>
                            <button class="approve-btn" onclick="openStatusModal(${app.application_id})"><i class="fas fa-edit"></i></button>
                            <button class="delete-btn" onclick="deleteApplication(${app.application_id})"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function filterTable() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const filtered = applications.filter(app => 
                app.user_name.toLowerCase().includes(query) ||
                app.benefit_name.toLowerCase().includes(query) ||
                app.user_email.toLowerCase().includes(query)
            );
            
            const originalApps = applications;
            applications = filtered;
            renderTable();
            applications = originalApps;
        }

        function loadUsersAndBenefits() {
            Promise.all([
                fetch('../backend/applications_api.php?action=get_users').then(r => r.json()),
                fetch('../backend/applications_api.php?action=get_benefits').then(r => r.json())
            ]).then(([userData, benefitData]) => {
                if (userData.success) users = userData.users;
                if (benefitData.success) benefits = benefitData.benefits;

                const userSelect = document.getElementById('userSelect');
                userSelect.innerHTML = '<option value="">Select User</option>' +
                    users.map(u => `<option value="${u.id}">${u.full_name} (${u.user_type})</option>`).join('');

                const benefitSelect = document.getElementById('benefitSelect');
                benefitSelect.innerHTML = '<option value="">Select Benefit</option>' +
                    benefits.map(b => `<option value="${b.benefit_id}">${b.benefit_name}</option>`).join('');
            });
        }

        function openAddModal() {
            loadUsersAndBenefits();
            document.getElementById('applicationForm').reset();
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function viewApplication(id) {
            const app = applications.find(a => a.application_id == id);
            if (!app) return;

            document.getElementById('appDetails').innerHTML = `
                <div class="detail-row">
                    <div class="detail-label">Application ID</div>
                    <div class="detail-value">#${app.application_id}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Applicant</div>
                    <div class="detail-value">${app.user_name}<br><small>${app.user_email}</small></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">User Type</div>
                    <div class="detail-value"><span class="user-type-badge ${app.user_type}">${app.user_type}</span></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Benefit</div>
                    <div class="detail-value">${app.benefit_name}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Application Date</div>
                    <div class="detail-value">${formatDate(app.application_date)}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Status</div>
                    <div class="detail-value"><span class="status-badge ${app.status}">${app.status.charAt(0).toUpperCase() + app.status.slice(1)}</span></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Notes</div>
                    <div class="detail-value">${app.notes || 'No notes'}</div>
                </div>
            `;
            document.getElementById('viewModal').classList.add('active');
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('active');
        }

        function openStatusModal(id) {
            currentAppId = id;
            const app = applications.find(a => a.application_id == id);
            document.getElementById('statusAppId').value = id;
            document.getElementById('newStatus').value = app?.status || 'pending';
            document.getElementById('statusNotes').value = app?.notes || '';
            document.getElementById('statusModal').classList.add('active');
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.remove('active');
            currentAppId = null;
        }

        function deleteApplication(id) {
            if (!confirm('Are you sure you want to delete this application?')) return;

            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('application_id', id);

            fetch('../backend/applications_api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('Application deleted successfully', 'success');
                    loadApplications();
                    updateStats();
                } else {
                    showToast('Error deleting application', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Error deleting application', 'error');
            });
        }

        function updateStats() {
            fetch('../backend/applications_api.php?action=get_stats')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.querySelector('.stat-card.total .number').textContent = data.stats.total;
                        document.querySelector('.stat-card.pending .number').textContent = data.stats.pending;
                        document.querySelector('.stat-card.approved .number').textContent = data.stats.approved;
                        document.querySelector('.stat-card.rejected .number').textContent = data.stats.rejected;
                        document.querySelector('.stat-card.completed .number').textContent = data.stats.completed;
                    }
                });
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `toast ${type} show`;
            setTimeout(() => toast.classList.remove('show'), 3000);
        }

        document.getElementById('applicationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('action', 'create');
            formData.append('user_id', document.getElementById('userSelect').value);
            formData.append('benefit_id', document.getElementById('benefitSelect').value);
            formData.append('notes', document.getElementById('appNotes').value);

            fetch('../backend/applications_api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('Application created successfully', 'success');
                    closeAddModal();
                    loadApplications();
                    updateStats();
                } else {
                    showToast(data.message || 'Error creating application', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Error creating application', 'error');
            });
        });

        document.getElementById('statusForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('application_id', document.getElementById('statusAppId').value);
            formData.append('status', document.getElementById('newStatus').value);
            formData.append('notes', document.getElementById('statusNotes').value);

            fetch('../backend/applications_api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('Status updated successfully', 'success');
                    closeStatusModal();
                    loadApplications();
                    updateStats();
                } else {
                    showToast(data.message || 'Error updating status', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Error updating status', 'error');
            });
        });

        document.getElementById('addModal').addEventListener('click', function(e) {
            if (e.target === this) closeAddModal();
        });

        document.getElementById('viewModal').addEventListener('click', function(e) {
            if (e.target === this) closeViewModal();
        });

        document.getElementById('statusModal').addEventListener('click', function(e) {
            if (e.target === this) closeStatusModal();
        });

        loadApplications();
    </script>
</body>
</html>
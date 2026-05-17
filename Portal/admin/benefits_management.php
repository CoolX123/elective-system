<?php
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? 'Administrator';
$admin_id = $_SESSION['admin_id'];

require_once '../config/db_connection.php';
require_once '../backend/benefits_manager.php';

$benefits_manager = new BenefitsManager($conn);
$all_benefits = $benefits_manager->getAllBenefits('all');
$stats = $benefits_manager->getBenefitStats();

$conn_query = $conn->query("SELECT COUNT(*) as count FROM health_benefits WHERE status = 'active'");
$stats['available'] = $conn_query->fetch_assoc()['count'] ?? 0;

$conn_query = $conn->query("SELECT COUNT(*) as count FROM health_benefits WHERE status = 'inactive'");
$stats['unavailable'] = $conn_query->fetch_assoc()['count'] ?? 0;

$stats['total'] = $stats['available'] + $stats['unavailable'];

$benefits_json = json_encode($all_benefits);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../public/css/benefits_management.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Benefits Management - Admin Portal</title>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-gift header-icon"></i>
            <h1>Benefits Management</h1>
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
                    <li><a href="benefits_management.php" class="active"><i class="fas fa-gift"></i> Benefits Management</a></li>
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
            <h2 class="dashboard-title">Health Benefits Management</h2>
            <p style="color: #666; margin-bottom: 20px;">Manage available health benefits for residents, seniors, and PWD members</p>

            <button class="add-benefit-btn" onclick="openAddBenefitModal()">
                <i class="fas fa-plus"></i> Add New Benefit
            </button>

            <div class="filter-controls">
                <select id="typeFilter" onchange="filterBenefits()">
                    <option value="all">All Benefits</option>
                    <option value="all_users">For All Users</option>
                    <option value="pwd">PWD Only</option>
                    <option value="senior">Senior Citizen</option>
                    <option value="regular">Regular Users</option>
                </select>
                <select id="statusFilter" onchange="filterBenefits()">
                    <option value="all">All Status</option>
                    <option value="active">Available</option>
                    <option value="inactive">Unavailable</option>
                </select>
            </div>

            <div class="benefits-container" id="benefitsContainer">
            </div>

            <div class="management-section">
                <h2><i class="fas fa-chart-pie" style="margin-right: 12px; color: #0047AB;"></i>Benefits Summary</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 15px;">
                    <div style="background: linear-gradient(135deg, #0047AB 0%, #003580 100%); color: white; padding: 20px; border-radius: 8px; text-align: center;">
                        <div style="font-size: 28px; font-weight: 700;" id="totalCount"><?php echo $stats['total']; ?></div>
                        <div style="font-size: 14px; margin-top: 8px;">Total Benefits</div>
                    </div>
                    <div style="background: linear-gradient(135deg, #27ae60 0%, #229954 100%); color: white; padding: 20px; border-radius: 8px; text-align: center;">
                        <div style="font-size: 28px; font-weight: 700;" id="availableCount"><?php echo $stats['available']; ?></div>
                        <div style="font-size: 14px; margin-top: 8px;">Available</div>
                    </div>
                    <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; padding: 20px; border-radius: 8px; text-align: center;">
                        <div style="font-size: 28px; font-weight: 700;" id="unavailableCount"><?php echo $stats['unavailable']; ?></div>
                        <div style="font-size: 14px; margin-top: 8px;">Unavailable</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal" id="benefitModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Benefit</h2>
                <button class="modal-close" onclick="closeBenefitModal()">&times;</button>
            </div>
            <form id="benefitForm">
                <input type="hidden" id="benefitId" value="">
                <div class="form-group">
                    <label for="benefitName">Benefit Name *</label>
                    <input type="text" id="benefitName" required placeholder="e.g., Annual Health Checkup">
                </div>
                <div class="form-group">
                    <label for="benefitDescription">Description *</label>
                    <textarea id="benefitDescription" required placeholder="Describe the benefit and what it includes"></textarea>
                </div>
                <div class="form-group">
                    <label for="benefitType">Target Group *</label>
                    <select id="benefitType" required>
                        <option value="">Select Target Group</option>
                        <option value="all">For All Users</option>
                        <option value="pwd">PWD Only</option>
                        <option value="senior">Senior Citizen</option>
                        <option value="regular">Regular Users</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="validFrom">Valid From</label>
                    <input type="date" id="validFrom">
                </div>
                <div class="form-group">
                    <label for="validTo">Valid Until</label>
                    <input type="date" id="validTo">
                </div>
                <div class="form-actions">
                    <button type="submit" class="form-submit">Save Benefit</button>
                    <button type="button" class="form-cancel" onclick="closeBenefitModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast" id="toast"></div>

    <script>
        const benefitsData = <?php echo $benefits_json; ?>;
        let currentBenefits = [...benefitsData];

        function getTypeLabel(type) {
            const labels = {
                'all': 'For All Users',
                'pwd': 'PWD Only',
                'senior': 'Senior Citizen',
                'regular': 'Regular Users'
            };
            return labels[type] || type;
        }

        function getTypeClass(type) {
            return type;
        }

        function formatDate(dateStr) {
            if (!dateStr) return 'No expiry';
            const date = new Date(dateStr);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }

        function renderBenefits(benefits) {
            const container = document.getElementById('benefitsContainer');
            
            if (benefits.length === 0) {
                container.innerHTML = `
                    <div class="no-benefits" style="grid-column: 1/-1;">
                        <i class="fas fa-gift"></i>
                        <h3>No benefits found</h3>
                        <p>Add a new benefit to get started</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = benefits.map(benefit => `
                <div class="benefit-card" data-id="${benefit.benefit_id}" data-type="${benefit.benefit_type}" data-status="${benefit.status}">
                    <span class="benefit-type ${getTypeClass(benefit.benefit_type)}">${getTypeLabel(benefit.benefit_type)}</span>
                    <h3>${benefit.benefit_name}</h3>
                    <p>${benefit.description}</p>
                    <span class="benefit-status-badge ${benefit.status === 'active' ? 'status-available' : 'status-unavailable'}">
                        ${benefit.status === 'active' ? '✓ Available' : '✗ Unavailable'}
                    </span>
                    <div class="benefit-dates">
                        Valid: ${formatDate(benefit.valid_from)} - ${formatDate(benefit.valid_to)}
                    </div>
                    <div class="benefit-actions">
                        <button class="btn-edit" onclick="editBenefit(${benefit.benefit_id})"><i class="fas fa-edit"></i> Edit</button>
                        <button class="btn-toggle" onclick="toggleStatus(${benefit.benefit_id}, '${benefit.status}')"><i class="fas fa-toggle-${benefit.status === 'active' ? 'on' : 'off'}"></i> Toggle</button>
                        <button class="btn-delete" onclick="deleteBenefit(${benefit.benefit_id})"><i class="fas fa-trash"></i> Delete</button>
                    </div>
                </div>
            `).join('');
        }

        function filterBenefits() {
            const typeFilter = document.getElementById('typeFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;

            let filtered = currentBenefits.filter(benefit => {
                const matchesType = typeFilter === 'all' || typeFilter === 'all_users' || benefit.benefit_type === typeFilter;
                const matchesStatus = statusFilter === 'all' || benefit.status === statusFilter;
                return matchesType && matchesStatus;
            });

            renderBenefits(filtered);
        }

        function openAddBenefitModal() {
            document.getElementById('modalTitle').textContent = 'Add New Benefit';
            document.getElementById('benefitForm').reset();
            document.getElementById('benefitId').value = '';
            document.getElementById('benefitModal').classList.add('active');
        }

        function closeBenefitModal() {
            document.getElementById('benefitModal').classList.remove('active');
        }

        function editBenefit(id) {
            const benefit = currentBenefits.find(b => b.benefit_id == id);
            if (!benefit) return;

            document.getElementById('modalTitle').textContent = 'Edit Benefit';
            document.getElementById('benefitId').value = benefit.benefit_id;
            document.getElementById('benefitName').value = benefit.benefit_name;
            document.getElementById('benefitDescription').value = benefit.description;
            document.getElementById('benefitType').value = benefit.benefit_type;
            document.getElementById('validFrom').value = benefit.valid_from || '';
            document.getElementById('validTo').value = benefit.valid_to || '';
            document.getElementById('benefitModal').classList.add('active');
        }

        function toggleStatus(id, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
            
            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('benefit_id', id);
            formData.append('status', newStatus);

            fetch('../backend/benefits_api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const benefit = currentBenefits.find(b => b.benefit_id == id);
                    if (benefit) {
                        benefit.status = newStatus;
                    }
                    filterBenefits();
                    updateStats();
                    showToast('Status updated successfully', 'success');
                } else {
                    showToast('Error updating status', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Error updating status', 'error');
            });
        }

        function deleteBenefit(id) {
            if (!confirm('Are you sure you want to delete this benefit?')) return;

            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('benefit_id', id);

            fetch('../backend/benefits_api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    currentBenefits = currentBenefits.filter(b => b.benefit_id != id);
                    filterBenefits();
                    updateStats();
                    showToast('Benefit deleted successfully', 'success');
                } else {
                    showToast('Error deleting benefit', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Error deleting benefit', 'error');
            });
        }

        function updateStats() {
            const total = currentBenefits.length;
            const available = currentBenefits.filter(b => b.status === 'active').length;
            const unavailable = total - available;

            document.getElementById('totalCount').textContent = total;
            document.getElementById('availableCount').textContent = available;
            document.getElementById('unavailableCount').textContent = unavailable;
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `toast ${type} show`;
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        document.getElementById('benefitForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const benefitId = document.getElementById('benefitId').value;
            const isEdit = benefitId !== '';

            const formData = new FormData();
            formData.append('benefit_name', document.getElementById('benefitName').value);
            formData.append('benefit_type', document.getElementById('benefitType').value);
            formData.append('description', document.getElementById('benefitDescription').value);
            formData.append('valid_from', document.getElementById('validFrom').value);
            formData.append('valid_to', document.getElementById('validTo').value);

            if (isEdit) {
                formData.append('action', 'update');
                formData.append('benefit_id', benefitId);
                formData.append('status', 'active');
            } else {
                formData.append('action', 'add');
            }

            fetch('../backend/benefits_api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (isEdit) {
                        const idx = currentBenefits.findIndex(b => b.benefit_id == benefitId);
                        if (idx !== -1) {
                            currentBenefits[idx] = {
                                ...currentBenefits[idx],
                                benefit_name: document.getElementById('benefitName').value,
                                benefit_type: document.getElementById('benefitType').value,
                                description: document.getElementById('benefitDescription').value,
                                valid_from: document.getElementById('validFrom').value,
                                valid_to: document.getElementById('validTo').value
                            };
                        }
                        showToast('Benefit updated successfully', 'success');
                    } else {
                        currentBenefits.push({
                            benefit_id: data.id,
                            benefit_name: document.getElementById('benefitName').value,
                            benefit_type: document.getElementById('benefitType').value,
                            description: document.getElementById('benefitDescription').value,
                            valid_from: document.getElementById('validFrom').value,
                            valid_to: document.getElementById('validTo').value,
                            status: 'active'
                        });
                        showToast('Benefit added successfully', 'success');
                    }
                    filterBenefits();
                    updateStats();
                    closeBenefitModal();
                } else {
                    showToast(data.message || 'Error saving benefit', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Error saving benefit', 'error');
            });
        });

        document.getElementById('benefitModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeBenefitModal();
            }
        });

        renderBenefits(currentBenefits);
    </script>
</body>
</html>
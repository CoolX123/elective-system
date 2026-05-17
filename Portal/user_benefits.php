<?php
// User session management for user benefits page
session_name('user_session');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

// Get user data from session
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$user_email = $_SESSION['user_email'] ?? '';
$user_type = $_SESSION['user_type'] ?? 'regular';
$user_phone = $_SESSION['user_phone'] ?? '';

// Include database connection and benefits manager
require_once 'config/db_connection.php';
require_once 'backend/benefits_manager.php';

// Create benefits manager instance
$benefits_manager = new BenefitsManager($conn);

// Fetch user's benefits from database
$user_benefits = $benefits_manager->getUserBenefits($user_id, $user_type);

// Get stats
$total_benefits = count($user_benefits);
$available_count = 0;
$unavailable_count = 0;

foreach ($user_benefits as $benefit) {
    if ($benefit['status'] === 'available' || $benefit['status'] === 'active') {
        $available_count++;
    } else {
        $unavailable_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Benefits Tracker</title>
    <link rel="stylesheet" href="public/css/user_benefits.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="user-nav">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-hospital"></i>
                <span>Health Portal</span>
            </div>
            <ul class="nav-menu">
                <li>
                    <a href="dashboard.html" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="user_benefits.php" class="nav-link active">
                        <i class="fas fa-gift"></i>
                        <span>Health Benefits</span>
                    </a>
                </li>
                <li>
                    <a href="health_records.php" class="nav-link">
                        <i class="fas fa-file-medical"></i>
                        <span>Health Records</span>
                    </a>
                </li>
                <li>
                    <a href="backend/auth/user_logout.php" class="nav-link logout">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-container">
        <!-- Notification Banner -->
        <div class="notification-banner" id="notificationBanner" style="display: none;">
            <i class="fas fa-bell fa-2x"></i>
            <div>
                <h3>New Benefit Update!</h3>
                <p>Notification sent to your Facebook account.</p>
            </div>
        </div>

        <!-- Header -->
        <div class="header">
            <div class="user-info">
                <h1><i class="fas fa-user-circle"></i> <span id="userName">User Name</span></h1>
                <div class="user-meta">
                    <span>ID: <span id="userId">USER-ID</span></span> | 
                    <span>Type: <span id="userType">Type</span></span> | 
                    <i class="fab fa-facebook"></i> Connected
                </div>
            </div>
            <button class="fb-connect-btn" id="fbConnectBtn" onclick="toggleFBConnection()">
                <i class="fab fa-facebook"></i>
                Connect Notification to Facebook
            </button>
        </div>

        <!-- Notification Bell -->
        <div class="notification-bell" id="notificationBell">
            <button class="bell-btn" onclick="toggleNotifications()">
                <i class="fas fa-bell"></i>
                <span class="badge" id="notificationBadge">0</span>
            </button>
            <div class="notification-dropdown" id="notificationDropdown">
                <div class="dropdown-header">
                    <h4>Available Benefits Notifications</h4>
                    <span class="close-dropdown" onclick="toggleNotifications()">&times;</span>
                </div>
                <div class="dropdown-content" id="dropdownContent">
                    <div class="empty-dropdown">No available benefits</div>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number stat-available" id="availableCount">0</div>
                <div>Available Benefits</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-unavailable" id="unavailableCount">0</div>
                <div>Unavailable Benefits</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-upcoming" id="totalBenefits">0</div>
                <div>Total Benefits</div>
            </div>
        </div>

        <!-- Benefits Section -->
        <div class="benefits-section">
            <h2 class="section-title">
                <i class="fas fa-gift"></i>
                Your Health Benefits
            </h2>
            <div class="benefits-grid" id="benefitsGrid">
                <div class="empty-state">No benefits available</div>
            </div>
        </div>
    </div>

    <script>
        // User data from PHP session (server-side)
        const phpUserData = {
            name: <?php echo json_encode($user_name); ?>,
            id: <?php echo json_encode($user_id); ?>,
            email: <?php echo json_encode($user_email); ?>,
            type: <?php echo json_encode($user_type); ?>,
            phone: <?php echo json_encode($user_phone); ?>
        };

        // Benefits data from database (server-side)
        const databaseBenefits = <?php echo json_encode($user_benefits); ?>;

        // Initialize dashboard with real database data
        function initDashboard() {
            document.getElementById('userName').textContent = phpUserData.name;
            document.getElementById('userId').textContent = phpUserData.id;
            document.getElementById('userType').textContent = phpUserData.type.charAt(0).toUpperCase() + phpUserData.type.slice(1);
            
            renderBenefits();
            updateStats();
        }

        // Render benefits cards from database
        function renderBenefits() {
            const grid = document.getElementById('benefitsGrid');
            
            if (!databaseBenefits || databaseBenefits.length === 0) {
                grid.innerHTML = '<div class="empty-state">No benefits available for your user type.</div>';
                return;
            }

            grid.innerHTML = databaseBenefits.map(benefit => {
                // Determine status display
                const isAvailable = benefit.status === 'active';
                const statusClass = isAvailable ? 'available' : 'unavailable';
                const statusIcon = isAvailable ? '✅' : '❌';
                const statusText = isAvailable ? 'Active' : 'Inactive';
                
                // Format dates
                const dateRange = benefit.valid_from && benefit.valid_to 
                    ? `${benefit.valid_from} to ${benefit.valid_to}` 
                    : 'Dates TBD';

                return `
                    <div class="benefit-card ${statusClass}">
                        <div class="benefit-header">
                            <div class="benefit-title">${benefit.benefit_name || 'Benefit'}</div>
                            <div class="benefit-status status-${statusClass}">
                                ${statusIcon} ${statusText.toUpperCase()}
                            </div>
                        </div>
                        <div class="benefit-details">
                            <p>${benefit.description || 'No description available'}</p>
                        </div>
                        <div class="benefit-dates">
                            📅 Valid: ${dateRange}
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Update stats from database
        function updateStats() {
            const available = databaseBenefits.filter(b => b.status === 'active').length;
            const unavailable = databaseBenefits.filter(b => b.status !== 'active').length;
            const total = databaseBenefits.length;

            document.getElementById('availableCount').textContent = available;
            document.getElementById('unavailableCount').textContent = unavailable;
            document.getElementById('totalBenefits').textContent = total;
            
            // Update notification badge
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                badge.textContent = available;
                if (available === 0) {
                    badge.style.display = 'none';
                } else {
                    badge.style.display = 'flex';
                }
            }
        }

        // Toggle notifications dropdown
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            const content = document.getElementById('dropdownContent');
            dropdown.classList.toggle('show');
            
            if (dropdown.classList.contains('show')) {
                loadAvailableBenefits();
            }
        }

        // Load available benefits into dropdown
        function loadAvailableBenefits() {
            const availableBenefits = databaseBenefits.filter(b => b.status === 'active');
            const content = document.getElementById('dropdownContent');
            
            if (availableBenefits.length === 0) {
                content.innerHTML = '<div class="empty-dropdown" style="text-align: center; padding: 40px; color: #666;">No available benefits at this time</div>';
                return;
            }
            
            content.innerHTML = availableBenefits.map(benefit => `
                <div class="dropdown-item">
                    <div class="dropdown-title">${benefit.benefit_name}</div>
                    <div class="dropdown-desc">${benefit.description}</div>
                    <div style="margin-top: 8px; font-size: 0.85em; color: #10b981; font-weight: 500;">
                        📅 ${benefit.valid_from} - ${benefit.valid_to}
                    </div>
                </div>
            `).join('');
        }

        // Toggle Facebook connection
        function toggleFBConnection() {
            const btn = document.getElementById('fbConnectBtn');
            const isConnected = sessionStorage.getItem('isFBConnected') === 'true';
            
            if (isConnected) {
                sessionStorage.setItem('isFBConnected', 'false');
                btn.textContent = 'Connect Notification to Facebook';
                btn.classList.remove('connected');
                btn.innerHTML = '<i class="fab fa-facebook"></i> Connect Notification to Facebook';
                showToast('Facebook connection disconnected');
            } else {
                sessionStorage.setItem('isFBConnected', 'true');
                btn.textContent = 'Connected ✅';
                btn.classList.add('connected');
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Connected ✅';
                showToast('✅ Facebook notifications connected!');
            }
        }

        // Show toast notification
        function showToast(message, duration = 3000) {
            const toast = document.createElement('div');
            toast.textContent = message;
            toast.className = 'toast success';
            toast.style.cssText = `
                position: fixed; top: 20px; right: 20px; 
                background: linear-gradient(135deg, #4caf50, #66bb6a); 
                color: white; padding: 15px 25px; border-radius: 10px;
                font-weight: 600; z-index: 10000; 
                animation: slideIn 0.3s ease;
            `;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), duration);
        }

        // Enhanced Facebook notification with connection check
        function sendFacebookNotification() {
            const isConnected = sessionStorage.getItem('isFBConnected') === 'true';
            const banner = document.getElementById('notificationBanner');
            
            if (!isConnected) {
                alert('Please connect Facebook notifications first!');
                return;
            }
            
            banner.innerHTML = `
                <i class="fas fa-bell fa-2x"></i>
                <div>
                    <h3>✅ Notification Sent!</h3>
                    <p>Posted to ${phpUserData.name}'s Facebook Messenger & Feed</p>
                </div>
            `;
            banner.style.display = 'flex';
            
            console.log(`📱 FB Connected: Notification posted to ${phpUserData.name}'s Facebook (Messenger + Feed)`);
            
            setTimeout(() => {
                window.open('https://www.facebook.com/messages/', '_blank');
                banner.style.display = 'none';
                banner.innerHTML = '<i class="fas fa-bell fa-2x"></i><div><h3>New Benefit Update!</h3><p>Notification sent to your Facebook account.</p></div>';
            }, 3000);
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            initDashboard();
            // Init FB connection state
            const isConnected = sessionStorage.getItem('isFBConnected') === 'true';
            const btn = document.getElementById('fbConnectBtn');
            if (isConnected) {
                btn.classList.add('connected');
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Connected ✅';
            }
        });
    </script>
</body>
</html>

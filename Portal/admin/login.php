<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin_login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Admin Login - Barangay Health Record Portal</title>
</head>
<body class="login-signup">
    <div class="auth-container">
        <div class="auth-form-wrapper">
            <div class="auth-header">
                <i class="fas fa-lock"></i>
                <h1>Admin Portal</h1>
                <p>Sign in to your admin account</p>
            </div>

            <form class="auth-form" id="adminLoginForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" placeholder="Enter your admin email" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Sign In</button>
            </form>

            <div class="auth-footer">
                <p>Back to <a href="../login.html" style="color: #0047AB; text-decoration: none;">User Login</a></p>
            </div>
        </div>

        <div class="auth-banner">
            <div class="banner-content">
                <h2>Admin Access</h2>
                <p>Manage health records, users, and system settings with comprehensive admin tools.</p>
                <ul class="banner-features">
                    <li><i class="fas fa-check-circle"></i> Full System Access</li>
                    <li><i class="fas fa-check-circle"></i> User Management</li>
                    <li><i class="fas fa-check-circle"></i> Analytics & Reports</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = event.target.closest('.toggle-password');
            const icon = button.querySelector('i');

            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Show notification message
        function showNotification(message, type = 'error') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                background-color: ${type === 'success' ? '#d4edda' : '#f8d7da'};
                color: ${type === 'success' ? '#155724' : '#721c24'};
                border: 1px solid ${type === 'success' ? '#c3e6cb' : '#f5c6cb'};
                border-radius: 6px;
                z-index: 1000;
                max-width: 400px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            `;
            notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }

        // Admin login form submission
        const adminLoginForm = document.getElementById('adminLoginForm');
        if (adminLoginForm) {
            adminLoginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const email = document.getElementById('email').value;
                const password = document.getElementById('password').value;
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalBtnText = submitBtn.textContent;
                
                // Disable button during submission
                submitBtn.disabled = true;
                submitBtn.textContent = 'Signing in...';
                
                // Create form data
                const formData = new FormData();
                formData.append('email', email);
                formData.append('password', password);
                
                // Send AJAX request
                fetch('../backend/admin_login.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(txt => { throw new Error(`HTTP ${response.status}: ${txt}`); });
                    }
                    const ct = response.headers.get('content-type') || '';
                    if (!ct.includes('application/json')) {
                        return response.text().then(txt => { throw new Error('Expected JSON but got: ' + txt); });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        showNotification('Login successful! Redirecting...', 'success');
                        // Redirect to admin dashboard
                        setTimeout(() => {
                            window.location.href = 'dashboard.php';
                        }, 1500);
                    } else {
                        showNotification(data.message || 'Login failed. Please try again.', 'error');
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalBtnText;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('An error occurred. Please try again.', 'error');
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalBtnText;
                });
            });
        }
    </script>
</body>
</html>

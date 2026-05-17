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

// Login form submission
const loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', function(e) {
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
        // Use absolute path to avoid resolving relative to current page directory
        fetch('/Portal/backend/user_login.php', {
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
                // Redirect to appropriate dashboard based on user type
                setTimeout(() => {
                    window.location.href = 'dashboard.html';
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

// Signup form submission
const signupForm = document.getElementById('signupForm');
if (signupForm) {
    signupForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const name = document.getElementById('name').value;
        const email = document.getElementById('email').value;
        const phone = document.getElementById('phone').value;
        const gender = document.getElementById('gender').value;
        const age = document.getElementById('age').value;
        const userType = document.getElementById('userType').value;
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.textContent;
        
        // Validate gender
        if (!gender) {
            showNotification('Please select a gender', 'error');
            return;
        }
        
        // Validate age
        if (!age || age < 1 || age > 150) {
            showNotification('Please enter a valid age (1-150)', 'error');
            return;
        }
        
        // Validate password match
        if (password !== confirmPassword) {
            showNotification('Passwords do not match!', 'error');
            return;
        }
        
        // Validate password length
        if (password.length < 8) {
            showNotification('Password must be at least 8 characters long!', 'error');
            return;
        }
        
        // Validate user type
        if (!userType) {
            showNotification('Please select a user type', 'error');
            return;
        }
        
        // Disable button during submission
        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating account...';
        
        // Create form data
        const formData = new FormData();
        formData.append('name', name);
        formData.append('email', email);
        formData.append('phone', phone);
        formData.append('gender', gender);
        formData.append('age', age);
        formData.append('userType', userType);
        formData.append('password', password);
        formData.append('confirmPassword', confirmPassword);
        
        // Debug: Log form data
        console.log('Form Data being sent:', {
            name, email, phone, gender, age, userType, password, confirmPassword
        });
        
        // Send AJAX request
        // Use absolute path to avoid resolving relative to current page directory
        fetch('/Portal/backend/user_signup.php', {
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
                showNotification('Account created successfully! Redirecting...', 'success');
                // Redirect to dashboard
                setTimeout(() => {
                    window.location.href = 'dashboard.html';
                }, 1500);
            } else {
                showNotification(data.message || 'Signup failed. Please try again.', 'error');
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

// Load user data on page load
document.addEventListener('DOMContentLoaded', function() {
    loadUserData();
    setupProfilePictureUpload();
});

function setupProfilePictureUpload() {
    const fileInput = document.getElementById('profile-picture-input');
    const uploadButton = document.getElementById('upload-picture-btn');
    const uploadStatus = document.getElementById('upload-status');

    if (!fileInput || !uploadButton || !uploadStatus) return;

    uploadButton.addEventListener('click', function() {
        fileInput.click();
    });

    fileInput.addEventListener('change', function() {
        const file = fileInput.files[0];
        if (!file) {
            uploadStatus.textContent = 'No file selected';
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
            uploadStatus.textContent = 'Please upload a JPEG or PNG image only.';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            uploadStatus.textContent = 'File size must be under 5MB.';
            return;
        }

        uploadStatus.textContent = 'Uploading...';

        const formData = new FormData();
        formData.append('profile_picture', file);

        fetch('backend/upload_profile_picture.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const avatarImg = document.getElementById('profile-avatar-img');
                const avatarIcon = document.getElementById('profile-avatar-icon');
                if (avatarImg) {
                    avatarImg.src = data.profile_picture_url || avatarImg.src;
                    avatarImg.style.display = 'block';
                }
                if (avatarIcon) {
                    avatarIcon.style.display = 'none';
                }
                uploadStatus.style.color = '#28a745';
                uploadStatus.textContent = 'Profile picture uploaded successfully.';
            } else {
                uploadStatus.style.color = '#c0392b';
                uploadStatus.textContent = data.message || 'Upload failed. Please try again.';
            }
        })
        .catch(error => {
            console.error('Upload error:', error);
            uploadStatus.style.color = '#c0392b';
            uploadStatus.textContent = 'An error occurred while uploading the image.';
        });
    });
}

function loadUserData() {
    fetch('backend/get_user_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUserData(data.user);
            } else {
                showError(data.message || 'Failed to load user data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('An error occurred while loading your profile. Please refresh the page.');
        });
}

function displayUserData(user) {
    // Hide loading, show content
    document.getElementById('loading-state').style.display = 'none';
    document.getElementById('welcome-section').style.display = 'block';

    // Format user type
    const userTypeDisplay = user.user_type.charAt(0).toUpperCase() + user.user_type.slice(1);

    // Populate welcome section
    document.getElementById('welcome-name').textContent = user.name;

    // Populate profile card
    document.getElementById('profile-name').textContent = user.name;
    document.getElementById('profile-email').textContent = user.email;
    document.getElementById('profile-phone').textContent = user.phone_number || '---';
    document.getElementById('profile-status').textContent = user.status.charAt(0).toUpperCase() + user.status.slice(1);

    const avatarImg = document.getElementById('profile-avatar-img');
    const avatarIcon = document.getElementById('profile-avatar-icon');

    if (user.profile_picture && user.profile_picture.trim() !== '') {
        if (avatarImg) {
            avatarImg.src = user.profile_picture;
            avatarImg.style.display = 'block';
        }
        if (avatarIcon) {
            avatarIcon.style.display = 'none';
        }
    } else {
        if (avatarImg) {
            avatarImg.style.display = 'none';
        }
        if (avatarIcon) {
            avatarIcon.style.display = 'block';
        }
    }

    // Set user type badge
    const typeBadge = document.getElementById('profile-type-badge');
    typeBadge.textContent = userTypeDisplay;
    typeBadge.className = 'user-type-badge ' + user.user_type;

    // Show Health Benefits link only for residents
    const healthBenefitsNav = document.getElementById('health-benefits-nav');
    if (healthBenefitsNav) {
        healthBenefitsNav.style.display = user.user_type === 'resident' ? 'block' : 'none';
    }
}



function showError(message) {
    document.getElementById('loading-state').style.display = 'none';
    document.getElementById('error-state').style.display = 'block';
    document.getElementById('error-message-text').textContent = message;
}

function formatDate(dateString) {
    if (!dateString) return '---';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Sidebar Toggle Functionality
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebar-overlay');
const menuToggle = document.getElementById('menu-toggle');
const sidebarClose = document.getElementById('sidebar-close');
const navLinks = document.querySelectorAll('.nav-link');

// Open sidebar
menuToggle.addEventListener('click', function() {
    sidebar.classList.add('active');
    overlay.classList.add('active');
});

// Close sidebar
function closeSidebar() {
    sidebar.classList.remove('active');
    overlay.classList.remove('active');
}

sidebarClose.addEventListener('click', closeSidebar);
overlay.addEventListener('click', closeSidebar);

// Close sidebar when clicking on a navigation link
navLinks.forEach(link => {
    link.addEventListener('click', function(e) {
        // Only close if it's a valid navigation link
        const href = this.getAttribute('href');
        if (href && href !== '#') {
            closeSidebar();
        }
    });
});

// Vaccine Appointments Feature
const appointmentAppointmentBtn = document.getElementById('feature-appointments');

// Redirect to schedule vaccine page when clicking on vaccine appointments feature
if (appointmentAppointmentBtn) {
    appointmentAppointmentBtn.addEventListener('click', function(e) {
        e.preventDefault();
        window.location.href = 'schedule_vaccine.html';
    });
}

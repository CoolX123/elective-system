// Manage Vaccinations JavaScript
let allUnvaccinatedUsers = [];
let filteredUsers = [];

document.addEventListener('DOMContentLoaded', function() {
    loadUnvaccinatedUsers();
});

function loadUnvaccinatedUsers() {
    const userType = document.getElementById('userTypeFilter')?.value || 'all';
    const searchQuery = document.getElementById('searchInput')?.value || '';
    
    let url = '../backend/get_unvaccinated_users.php?type=' + encodeURIComponent(userType);
    if (searchQuery) {
        url += '&q=' + encodeURIComponent(searchQuery);
    }

    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allUnvaccinatedUsers = data.users || [];
                displayUnvaccinatedUsers(allUnvaccinatedUsers);
            } else {
                showError('Failed to load users: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error loading users:', error);
            showError('An error occurred while loading users');
        });
}

function displayUnvaccinatedUsers(users) {
    const container = document.getElementById('usersContainer');
    
    if (users.length === 0) {
        container.innerHTML = '<div class="no-appointments" style="padding: 40px; text-align: center;"><i class="fas fa-check-circle" style="font-size: 48px; color: #27ae60; margin-bottom: 20px;"></i><p style="font-size: 18px; color: #27ae60;"><strong>All users have been vaccinated!</strong></p></div>';
        return;
    }

    let html = '<table class="appointments-table" style="width: 100%; border-collapse: collapse;">';
    html += '<thead style="background-color: #f8f9fa;"><tr>';
    html += '<th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Name</th>';
    html += '<th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Email</th>';
    html += '<th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Phone</th>';
    html += '<th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Type</th>';
    html += '<th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Status</th>';
    html += '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #dee2e6;">Actions</th>';
    html += '</tr></thead><tbody>';

    users.forEach(user => {
        const statusBadge = '<span style="background-color: #e74c3c; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold;">Unvaccinated</span>';
        
        html += '<tr style="border-bottom: 1px solid #dee2e6; hover: {background-color: #f9f9f9;}">';
        html += '<td style="padding: 12px;">' + htmlEscape(user.name) + '</td>';
        html += '<td style="padding: 12px;">' + htmlEscape(user.email) + '</td>';
        html += '<td style="padding: 12px;">' + htmlEscape(user.phone_number || 'N/A') + '</td>';
        html += '<td style="padding: 12px;"><span style="background-color: #3498db; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">' + capitalizeFirst(user.type) + '</span></td>';
        html += '<td style="padding: 12px;">' + statusBadge + '</td>';
        html += '<td style="padding: 12px; text-align: center;">';
        html += '<button class="btn-action" onclick="showNotifyModal(' + user.id + ", '" + htmlEscape(user.name) + "', '" + htmlEscape(user.email) + "', '" + user.type + "')" + '" style="background-color: #3498db; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; margin-right: 5px; font-size: 12px;"><i class="fas fa-envelope"></i> Notify</button>';
        html += '<button class="btn-action" onclick="showMarkVaccinatedModal(' + user.id + ", '" + htmlEscape(user.name) + "', '" + htmlEscape(user.email) + "', '" + user.type + "')" + '" style="background-color: #27ae60; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px;"><i class="fas fa-check"></i> Mark Vaccinated</button>';
        html += '</td>';
        html += '</tr>';
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

function showNotifyModal(userId, userName, userEmail, userType) {
    const modal = document.getElementById('notificationModal');
    const body = document.getElementById('notificationModalBody');
    
    let html = '<div style="padding: 20px;">';
    html += '<p style="margin-bottom: 15px;"><strong>User:</strong> ' + htmlEscape(userName) + '</p>';
    html += '<p style="margin-bottom: 15px;"><strong>Email:</strong> ' + htmlEscape(userEmail) + '</p>';
    html += '<p style="margin-bottom: 20px; color: #666;">Are you sure you want to send a vaccination reminder notification to this user?</p>';
    html += '<div style="display: flex; gap: 10px; justify-content: flex-end;">';
    html += '<button onclick="closeNotificationModal()" style="background-color: #95a5a6; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer;">Cancel</button>';
    html += '<button onclick="sendNotification(' + userId + ", '" + htmlEscape(userEmail) + "', '" + htmlEscape(userName) + "', '" + userType + "')" + '" style="background-color: #3498db; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer;"><i class="fas fa-check"></i> Send Notification</button>';
    html += '</div>';
    html += '</div>';
    
    body.innerHTML = html;
    modal.style.display = 'block';
}

function closeNotificationModal() {
    document.getElementById('notificationModal').style.display = 'none';
}

function showMarkVaccinatedModal(userId, userName, userEmail, userType) {
    const modal = document.getElementById('vaccinatedModal');
    const body = document.getElementById('vaccinatedModalBody');
    
    let html = '<div style="padding: 20px;">';
    html += '<p style="margin-bottom: 15px;"><strong>User:</strong> ' + htmlEscape(userName) + '</p>';
    html += '<p style="margin-bottom: 15px;"><strong>Email:</strong> ' + htmlEscape(userEmail) + '</p>';
    
    html += '<div class="form-group" style="margin-bottom: 15px;">';
    html += '<label for="vaccineTypeSelect" style="display: block; margin-bottom: 5px; font-weight: bold;">Vaccine Type:</label>';
    html += '<select id="vaccineTypeSelect" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">';
    html += '<option value="">Select Vaccine Type</option>';
    html += '<option value="COVID-19">COVID-19 Vaccine</option>';
    html += '<option value="Flu">Flu Vaccine</option>';
    html += '<option value="Hepatitis B">Hepatitis B Vaccine</option>';
    html += '<option value="Tetanus">Tetanus Vaccine</option>';
    html += '<option value="Measles">Measles Vaccine</option>';
    html += '<option value="Polio">Polio Vaccine</option>';
    html += '<option value="Other">Other</option>';
    html += '</select>';
    html += '</div>';
    
    html += '<p style="margin-bottom: 20px; color: #666;">Are you sure you want to mark this user as vaccinated?</p>';
    html += '<div style="display: flex; gap: 10px; justify-content: flex-end;">';
    html += '<button onclick="closeVaccinatedModal()" style="background-color: #95a5a6; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer;">Cancel</button>';
    html += '<button onclick="markUserVaccinated(' + userId + ", '" + htmlEscape(userEmail) + "', '" + htmlEscape(userName) + "', '" + userType + "')" + '" style="background-color: #27ae60; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer;"><i class="fas fa-check"></i> Confirm Vaccination</button>';
    html += '</div>';
    html += '</div>';
    
    body.innerHTML = html;
    modal.style.display = 'block';
}

function closeVaccinatedModal() {
    document.getElementById('vaccinatedModal').style.display = 'none';
}

function sendNotification(userId, userEmail, userName, userType) {
    const payload = {
        user_id: userId,
        user_type: userType,
        email: userEmail,
        name: userName
    };

    fetch('../backend/notify_user_vaccination.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess(data.message);
            closeNotificationModal();
            loadUnvaccinatedUsers();
        } else {
            showError(data.message || 'Failed to send notification');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('An error occurred while sending notification');
    });
}

function markUserVaccinated(userId, userEmail, userName, userType) {
    const vaccineType = document.getElementById('vaccineTypeSelect')?.value || 'Unknown';
    
    if (!vaccineType || vaccineType === '') {
        showError('Please select a vaccine type');
        return;
    }

    const payload = {
        user_id: userId,
        user_type: userType,
        email: userEmail,
        name: userName,
        vaccine_type: vaccineType
    };

    fetch('../backend/mark_user_vaccinated.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess(data.message);
            closeVaccinatedModal();
            loadUnvaccinatedUsers();
        } else {
            showError(data.message || 'Failed to update vaccination record');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('An error occurred while updating vaccination record');
    });
}

function filterUnvaccinatedUsers() {
    loadUnvaccinatedUsers();
}

function resetFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('userTypeFilter').value = 'all';
    loadUnvaccinatedUsers();
}

function showError(message) {
    // Create and display error message
    const errorDiv = document.createElement('div');
    errorDiv.className = 'message error';
    errorDiv.textContent = message;
    errorDiv.style.cssText = 'padding: 15px; margin: 15px 0; background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; border-radius: 4px; display: block;';
    
    const container = document.querySelector('.dashboard-content');
    if (container) {
        container.insertBefore(errorDiv, container.firstChild);
        setTimeout(() => errorDiv.remove(), 5000);
    }
}

function showSuccess(message) {
    // Create and display success message
    const successDiv = document.createElement('div');
    successDiv.className = 'message success';
    successDiv.textContent = message;
    successDiv.style.cssText = 'padding: 15px; margin: 15px 0; background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; border-radius: 4px; display: block;';
    
    const container = document.querySelector('.dashboard-content');
    if (container) {
        container.insertBefore(successDiv, container.firstChild);
        setTimeout(() => successDiv.remove(), 5000);
    }
}

function htmlEscape(text) {
    if (!text) return '';
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function capitalizeFirst(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
}

// Close modals when clicking outside of them
window.onclick = function(event) {
    const notificationModal = document.getElementById('notificationModal');
    const vaccinatedModal = document.getElementById('vaccinatedModal');
    
    if (event.target === notificationModal) {
        notificationModal.style.display = 'none';
    }
    if (event.target === vaccinatedModal) {
        vaccinatedModal.style.display = 'none';
    }
};

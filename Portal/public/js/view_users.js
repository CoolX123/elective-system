window.selectedUsers = {};
window.originalUserStatus = {}; // Track original status for each user

function openEditUserModal(id) {
        const user = (window.userList || []).find(u => Number(u.id) === Number(id));
        if (!user) {
            alert('User not found');
            return;
        }

        document.getElementById('edit-user-id').value = id;
        document.getElementById('edit-user-name').value = user.name;
        document.getElementById('edit-user-email').value = user.email;
        document.getElementById('edit-user-phone').value = user.phone_number;
        
        // Convert status to 'active' or 'inactive'
        let statusValue = 'active'; // Default to active
        if (user.status) {
            const status = String(user.status).toLowerCase().trim();
            if (status === '1' || status === 'active' || status === 'yes' || status === 'true') {
                statusValue = 'active';
            } else if (status === '0' || status === 'inactive' || status === 'no' || status === 'false') {
                statusValue = 'inactive';
            }
        }
        
        // Set the dropdown value
        const dropdown = document.getElementById('edit-user-status');
        dropdown.value = statusValue;
        
        // Store the original status so we know if it changed
        window.originalUserStatus[id] = statusValue;
        
        // Verify the value was set correctly
        if (dropdown.value !== statusValue) {
            // Fallback: manually set the value
            for (let i = 0; i < dropdown.options.length; i++) {
                if (dropdown.options[i].value === statusValue) {
                    dropdown.selectedIndex = i;
                    break;
                }
            }
        }
        
        document.getElementById('userModal').style.display = 'block';

        document.getElementById('save-user-btn').onclick = function() {
            updateUser(id, user.type.toLowerCase());
        };
    }

    function closeUserModal() {
        document.getElementById('userModal').style.display = 'none';
    }

    function updateUser(id, type) {
        const name = document.getElementById('edit-user-name').value.trim();
        const email = document.getElementById('edit-user-email').value.trim();
        const phone = document.getElementById('edit-user-phone').value.trim();
        let status = document.getElementById('edit-user-status').value;
        
        const originalStatus = window.originalUserStatus[id];
        const statusChanged = (status !== originalStatus);

        if (!name || !email) {
            alert('Name and email are required.');
            return;
        }

        // Only include status in the request if it was actually changed
        let body = `id=${encodeURIComponent(id)}&type=${encodeURIComponent(type)}&name=${encodeURIComponent(name)}&email=${encodeURIComponent(email)}&phone_number=${encodeURIComponent(phone)}`;
        
        if (statusChanged) {
            // Ensure status is a valid value
            if (status !== 'active' && status !== 'inactive') {
                status = 'active'; // Default to active if invalid
            }
            body += `&status=${encodeURIComponent(status)}`;
        }

        fetch('../backend/update_user.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: body
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeUserModal();
                alert('User updated successfully');
                document.getElementById('user-type-filter').dispatchEvent(new Event('change'));
            } else {
                alert('Update failed: ' + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('Error saving user');
        });
    }

    function toggleUserSelection(event) {
        const checkbox = event.target;
        const userId = checkbox.dataset.userId;
        const userType = checkbox.dataset.userType;
        const key = `${userType}:${userId}`;

        if (checkbox.checked) {
            window.selectedUsers[key] = { id: Number(userId), type: userType };
        } else {
            delete window.selectedUsers[key];
            const selectAll = document.getElementById('select-all-users');
            if (selectAll) selectAll.checked = false;
        }

        updateSelectedUserCount();
    }

    function toggleSelectAllUsers(source) {
        const checkboxes = document.querySelectorAll('.user-select-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = source.checked;
            const event = { target: cb };
            toggleUserSelection(event);
        });
    }

    function updateSelectedUserCount() {
        const selectedCount = Object.keys(window.selectedUsers).length;
        const label = document.getElementById('selected-user-count');
        if (label) {
            label.textContent = selectedCount ? `Selected: ${selectedCount}` : 'No users selected';
        }
    }

    function openReplaceScheduleModal() {
        const selectedCount = Object.keys(window.selectedUsers).length;
        if (!selectedCount) {
            alert('Please select one or more users to replace vaccination scheduling.');
            return;
        }

        document.getElementById('replace-schedule-info').textContent = `Replacing schedule for ${selectedCount} selected user(s).`;
        document.getElementById('replace-vaccine-type').value = '';
        document.getElementById('replace-appointment-date').value = '';
        document.getElementById('replace-appointment-time').value = '';
        document.getElementById('replace-notes').value = '';
        document.getElementById('replaceScheduleModal').style.display = 'block';

        document.getElementById('submit-replace-schedule').onclick = submitReplaceSchedule;
    }

    function closeReplaceScheduleModal() {
        document.getElementById('replaceScheduleModal').style.display = 'none';
    }

    function submitReplaceSchedule() {
        const vaccineType = document.getElementById('replace-vaccine-type').value.trim();
        const appointmentDate = document.getElementById('replace-appointment-date').value;
        const appointmentTime = document.getElementById('replace-appointment-time').value;
        const notes = document.getElementById('replace-notes').value.trim();

        if (!vaccineType || !appointmentDate || !appointmentTime) {
            alert('Please complete vaccine type, appointment date, and time.');
            return;
        }

        const selectedUsers = Object.values(window.selectedUsers);
        if (!selectedUsers.length) {
            alert('No users selected for schedule replacement.');
            return;
        }

        const payload = {
            users: selectedUsers,
            vaccine_type: vaccineType,
            appointment_date: appointmentDate,
            appointment_time: appointmentTime,
            notes: notes
        };

        fetch('../backend/replace_vaccine_schedule.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('Schedule replacement completed successfully.');
                closeReplaceScheduleModal();
                document.getElementById('user-type-filter').dispatchEvent(new Event('change'));
                const selectAll = document.getElementById('select-all-users');
                if (selectAll) selectAll.checked = false;
                window.selectedUsers = {};
                updateSelectedUserCount();
            } else {
                alert('Schedule replacement failed: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error(err);
            alert('Error replacing vaccine schedule. Please try again.');
        });
    }

    function confirmDeleteUser(id, type) {
        if (!confirm('Are you sure you want to delete this user?')) return;

        fetch('../backend/delete_user.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `id=${encodeURIComponent(id)}&type=${encodeURIComponent(type)}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('User deleted successfully');
                document.getElementById('user-type-filter').dispatchEvent(new Event('change'));
            } else {
                alert('Delete failed: ' + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('Error deleting user');
        });
    }
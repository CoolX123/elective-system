// Load appointments on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadAppointments();
        });

        function loadAppointments(filters = {}) {
            let url = 'get_vaccine_appointments.php?';
            
            if (filters.status) url += 'status=' + encodeURIComponent(filters.status) + '&';
            if (filters.date) url += 'date=' + encodeURIComponent(filters.date) + '&';
            if (filters.search) url += 'search=' + encodeURIComponent(filters.search) + '&';

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayAppointments(data.appointments);
                    } else {
                        document.getElementById('appointmentsContainer').innerHTML = 
                            '<div class="no-appointments"><p>Error loading appointments: ' + data.message + '</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('appointmentsContainer').innerHTML = 
                        '<div class="no-appointments"><p>Error loading appointments</p></div>';
                });
        }

        function displayAppointments(appointments) {
            let html = '';

            if (appointments.length === 0) {
                html = '<div class="no-appointments"><p><i class="fas fa-inbox" style="font-size: 32px; margin-bottom: 10px; display: block;"></i>No appointments found</p></div>';
            } else {
                html = '<table class="appointments-table"><thead><tr>';
                html += '<th>User Name</th>';
                html += '<th>Email</th>';
                html += '<th>Vaccine Type</th>';
                html += '<th>Appointment Date</th>';
                html += '<th>Appointment Time</th>';
                html += '<th>Status</th>';
                html += '<th>Actions</th>';
                html += '</tr></thead><tbody>';

                appointments.forEach(apt => {
                    const statusClass = 'status-' + apt.status;
                    const encodedAppointment = encodeURIComponent(JSON.stringify(apt));
                    html += '<tr>';
                    html += '<td data-label="User Name">' + escapeHtml(apt.user_name) + '</td>';
                    html += '<td data-label="Email">' + escapeHtml(apt.email) + '</td>';
                    html += '<td data-label="Vaccine Type"><span class="vaccine-badge">' + escapeHtml(apt.vaccine_type) + '</span></td>';
                    html += '<td data-label="Appointment Date">' + escapeHtml(apt.appointment_date) + '</td>';
                    html += '<td data-label="Appointment Time">' + escapeHtml(apt.appointment_time) + '</td>';
                    html += '<td data-label="Status"><span class="status-badge ' + statusClass + '">' + escapeHtml(apt.status) + '</span></td>';
                    html += '<td data-label="Actions">';
                    html += '<div class="action-buttons">';
                    html += '<button class="btn-small btn-view" data-action="view" data-appointment="' + encodedAppointment + '"><i class="fas fa-eye"></i> View</button>';
                    if (apt.status === 'scheduled') {
                        html += '<button class="btn-small btn-complete" data-action="complete" data-id="' + escapeHtml(apt.id) + '" data-email="' + escapeHtml(apt.email) + '" data-name="' + escapeHtml(apt.user_name) + '" data-date="' + escapeHtml(apt.appointment_date) + '" data-time="' + escapeHtml(apt.appointment_time) + '"><i class="fas fa-check"></i> Complete</button>';
                        html += '<button class="btn-small btn-cancel" data-action="cancel" data-id="' + escapeHtml(apt.id) + '" data-email="' + escapeHtml(apt.email) + '" data-name="' + escapeHtml(apt.user_name) + '" data-date="' + escapeHtml(apt.appointment_date) + '" data-time="' + escapeHtml(apt.appointment_time) + '"><i class="fas fa-times"></i> Cancel</button>';
                    }
                    html += '</div>';
                    html += '</td>';
                    html += '</tr>';
                });

                html += '</tbody></table>';
            }

            document.getElementById('appointmentsContainer').innerHTML = html;
            attachAppointmentHandlers();
        }

        function attachAppointmentHandlers() {
            document.querySelectorAll('#appointmentsContainer button[data-action="view"]').forEach(button => {
                button.addEventListener('click', function() {
                    const appointment = JSON.parse(decodeURIComponent(this.dataset.appointment));
                    viewDetails(appointment.id, appointment);
                });
            });

            document.querySelectorAll('#appointmentsContainer button[data-action="complete"]').forEach(button => {
                button.addEventListener('click', function() {
                    updateStatus(this.dataset.id, 'completed', this.dataset.email, this.dataset.name, this.dataset.date, this.dataset.time);
                });
            });

            document.querySelectorAll('#appointmentsContainer button[data-action="cancel"]').forEach(button => {
                button.addEventListener('click', function() {
                    updateStatus(this.dataset.id, 'cancelled', this.dataset.email, this.dataset.name, this.dataset.date, this.dataset.time);
                });
            });
        }

        function filterAppointments() {
            const filters = {
                status: document.getElementById('statusFilter').value,
                date: document.getElementById('dateFilter').value,
                search: document.getElementById('searchInput').value
            };

            loadAppointments(filters);
        }

        function resetFilters() {
            document.getElementById('statusFilter').value = '';
            document.getElementById('dateFilter').value = '';
            document.getElementById('searchInput').value = '';
            loadAppointments();
        }

        function viewDetails(id, appointment) {
            const modal = document.getElementById('detailsModal');
            const modalBody = document.getElementById('modalBody');

            let html = '<div>';
            html += '<div class="detail-item">';
            html += '<div class="detail-label">User Name</div>';
            html += '<div class="detail-value">' + escapeHtml(appointment.user_name) + '</div>';
            html += '</div>';

            html += '<div class="detail-item">';
            html += '<div class="detail-label">Email</div>';
            html += '<div class="detail-value">' + escapeHtml(appointment.email) + '</div>';
            html += '</div>';

            html += '<div class="detail-item">';
            html += '<div class="detail-label">Phone</div>';
            html += '<div class="detail-value">' + (appointment.phone_number || 'N/A') + '</div>';
            html += '</div>';

            html += '<div class="detail-item">';
            html += '<div class="detail-label">Vaccine Type</div>';
            html += '<div class="detail-value"><span class="vaccine-badge">' + escapeHtml(appointment.vaccine_type) + '</span></div>';
            html += '</div>';

            html += '<div class="detail-item">';
            html += '<div class="detail-label">Appointment Date</div>';
            html += '<div class="detail-value">' + appointment.appointment_date + '</div>';
            html += '</div>';

            html += '<div class="detail-item">';
            html += '<div class="detail-label">Appointment Time</div>';
            html += '<div class="detail-value">' + appointment.appointment_time + '</div>';
            html += '</div>';

            html += '<div class="detail-item">';
            html += '<div class="detail-label">Status</div>';
            html += '<div class="detail-value"><span class="status-badge status-' + appointment.status + '">' + appointment.status + '</span></div>';
            html += '</div>';

            html += '<div class="detail-item">';
            html += '<div class="detail-label">Notes</div>';
            html += '<div class="detail-value">' + (appointment.notes ? escapeHtml(appointment.notes) : 'No notes') + '</div>';
            html += '</div>';

            html += '<div class="detail-item">';
            html += '<div class="detail-label">Booked On</div>';
            html += '<div class="detail-value">' + new Date(appointment.created_at).toLocaleString() + '</div>';
            html += '</div>';

            html += '</div>';

            modalBody.innerHTML = html;
            modal.classList.add('show');
        }

        function closeModal() {
            document.getElementById('detailsModal').classList.remove('show');
        }

        function updateStatus(id, newStatus, email, name, date, time) {
            if (!confirm('Are you sure you want to mark this appointment as ' + newStatus + '?')) {
                return;
            }

            fetch('update_appointment_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + id + '&status=' + newStatus
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (newStatus === 'completed') {
                        sendStatusEmail(email, name, date, time, 'completed');
                    }
                    alert('Appointment status updated successfully');
                    loadAppointments();
                } else {
                    alert('Error updating appointment: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating appointment');
            });
        }

        // Function to complete an appointment
        function completeAppointment(id, email, name, date, time) {
            updateStatus(id, 'completed', email, name, date, time);
        }

        // Function to cancel an appointment
        function cancelAppointment(id, email, name, date, time) {
            updateStatus(id, 'cancelled', email, name, date, time);
        }

        function sendStatusEmail(email, name, date, time, type) {
            fetch('send_vaccine_email.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    email: email,
                    name: name,
                    appointment_date: date,
                    appointment_time: time,
                    type: type
                })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    console.warn('Email sending failed:', data.message);
                }
            })
            .catch(error => {
                console.error('Error sending email:', error);
            });
        }

        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, m => map[m]);
        }

        // Close modal when clicking outside
        document.getElementById('detailsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
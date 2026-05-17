<?php
/**
 * Initialize Applications Table
 */

require_once 'db_connection.php';

$sql = "
CREATE TABLE IF NOT EXISTS benefit_applications (
    application_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    benefit_id INT NOT NULL,
    application_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    status ENUM('pending', 'approved', 'rejected', 'completed') NOT NULL DEFAULT 'pending',
    notes TEXT,
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (benefit_id) REFERENCES health_benefits(benefit_id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_benefit (benefit_id),
    INDEX idx_status (status),
    INDEX idx_date (application_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

if ($conn->query($sql) === TRUE) {
    echo "✅ Benefit applications table created successfully!<br>";
} else {
    echo "❌ Error: " . $conn->error . "<br>";
}

$conn->close();
?>
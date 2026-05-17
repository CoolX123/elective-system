<?php
/**
 * Initialize Health Benefits Table
 * Run this script once to set up the health_benefits table
 */

require_once 'db_connection.php';

// SQL to create health_benefits table
$sql = "
CREATE TABLE IF NOT EXISTS health_benefits (
    benefit_id INT AUTO_INCREMENT PRIMARY KEY,
    benefit_name VARCHAR(255) NOT NULL,
    benefit_type ENUM('all', 'pwd', 'senior', 'regular') NOT NULL DEFAULT 'all',
    description TEXT NOT NULL,
    valid_from DATE,
    valid_to DATE,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    UNIQUE KEY unique_benefit (benefit_name, benefit_type),
    INDEX idx_status (status),
    INDEX idx_type (benefit_type),
    INDEX idx_valid_dates (valid_from, valid_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Execute the SQL
if ($conn->query($sql) === TRUE) {
    echo "✅ Health benefits table created successfully!<br>";
    
    // Insert sample data
    $sample_benefits = [
        ['Annual Health Checkup', 'all', 'Complete medical examination with blood tests and ECG', '2024-01-01', '2024-12-31'],
        ['Dental Care Package (PWD)', 'pwd', 'Cleaning, X-rays, and fillings for PWD members', '2024-02-01', '2024-11-30'],
        ['Vision Care (Senior)', 'senior', 'Eye exam and glasses for seniors 60+', '2024-01-01', '2024-12-31'],
        ['Mental Health Sessions', 'all', '6 sessions with licensed therapists', '2024-03-01', '2024-12-31']
    ];
    
    foreach ($sample_benefits as $benefit) {
        $stmt = $conn->prepare("INSERT INTO health_benefits (benefit_name, benefit_type, description, valid_from, valid_to) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $benefit[0], $benefit[1], $benefit[2], $benefit[3], $benefit[4]);
        $stmt->execute();
    }
    
    echo "✅ Sample benefits data inserted successfully!<br>";
} else {
    echo "❌ Error creating health benefits table: " . $conn->error . "<br>";
}

$conn->close();
?>

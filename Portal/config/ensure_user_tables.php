<?php
// Ensure user tables have password column
include 'db_connection.php';

$tables = ['residents', 'seniors', 'pwds'];

foreach ($tables as $table) {
    // Check if password column exists
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'password'");
    if ($result->num_rows == 0) {
        // Add password column if it doesn't exist
        $sql = "ALTER TABLE `$table` ADD COLUMN `password` VARCHAR(255) NULL AFTER `email`";
        if ($conn->query($sql)) {
            error_log("Added password column to $table");
        } else {
            error_log("Error adding password column to $table: " . $conn->error);
        }
    }
}

$conn->close();
?>

<?php
/**
 * Health Benefits Management Backend
 * Handles database operations for benefits and user-benefit relationships
 */

class BenefitsManager {
    private $connection;
    
    public function __construct($db_connection) {
        $this->connection = $db_connection;
    }
    
    /**
     * Get all benefits with optional filtering
     */
    public function getAllBenefits($type = 'all') {
        try {
            $query = "SELECT * FROM health_benefits WHERE status = 'active'";
            if ($type !== 'all') {
                $query .= " AND benefit_type = '" . $this->connection->real_escape_string($type) . "'";
            }
            $query .= " ORDER BY benefit_name ASC";
            
            $result = $this->connection->query($query);
            $benefits = array();
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $benefits[] = $row;
                }
            }
            return $benefits;
        } catch (Exception $e) {
            error_log("Error getting benefits: " . $e->getMessage());
            return array();
        }
    }
    
    /**
     * Get benefits for a specific user based on their type
     */
    public function getUserBenefits($user_id, $user_type) {
        try {
            $query = "SELECT hb.* FROM health_benefits hb 
                     WHERE hb.status = 'active' 
                     AND (hb.benefit_type = 'all' OR hb.benefit_type = '" . $this->connection->real_escape_string($user_type) . "')
                     ORDER BY hb.benefit_name ASC";
            
            $result = $this->connection->query($query);
            $benefits = array();
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $benefits[] = $row;
                }
            }
            return $benefits;
        } catch (Exception $e) {
            error_log("Error getting user benefits: " . $e->getMessage());
            return array();
        }
    }
    
    /**
     * Add a new benefit
     */
    public function addBenefit($name, $type, $description, $valid_from, $valid_to) {
        try {
            $query = "INSERT INTO health_benefits (benefit_name, benefit_type, description, valid_from, valid_to, status, created_at) 
                     VALUES (?, ?, ?, ?, ?, 'active', NOW())";
            
            $stmt = $this->connection->prepare($query);
            $stmt->bind_param("sssss", $name, $type, $description, $valid_from, $valid_to);
            
            if ($stmt->execute()) {
                return array('success' => true, 'id' => $this->connection->insert_id, 'message' => 'Benefit added successfully');
            } else {
                return array('success' => false, 'message' => $stmt->error);
            }
        } catch (Exception $e) {
            error_log("Error adding benefit: " . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }
    
    /**
     * Update a benefit
     */
    public function updateBenefit($benefit_id, $name, $type, $description, $valid_from, $valid_to, $status) {
        try {
            $query = "UPDATE health_benefits 
                     SET benefit_name = ?, benefit_type = ?, description = ?, valid_from = ?, valid_to = ?, status = ?, updated_at = NOW()
                     WHERE benefit_id = ?";
            
            $stmt = $this->connection->prepare($query);
            $stmt->bind_param("ssssssi", $name, $type, $description, $valid_from, $valid_to, $status, $benefit_id);
            
            if ($stmt->execute()) {
                return array('success' => true, 'message' => 'Benefit updated successfully');
            } else {
                return array('success' => false, 'message' => $stmt->error);
            }
        } catch (Exception $e) {
            error_log("Error updating benefit: " . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }
    
    /**
     * Delete a benefit
     */
    public function deleteBenefit($benefit_id) {
        try {
            $query = "DELETE FROM health_benefits WHERE benefit_id = ?";
            $stmt = $this->connection->prepare($query);
            $stmt->bind_param("i", $benefit_id);
            
            if ($stmt->execute()) {
                return array('success' => true, 'message' => 'Benefit deleted successfully');
            } else {
                return array('success' => false, 'message' => $stmt->error);
            }
        } catch (Exception $e) {
            error_log("Error deleting benefit: " . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }
    
    /**
     * Get benefits count by status
     */
    public function getBenefitStats() {
        try {
            $stats = array();
            
            $query = "SELECT COUNT(*) as total FROM health_benefits WHERE status = 'active'";
            $result = $this->connection->query($query);
            $stats['total'] = $result->fetch_assoc()['total'] ?? 0;
            
            $query = "SELECT COUNT(*) as count FROM health_benefits WHERE benefit_type = 'pwd' AND status = 'active'";
            $result = $this->connection->query($query);
            $stats['pwd_benefits'] = $result->fetch_assoc()['count'] ?? 0;
            
            $query = "SELECT COUNT(*) as count FROM health_benefits WHERE benefit_type = 'senior' AND status = 'active'";
            $result = $this->connection->query($query);
            $stats['senior_benefits'] = $result->fetch_assoc()['count'] ?? 0;
            
            $query = "SELECT COUNT(*) as count FROM health_benefits WHERE benefit_type = 'all' AND status = 'active'";
            $result = $this->connection->query($query);
            $stats['universal_benefits'] = $result->fetch_assoc()['count'] ?? 0;
            
            return $stats;
        } catch (Exception $e) {
            error_log("Error getting benefit stats: " . $e->getMessage());
            return array();
        }
    }
}

// Initialize BenefitsManager if connection is available
$benefits_manager = null;
if (isset($conn) && $conn) {
    $benefits_manager = new BenefitsManager($conn);
}
?>

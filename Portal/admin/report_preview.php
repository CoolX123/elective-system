<?php
session_name('admin_session');
session_start();
include '../config/db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$reportType = $_GET['type'] ?? 'users';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$title = '';
$headers = [];
$data = [];

switch ($reportType) {
    case 'users':
        $title = 'User Report Preview';
        $headers = ['ID', 'Name', 'Email', 'User Type', 'Status', 'Registration Date'];
        
        // Build individual queries for each user type
        $whereClause = '';
        if ($dateFrom && $dateTo) {
            $whereClause = " WHERE DATE(created_at) BETWEEN '$dateFrom' AND '$dateTo'";
        } elseif ($dateFrom) {
            $whereClause = " WHERE DATE(created_at) >= '$dateFrom'";
        } elseif ($dateTo) {
            $whereClause = " WHERE DATE(created_at) <= '$dateTo'";
        }
        
        $query = "(SELECT id, name, email, 'Resident' as user_type, status, created_at FROM residents $whereClause)
                  UNION ALL 
                  (SELECT id, name, email, 'Senior', status, created_at FROM seniors $whereClause)
                  UNION ALL 
                  (SELECT id, name, email, 'PWD', status, created_at FROM pwds $whereClause)
                  ORDER BY created_at DESC LIMIT 100";
        
        $result = $conn->query($query);
        if ($result === false) {
            die("Query error: " . $conn->error);
        }
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                $row['id'],
                $row['name'],
                $row['email'],
                $row['user_type'],
                ucfirst($row['status']),
                date('Y-m-d', strtotime($row['created_at']))
            ];
        }
        break;
        
    case 'appointments':
        $title = 'Vaccination Appointments Report Preview';
        $headers = ['Appointment ID', 'User Name', 'Vaccine Type', 'Appointment Date', 'Status'];
        
        $whereClause = " WHERE 1=1";
        if ($dateFrom) $whereClause .= " AND DATE(va.created_at) >= '$dateFrom'";
        if ($dateTo) $whereClause .= " AND DATE(va.created_at) <= '$dateTo'";
        
        $query = "SELECT va.id, u.name, va.vaccine_type, va.appointment_date, va.status 
                  FROM vaccine_appointments va
                  JOIN residents u ON va.user_id = u.id
                  $whereClause
                  ORDER BY va.created_at DESC LIMIT 100";
        
        $result = $conn->query($query);
        if ($result === false) {
            die("Query error: " . $conn->error);
        }
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                $row['id'],
                $row['name'],
                $row['vaccine_type'],
                $row['appointment_date'],
                ucfirst($row['status'])
            ];
        }
        break;
        
    case 'health':
        $title = 'Health Records Report Preview';
        $headers = ['Record ID', 'User Name', 'Record Type', 'Blood Type', 'Allergies'];
        
        $whereClause = " WHERE 1=1";
        if ($dateFrom) $whereClause .= " AND DATE(hr.created_at) >= '$dateFrom'";
        if ($dateTo) $whereClause .= " AND DATE(hr.created_at) <= '$dateTo'";
        
        $query = "SELECT hr.id, u.name, hr.record_type, hr.blood_type, hr.allergies 
                  FROM health_records hr
                  JOIN residents u ON hr.user_id = u.id
                  $whereClause
                  ORDER BY hr.created_at DESC LIMIT 100";
        
        $result = $conn->query($query);
        if ($result === false) {
            die("Query error: " . $conn->error);
        }
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                $row['id'],
                $row['name'],
                $row['record_type'] ?? 'N/A',
                $row['blood_type'] ?? 'N/A',
                $row['allergies'] ?? 'None'
            ];
        }
        break;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title><?php echo $title; ?> - Admin</title>
    <style>
        .preview-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .preview-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .preview-table th {
            background: #3498db;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: bold;
        }
        .preview-table td {
            border: 1px solid #ecf0f1;
            padding: 10px;
        }
        .preview-table tr:nth-child(even) {
            background: #f9f9f9;
        }
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .export-btn {
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .export-csv { background: #27ae60; color: white; }
        .export-excel { background: #2ecc71; color: white; }
        .export-pdf { background: #e74c3c; color: white; }
        .back-btn { background: #95a5a6; color: white; }
        .export-btn:hover { opacity: 0.9; }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: #ecf0f1;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
            color: #3498db;
        }
        .stat-card .label {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
        }
    </style>
</head>
<body class="dashboard-container">
    <div class="admin-header">
        <h1><?php echo $title; ?></h1>
    </div>
    
    <div class="dashboard-wrapper">
        <div class="dashboard-content" style="margin-left: 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div>
                    <h2><?php echo $title; ?></h2>
                    <p style="color: #666; margin-top: 5px;">Preview of data before export</p>
                </div>
                <button onclick="history.back()" class="export-btn back-btn">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
            </div>
            
            <div class="stats">
                <div class="stat-card">
                    <div class="number"><?php echo count($data); ?></div>
                    <div class="label">Total Records</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo count($headers); ?></div>
                    <div class="label">Columns</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo date('Y-m-d'); ?></div>
                    <div class="label">Generated Date</div>
                </div>
            </div>
            
            <div class="preview-container">
                <div class="export-buttons">
                    <button onclick="exportReport('csv')" class="export-btn export-csv">
                        <i class="fas fa-file-csv"></i> Export as CSV
                    </button>
                    <button onclick="exportReport('excel')" class="export-btn export-excel">
                        <i class="fas fa-file-excel"></i> Export as Excel
                    </button>
                    <button onclick="exportReport('pdf')" class="export-btn export-pdf">
                        <i class="fas fa-file-pdf"></i> Export as PDF
                    </button>
                </div>
                
                <h3 style="margin-top: 20px; margin-bottom: 15px;">Data Preview</h3>
                <table class="preview-table">
                    <thead>
                        <tr>
                            <?php foreach ($headers as $header): ?>
                                <th><?php echo htmlspecialchars($header); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data)): ?>
                            <tr>
                                <td colspan="<?php echo count($headers); ?>" style="text-align: center; color: #999; padding: 40px;">
                                    No data available for this report
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice($data, 0, 50) as $row): ?>
                                <tr>
                                    <?php foreach ($row as $cell): ?>
                                        <td><?php echo htmlspecialchars($cell); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($data) > 50): ?>
                                <tr>
                                    <td colspan="<?php echo count($headers); ?>" style="text-align: center; color: #999; padding: 20px;">
                                        ... and <?php echo count($data) - 50; ?> more records (all included in export)
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        function exportReport(format) {
            const params = new URLSearchParams(window.location.search);
            const type = params.get('type');
            const dateFrom = params.get('date_from');
            const dateTo = params.get('date_to');
            
            let url = `../backend/export_reports.php?type=${type}&format=${format}`;
            if (dateFrom) url += `&date_from=${dateFrom}`;
            if (dateTo) url += `&date_to=${dateTo}`;
            
            window.location.href = url;
        }
    </script>
</body>
</html>

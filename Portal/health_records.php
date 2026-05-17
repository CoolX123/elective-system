<?php
session_name('user_session');
session_start();
include 'config/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];
$userName = $_SESSION['user_name'];
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';


$conn->query("SET NAMES 'utf8mb4'");

$healthRecords = array();

if ($searchQuery !== '') {
    $searchTerm = '%' . $searchQuery . '%';
    $stmt = $conn->prepare("SELECT id, record_type, description, record_date, created_at 
        FROM health_records 
        WHERE user_id = ? AND user_type = ? AND (record_type LIKE ? OR description LIKE ?) 
        ORDER BY record_date DESC, created_at DESC");
    if ($stmt) {
        $stmt->bind_param('isss', $userId, $userType, $searchTerm, $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $healthRecords[] = $row;
        }
        $stmt->close();
    }
} else {
    $stmt = $conn->prepare("SELECT id, record_type, description, record_date, created_at FROM health_records WHERE user_id = ? AND user_type = ? ORDER BY record_date DESC, created_at DESC");
    if ($stmt) {
        $stmt->bind_param('is', $userId, $userType);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $healthRecords[] = $row;
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="public/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>My Health Records</title>
    <style>
        /* Navigation Bar Styles */
        .user-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #0047AB 0%, #003580 100%);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            padding: 0;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-size: 1.2em;
            font-weight: 600;
        }

        .nav-brand i {
            font-size: 1.5em;
        }

        .nav-menu {
            list-style: none;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.3);
            border-bottom: 3px solid #4facfe;
        }

        .nav-link.logout {
            background: #c0392b;
            margin-left: 10px;
        }

        .nav-link.logout:hover {
            background: #a93226;
        }

        body {
            padding-top: 70px;
        }

        @media (max-width: 768px) {
            .nav-menu {
                gap: 5px;
            }

            .nav-link span {
                display: none;
            }

            .nav-link {
                padding: 10px 12px;
            }

            .nav-link.logout span {
                display: inline;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="user-nav">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-hospital"></i>
                <span>Health Portal</span>
            </div>
            <ul class="nav-menu">
                <li>
                    <a href="dashboard.html" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="user_benefits.php" class="nav-link">
                        <i class="fas fa-gift"></i>
                        <span>Health Benefits</span>
                    </a>
                </li>
                <li>
                    <a href="health_records.php" class="nav-link active">
                        <i class="fas fa-file-medical"></i>
                        <span>Health Records</span>
                    </a>
                </li>
                <li>
                    <a href="backend/auth/user_logout.php" class="nav-link logout">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <header style="margin-top: 0; padding-top: 20px;">
        <div class="header-left">
            <i class="fas fa-file-medical"></i>
            <div>
                <h1>Health Records</h1>
                <p>Your personal medical history</p>
            </div>
        </div>
    </header>

    <main class="dashboard-container" style="padding: 30px;">
        <section style="max-width: 1000px; margin: 0 auto;">
            <div style="background: #fff; padding: 28px 32px; border-radius: 18px; box-shadow: 0 16px 40px rgba(0,0,0,0.08); margin-bottom: 24px;">
                <h2 style="margin: 0 0 12px;">Hello, <?php echo htmlspecialchars($userName); ?></h2>
                <p style="color: #666; margin: 0;">Review the health records that have been added for your account.</p>
            </div>

            <div style="margin-bottom: 24px; display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
                <form method="get" action="health_records.php" style="flex: 1 1 320px; display: flex; gap: 8px;">
                    <input type="search" name="q" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Search by record type or description" style="flex: 1; padding: 12px 14px; border-radius: 12px; border: 1px solid #dcdcdc; font-size: 15px;">
                    <button type="submit" style="padding: 12px 18px; border:none; border-radius: 12px; background:#2f80ed; color:#fff; font-weight:600; cursor:pointer;">Search</button>
                    <?php if ($searchQuery !== ''): ?>
                        <button type="button" onclick="window.location.href='health_records.php';" style="padding: 12px 18px; border:1px solid #dcdcdc; border-radius: 12px; background:#fff; color:#333; cursor:pointer;">Clear</button>
                    <?php endif; ?>
                </form>
                <?php if ($searchQuery !== ''): ?>
                    <div style="color: #555; font-size: 14px;">Showing results for <strong><?php echo htmlspecialchars($searchQuery); ?></strong></div>
                <?php endif; ?>
            </div>

            <?php if (empty($healthRecords)): ?>
                <div style="background: #fff; padding: 28px 32px; border-radius: 18px; box-shadow: 0 16px 40px rgba(0,0,0,0.08);">
                    <?php if ($searchQuery !== ''): ?>
                        <h3>No health records matched your search</h3>
                        <p style="color: #666;">Try a different search term or clear the search box.</p>
                    <?php else: ?>
                        <h3>No health records available yet</h3>
                        <p style="color: #666;">Your administrator can add health records so you can review them here.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div style="background: #fff; padding: 24px; border-radius: 18px; box-shadow: 0 16px 40px rgba(0,0,0,0.08); overflow-x:auto;">
                    <table style="width: 100%; border-collapse: collapse; min-width: 720px;">
                        <thead>
                            <tr style="background: #f8f9fb; color: #333; text-align: left;">
                                <th style="padding: 16px 14px;">Date</th>
                                <th style="padding: 16px 14px;">Record</th>
                                <th style="padding: 16px 14px;">Details</th>
                                <th style="padding: 16px 14px;">Added On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($healthRecords as $record): ?>
                                <tr style="border-top: 1px solid #edf2f7;">
                                    <td style="padding: 14px; vertical-align: top;"><?php echo htmlspecialchars(date('F j, Y', strtotime($record['record_date']))); ?></td>
                                    <td style="padding: 14px; vertical-align: top;"><?php echo htmlspecialchars($record['record_type']); ?></td>
                                    <td style="padding: 14px; vertical-align: top; white-space: pre-wrap; word-break: break-word; color: #444;">
                                        <?php echo nl2br(htmlspecialchars($record['description'])); ?>
                                    </td>
                                    <td style="padding: 14px; vertical-align: top;"><?php echo htmlspecialchars(date('F j, Y \a\t g:i a', strtotime($record['created_at']))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>

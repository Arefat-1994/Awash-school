<?php
// recent.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager') {
    header("Location: shared_login.php");
    exit();
}
$manager_name = $_SESSION['username'] ?? 'Manager';

// Database connection
require_once 'db.php';

// Get filter from URL
$filter = $_GET['filter'] ?? 'all';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recent Activities - Awash Bank</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
  --primary: #005baa;
  --primary-dark: #003e7e;
  --accent: #28a745;
  --danger: #dc3545;
  --warning: #ffc107;
  --info: #17a2b8;
  --light: #f8f9fa;
  --dark: #343a40;
  --gray: #6c757d;
  --shadow: 0 4px 12px rgba(0,0,0,0.1);
  --radius: 12px;
}

body {
  font-family: "Segoe UI", "Roboto", Arial, sans-serif;
  background: linear-gradient(135deg, #f3f6f9 0%, #e9ecef 100%);
  margin: 0;
  padding: 0;
  min-height: 100vh;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 20px;
}

.header {
  background: white;
  padding: 25px;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  margin-bottom: 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.back-btn {
  background: var(--primary);
  color: white;
  padding: 12px 24px;
  border-radius: 8px;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  transition: all 0.3s ease;
  font-weight: 500;
}

.back-btn:hover {
  background: var(--primary-dark);
  transform: translateY(-2px);
  color: white;
  text-decoration: none;
}

.activity-filters {
  display: flex;
  gap: 10px;
  margin-bottom: 25px;
  flex-wrap: wrap;
  background: white;
  padding: 20px;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
}

.filter-btn {
  padding: 10px 20px;
  border: 2px solid var(--primary);
  background: white;
  color: var(--primary);
  border-radius: 25px;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: 500;
  text-decoration: none;
  display: inline-block;
}

.filter-btn.active, .filter-btn:hover {
  background: var(--primary);
  color: white;
  text-decoration: none;
}

.activity-table {
  background: white;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  overflow: hidden;
}

.table-header {
  background: var(--primary);
  color: white;
  padding: 20px;
  display: grid;
  grid-template-columns: 50px 1fr 1fr 1fr 120px;
  gap: 15px;
  font-weight: 600;
}

.table-row {
  display: grid;
  grid-template-columns: 50px 1fr 1fr 1fr 120px;
  gap: 15px;
  padding: 18px 20px;
  border-bottom: 1px solid #eee;
  align-items: center;
  transition: all 0.3s ease;
}

.table-row:hover {
  background: #f8f9fa;
  transform: translateX(5px);
}

.table-row:last-child {
  border-bottom: none;
}

.activity-icon {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: rgba(0,91,170,0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--primary);
  font-size: 16px;
}

.status-badge {
  padding: 8px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  text-align: center;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-approved { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.status-pending { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
.status-rejected { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
.status-new { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
.status-verified { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: var(--gray);
}

.empty-state i {
  font-size: 48px;
  margin-bottom: 15px;
  opacity: 0.5;
}

@media (max-width: 768px) {
  .table-header, .table-row {
    grid-template-columns: 40px 1fr 1fr;
    gap: 10px;
  }
  
  .table-header :nth-child(4),
  .table-row :nth-child(4),
  .table-header :nth-child(5),
  .table-row :nth-child(5) {
    display: none;
  }
  
  .header {
    flex-direction: column;
    gap: 15px;
    text-align: center;
  }
}
</style>
</head>
<body>

<div class="container">
    <div class="header">
        <div>
            <h1 style="margin: 0; color: var(--primary); font-size: 28px;">Recent Activities</h1>
            <p style="margin: 5px 0 0 0; color: var(--gray); font-size: 16px;">Complete overview of all system activities and transactions</p>
        </div>
        <a href="manager_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="activity-filters">
        <a href="recent.php?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">
            All Activities
        </a>
        <a href="recent.php?filter=payment" class="filter-btn <?php echo $filter === 'payment' ? 'active' : ''; ?>">
            Payments
        </a>
        <a href="recent.php?filter=registration" class="filter-btn <?php echo $filter === 'registration' ? 'active' : ''; ?>">
            Registrations
        </a>
        <a href="recent.php?filter=pending" class="filter-btn <?php echo $filter === 'pending' ? 'active' : ''; ?>">
            Pending Approval
        </a>
    </div>

    <div class="activity-table">
        <div class="table-header">
            <div>#</div>
            <div>Activity Type</div>
            <div>Details</div>
            <div>Date & Time</div>
            <div>Status</div>
        </div>

        <?php
        try {
            // Build query based on filter
            $query = "";
            switch ($filter) {
                case 'payment':
                    $query = "SELECT 'payment' as type, id, amount, full_name, created_at, status, fee_type 
                             FROM payments 
                             ORDER BY created_at DESC";
                    break;
                case 'registration':
                    $query = "SELECT 'registration' as type, id, NULL as amount, full_name, created_at, status, NULL as fee_type 
                             FROM students 
                             ORDER BY created_at DESC";
                    break;
                case 'pending':
                    $query = "SELECT 'payment' as type, id, amount, full_name, created_at, status, fee_type 
                             FROM payments 
                             WHERE status = 'pending'
                             ORDER BY created_at DESC";
                    break;
                default: // all
                    $query = "(SELECT 'payment' as type, id, amount, full_name, created_at, status, fee_type 
                             FROM payments)
                             UNION ALL
                             (SELECT 'registration' as type, id, NULL as amount, full_name, created_at, status, NULL as fee_type 
                             FROM students)
                             ORDER BY created_at DESC 
                             LIMIT 100";
                    break;
            }
            
            $stmt = $pdo->query($query);
            $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($activities)) {
                echo '
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No Activities Found</h3>
                    <p>There are no ' . $filter . ' activities to display at the moment.</p>
                </div>';
            } else {
                foreach ($activities as $index => $activity) {
                    $type = $activity['type'];
                    $name = htmlspecialchars($activity['full_name']);
                    $amount = isset($activity['amount']) && $activity['amount'] !== null ? 'ETB ' . number_format($activity['amount'], 2) : '';
                    $feeType = isset($activity['fee_type']) && $activity['fee_type'] ? ' (' . $activity['fee_type'] . ')' : '';
                    $date = $activity['created_at'];
                    $status = $activity['status'];
                    $formattedDate = date('M j, Y g:i A', strtotime($date));
                    
                    switch ($type) {
                        case 'payment':
                            $icon = 'fa-money-bill-wave';
                            $title = "Payment Transaction";
                            $details = "{$name}" . ($amount ? " - {$amount}{$feeType}" : "");
                            $statusClass = "status-" . $status;
                            $statusText = ucfirst($status);
                            break;
                            
                        case 'registration':
                            $icon = 'fa-user-plus';
                            $title = "Student Registration";
                            $details = $name;
                            $statusClass = $status == 'approved' ? 'status-verified' : 'status-new';
                            $statusText = $status == 'approved' ? 'Verified' : 'New';
                            break;
                    }
                    
                    echo "
                    <div class='table-row' data-type='{$type}'>
                        <div class='activity-icon'>
                            <i class='fas {$icon}'></i>
                        </div>
                        <div><strong>{$title}</strong></div>
                        <div>{$details}</div>
                        <div>{$formattedDate}</div>
                        <div class='status-badge {$statusClass}'>{$statusText}</div>
                    </div>";
                }
            }
            
        } catch (PDOException $e) {
            echo "<div class='empty-state'>
                    <i class='fas fa-exclamation-triangle'></i>
                    <h3>Database Error</h3>
                    <p>Unable to load activities: " . htmlspecialchars($e->getMessage()) . "</p>
                  </div>";
        }
        ?>
    </div>
</div>

</body>
</html>
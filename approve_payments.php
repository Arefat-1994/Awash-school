<?php  
session_start(); 
include('config.php'); 

// Check admin login using shared login system
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: shared_login.php");
    exit();
}
$admin_name = $_SESSION['username'] ?? 'Admin';

// Handle Complete or Fail actions (only pending)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    // Updated status values to match your enum
    if ($action == 'verify') {
        $status = 'admin_verified';
    } else {
        $status = 'pending'; // Default fallback
    }

    if ($status) {
        $stmt = $conn->prepare("UPDATE payments SET status=?, admin_verified_by=?, admin_verified_at=NOW() WHERE id=? AND status='pending'");
        $stmt->bind_param("ssi", $status, $admin_name, $id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            $success_message = "Payment successfully verified!";
        } else {
            $error_message = "Failed to verify payment. It may have already been processed.";
        }
    }

    // Redirect to same page with search preserved
    $redirect_url = "approve_payments.php";
    if (!empty($_GET['search'])) {
        $redirect_url .= "?search=" . urlencode($_GET['search']);
    }
    if (!empty($_GET['status'])) {
        $redirect_url .= (strpos($redirect_url, '?') === false ? '?' : '&') . "status=" . urlencode($_GET['status']);
    }
    if (isset($_GET['view_id'])) {
        $redirect_url .= (strpos($redirect_url, '?') === false ? '?' : '&') . "view_id=" . $id;
    }
    header("Location: " . $redirect_url);
    exit();
}

// Handle search and filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build search SQL
$search_sql = "WHERE 1=1";
if(!empty($search)) {
    $search_safe = $conn->real_escape_string($search);
    $search_sql .= " AND (s.full_name LIKE '%$search_safe%' 
                    OR s.phone_number LIKE '%$search_safe%' 
                    OR p.school_account LIKE '%$search_safe%' 
                    OR p.fee_type LIKE '%$search_safe%')";
}

// Updated status filter values - now working properly
if(!empty($status_filter) && in_array($status_filter, ['admin_verified','manager_verified','pending'])) {
    $search_sql .= " AND p.status='$status_filter'";
}

// Get counts for each status for the filter buttons
$count_all = $conn->query("SELECT COUNT(*) as total FROM payments p LEFT JOIN students s ON p.student_id = s.id $search_sql")->fetch_assoc()['total'];
$count_pending = $conn->query("SELECT COUNT(*) as total FROM payments p LEFT JOIN students s ON p.student_id = s.id WHERE p.status='pending'")->fetch_assoc()['total'];
$count_manager = $conn->query("SELECT COUNT(*) as total FROM payments p LEFT JOIN students s ON p.student_id = s.id WHERE p.status='manager_verified'")->fetch_assoc()['total'];
$count_admin = $conn->query("SELECT COUNT(*) as total FROM payments p LEFT JOIN students s ON p.student_id = s.id WHERE p.status='admin_verified'")->fetch_assoc()['total'];

// Fetch payments
$sql = "SELECT p.*, s.full_name, s.phone_number, s.account_number, s.school_name, s.nid_number, s.email 
        FROM payments p 
        LEFT JOIN students s ON p.student_id = s.id 
        $search_sql 
        ORDER BY p.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Payments - Admin Panel</title>
<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body { 
    font-family: Arial; 
    background-color: #f3f6f9; 
    margin: 0; 
    padding: 0; 
    transition: margin-left 0.3s;
    line-height: 1.6;
}

.topbar { 
    background: #005baa; 
    color: white; 
    padding: 15px; 
    text-align: right; 
    position: fixed; 
    top: 0; 
    left: 0; 
    right: 0; 
    z-index: 1000; 
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.menu-btn { 
    font-size: 25px; 
    cursor: pointer; 
    float: left; 
    margin-right: 20px; 
    color: white;
}

.sidebar { 
    width: 220px; 
    background: #222; 
    color: white; 
    position: fixed; 
    top: 60px; 
    bottom: 0; 
    left: -220px; 
    transition: left 0.3s; 
    padding-top: 20px; 
    z-index: 999; 
    overflow-y: auto;
}

.sidebar a { 
    display: block; 
    color: white; 
    padding: 10px 20px; 
    text-decoration: none;
}

.sidebar a:hover { 
    background: #005baa; 
}

.main-content { 
    margin-left: 0; 
    margin-top: 60px; 
    padding: 20px; 
    transition: margin-left 0.3s; 
}

/* Search Form */
.search-form {
    background: white;
    padding: 15px;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

.search-form input[type="text"] { 
    padding: 8px 12px; 
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    flex: 1;
    min-width: 200px;
}

.search-form select, 
.search-form button {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.search-form button {
    background: #005baa;
    color: white;
    border: none;
    cursor: pointer;
    transition: background 0.3s;
}

.search-form button:hover {
    background: #004080;
}

.search-form a button {
    background: #6c757d;
}

.search-form a button:hover {
    background: #5a6268;
}

/* Quick Filter Buttons */
.quick-filters {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 8px 16px;
    border: 1px solid #ddd;
    border-radius: 6px;
    background: white;
    cursor: pointer;
    transition: all 0.3s;
    font-size: 13px;
    text-decoration: none;
    color: #333;
    display: flex;
    align-items: center;
    gap: 5px;
}

.filter-btn:hover {
    background: #f8f9fa;
    border-color: #005baa;
}

.filter-btn.active {
    background: #005baa;
    color: white;
    border-color: #005baa;
}

.filter-count {
    background: #6c757d;
    color: white;
    padding: 2px 6px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: bold;
}

.filter-btn.active .filter-count {
    background: rgba(255,255,255,0.3);
}

.search-results-info {
    background: #e7f3ff;
    padding: 10px 15px;
    border-radius: 5px;
    margin-bottom: 15px;
    border-left: 4px solid #005baa;
    font-size: 14px;
}

/* Success/Error Messages */
.alert {
    padding: 12px 15px;
    border-radius: 5px;
    margin-bottom: 15px;
    font-weight: 500;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border-left: 4px solid #28a745;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

/* Table Styles */
table { 
    border-collapse: collapse; 
    width: 100%; 
    background: white; 
    box-shadow: 0 0 10px rgba(0,0,0,0.1); 
    margin-top: 20px;
}

th, td { 
    padding: 12px 8px; 
    border: 1px solid #ddd; 
    text-align: center; 
    font-size: 14px;
}

th { 
    background-color: #003366; 
    color: white;
}

/* Button Styles */
.btn { 
    padding: 6px 12px; 
    border: none; 
    border-radius: 4px; 
    color: white; 
    cursor: pointer; 
    text-decoration: none; 
    font-weight: bold; 
    margin: 2px;
    display: inline-block;
    font-size: 13px;
    transition: all 0.3s;
}

.verify { 
    background-color: #28a745; 
}

.verify:hover { 
    background-color: #218838; 
    transform: translateY(-1px);
}

.view-btn { 
    background-color: #005baa; 
}

.view-btn:hover { 
    background-color: #004080; 
    transform: translateY(-1px);
}

.disabled-btn {
    background-color: #6c757d;
    cursor: not-allowed;
    opacity: 0.6;
}

.disabled-btn:hover {
    background-color: #6c757d;
    transform: none;
}

/* Status Styles */
.admin_verified { 
    color: #28a745; 
    font-weight: bold; 
}

.manager_verified { 
    color: #17a2b8; 
    font-weight: bold; 
}

.pending { 
    color: #ffc107; 
    font-weight: bold; 
}

.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: bold;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-manager {
    background: #d1ecf1;
    color: #0c5460;
}

.status-admin {
    background: #d4edda;
    color: #155724;
}

/* Student Details View */
.student-details {
    background: white;
    padding: 20px;
    margin: 20px 0;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.detail-row {
    display: flex;
    margin-bottom: 12px;
    padding: 10px;
    border-bottom: 1px solid #eee;
    flex-wrap: wrap;
}

.detail-label {
    font-weight: bold;
    width: 200px;
    color: #005baa;
    font-size: 14px;
}

.detail-value {
    flex: 1;
    font-size: 14px;
    min-width: 200px;
}

.action-buttons {
    text-align: center;
    margin-top: 25px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #dee2e6;
}

.action-buttons h4 {
    color: #005baa;
    margin-bottom: 15px;
    font-size: 16px;
}

h1 { 
    text-align: center; 
    color: #003366; 
    margin-top: 0;
}

.no-data {
    text-align: center;
    padding: 40px;
    background: white;
    border-radius: 8px;
    color: #666;
    font-size: 16px;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .main-content {
        padding: 15px;
    }
}

@media (max-width: 992px) {
    .detail-label {
        width: 180px;
    }
    
    th, td {
        padding: 10px 6px;
        font-size: 13px;
    }
}

@media (max-width: 768px) {
    body {
        padding: 10px;
    }
    
    .header {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    
    .search-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-form input[type="text"] {
        min-width: 100%;
    }
    
    .search-form .button-group {
        display: flex;
        gap: 10px;
    }
    
    .quick-filters {
        justify-content: center;
    }
    
    /* Responsive table */
    table {
        display: block;
        overflow-x: auto;
        white-space: nowrap;
    }
    
    th, td {
        padding: 8px 4px;
        font-size: 12px;
    }
    
    .view-btn, .verify {
        padding: 4px 8px;
        font-size: 12px;
    }
    
    .detail-row {
        flex-direction: column;
        gap: 5px;
    }
    
    .detail-label {
        width: 100%;
        margin-bottom: 5px;
    }
    
    .detail-value {
        min-width: 100%;
    }
    
    .action-buttons {
        padding: 15px;
    }
}

@media (max-width: 576px) {
    .main-content {
        padding: 10px;
    }
    
    .student-details {
        padding: 15px;
    }
    
    .detail-row {
        padding: 8px 0;
    }
    
    .search-form .button-group {
        flex-direction: column;
    }
    
    .quick-filters {
        flex-direction: column;
    }
    
    .filter-btn {
        justify-content: center;
    }
    
    th, td {
        padding: 6px 3px;
        font-size: 11px;
    }
}

@media (max-width: 480px) {
    body {
        padding: 5px;
    }
    
    th, td {
        padding: 4px 2px;
        font-size: 10px;
    }
    
    .view-btn, .verify {
        padding: 3px 6px;
        font-size: 10px;
    }
}
</style>
</head>
<body>
<div class="topbar">
    <span class="menu-btn" onclick="toggleMenu()">☰</span>
    <span>Welcome, <?php echo htmlspecialchars($admin_name ?? ''); ?> | <a href="shared_logout.php" style="color:white;">Logout</a></span>
</div>

<div class="sidebar" id="sidebar">
   <a href="admin_dashboard.php">🏠 Home</a>
    <a href="view_information.php">📖 View Information</a>
    <a href="approve_registration.php">✅ Approve Registration</a>
    <a href="approve_payments.php">💰 Verify Payments</a>
    <a href="generate_report.php">📊 Generate Report</a>
    <a href="update_school.php">🏫 Update School Info</a>
    <a href="reset_password.php">🔐 Reset Password</a>
    <a href="manage_students.php"> Manage Students</a>
    <a href="manage_staff.php"> Manage staff</a>
</div>


<div class="main-content" id="main-content">
    <img src="logo awash.png" alt="Awash Bank Logo" style="width: 50px; margin-top: 50px;">
    <h1>Verify Payments - Admin Panel</h1>

    <!-- Success/Error Messages -->
    <?php if(isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if(isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <!-- Search Form -->
    <form method="get" class="search-form">
        <input type="text" name="search" placeholder="Search by Name, Phone, School Account, Fee Type" value="<?php echo htmlspecialchars($search ?? ''); ?>">
        <select name="status">
            <option value="">All Status</option>
            <option value="pending" <?php if($status_filter=='pending') echo 'selected'; ?>>Pending</option>
            <option value="manager_verified" <?php if($status_filter=='manager_verified') echo 'selected'; ?>>Manager Verified</option>
            <option value="admin_verified" <?php if($status_filter=='admin_verified') echo 'selected'; ?>>Admin Verified</option>
        </select>
        <div class="button-group">
            <button type="submit">Search</button>
            <?php if($search || $status_filter): ?>
                <a href="approve_payments.php"><button type="button">Reset</button></a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Quick Filter Buttons -->
    <div class="quick-filters">
        <a href="approve_payments.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?>" class="filter-btn <?php echo empty($status_filter) ? 'active' : ''; ?>">
            📊 All Payments <span class="filter-count"><?php echo $count_all; ?></span>
        </a>
        <a href="approve_payments.php<?php echo !empty($search) ? '?search=' . urlencode($search) . '&' : '?'; ?>status=pending" class="filter-btn <?php echo $status_filter=='pending' ? 'active' : ''; ?>">
            ⏳ Pending <span class="filter-count"><?php echo $count_pending; ?></span>
        </a>
        <a href="approve_payments.php<?php echo !empty($search) ? '?search=' . urlencode($search) . '&' : '?'; ?>status=manager_verified" class="filter-btn <?php echo $status_filter=='manager_verified' ? 'active' : ''; ?>">
            👨‍💼 Manager Verified <span class="filter-count"><?php echo $count_manager; ?></span>
        </a>
        <a href="approve_payments.php<?php echo !empty($search) ? '?search=' . urlencode($search) . '&' : '?'; ?>status=admin_verified" class="filter-btn <?php echo $status_filter=='admin_verified' ? 'active' : ''; ?>">
            ✅ Admin Verified <span class="filter-count"><?php echo $count_admin; ?></span>
        </a>
    </div>

    <!-- Search Results Info -->
    <?php if(!empty($search) || !empty($status_filter)): ?>
        <div class="search-results-info">
            <?php if(!empty($search)): ?>
                <strong>Search Results for:</strong> "<?php echo htmlspecialchars($search); ?>" 
            <?php endif; ?>
            <?php if(!empty($status_filter)): ?>
                <?php if(!empty($search)): ?> | <?php endif; ?>
                <strong>Status:</strong> <?php echo ucfirst(str_replace('_', ' ', $status_filter)); ?>
            <?php endif; ?>
            <strong>Found:</strong> <?php echo $result->num_rows; ?> payment(s)
        </div>
    <?php endif; ?>

    <!-- Payment Details View Section -->
    <?php if(isset($_GET['view_id'])): ?>
        <?php 
        $view_id = $conn->real_escape_string($_GET['view_id']);
        $view_sql = "SELECT p.*, s.full_name, s.phone_number, s.account_number, s.school_name, s.nid_number, s.email 
                    FROM payments p 
                    LEFT JOIN students s ON p.student_id = s.id 
                    WHERE p.id = '$view_id'";
        $view_result = $conn->query($view_sql);
        if($view_result && $view_result->num_rows > 0):
            $payment = $view_result->fetch_assoc();
        ?>
        <div class="student-details">
            <h3 style="color: #005baa; border-bottom: 2px solid #005baa; padding-bottom: 10px; margin-bottom: 20px;">Payment Complete Information</h3>
            
            <div class="detail-row">
                <div class="detail-label">Full Name:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['full_name'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Account Number:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['account_number'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">School Name:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['school_name'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">School Account:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['school_account'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Fee Type:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['fee_type'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Amount:</div>
                <div class="detail-value"><?php echo number_format($payment['amount'] ?? 0, 2); ?> ETB</div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Phone Number:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['phone_number'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">National ID:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['nid_number'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Email:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['email'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Status:</div>
                <div class="detail-value">
                    <?php
                    $status_class = '';
                    $status_text = '';
                    switch($payment['status']) {
                        case 'admin_verified':
                            $status_class = 'status-admin';
                            $status_text = 'Admin Verified';
                            break;
                        case 'manager_verified':
                            $status_class = 'status-manager';
                            $status_text = 'Manager Verified';
                            break;
                        case 'pending':
                        default:
                            $status_class = 'status-pending';
                            $status_text = 'Pending';
                            break;
                    }
                    echo "<span class='status-badge $status_class'>$status_text</span>";
                    ?>
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Payment Date:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['created_at'] ?? ''); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Verified By:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['admin_verified_by'] ?? 'Not verified yet'); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Verification Date:</div>
                <div class="detail-value"><?php echo htmlspecialchars($payment['admin_verified_at'] ?? 'Not verified yet'); ?></div>
            </div>
            
            <!-- Action Buttons Section -->
            <div class="action-buttons">
                <h4>Payment Verification</h4>
                <?php if($payment['status'] === 'pending'): ?>
                    <a href="approve_payments.php?action=verify&id=<?php echo $payment['id']; ?>&view_id=<?php echo $payment['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>" class="btn verify" onclick="return confirmAction('verify')">✅ Verify Payment</a>
                <?php else: ?>
                    <p style="color: #666; font-style: italic;">
                        This payment has already been 
                        <?php 
                            if($payment['status']=='admin_verified') echo "<span class='admin_verified'>ADMIN VERIFIED</span>";
                            elseif($payment['status']=='manager_verified') echo "<span class='manager_verified'>MANAGER VERIFIED</span>";
                        ?>.
                        No further action can be taken.
                    </p>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 25px; text-align: center;">
                <a href="approve_payments.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? (empty($search) ? '?' : '&') . 'status=' . urlencode($status_filter) : ''; ?>">
                    <button class="btn view-btn">← Back to Payment List</button>
                </a>
            </div>
        </div>
        <?php else: ?>
            <div class="no-data" style="background: #ffdddd; color: #b30000;">
                Payment not found.
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Main Payment Table -->
    <?php if(!isset($_GET['view_id'])): ?>
        <?php if($result && $result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Phone Number</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>School Account</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['full_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['phone_number'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['fee_type'] ?? ''); ?></td>
                            <td><?php echo number_format($row['amount'] ?? 0, 2); ?> ETB</td>
                            <td><?php echo htmlspecialchars($row['school_account'] ?? ''); ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                switch($row['status']) {
                                    case 'admin_verified':
                                        $status_class = 'status-admin';
                                        $status_text = 'Admin Verified';
                                        break;
                                    case 'manager_verified':
                                        $status_class = 'status-manager';
                                        $status_text = 'Manager Verified';
                                        break;
                                    case 'pending':
                                    default:
                                        $status_class = 'status-pending';
                                        $status_text = 'Pending';
                                        break;
                                }
                                echo "<span class='status-badge $status_class'>$status_text</span>";
                                ?>
                            </td>
                            <td>
                                <a href="approve_payments.php?view_id=<?php echo $row['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>" class="btn view-btn">View</a>
                                
                                <?php if($row['status'] == 'pending'): ?>
                                    <a href="approve_payments.php?action=verify&id=<?php echo $row['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>" class="btn verify" onclick="return confirmAction('verify')">Verify</a>
                                <?php else: ?>
                                    <span class="btn disabled-btn">Verified</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data">
                <?php if(!empty($search) || !empty($status_filter)): ?>
                    No payments found for your search criteria
                <?php else: ?>
                    No payments found in the database
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
function toggleMenu() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    if (sidebar.style.left === '-220px' || sidebar.style.left === '') {
        sidebar.style.left = '0px';
        mainContent.style.marginLeft = '220px';
    } else {
        sidebar.style.left = '-220px';
        mainContent.style.marginLeft = '0px';
    }
}

// Confirmation popup for Verify action
function confirmAction(action) {
    if(action === 'verify') {
        return confirm("⚠️ Are you sure you want to VERIFY this payment?\n\nThis action will mark the payment as 'Admin Verified' and cannot be undone.");
    }
    return false;
}

// Auto-submit form when dropdown changes
document.querySelector('select[name="status"]').addEventListener('change', function() {
    this.form.submit();
});
</script>

<?php $conn->close(); ?>
</body>
</html>
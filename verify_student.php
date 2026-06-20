<?php
// verify_student.php - Staff view only with filter
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: shared_login.php");
    exit();
}
include 'config.php';

$staff_name = $_SESSION['username'] ?? 'Staff';
$search_results = [];
$search_mode = $_POST['search_mode'] ?? 'registration';
$filter_status = $_GET['filter_status'] ?? 'all';
$search_term = $_POST['search_term'] ?? '';
$message = '';

// Handle Send to Manager action
if (isset($_POST['send_to_manager'])) {
    $item_id = $_POST['item_id'];
    $source_table = $_POST['source_table'];
    
    if ($source_table === 'branch_register') {
        // Update branch_register status
        $stmt = $conn->prepare("UPDATE branch_register SET status = 'pending', forwarded_by = ?, forwarded_at = NOW() WHERE id = ?");
    } else {
        // Update branch_payments status
        $stmt = $conn->prepare("UPDATE branch_payments SET status = 'pending', forwarded_by = ?, forwarded_at = NOW() WHERE id = ?");
    }
    
    $stmt->bind_param("si", $staff_name, $item_id);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Successfully sent to manager for verification!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error sending to manager: ' . $conn->error . '</div>';
    }
}

// Build SQL based on filter and search
$where_clause = "";
$params = [];
$types = "";
$like_term = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $search_term = $_POST['search_term'];
    $search_mode = $_POST['search_mode'];
    $like_term = "%$search_term%";
    
    // Use correct column names based on table structure
    if ($search_mode === 'registration') {
        // For branch_register table
        $where_clause .= " AND (full_name LIKE ? OR phone_number LIKE ? OR account_number LIKE ? OR email LIKE ? OR nid_number LIKE ?)";
        $types .= "sssss";
        $params = [$like_term, $like_term, $like_term, $like_term, $like_term];
    } else {
        // For branch_payments table
        $where_clause .= " AND (full_name LIKE ? OR phone LIKE ? OR account LIKE ? OR email LIKE ? OR school LIKE ?)";
        $types .= "sssss";
        $params = [$like_term, $like_term, $like_term, $like_term, $like_term];
    }
}

// Add filter for verified/pending
$status_condition = "";
if ($filter_status === 'verified') {
    $status_condition = " AND (status='manager_verified' OR status='admin_verified')";
} elseif ($filter_status === 'pending') {
    $status_condition = " AND status='pending'";
} elseif ($filter_status === 'not_forwarded') {
    $status_condition = " AND (status IS NULL OR status='' OR status='draft')";
}

if ($search_mode === 'registration') {
    // Search in branch_register table with correct column names
    $sql = "SELECT id, full_name, phone_number, email, account_number, school_name, branch_name, branch_code, status, created_at, 'branch_register' as source_table 
            FROM branch_register 
            WHERE 1 $where_clause $status_condition 
            ORDER BY 
            CASE 
                WHEN status = 'pending' THEN 1
                WHEN status IS NULL OR status = '' THEN 2
                ELSE 3
            END, created_at DESC";
} else {
    // Search in branch_payments table with correct column names
    $sql = "SELECT id, full_name, phone, email, account, school, fee_type, amount, status, created_at, 'branch_payments' as source_table 
            FROM branch_payments 
            WHERE 1 $where_clause $status_condition 
            ORDER BY 
            CASE 
                WHEN status = 'pending' THEN 1
                WHEN status IS NULL OR status = '' THEN 2
                ELSE 3
            END, created_at DESC";
}

$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$search_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Student Verification</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
    --primary: #005baa;
    --secondary: #003366;
    --success: #28a745;
    --warning: #ffc107;
    --danger: #dc3545;
    --info: #17a2b8;
    --light: #f8f9fa;
    --dark: #343a40;
}

body { 
    font-family: "Segoe UI", Arial, sans-serif; 
    background: linear-gradient(135deg, #f3f6f9 0%, #e9ecef 100%);
    margin: 0; 
    padding: 0; 
    min-height: 100vh;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin: 15px 0;
    border: 1px solid transparent;
    font-weight: 500;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border-color: #c3e6cb;
}

.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border-color: #f5c6cb;
}

.topbar { 
    background: var(--primary); 
    color: white; 
    padding: 15px 20px; 
    position: fixed; 
    top: 0; 
    left: 0; 
    right: 0; 
    z-index: 1000; 
    display: flex; 
    justify-content: space-between; 
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.topbar .welcome-text {
    font-size: 16px;
    font-weight: 500;
}

.logout-link {
    color: #ffd700 !important;
    text-decoration: none;
    padding: 8px 15px;
    border-radius: 5px;
    background: rgba(255,255,255,0.1);
    transition: all 0.3s;
}

.logout-link:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-1px);
}

.sidebar { 
    position: fixed; 
    top: 0; 
    left: -280px; 
    width: 280px; 
    height: 100%; 
    background: var(--secondary); 
    color: white; 
    padding-top: 70px; 
    transition: 0.4s; 
    overflow-y: auto; 
    z-index: 999;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

.sidebar.active { left: 0; }

.sidebar a { 
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 25px; 
    color: white; 
    text-decoration: none; 
    font-size: 15px;
    border-left: 3px solid transparent;
    transition: all 0.3s;
}

.sidebar a:hover { 
    background: rgba(255,255,255,0.1);
    border-left: 3px solid #ffd700;
    padding-left: 30px;
}

.sidebar a.active { 
    background: rgba(255,255,255,0.15);
    border-left: 3px solid #ffd700;
}

.close-btn { 
    position: absolute; 
    top: 20px; 
    right: 20px; 
    font-size: 24px; 
    background: none; 
    border: none; 
    color: white; 
    cursor: pointer;
    transition: transform 0.3s;
}

.close-btn:hover {
    transform: scale(1.1);
}

.menu-btn {
    background: none;
    border: none;
    color: white;
    font-size: 24px;
    cursor: pointer;
    padding: 8px;
    border-radius: 5px;
    transition: background 0.3s;
}

.menu-btn:hover {
    background: rgba(255,255,255,0.1);
}

.main-content { 
    margin-top: 80px; 
    padding: 25px; 
    transition: margin-left 0.3s;
    max-width: 1400px;
    margin-left: auto;
    margin-right: auto;
}

.content-shift { margin-left: 280px; }

.card { 
    background: white; 
    padding: 25px; 
    border-radius: 12px; 
    margin: 20px 0; 
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    border: 1px solid rgba(0,0,0,0.05);
}

.search-form {
    display: grid;
    grid-template-columns: 1fr 2fr 1fr;
    gap: 15px;
    align-items: end;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-label {
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--dark);
}

.form-select, .form-input {
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 15px;
    transition: all 0.3s;
    background: white;
}

.form-select:focus, .form-input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
}

.btn {
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    color: white;
    cursor: pointer;
    font-weight: 600;
    font-size: 15px;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
}

.btn-primary {
    background: var(--primary);
}

.btn-primary:hover {
    background: #004494;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.btn-success {
    background: var(--success);
}

.btn-success:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
}

.btn-warning {
    background: var(--warning);
    color: var(--dark);
}

.btn-warning:hover {
    background: #e0a800;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 193, 7, 0.3);
}

.btn-sm {
    padding: 8px 16px;
    font-size: 14px;
}

.filter-buttons {
    display: flex;
    gap: 10px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 10px 20px;
    border: 2px solid var(--primary);
    border-radius: 25px;
    background: white;
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.filter-btn:hover {
    background: var(--primary);
    color: white;
    transform: translateY(-2px);
}

.filter-btn.active {
    background: var(--primary);
    color: white;
}

.table-container {
    overflow-x: auto;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    margin-top: 25px;
}

table {
    border-collapse: collapse;
    width: 100%;
    background: white;
    border-radius: 10px;
    overflow: hidden;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #e9ecef;
}

th {
    background: var(--secondary);
    color: white;
    font-weight: 600;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

tr:hover {
    background: #f8f9fa;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.status-verified {
    background: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.status-manager_verified {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-draft, .status-null {
    background: #e2e3e5;
    color: #383d41;
    border: 1px solid #d6d8db;
}

.source-badge {
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.source-register {
    background: #e7f3ff;
    color: var(--primary);
}

.source-payment {
    background: #e8f5e8;
    color: var(--success);
}

.no-results {
    text-align: center;
    padding: 40px;
    color: #6c757d;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    margin: 20px 0;
}

.no-results i {
    font-size: 64px;
    margin-bottom: 20px;
    color: #dee2e6;
}

.no-results h3 {
    color: #6c757d;
    margin-bottom: 15px;
}

.no-results p {
    color: #6c757d;
    margin-bottom: 10px;
}

.text-muted {
    color: #6c757d !important;
}

.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.forward-info {
    font-size: 11px;
    color: #6c757d;
    margin-top: 4px;
}

.additional-info {
    font-size: 12px;
    color: #6c757d;
    margin-top: 4px;
}

@media (max-width: 1024px) {
    .search-form {
        grid-template-columns: 1fr;
    }
    
    .main-content {
        padding: 15px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}

@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        left: -100%;
    }
    
    .sidebar.active {
        left: 0;
    }
    
    .main-content {
        margin-left: 0 !important;
    }
    
    .table-container {
        font-size: 14px;
    }
    
    th, td {
        padding: 10px 8px;
    }
    
    .filter-buttons {
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .topbar {
        padding: 12px 15px;
    }
    
    .card {
        padding: 20px 15px;
    }
    
    .btn {
        padding: 10px 20px;
        font-size: 14px;
    }
}
</style>
</head>
<body>

<div class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    <div class="welcome-text">
        Welcome, <?php echo htmlspecialchars($staff_name); ?> 
        | <a href="shared_logout.php" class="logout-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="sidebar" id="sidebar">
    <button class="close-btn" onclick="toggleSidebar()">
        <i class="fas fa-times"></i>
    </button>
    <a href="staff_dashboard.php">
        <i class="fas fa-home"></i> Dashboard
    </a>
    <a href="record_payment.php">
        <i class="fas fa-money-bill-wave"></i> Record Payments
    </a>
    <a href="branch_register.php">
        <i class="fas fa-money-bill-wave"></i> Record Payments
    </a>
    <a href="verify_student.php" class="active">
        <i class="fas fa-search"></i> Verification Status
    </a>
    <a href="pending_to_manager.php">
        <i class="fas fa-paper-plane"></i> Forward to Manager
    </a>
     <a href="teller_deposit.php">
        <i class="fas fa-paper-plane"></i> Branch deposit
    </a>
</div>

<div class="main-content" id="main-content">
    <h2 style="color: var(--secondary); margin-bottom: 25px;">
        <i class="fas fa-user-check"></i> Student Verification Status
    </h2>

    <?php echo $message; ?>

    <div class="card">
        <form method="POST" class="search-form">
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-filter"></i> Search Type
                </label>
                <select name="search_mode" class="form-select">
                    <option value="registration" <?= $search_mode=='registration' ? 'selected' : '' ?>>
                        📝 Registered by Branch
                    </option>
                    <option value="payment" <?= $search_mode=='payment' ? 'selected' : '' ?>>
                        💰 Paid by Branch
                    </option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-search"></i> Search Students
                </label>
                <input type="text" name="search_term" class="form-input" 
                       placeholder="Search by name, phone, email, account, NID, or school..." 
                       value="<?= htmlspecialchars($search_term) ?>">
            </div>
            
            <div class="form-group">
                <button type="submit" name="search" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </form>

        <!-- Filter buttons -->
        <div class="filter-buttons">
            <a href="?filter_status=all" class="filter-btn <?= $filter_status=='all' ? 'active' : '' ?>">
                <i class="fas fa-list"></i> All
            </a>
            <a href="?filter_status=verified" class="filter-btn <?= $filter_status=='verified' ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i> Verified
            </a>
            <a href="?filter_status=pending" class="filter-btn <?= $filter_status=='pending' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i> Pending
            </a>
            <a href="?filter_status=not_forwarded" class="filter-btn <?= $filter_status=='not_forwarded' ? 'active' : '' ?>">
                <i class="fas fa-edit"></i> Not Forwarded
            </a>
        </div>
    </div>

    <?php if(!empty($search_results)): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Account</th>
                        <th>School/Branch</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($search_results as $row): 
                        $current_status = $row['status'] ?? 'draft';
                        $can_send_to_manager = in_array($current_status, ['', 'draft', null]);
                        
                        // Handle different column names for different tables
                        if ($row['source_table'] === 'branch_register') {
                            $phone = $row['phone_number'] ?? 'N/A';
                            $account = $row['account_number'] ?? 'N/A';
                            $school_branch = $row['branch_name'] ?? 'N/A';
                            $additional_info = $row['school_name'] ?? '';
                        } else {
                            $phone = $row['phone'] ?? 'N/A';
                            $account = $row['account'] ?? 'N/A';
                            $school_branch = $row['school'] ?? 'N/A';
                            $additional_info = $row['fee_type'] ? 'Fee: ' . $row['fee_type'] . ' - ETB ' . ($row['amount'] ?? '0') : '';
                        }
                    ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                            <?php if($additional_info): ?>
                                <div class="additional-info"><?= htmlspecialchars($additional_info) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($phone) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><code><?= htmlspecialchars($account) ?></code></td>
                        <td><?= htmlspecialchars($school_branch) ?></td>
                        <td>
                            <span class="source-badge <?= $row['source_table'] === 'branch_register' ? 'source-register' : 'source-payment' ?>">
                                <?= $row['source_table'] === 'branch_register' ? '📝 Registration' : '💰 Payment' ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?= $current_status ?>">
                                <i class="fas fa-<?= 
                                    $current_status === 'pending' ? 'clock' : 
                                    ($current_status === 'manager_verified' ? 'user-check' : 
                                    ($current_status === 'draft' ? 'edit' : 'check')) 
                                ?>"></i>
                                <?= $current_status ? ucfirst(str_replace('_', ' ', $current_status)) : 'Draft' ?>
                            </span>
                            <?php if(isset($row['forwarded_by'])): ?>
                                <div class="forward-info">
                                    Forwarded by: <?= htmlspecialchars($row['forwarded_by']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if($can_send_to_manager): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                                        <input type="hidden" name="source_table" value="<?= $row['source_table'] ?>">
                                        <button type="submit" name="send_to_manager" class="btn btn-warning btn-sm" 
                                                onclick="return confirm('Send this <?= $row['source_table'] === 'branch_register' ? 'registration' : 'payment' ?> to manager for verification?')">
                                            <i class="fas fa-paper-plane"></i> Send to Manager
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 12px;">
                                        <i class="fas fa-check"></i> Sent
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif(isset($_POST['search']) && !empty($search_term)): ?>
        <div class="no-results">
            <i class="fas fa-search"></i>
            <h3>No Results Found</h3>
            <p>No students found matching "<strong><?= htmlspecialchars($search_term) ?></strong>"</p>
            <p class="text-muted">Try adjusting your search terms or try a different search type.</p>
        </div>
    <?php elseif(isset($_POST['search'])): ?>
        <div class="no-results">
            <i class="fas fa-search"></i>
            <h3>No Search Term Entered</h3>
            <p>Please enter a search term to find students.</p>
            <p class="text-muted">You can search by name, phone, email, account, NID, or school.</p>
        </div>
    <?php else: ?>
        <div class="no-results">
            <i class="fas fa-users"></i>
            <h3>Ready to Search</h3>
            <p>Use the search form above to find students by registration or payment records.</p>
            <p class="text-muted">Select a search type and enter your search terms to begin.</p>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleSidebar(){
    const sidebar = document.getElementById("sidebar");
    const mainContent = document.getElementById("main-content");
    
    sidebar.classList.toggle("active");
    mainContent.classList.toggle("content-shift");
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.querySelector('.menu-btn');
    
    if (window.innerWidth <= 768 && sidebar.classList.contains('active')) {
        if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
            toggleSidebar();
        }
    }
});
</script>
</body>
</html>
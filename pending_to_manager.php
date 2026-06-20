<?php
// pending_to_manager.php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role']!=='staff'){
    header("Location: shared_login.php");
    exit();
}
include 'config.php';

$staff_name = $_SESSION['username'] ?? 'Staff';
$search_mode = $_POST['search_mode'] ?? 'registration';
$search_results = [];
$message = '';

// Handle bulk send to manager
if(isset($_POST['send_all_manager'])){
    $ids = $_POST['selected_ids'] ?? [];
    $table = $_POST['table_type'] ?? '';
    
    if(!empty($ids) && $table){
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        if($table === 'branch_register'){
            $sql = "UPDATE branch_register SET status='pending', forwarded_by=?, forwarded_at=NOW() WHERE id IN ($placeholders)";
        } else {
            $sql = "UPDATE branch_payments SET status='pending', forwarded_by=?, forwarded_at=NOW() WHERE id IN ($placeholders)";
        }
        
        $stmt = $conn->prepare($sql);
        $params = array_merge([$staff_name], $ids);
        $types = str_repeat('i', count($ids));
        $stmt->bind_param("s" . $types, ...$params);
        
        if($stmt->execute()){
            $message = '<div class="alert alert-success">✅ Successfully sent ' . count($ids) . ' items to manager!</div>';
        } else {
            $message = '<div class="alert alert-danger">❌ Error sending items to manager: ' . $conn->error . '</div>';
        }
    }
}

// Handle individual send to manager
if(isset($_POST['send_manager'])){
    $id = $_POST['id'];
    $table = $_POST['table'];
    
    if($table === 'branch_register'){
        $stmt = $conn->prepare("UPDATE branch_register SET status='pending', forwarded_by=?, forwarded_at=NOW() WHERE id=?");
    } else {
        $stmt = $conn->prepare("UPDATE branch_payments SET status='pending', forwarded_by=?, forwarded_at=NOW() WHERE id=?");
    }
    
    $stmt->bind_param("si", $staff_name, $id);
    
    if($stmt->execute()){
        $message = '<div class="alert alert-success">✅ Successfully sent to manager for verification!</div>';
    } else {
        $message = '<div class="alert alert-danger">❌ Error sending to manager: ' . $conn->error . '</div>';
    }
}

// Search for pending items
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['search'])) {
    $search_term = $_POST['search_term'] ?? '';
    $like_term = "%$search_term%";
    
    if($search_mode==='registration'){
        // Search in branch_register table for pending items
        $sql = "SELECT id, full_name, phone_number, email, account_number, school_name, branch_name, branch_code, status, created_at, 'branch_register' as source_table 
                FROM branch_register 
                WHERE (status IS NULL OR status = '' OR status = 'draft') 
                AND (full_name LIKE ? OR phone_number LIKE ? OR account_number LIKE ? OR email LIKE ? OR nid_number LIKE ? OR branch_name LIKE ?)
                ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $like_term, $like_term, $like_term, $like_term, $like_term, $like_term);
    } else { 
        // Search in branch_payments table for pending items
        $sql = "SELECT id, full_name, phone, email, account, school, fee_type, amount, status, created_at, 'branch_payments' as source_table 
                FROM branch_payments 
                WHERE (status IS NULL OR status = '' OR status = 'draft') 
                AND (full_name LIKE ? OR phone LIKE ? OR account LIKE ? OR email LIKE ? OR school LIKE ? OR fee_type LIKE ?)
                ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $like_term, $like_term, $like_term, $like_term, $like_term, $like_term);
    }
    
    $stmt->execute();
    $search_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    // Show all pending items by default
    if($search_mode==='registration'){
        $sql = "SELECT id, full_name, phone_number, email, account_number, school_name, branch_name, branch_code, status, created_at, 'branch_register' as source_table 
                FROM branch_register 
                WHERE (status IS NULL OR status = '' OR status = 'draft')
                ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT id, full_name, phone, email, account, school, fee_type, amount, status, created_at, 'branch_payments' as source_table 
                FROM branch_payments 
                WHERE (status IS NULL OR status = '' OR status = 'draft')
                ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    $search_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forward Pending Transactions</title>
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
}
.menu-btn {
    background: none;
    border: none;
    color: white;
    font-size: 24px;
    cursor: pointer;
    padding: 8px;
    border-radius: 5px;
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
}
.btn-primary {
    background: var(--primary);
}
.btn-warning {
    background: #ff6b00;
}
.btn-warning:hover {
    background: #e55c00;
    transform: translateY(-2px);
}
.btn-success {
    background: var(--success);
}
.btn-sm {
    padding: 8px 16px;
    font-size: 14px;
}

.bulk-actions {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 8px;
    padding: 15px;
    margin: 15px 0;
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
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
}
tr:hover {
    background: #f8f9fa;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.status-draft {
    background: #e2e3e5;
    color: #383d41;
}
.source-badge {
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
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
    padding: 60px 40px;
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

.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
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
    .bulk-actions {
        flex-direction: column;
        align-items: stretch;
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
    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
    <div>Welcome, <?php echo htmlspecialchars($staff_name); ?> | <a href="shared_logout.php" style="color:#ffd700;">Logout</a></div>
</div>

<div class="sidebar" id="sidebar">
    <button class="close-btn" onclick="toggleSidebar()">×</button>
    <a href="staff_dashboard.php">🏠 Home</a>
    <a href="record_payment.php">💰 Record Payments</a>
    <a href="branch_register.php">💰 Branch Register</a>
    <a href="verify_student.php">🔍 Verification Status</a>
    <a href="pending_to_manager.php" class="active">🕒 Forward to Manager</a>
    <a href="teller_deposit.php" class="active">Branch deposit</a>
</div>

<div class="main-content" id="main-content">
    <h2 style="color: var(--secondary); margin-bottom: 25px;">
        <i class="fas fa-paper-plane"></i> Forward Pending Transactions to Manager
    </h2>

    <?php echo $message; ?>

    <div class="card">
        <form method="POST" class="search-form">
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-filter"></i> Search Type
                </label>
                <select name="search_mode" class="form-select" onchange="this.form.submit()">
                    <option value="registration" <?= $search_mode=='registration' ? 'selected' : '' ?>>📝 Registered in Branch</option>
                    <option value="payment" <?= $search_mode=='payment' ? 'selected' : '' ?>>💰 Paid in Branch</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-search"></i> Search Pending Items
                </label>
                <input type="text" name="search_term" class="form-input" 
                       placeholder="Search by name, phone, email, account..." 
                       value="<?= htmlspecialchars($_POST['search_term'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <button type="submit" name="search" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </form>
    </div>

    <?php if(!empty($search_results)): ?>
        <form method="POST" id="bulkForm">
            <input type="hidden" name="table_type" value="<?= $search_mode === 'registration' ? 'branch_register' : 'branch_payments' ?>">
            
            <div class="bulk-actions">
                <div>
                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                    <label for="selectAll" style="font-weight: 600;">Select All</label>
                </div>
                <span><strong><?= count($search_results) ?></strong> pending <?= $search_mode === 'registration' ? 'registration' : 'payment' ?> record(s) found</span>
                <button type="submit" name="send_all_manager" class="btn btn-warning" onclick="return confirm('Send all selected items to manager?')">
                    <i class="fas fa-paper-plane"></i> Send Selected to Manager
                </button>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th width="30"><input type="checkbox" id="selectAllHeader" onchange="toggleSelectAll(this)"></th>
                            <th>ID</th>
                            <th>Student Information</th>
                            <th>Contact Details</th>
                            <th>Account</th>
                            <th>School/Branch</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($search_results as $row): 
                            if ($row['source_table'] === 'branch_register') {
                                $phone = $row['phone_number'] ?? 'N/A';
                                $account = $row['account_number'] ?? 'N/A';
                                $details = $row['branch_name'] ?? 'N/A';
                                $branch_code = $row['branch_code'] ? ' (' . $row['branch_code'] . ')' : '';
                                $type_icon = '📝';
                                $type_text = 'Registration';
                            } else {
                                $phone = $row['phone'] ?? 'N/A';
                                $account = $row['account'] ?? 'N/A';
                                $details = $row['school'] ?? 'N/A';
                                $fee_info = $row['fee_type'] ? $row['fee_type'] . ' - ETB ' . number_format($row['amount'] ?? 0, 2) : '';
                                $type_icon = '💰';
                                $type_text = 'Payment';
                            }
                        ?>
                        <tr>
                            <td><input type="checkbox" name="selected_ids[]" value="<?= $row['id'] ?>" class="row-checkbox"></td>
                            <td><strong>#<?= $row['id'] ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                                <?php if(isset($fee_info)): ?>
                                    <div class="additional-info"><?= $fee_info ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><i class="fas fa-phone"></i> <?= htmlspecialchars($phone) ?></div>
                                <div class="additional-info"><i class="fas fa-envelope"></i> <?= htmlspecialchars($row['email']) ?></div>
                            </td>
                            <td><code><?= htmlspecialchars($account) ?></code></td>
                            <td>
                                <?= htmlspecialchars($details) ?>
                                <?php if(isset($branch_code)): ?>
                                    <div class="additional-info"><?= $branch_code ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="source-badge <?= $row['source_table'] === 'branch_register' ? 'source-register' : 'source-payment' ?>">
                                    <?= $type_icon ?> <?= $type_text ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-draft">
                                    <i class="fas fa-edit"></i> Draft
                                </span>
                            </td>
                            <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                            <td>
                                <div class="action-buttons">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <input type="hidden" name="table" value="<?= $row['source_table'] ?>">
                                        <button type="submit" name="send_manager" class="btn btn-warning btn-sm" 
                                                onclick="return confirm('Send this <?= $type_text ?> to manager for verification?')">
                                            <i class="fas fa-paper-plane"></i> Send
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
        
    <?php elseif(isset($_POST['search'])): ?>
        <div class="no-results">
            <i class="fas fa-search"></i>
            <h3>No Pending Items Found</h3>
            <p>No pending <?= $search_mode === 'registration' ? 'registration' : 'payment' ?> records found matching your search.</p>
        </div>
    <?php else: ?>
        <div class="no-results">
            <i class="fas fa-paper-plane"></i>
            <h3>No Pending Items</h3>
            <p>There are currently no pending <?= $search_mode === 'registration' ? 'registrations' : 'payments' ?> to forward.</p>
            <p class="text-muted">All items might already be forwarded or verified.</p>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleSidebar(){
    document.getElementById("sidebar").classList.toggle("active");
    document.getElementById("main-content").classList.toggle("content-shift");
}

function toggleSelectAll(source) {
    const checkboxes = document.getElementsByClassName('row-checkbox');
    for(let checkbox of checkboxes) {
        checkbox.checked = source.checked;
    }
    document.getElementById('selectAllHeader').checked = source.checked;
    document.getElementById('selectAll').checked = source.checked;
}

// Auto-submit when dropdown changes
document.querySelector('select[name="search_mode"]').addEventListener('change', function() {
    this.form.submit();
});
</script>
</body>
</html>
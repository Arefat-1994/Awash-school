<?php 
session_start();

// Only allow managers
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager') {
    header("Location: shared_login.php");
    exit();
}

$manager_name = $_SESSION['username'] ?? 'Manager';

// Include database connection
include 'db.php';

$success = '';
$search_term = $_POST['search_term'] ?? '';
$view = $_GET['view'] ?? 'pending'; // 'pending' or 'verified'
$search_results = [];

// Handle single verification
if (isset($_GET['verify_single'])) {
    $verify_id = intval($_GET['verify_single']);
    $stmt = $conn->prepare("UPDATE branch_register SET status='manager_verified' WHERE id=? AND status='pending'");
    $stmt->bind_param("i", $verify_id);
    $stmt->execute();
    $success = $stmt->affected_rows > 0 ? "✅ Student registration verified successfully!" : "❌ No registration found or already verified.";
}

// Handle bulk verification
if (isset($_POST['verify_selected'])) {
    $selected_ids = $_POST['selected_ids'] ?? [];
    if (!empty($selected_ids)) {
        $placeholders = str_repeat('?,', count($selected_ids) - 1) . '?';
        $sql = "UPDATE branch_register SET status='manager_verified' WHERE id IN ($placeholders) AND status='pending'";
        $stmt = $conn->prepare($sql);
        $types = str_repeat('i', count($selected_ids));
        $stmt->bind_param($types, ...$selected_ids);
        $stmt->execute();
        $success = "✅ " . $stmt->affected_rows . " student registrations verified successfully!";
    } else {
        $success = "❌ No registrations selected for verification.";
    }
}

// Handle verification of all pending registrations
if (isset($_GET['verify_all'])) {
    $stmt = $conn->prepare("UPDATE branch_register SET status='manager_verified' WHERE status='pending'");
    $stmt->execute();
    $success = "✅ All pending registrations (" . $stmt->affected_rows . ") have been verified successfully!";
}

// Handle search and data fetching
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $search_term = $_POST['search_term'];
    $search_term_like = "%$search_term%";
    
    if ($view === 'pending') {
        $sql = "SELECT * FROM branch_register 
                WHERE status='pending' 
                AND (full_name LIKE ? OR phone_number LIKE ? OR email LIKE ? OR account_number LIKE ? OR school_name LIKE ? OR nid_number LIKE ? OR branch_name LIKE ?)
                ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssss", $search_term_like, $search_term_like, $search_term_like, $search_term_like, $search_term_like, $search_term_like, $search_term_like);
    } else {
        $sql = "SELECT * FROM branch_register 
                WHERE status='manager_verified' 
                AND (full_name LIKE ? OR phone_number LIKE ? OR email LIKE ? OR account_number LIKE ? OR school_name LIKE ? OR nid_number LIKE ? OR branch_name LIKE ?)
                ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssss", $search_term_like, $search_term_like, $search_term_like, $search_term_like, $search_term_like, $search_term_like, $search_term_like);
    }
    $stmt->execute();
    $search_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    // Default: show all records based on view
    if ($view === 'pending') {
        $sql = "SELECT * FROM branch_register WHERE status='pending' ORDER BY created_at DESC";
        $result = $conn->query($sql);
        $search_results = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $sql = "SELECT * FROM branch_register WHERE status='manager_verified' ORDER BY created_at DESC";
        $result = $conn->query($sql);
        $search_results = $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manager Student Verification</title>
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

.view-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.view-tab {
    padding: 12px 24px;
    border: 2px solid var(--primary);
    border-radius: 25px;
    background: white;
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.view-tab:hover {
    background: var(--primary);
    color: white;
    transform: translateY(-2px);
}

.view-tab.active {
    background: var(--primary);
    color: white;
}

.search-form {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 15px;
    align-items: end;
    margin-bottom: 20px;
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

.form-input {
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 15px;
    transition: all 0.3s;
    background: white;
}

.form-input:focus {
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
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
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

.no-results h3 {
    color: #6c757d;
    margin-bottom: 15px;
    font-weight: 600;
}

.info-badge {
    background: #e7f3ff;
    color: var(--primary);
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.verification-info {
    font-size: 12px;
    color: #6c757d;
    margin-top: 4px;
}

.student-details {
    font-size: 13px;
    color: #495057;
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
    
    .bulk-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .view-tabs {
        flex-direction: column;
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
    
    .no-results {
        padding: 40px 20px;
    }
    
    .no-results i {
        font-size: 48px;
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
        Welcome, <?php echo htmlspecialchars($manager_name); ?> 
        | <a href="shared_logout.php" class="logout-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="sidebar" id="sidebar">
    <button class="close-btn" onclick="toggleSidebar()">
        <i class="fas fa-times"></i>
    </button>
    <a href="manager_dashboard.php">
        <i class="fas fa-home"></i> Dashboard
    </a>
    <a href="view.php">
        <i class="fas fa-eye"></i> View Info
    </a>
    <a href="manager_verify_payment.php">
        <i class="fas fa-check-circle"></i> Verify Payments
    </a>
    <a href="manager_verify_register.php" class="active">
        <i class="fas fa-user-check"></i> Verify Students
    </a>
    <a href="report.php">
        <i class="fas fa-chart-bar"></i> Reports
    </a>
    <a href="update.php">
        <i class="fas fa-school"></i> Update School
    </a>
    <a href="reset.php">
        <i class="fas fa-key"></i> Reset Password
    </a>
    
</div>

<div class="main-content" id="main-content">
    <h2 style="color: var(--secondary); margin-bottom: 25px;">
        <i class="fas fa-user-check"></i> Student Registration Verification
    </h2>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <!-- View Tabs -->
    <div class="view-tabs">
        <a href="?view=pending" class="view-tab <?= $view === 'pending' ? 'active' : '' ?>">
            <i class="fas fa-clock"></i> Pending Registrations
        </a>
        <a href="?view=verified" class="view-tab <?= $view === 'verified' ? 'active' : '' ?>">
            <i class="fas fa-check"></i> Verified Registrations
        </a>
    </div>

    <!-- Search Form -->
    <div class="card">
        <form method="POST" class="search-form">
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-search"></i> Search Students
                </label>
                <input type="text" name="search_term" class="form-input" 
                       placeholder="Search by name, phone, email, account, NID, school, or branch..." 
                       value="<?= htmlspecialchars($search_term) ?>">
            </div>
            
            <div class="form-group">
                <button type="submit" name="search" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </form>

        <?php if ($view === 'pending' && !empty($search_results)): ?>
            <div style="display: flex; gap: 15px; margin-top: 15px; flex-wrap: wrap;">
                <a href="?verify_all=1&view=verified" class="btn btn-success" 
                   onclick="return confirm('Verify all <?= count($search_results) ?> pending student registrations?')">
                    <i class="fas fa-check-double"></i> Verify All (<?= count($search_results) ?>)
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php if(!empty($search_results)): ?>
        <?php if ($view === 'pending'): ?>
        <form method="POST" id="bulkForm">
            <div class="bulk-actions">
                <div>
                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                    <label for="selectAll" style="font-weight: 600;">Select All</label>
                </div>
                <span><strong><?= count($search_results) ?></strong> pending registration(s) found</span>
                <button type="submit" name="verify_selected" class="btn btn-success" 
                        onclick="return confirm('Verify all selected student registrations?')">
                    <i class="fas fa-check-circle"></i> Verify Selected
                </button>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <?php if ($view === 'pending'): ?>
                            <th width="30"><input type="checkbox" id="selectAllHeader" onchange="toggleSelectAll(this)"></th>
                        <?php endif; ?>
                        <th>ID</th>
                        <th>Student Information</th>
                        <th>Personal Details</th>
                        <th>Contact Details</th>
                        <th>Account</th>
                        <th>School & Branch</th>
                        <th>Status</th>
                        <th>Registration Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($search_results as $row): ?>
                    <tr>
                        <?php if ($view === 'pending'): ?>
                            <td><input type="checkbox" name="selected_ids[]" value="<?= $row['id'] ?>" class="row-checkbox"></td>
                        <?php endif; ?>
                        <td><strong>#<?= $row['id'] ?></strong></td>
                        <td>
                            <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                            <div class="student-details">
                                NID: <?= htmlspecialchars($row['nid_number'] ?? 'N/A') ?>
                            </div>
                        </td>
                        <td>
                            <div><i class="fas fa-user"></i> <?= htmlspecialchars($row['age'] ?? 'N/A') ?> yrs, <?= htmlspecialchars($row['sex'] ?? 'N/A') ?></div>
                            <div class="student-details">
                                <i class="fas fa-user-female"></i> Mother: <?= htmlspecialchars($row['mother_name'] ?? 'N/A') ?>
                            </div>
                        </td>
                        <td>
                            <div><i class="fas fa-phone"></i> <?= htmlspecialchars($row['phone_number']) ?></div>
                            <div class="verification-info"><i class="fas fa-envelope"></i> <?= htmlspecialchars($row['email']) ?></div>
                        </td>
                        <td><code><?= htmlspecialchars($row['account_number']) ?></code></td>
                        <td>
                            <div><strong><?= htmlspecialchars($row['school_name']) ?></strong></div>
                            <div class="student-details">
                                <i class="fas fa-building"></i> <?= htmlspecialchars($row['branch_name'] ?? 'N/A') ?>
                                <?php if ($row['branch_code']): ?>
                                    <span class="info-badge"><?= htmlspecialchars($row['branch_code']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($row['registered_by']): ?>
                                <div class="verification-info">Registered by: <?= htmlspecialchars($row['registered_by']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?= $row['status'] ?>">
                                <i class="fas fa-<?= $row['status'] === 'pending' ? 'clock' : 'check' ?>"></i>
                                <?= ucfirst($row['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?= date('M j, Y', strtotime($row['created_at'])) ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($view === 'pending'): ?>
                                    <a href="?verify_single=<?= $row['id'] ?>&view=verified" class="btn btn-success btn-sm" 
                                       onclick="return confirm('Verify this student registration?')">
                                        <i class="fas fa-check"></i> Verify
                                    </a>
                                <?php else: ?>
                                    <div class="verification-info">
                                        <i class="fas fa-user-check"></i> Verified
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($view === 'pending'): ?>
        </form>
        <?php endif; ?>

    <?php elseif(isset($_POST['search'])): ?>
        <div class="no-results">
            <i class="fas fa-search"></i>
            <h3>No Registrations Found</h3>
            <p>No <?= $view === 'pending' ? 'pending' : 'verified' ?> student registrations found matching your search.</p>
        </div>
    <?php else: ?>
        <div class="no-results">
            <i class="fas fa-<?= $view === 'pending' ? 'clock' : 'check' ?>"></i>
            <h3>No <?= $view === 'pending' ? 'Pending' : 'Verified' ?> Registrations</h3>
            <p>There are currently no <?= $view === 'pending' ? 'pending student registrations awaiting verification' : 'verified student registrations' ?>.</p>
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

function toggleSelectAll(source) {
    const checkboxes = document.getElementsByClassName('row-checkbox');
    for(let checkbox of checkboxes) {
        checkbox.checked = source.checked;
    }
    document.getElementById('selectAllHeader').checked = source.checked;
    document.getElementById('selectAll').checked = source.checked;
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
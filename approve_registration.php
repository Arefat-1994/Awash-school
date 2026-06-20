<?php 
// Start session and output buffering
session_start();
ob_start(); 

// Set admin name for topbar
$admin_name = $_SESSION['admin'] ?? 'Admin';

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "awash"; 
$port = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle Approve or Reject actions FIRST
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action == 'approve') {
        $status = 'approved';
    } elseif ($action == 'reject') {
        $status = 'rejected';
    } else {
        $status = 'pending'; // Default
    }

    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("UPDATE students SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        $message = "Student registration has been " . $status . " successfully!";
    } else {
        $message = "Error updating student: " . $conn->error;
    }
    $stmt->close();

    // Redirect to same page with search preserved
    $redirect_url = "approve_registration.php";
    if (!empty($_GET['search'])) {
        $redirect_url .= "?search=" . urlencode($_GET['search']);
    }
    // If view_id is set, redirect back to the view page
    if (isset($_GET['view_id'])) {
        $redirect_url .= "&view_id=" . $id;
    }
    header("Location: " . $redirect_url);
    exit();
}

// Handle search and status filter AFTER action processing
$search = "";
$status_filter = $_GET['status'] ?? ''; // Initialize status_filter variable
$sql = "SELECT * FROM students WHERE 1=1";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $sql .= " AND (full_name LIKE '%$search%' 
               OR phone_number LIKE '%$search%' 
               OR email LIKE '%$search%' 
               OR account_number LIKE '%$search%' 
               OR school_name LIKE '%$search%')";
}

// Add status filter
if (!empty($status_filter) && in_array($status_filter, ['pending', 'approved', 'rejected'])) {
    $sql .= " AND status = '$status_filter'";
}

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Approve Student Registration - Admin Panel</title>
<style>
/* ------------------- Layout ------------------- */
body { font-family: Arial; background-color: #f3f6f9; margin: 0; padding: 0; transition: margin-left 0.3s; }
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
.menu-btn { font-size: 25px; cursor: pointer; float: left; margin-right: 20px; color: white; }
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
.sidebar a { display: block; color: white; padding: 10px 20px; text-decoration: none; }
.sidebar a:hover { background: #005baa; }
.main-content { margin-left: 0; margin-top: 60px; padding: 20px; transition: margin-left 0.3s; }

/* ------------------- Search Form ------------------- */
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

.search-form button {
    padding: 8px 16px;
    background: #005baa;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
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

.search-results-info {
    background: #e7f3ff;
    padding: 10px 15px;
    border-radius: 5px;
    margin-bottom: 15px;
    border-left: 4px solid #005baa;
    font-size: 14px;
}

/* Success Message */
.success-message {
    background: #d4edda;
    color: #155724;
    padding: 12px 15px;
    border-radius: 5px;
    margin-bottom: 15px;
    border-left: 4px solid #28a745;
    font-weight: 500;
}

/* ------------------- Table ------------------- */
h1 { text-align: center; color: #003366; margin-top:0; }
table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 0 10px rgba(0,0,0,0.1); margin-top: 20px; }
th, td { padding: 10px; border: 1px solid #ddd; text-align: center; font-size: 14px; }
th { background-color: #003366; color: white; }
img { width: 80px; height: 80px; border-radius: 8px; object-fit: cover; }

/* ------------------- Buttons ------------------- */
.btn { 
    padding: 6px 12px; 
    border: none; 
    border-radius: 4px; 
    color: white; 
    cursor: pointer; 
    text-decoration: none; 
    font-weight: bold; 
    margin:2px; 
    display: inline-block; 
    font-size: 13px;
    transition: all 0.3s;
}
.approve { background-color: #28a745; }
.reject { background-color: #dc3545; }
.view-btn { background-color: #005baa; }
.view-btn:hover { background-color: #004080; transform: translateY(-1px); }
.approve:hover { background-color: #218838; transform: translateY(-1px); }
.reject:hover { background-color: #c82333; transform: translateY(-1px); }

.disabled-btn {
    background-color: #6c757d;
    cursor: not-allowed;
    opacity: 0.6;
}

.disabled-btn:hover {
    background-color: #6c757d;
    transform: none;
}

/* ------------------- Status ------------------- */
.approved { 
    color: #28a745; 
    font-weight: bold; 
}
.rejected { 
    color: #dc3545; 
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

.status-approved {
    background: #d4edda;
    color: #155724;
}

.status-rejected {
    background: #f8d7da;
    color: #721c24;
}

.A{ width: 20px; height: 20px; }

/* ------------------- Student Details View ------------------- */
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

/* Footer */
.footer { text-align:center; padding:4px; background:#005baa; color:white; margin-top:50px; font-size:10px; }

/* Responsive Design */
@media (max-width: 768px) {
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
    
    table {
        display: block;
        overflow-x: auto;
        white-space: nowrap;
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

</style>
</head>
<body>

<!-- Topbar -->
<div class="topbar">
    <span class="menu-btn" onclick="toggleMenu()">☰</span>
    <span>Welcome, <?php echo htmlspecialchars($admin_name); ?> | <a href="admin_logout.php" style="color:white;">Logout</a></span>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <a href="admin_dashboard.php">🏠 Home</a>
    <a href="view_information.php">📖 View Information</a>
    <a href="approve_registration.php">✅ Approve Registration</a>
    <a href="approve_payments.php">💰 Approve Payments</a>
    <a href="generate_report.php">📊 Generate Report</a>
    <a href="update_school.php">🏫 Update School Info</a>
    <a href="reset_password.php">🔐 Reset Password</a>
    <a href="manage_students.php">Manage Students</a>
    <a href="manage_staff.php"> Reset Password</a>
</div>

<!-- Main Content -->
<div class="main-content" id="main-content">
    <img src="logo awash.png" alt="Awash Bank Logo" style="width: 50px; margin-top: 50px;">
    <h1>Approve or Reject Student Registration</h1>

    <!-- Success Message -->
    <?php if(isset($message)): ?>
        <div class="success-message"><?php echo $message; ?></div>
    <?php endif; ?>

    <!-- Search Form -->
    <form method="get" class="search-form">
        <input type="text" name="search" placeholder="Search by Name, Phone, Email, Account Number, School" value="<?php echo htmlspecialchars($search ?? ''); ?>">
        <select name="status" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="pending" <?php if($status_filter=='pending') echo 'selected'; ?>>Pending</option>
            <option value="approved" <?php if($status_filter=='approved') echo 'selected'; ?>>Approved</option>
            <option value="rejected" <?php if($status_filter=='rejected') echo 'selected'; ?>>Rejected</option>
        </select>
        <div class="button-group">
            <button type="submit">Search</button>
            <?php if($search || $status_filter): ?>
                <a href="approve_registration.php"><button type="button">Reset</button></a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Search Results Info -->
    <?php if(!empty($search) || !empty($status_filter)): ?>
        <div class="search-results-info">
            <?php if(!empty($search)): ?>
                <strong>Search Results for:</strong> "<?php echo htmlspecialchars($search); ?>" 
            <?php endif; ?>
            <?php if(!empty($status_filter)): ?>
                <?php if(!empty($search)): ?> | <?php endif; ?>
                <strong>Status:</strong> <?php echo ucfirst($status_filter); ?>
            <?php endif; ?>
            <strong>Found:</strong> <?php echo $result->num_rows; ?> student(s)
        </div>
    <?php endif; ?>

    <!-- Student Details View Section -->
    <?php if(isset($_GET['view_id'])): ?>
        <?php 
        $view_id = $conn->real_escape_string($_GET['view_id']);
        $view_sql = "SELECT * FROM students WHERE id = '$view_id'";
        $view_result = $conn->query($view_sql);
        if($view_result && $view_result->num_rows > 0):
            $student = $view_result->fetch_assoc();
        ?>
        <div class="student-details">
            <h3 style="color: #005baa; border-bottom: 2px solid #005baa; padding-bottom: 10px; margin-bottom: 20px;">Student Complete Information</h3>
            
            <div class="detail-row">
                <div class="detail-label">Full Name:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['full_name']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Mother's Name:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['mother_name']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Age:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['age']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Gender:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['sex']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">School Name:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['school_name']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">National ID:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['nid_number']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Email:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['email']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Phone Number:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['phone_number']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Account Number:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['account_number']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Registration Date:</div>
                <div class="detail-value"><?php echo htmlspecialchars($student['created_at']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Status:</div>
                <div class="detail-value">
                    <?php 
                    $status_class = '';
                    $status_text = '';
                    switch($student['status']) {
                        case 'approved':
                            $status_class = 'status-approved';
                            $status_text = 'Approved';
                            break;
                        case 'rejected':
                            $status_class = 'status-rejected';
                            $status_text = 'Rejected';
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
            
            <?php if(!empty($student['photo'])): ?>
            <div class="detail-row">
                <div class="detail-label">Photo:</div>
                <div class="detail-value">
                    <img src="<?php echo htmlspecialchars($student['photo']); ?>" alt="Student Photo">
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Action Buttons Section -->
            <div class="action-buttons">
                <h4>Registration Decision</h4>
                <?php if($student['status'] === 'pending'): ?>
                    <a href="approve_registration.php?action=approve&id=<?php echo $student['id']; ?>&view_id=<?php echo $student['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>" class="btn approve" onclick="return confirmAction('approve')">✅ Approve Registration</a>
                    <a href="approve_registration.php?action=reject&id=<?php echo $student['id']; ?>&view_id=<?php echo $student['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>" class="btn reject" onclick="return confirmAction('reject')">❌ Reject Registration</a>
                <?php else: ?>
                    <p style="color: #666; font-style: italic;">
                        This student's registration has already been 
                        <?php 
                            if($student['status']=='approved') echo "<span class='approved'>APPROVED</span>";
                            else echo "<span class='rejected'>REJECTED</span>";
                        ?>.
                        No further action can be taken.
                    </p>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 25px; text-align: center;">
                <a href="approve_registration.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? (empty($search) ? '?' : '&') . 'status=' . urlencode($status_filter) : ''; ?>">
                    <button class="btn view-btn">← Back to Student List</button>
                </a>
            </div>
        </div>
        <?php else: ?>
            <div style="background: #ffdddd; color: #b30000; padding: 15px; border-radius: 5px; margin: 20px 0;">
                Student not found.
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Main Student Table -->
    <?php if(!isset($_GET['view_id'])): ?>
        <?php if($result && $result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Age</th>
                        <th>School</th>
                        <th>Phone</th>
                        <th>Account Number</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['age']); ?></td>
                            <td><?php echo htmlspecialchars($row['school_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['account_number']); ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                switch($row['status']) {
                                    case 'approved':
                                        $status_class = 'status-approved';
                                        $status_text = 'Approved';
                                        break;
                                    case 'rejected':
                                        $status_class = 'status-rejected';
                                        $status_text = 'Rejected';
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
                                <a href="approve_registration.php?view_id=<?php echo $row['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>" class="btn view-btn">View</a>
                                
                                <?php if($row['status'] === 'pending'): ?>
                                    <a href="approve_registration.php?action=approve&id=<?php echo $row['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>" class="btn approve" onclick="return confirmAction('approve')">Approve</a>
                                    <a href="approve_registration.php?action=reject&id=<?php echo $row['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>" class="btn reject" onclick="return confirmAction('reject')">Reject</a>
                                <?php else: ?>
                                    <span class="btn disabled-btn">Action Taken</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; background: white; border-radius: 8px; color: #666;">
                <?php if(!empty($search) || !empty($status_filter)): ?>
                    No students found for your search criteria
                <?php else: ?>
                    No students found in the database
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Footer -->
<div class="footer">
    <img src="logo awash.png" class="A" alt="Awash Bank Logo">
    © <span id="year"></span> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia 
    <br>
    <span id="datetime"></span>
</div>

<script>
// Toggle sidebar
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

// Footer year
document.getElementById("year").textContent = new Date().getFullYear();

// Live date & time
function updateDateTime() {
    const now = new Date();
    const options = { weekday:'long', year:'numeric', month:'long', day:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
    document.getElementById("datetime").textContent = now.toLocaleString('en-US', options);
}
setInterval(updateDateTime, 1000);
updateDateTime();

// Confirmation popup for Approve/Reject
function confirmAction(action) {
    if(action === 'approve') {
        return confirm("⚠️ Are you sure you want to APPROVE this student registration?\n\nThis action cannot be undone.");
    } else if(action === 'reject') {
        return confirm("⚠️ Are you sure you want to REJECT this student registration?\n\nThis action cannot be undone.");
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
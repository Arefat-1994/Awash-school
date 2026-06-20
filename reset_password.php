<?php
session_start();

// Enhanced session check for both admin and manager roles
if (!isset($_SESSION['role'])) {
    // Redirect to login if not logged in
    header("Location: shared_login.php?error=not_logged_in");
    exit();
}

// Check if user has either admin or manager role
$allowed_roles = ['admin', 'manager'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    // Redirect to login if role is not allowed
    header("Location: shared_login.php?error=access_denied&required_role=admin_or_manager");
    exit();
}

// Check if user is actually logged in and session is valid
if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
    header("Location: shared_login.php?error=invalid_session");
    exit();
}

// Get the appropriate name based on role
$user_name = $_SESSION['username'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'Unknown';
include 'db.php';

$search_results = [];
$search_term = '';
$search_mode = $_POST['search_mode'] ?? 'online'; // 'online' or 'branch'

// Handle search
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $search_term = $_POST['search_term'];
    $search_mode = $_POST['search_mode'];
    $like_term = "%$search_term%";
    
    if ($search_mode === 'online') {
        // Search in students table (online registrations)
        $sql = "SELECT id, full_name, phone_number, email, nid_number, account_number, school_name, 'online' as source 
                FROM students 
                WHERE (full_name LIKE ? OR phone_number LIKE ? OR email LIKE ? OR nid_number LIKE ? OR account_number LIKE ?)
                ORDER BY full_name ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $like_term, $like_term, $like_term, $like_term, $like_term);
    } else {
        // Search in branch_register table (branch registrations)
        $sql = "SELECT id, full_name, phone_number, email, nid_number, account_number, school_name, branch_name, 'branch' as source 
                FROM branch_register 
                WHERE (full_name LIKE ? OR phone_number LIKE ? OR email LIKE ? OR nid_number LIKE ? OR account_number LIKE ?)
                ORDER BY full_name ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $like_term, $like_term, $like_term, $like_term, $like_term);
    }
    
    $stmt->execute();
    $search_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Student Password - Awash Bank</title>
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
            --admin-color: #dc3545;
            --manager-color: #ffc107;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, #f3f6f9 0%, #e9ecef 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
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

        .user-badge {
            background: <?php echo $user_role === 'admin' ? 'var(--admin-color)' : 'var(--manager-color)'; ?>;
            color: <?php echo $user_role === 'admin' ? 'white' : 'var(--dark)'; ?>;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        .logout-link {
            color: #ffd700 !important;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            background: rgba(255,255,255,0.1);
            transition: all 0.3s;
            margin-left: 10px;
        }

        .logout-link:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-1px);
        }

        .btn-dashboard {
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            color: #333 !important;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 10px rgba(255, 215, 0, 0.3);
            white-space: nowrap;
            font-size: 14px;
        }

        .btn-dashboard:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
            background: linear-gradient(135deg, #ffed4e 0%, #ffd700 100%);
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

        .source-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .source-online {
            background: #e7f3ff;
            color: var(--primary);
        }

        .source-branch {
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

        .no-results h3 {
            color: #6c757d;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .student-details {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }

        .reset-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 500px;
        }

        .role-indicator {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Mobile responsive */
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
            
            .topbar .welcome-text {
                font-size: 14px;
            }
            
            .btn-dashboard {
                padding: 8px 12px;
                font-size: 12px;
            }
            
            .btn-dashboard-text {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .topbar {
                padding: 12px 15px;
                flex-direction: column;
                gap: 10px;
                height: auto;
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
    <div style="display: flex; align-items: center; gap: 15px;">
        <button class="menu-btn" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <a href="<?php echo $user_role === 'admin' ? 'admin_dashboard.php' : 'manager_dashboard.php'; ?>" 
           class="btn-dashboard">
            <i class="fas fa-arrow-left"></i> 
            <span class="btn-dashboard-text">Back to Dashboard</span>
        </a>
    </div>
    
    <div class="welcome-text">
        Welcome, <?php echo htmlspecialchars($user_name); ?>
        <span class="user-badge">
            <?php echo strtoupper($user_role); ?>
        </span>
    </div>
    
    <a href="shared_logout.php" class="logout-link">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</div>

<div class="sidebar" id="sidebar">
    <button class="close-btn" onclick="toggleSidebar()">
        <i class="fas fa-times"></i>
    </button>
    
    <!-- Dynamic sidebar based on role -->
    <?php if ($user_role === 'admin'): ?>
        <a href="admin_dashboard.php">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="manage_students.php">
            <i class="fas fa-users"></i> Manage Students
        </a>
        <a href="manage_staff.php">
            <i class="fas fa-user-tie"></i> Manage Staff
        </a>
    <?php else: ?>
        <a href="manager_dashboard.php">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="view.php">
            <i class="fas fa-eye"></i> View Info
        </a>
        <a href="manager_verify_payment.php">
            <i class="fas fa-check-circle"></i> Verify Payments
        </a>
    <?php endif; ?>
    
    <!-- Common links for both roles -->
    <a href="reset_password.php" class="active">
        <i class="fas fa-key"></i> Reset Passwords
    </a>
    <a href="report.php">
        <i class="fas fa-chart-bar"></i> Reports
    </a>
    
    <?php if ($user_role === 'manager'): ?>
        <a href="update.php">
            <i class="fas fa-school"></i> Update School
        </a>
        <a href="news.php">
            <i class="fas fa-newspaper"></i> Manage News
        </a>
    <?php endif; ?>
</div>

<div class="main-content" id="main-content">
    <h2 style="color: var(--secondary); margin-bottom: 25px;">
        <i class="fas fa-key"></i> Reset Student Passwords
        <span class="role-indicator" style="color: <?php echo $user_role === 'admin' ? 'var(--admin-color)' : 'var(--manager-color)'; ?>;">
            (<?php echo strtoupper($user_role); ?> Access)
        </span>
    </h2>

    <div class="card">
        <form method="POST" class="search-form">
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-filter"></i> Student Type
                </label>
                <select name="search_mode" class="form-select">
                    <option value="online" <?= $search_mode == 'online' ? 'selected' : '' ?>>🎓 Online Students</option>
                    <option value="branch" <?= $search_mode == 'branch' ? 'selected' : '' ?>>🏦 Branch Students</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-search"></i> Search Students
                </label>
                <input type="text" name="search_term" class="form-input" 
                       placeholder="Search by name, phone, email, NID, or account..." 
                       value="<?= htmlspecialchars($search_term) ?>" required>
            </div>
            
            <div class="form-group">
                <button type="submit" name="search" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </form>
    </div>

    <?php if(!empty($search_results)): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student Information</th>
                        <th>Contact Details</th>
                        <th>Account & School</th>
                        <th>Registration Type</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($search_results as $student): ?>
                    <tr>
                        <td><strong>#<?= $student['id'] ?></strong></td>
                        <td>
                            <strong><?= htmlspecialchars($student['full_name']) ?></strong>
                            <div class="student-details">
                                NID: <?= htmlspecialchars($student['nid_number'] ?? 'N/A') ?>
                            </div>
                        </td>
                        <td>
                            <div><i class="fas fa-phone"></i> <?= htmlspecialchars($student['phone_number']) ?></div>
                            <div class="student-details"><i class="fas fa-envelope"></i> <?= htmlspecialchars($student['email']) ?></div>
                        </td>
                        <td>
                            <div><code><?= htmlspecialchars($student['account_number']) ?></code></div>
                            <div class="student-details"><?= htmlspecialchars($student['school_name']) ?></div>
                            <?php if(isset($student['branch_name'])): ?>
                                <div class="student-details"><i class="fas fa-building"></i> <?= htmlspecialchars($student['branch_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="source-badge <?= $student['source'] === 'online' ? 'source-online' : 'source-branch' ?>">
                                <?= $student['source'] === 'online' ? '🎓 Online' : '🏦 Branch' ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-warning btn-sm" onclick="showResetModal(<?= $student['id'] ?>, '<?= $student['source'] ?>', '<?= htmlspecialchars($student['full_name']) ?>')">
                                <i class="fas fa-key"></i> Reset Password
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="card" style="background: #e8f5e8; border-left: 4px solid var(--success);">
            <h4 style="color: var(--success); margin: 0 0 10px 0;">
                <i class="fas fa-info-circle"></i> Password Reset Information
            </h4>
            <p style="margin: 0; color: #155724;">
                Found <strong><?= count($search_results) ?> <?= $search_mode === 'online' ? 'online' : 'branch' ?> student(s)</strong>.
                Click "Reset Password" to set a new password for any student.
            </p>
        </div>
        
    <?php elseif(isset($_POST['search'])): ?>
        <div class="no-results">
            <i class="fas fa-search"></i>
            <h3>No Students Found</h3>
            <p>No <?= $search_mode === 'online' ? 'online' : 'branch' ?> students found matching your search.</p>
            <p class="text-muted">Try adjusting your search terms or try a different student type.</p>
        </div>
    <?php else: ?>
        <div class="no-results">
            <i class="fas fa-key"></i>
            <h3>Ready to Reset Passwords</h3>
            <p>Search for students to reset their passwords.</p>
            <p class="text-muted">Select a student type and enter search terms to begin.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Reset Password Modal -->
<div class="reset-modal" id="resetModal">
    <div class="modal-content">
        <h3 style="color: var(--secondary); margin-bottom: 20px;">
            <i class="fas fa-key"></i> Reset Student Password
        </h3>
        
        <div id="studentInfo" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <!-- Student info will be populated here -->
        </div>
        
        <form id="resetForm" method="POST" action="reset_password_action.php">
            <input type="hidden" id="studentId" name="student_id">
            <input type="hidden" id="studentSource" name="student_source">
            
            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-input" placeholder="Enter new password" required minlength="6">
            </div>
            
            <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-input" placeholder="Confirm new password" required minlength="6">
            </div>
            
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="button" class="btn" onclick="closeResetModal()" style="background: #6c757d;">Cancel</button>
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-save"></i> Reset Password
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSidebar(){
    const sidebar = document.getElementById("sidebar");
    const mainContent = document.getElementById("main-content");
    
    sidebar.classList.toggle("active");
    mainContent.classList.toggle("content-shift");
}

function showResetModal(studentId, studentSource, studentName) {
    document.getElementById('studentId').value = studentId;
    document.getElementById('studentSource').value = studentSource;
    
    const studentInfo = document.getElementById('studentInfo');
    studentInfo.innerHTML = `
        <strong>Student:</strong> ${studentName}<br>
        <strong>ID:</strong> #${studentId}<br>
        <strong>Type:</strong> ${studentSource === 'online' ? 'Online Registration' : 'Branch Registration'}
    `;
    
    document.getElementById('resetModal').style.display = 'flex';
}

function closeResetModal() {
    document.getElementById('resetModal').style.display = 'none';
    document.getElementById('resetForm').reset();
}

// Close modal when clicking outside
document.getElementById('resetModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeResetModal();
    }
});

// Password confirmation validation
document.getElementById('resetForm').addEventListener('submit', function(e) {
    const password = this.new_password.value;
    const confirmPassword = this.confirm_password.value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match! Please confirm your password.');
        this.confirm_password.focus();
    }
});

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
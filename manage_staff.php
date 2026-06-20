<?php
session_start();
include 'db.php';

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: shared_login.php");
    exit();
}

$admin_name = $_SESSION['username'] ?? 'Admin';
$message = "";

// Handle staff/manager/admin addition
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($username) || empty($password)) {
        $message = "❌ Username and password are required.";
    } elseif ($password !== $confirm_password) {
        $message = "❌ Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $message = "❌ Password must be at least 6 characters long.";
    } else {
        // Check if username already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $message = "❌ Username already exists.";
        } else {
            // Hash password and insert user
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare("INSERT INTO users (username, password, role, created_at) VALUES (?, ?, ?, NOW())");
            $insert_stmt->bind_param("sss", $username, $password_hash, $role);
            
            if ($insert_stmt->execute()) {
                $message = "✅ $role added successfully!";
            } else {
                $message = "❌ Error adding user: " . $insert_stmt->error;
            }
        }
    }
}

// Handle user deletion
if (isset($_GET['delete_user'])) {
    $user_id = intval($_GET['delete_user']);
    $current_user = $_SESSION['username'] ?? '';
    
    // Get user info before deletion
    $user_info_stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
    $user_info_stmt->bind_param("i", $user_id);
    $user_info_stmt->execute();
    $user_info_result = $user_info_stmt->get_result();
    
    if ($user_info_result->num_rows > 0) {
        $user_info = $user_info_result->fetch_assoc();
        $user_username = $user_info['username'];
        $user_role = $user_info['role'];
        
        // Prevent admin from deleting themselves
        if ($user_username === $current_user) {
            $message = "❌ You cannot delete your own account.";
        } else {
            $delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $delete_stmt->bind_param("i", $user_id);
            
            if ($delete_stmt->execute()) {
                $message = "✅ $user_role '$user_username' deleted successfully!";
            } else {
                $message = "❌ Error deleting user: " . $delete_stmt->error;
            }
        }
    } else {
        $message = "❌ User not found.";
    }
}

// Search and pagination parameters
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? 'all';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Build query for users with search and filters
$where_conditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_conditions[] = "username LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}

if ($role_filter !== 'all') {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
    $types .= 's';
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM users $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_users = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $limit);

// Get users with pagination
$users_sql = "SELECT * FROM users $where_sql ORDER BY 
    CASE 
        WHEN role = 'admin' THEN 1
        WHEN role = 'manager' THEN 2
        WHEN role = 'staff' THEN 3
        ELSE 4
    END, created_at DESC LIMIT ? OFFSET ?";
    
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$users_stmt = $conn->prepare($users_sql);
if (!empty($params)) {
    $users_stmt->bind_param($types, ...$params);
}
$users_stmt->execute();
$users_result = $users_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Awash Bank</title>
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
            --light: #f8f9fa;
            --dark: #343a40;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            padding: 0.75rem 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            font-weight: bold;
            color: var(--primary) !important;
            text-decoration: none;
        }
        
        .navbar-brand img {
            width: 40px;
            height: 40px;
            object-fit: contain;
        }
        
        .navbar-text {
            color: var(--dark);
            font-weight: 500;
        }
        
        .main-content {
            margin-top: 80px;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        .card {
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 25px;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
            overflow: hidden;
        }
        
        .card-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .table {
            width: 100%;
            margin-bottom: 1rem;
            color: #212529;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 0.75rem;
            vertical-align: top;
            border-top: 1px solid #dee2e6;
        }
        
        .table thead th {
            vertical-align: bottom;
            border-bottom: 2px solid #dee2e6;
            background-color: #f8f9fa;
        }
        
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, 0.02);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.075);
        }
        
        .btn {
            display: inline-block;
            font-weight: 400;
            text-align: center;
            white-space: nowrap;
            vertical-align: middle;
            user-select: none;
            border: 1px solid transparent;
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
            line-height: 1.5;
            border-radius: 0.25rem;
            transition: all 0.15s ease-in-out;
            text-decoration: none;
            cursor: pointer;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            line-height: 1.5;
            border-radius: 0.2rem;
        }
        
        .btn-primary {
            color: #fff;
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background-color: #5a6fd8;
            border-color: #5a6fd8;
        }
        
        .btn-outline-primary {
            color: var(--primary);
            background-color: transparent;
            border-color: var(--primary);
        }
        
        .btn-outline-primary:hover {
            color: #fff;
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-outline-secondary {
            color: #6c757d;
            background-color: transparent;
            border-color: #6c757d;
        }
        
        .btn-outline-secondary:hover {
            color: #fff;
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-outline-info {
            color: var(--info);
            background-color: transparent;
            border-color: var(--info);
        }
        
        .btn-outline-info:hover {
            color: #fff;
            background-color: var(--info);
            border-color: var(--info);
        }
        
        .btn-outline-danger {
            color: var(--danger);
            background-color: transparent;
            border-color: var(--danger);
        }
        
        .btn-outline-danger:hover {
            color: #fff;
            background-color: var(--danger);
            border-color: var(--danger);
        }
        
        .btn-outline-success {
            color: var(--success);
            background-color: transparent;
            border-color: var(--success);
        }
        
        .btn-outline-success:hover {
            color: #fff;
            background-color: var(--success);
            border-color: var(--success);
        }
        
        .btn-danger {
            color: #fff;
            background-color: var(--danger);
            border-color: var(--danger);
        }
        
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        
        .btn-success {
            color: #fff;
            background-color: var(--success);
            border-color: var(--success);
        }
        
        .btn-success:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
        
        .form-control {
            display: block;
            width: 100%;
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        
        .form-control:focus {
            color: #495057;
            background-color: #fff;
            border-color: #80bdff;
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        .form-select {
            display: block;
            width: 100%;
            padding: 0.375rem 1.75rem 0.375rem 0.75rem;
            font-size: 0.875rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            appearance: none;
        }
        
        .form-label {
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .input-group {
            position: relative;
            display: flex;
            flex-wrap: wrap;
            align-items: stretch;
            width: 100%;
        }
        
        .input-group > .form-control {
            position: relative;
            flex: 1 1 auto;
            width: 1%;
            min-width: 0;
        }
        
        .alert {
            position: relative;
            padding: 0.75rem 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid transparent;
            border-radius: 0.25rem;
        }
        
        .alert-dismissible {
            padding-right: 4rem;
        }
        
        .alert-info {
            color: #0c5460;
            background-color: #d1ecf1;
            border-color: #bee5eb;
        }
        
        .btn-close {
            position: absolute;
            top: 0;
            right: 0;
            padding: 0.75rem 1.25rem;
            color: inherit;
            background: transparent;
            border: 0;
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1;
            text-shadow: 0 1px 0 #fff;
            opacity: 0.5;
            cursor: pointer;
        }
        
        .btn-close:hover {
            opacity: 0.75;
        }
        
        .badge {
            display: inline-block;
            padding: 0.25em 0.4em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }
        
        .bg-primary { background-color: var(--primary) !important; }
        .bg-success { background-color: var(--success) !important; }
        .bg-danger { background-color: var(--danger) !important; }
        .bg-warning { background-color: var(--warning) !important; }
        .bg-info { background-color: var(--info) !important; }
        .bg-secondary { background-color: #6c757d !important; }
        .bg-light { background-color: var(--light) !important; }
        .bg-dark { background-color: var(--dark) !important; }
        
        .text-white { color: #fff !important; }
        .text-dark { color: var(--dark) !important; }
        .text-muted { color: #6c757d !important; }
        .text-primary { color: var(--primary) !important; }
        
        .text-center { text-align: center !important; }
        
        .d-flex { display: flex !important; }
        .justify-content-between { justify-content: space-between !important; }
        .justify-content-end { justify-content: flex-end !important; }
        .justify-content-center { justify-content: center !important; }
        .align-items-center { align-items: center !important; }
        .align-items-end { align-items: flex-end !important; }
        
        .me-1 { margin-right: 0.25rem !important; }
        .me-2 { margin-right: 0.5rem !important; }
        .me-3 { margin-right: 1rem !important; }
        .ms-1 { margin-left: 0.25rem !important; }
        .ms-2 { margin-left: 0.5rem !important; }
        .ms-3 { margin-left: 1rem !important; }
        
        .mb-0 { margin-bottom: 0 !important; }
        .mb-1 { margin-bottom: 0.25rem !important; }
        .mb-2 { margin-bottom: 0.5rem !important; }
        .mb-3 { margin-bottom: 1rem !important; }
        .mb-4 { margin-bottom: 1.5rem !important; }
        .mb-5 { margin-bottom: 3rem !important; }
        
        .py-4 { padding-top: 1.5rem !important; padding-bottom: 1.5rem !important; }
        
        .row {
            display: flex;
            flex-wrap: wrap;
            margin-right: -15px;
            margin-left: -15px;
        }
        
        .col, .col-1, .col-10, .col-11, .col-12, .col-2, .col-3, .col-4, .col-5, .col-6, .col-7, .col-8, .col-9, .col-auto, 
        .col-lg, .col-lg-1, .col-lg-10, .col-lg-11, .col-lg-12, .col-lg-2, .col-lg-3, .col-lg-4, .col-lg-5, .col-lg-6, 
        .col-lg-7, .col-lg-8, .col-lg-9, .col-lg-auto, .col-md, .col-md-1, .col-md-10, .col-md-11, .col-md-12, .col-md-2, 
        .col-md-3, .col-md-4, .col-md-5, .col-md-6, .col-md-7, .col-md-8, .col-md-9, .col-md-auto, .col-sm, .col-sm-1, 
        .col-sm-10, .col-sm-11, .col-sm-12, .col-sm-2, .col-sm-3, .col-sm-4, .col-sm-5, .col-sm-6, .col-sm-7, .col-sm-8, 
        .col-sm-9, .col-sm-auto, .col-xl, .col-xl-1, .col-xl-10, .col-xl-11, .col-xl-12, .col-xl-2, .col-xl-3, .col-xl-4, 
        .col-xl-5, .col-xl-6, .col-xl-7, .col-xl-8, .col-xl-9, .col-xl-auto {
            position: relative;
            width: 100%;
            padding-right: 15px;
            padding-left: 15px;
        }
        
        .col-md-1 { flex: 0 0 8.333333%; max-width: 8.333333%; }
        .col-md-2 { flex: 0 0 16.666667%; max-width: 16.666667%; }
        .col-md-3 { flex: 0 0 25%; max-width: 25%; }
        .col-md-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
        .col-md-6 { flex: 0 0 50%; max-width: 50%; }
        .col-md-12 { flex: 0 0 100%; max-width: 100%; }
        .col-lg-12 { flex: 0 0 100%; max-width: 100%; }
        
        .table-responsive {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .pagination {
            display: flex;
            padding-left: 0;
            list-style: none;
            border-radius: 0.25rem;
        }
        
        .page-link {
            position: relative;
            display: block;
            padding: 0.5rem 0.75rem;
            margin-left: -1px;
            line-height: 1.25;
            color: var(--primary);
            background-color: #fff;
            border: 1px solid #dee2e6;
            text-decoration: none;
        }
        
        .page-link:hover {
            z-index: 2;
            color: #0056b3;
            text-decoration: none;
            background-color: #e9ecef;
            border-color: #dee2e6;
        }
        
        .page-item.active .page-link {
            z-index: 3;
            color: #fff;
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .page-item.disabled .page-link {
            color: #6c757d;
            pointer-events: none;
            background-color: #fff;
            border-color: #dee2e6;
        }
        
        /* Custom styles for this page */
        .role-admin { background-color: var(--danger); }
        .role-manager { background-color: var(--warning); color: #000; }
        .role-staff { background-color: var(--info); }
        .current-user {
            background-color: #e8f5e8;
            font-weight: 600;
        }
        .stat-card {
            transition: transform 0.3s ease;
            border-radius: 10px;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .search-box {
            max-width: 300px;
        }
        .filter-controls {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .w-100 { width: 100% !important; }
        .fs-6 { font-size: 0.875rem !important; }
        
        /* Font Awesome Icons (using Unicode as fallback) */
        .fas::before {
            font-family: Arial;
        }
        .fa-user-tie::before { content: "👔"; }
        .fa-crown::before { content: "👑"; }
        .fa-user::before { content: "👤"; }
        .fa-users::before { content: "👥"; }
        .fa-user-plus::before { content: "➕👤"; }
        .fa-shield-alt::before { content: "🛡️"; }
        .fa-lock::before { content: "🔒"; }
        .fa-plus::before { content: "➕"; }
        .fa-search::before { content: "🔍"; }
        .fa-list::before { content: "📋"; }
        .fa-tachometer-alt::before { content: "📊"; }
        .fa-sign-out-alt::before { content: "🚪"; }
        .fa-trash::before { content: "🗑️"; }
        .fa-ban::before { content: "🚫"; }
        .fa-check-circle::before { content: "✅"; }
        .fa-clock::before { content: "⏰"; }
        .fa-calendar::before { content: "📅"; }
        .fa-info-circle::before { content: "ℹ️"; }
        .fa-cog::before { content: "⚙️"; }
        .fa-hashtag::before { content: "#"; }
        .fa-chevron-left::before { content: "‹"; }
        .fa-chevron-right::before { content: "›"; }
        .fa-user-circle::before { content: "👤"; }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .navbar-nav {
                flex-direction: row;
                flex-wrap: wrap;
                justify-content: flex-end;
            }
            
            .navbar-text {
                margin-right: 10px;
            }
            
            .btn {
                margin-bottom: 5px;
            }
            
            .col-md-1, .col-md-2, .col-md-3, .col-md-4, .col-md-6 {
                flex: 0 0 100%;
                max-width: 100%;
                margin-bottom: 15px;
            }
            
            .table-responsive {
                font-size: 0.8rem;
            }
            
            .btn-sm {
                padding: 0.2rem 0.4rem;
                font-size: 0.7rem;
            }
            
            .main-content {
                margin-top: 100px;
                padding: 10px;
            }
            
            .filter-controls .row {
                flex-direction: column;
            }
            
            .filter-controls .col-md-4,
            .filter-controls .col-md-3,
            .filter-controls .col-md-2 {
                margin-bottom: 10px;
            }
        }
        
        @media (max-width: 576px) {
            .navbar-brand span {
                display: none;
            }
            
            .table th, .table td {
                padding: 0.5rem 0.25rem;
            }
            
            .card-body {
                padding: 1rem;
            }
            
            .d-flex.justify-content-between {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .d-flex.justify-content-between .pagination {
                margin-top: 10px;
            }
            
            .stat-card .card-body {
                padding: 1rem 0.5rem;
            }
            
            .stat-card h3 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="logo awash.png" alt="Logo" style="width: 40px;">
                <span class="ms-2">User Management System</span>
            </a>
            <div class="navbar-nav d-flex">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($admin_name); ?>
                </span>
                <a href="admin_dashboard.php" class="btn btn-outline-primary btn-sm me-2">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="manage_students.php" class="btn btn-outline-success btn-sm me-2">
                    <i class="fas fa-users"></i> Students
                </a>
                <a href="shared_login.php" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-12">
                    <?php if ($message): ?>
                        <div class="alert alert-dismissible alert-info">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" onclick="this.parentElement.style.display='none'">&times;</button>
                        </div>
                    <?php endif; ?>

                    <!-- User Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card text-white bg-danger stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-crown fa-2x mb-2"></i>
                                    <h3>
                                        <?php 
                                        $admin_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
                                        echo $admin_count;
                                        ?>
                                    </h3>
                                    <small>Administrators</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-warning stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-user-tie fa-2x mb-2"></i>
                                    <h3>
                                        <?php 
                                        $manager_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'manager'")->fetch_assoc()['count'];
                                        echo $manager_count;
                                        ?>
                                    </h3>
                                    <small>Managers</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-info stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-user fa-2x mb-2"></i>
                                    <h3>
                                        <?php 
                                        $staff_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'staff'")->fetch_assoc()['count'];
                                        echo $staff_count;
                                        ?>
                                    </h3>
                                    <small>Staff Members</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-success stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-users fa-2x mb-2"></i>
                                    <h3>
                                        <?php 
                                        $total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
                                        echo $total_users;
                                        ?>
                                    </h3>
                                    <small>Total Users</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add User Form -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>Add New User</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label"><i class="fas fa-user me-1"></i> Username</label>
                                            <input type="text" name="username" class="form-control" placeholder="Enter username" required>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="mb-3">
                                            <label class="form-label"><i class="fas fa-shield-alt me-1"></i> Role</label>
                                            <select name="role" class="form-control" required>
                                                <option value="staff">Staff</option>
                                                <option value="manager">Manager</option>
                                                <option value="admin">Admin</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label"><i class="fas fa-lock me-1"></i> Password</label>
                                            <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required minlength="6">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label"><i class="fas fa-lock me-1"></i> Confirm Password</label>
                                            <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="mb-3">
                                            <label class="form-label">&nbsp;</label>
                                            <button type="submit" name="add_user" class="btn btn-success w-100" title="Add User">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Search and Filter Controls -->
                    <div class="filter-controls">
                        <form method="GET" action="" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Search Users</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Search by username..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Filter by Role</label>
                                <select name="role" class="form-control" onchange="this.form.submit()">
                                    <option value="all" <?php echo $role_filter === 'all' ? 'selected' : ''; ?>>All Roles</option>
                                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="manager" <?php echo $role_filter === 'manager' ? 'selected' : ''; ?>>Manager</option>
                                    <option value="staff" <?php echo $role_filter === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Show per page</label>
                                <select name="limit" class="form-control" onchange="this.form.submit()">
                                    <option value="3" <?php echo $limit == 3 ? 'selected' : ''; ?>>3 Users</option>
                                    <option value="5" <?php echo $limit == 5 ? 'selected' : ''; ?>>5 Users</option>
                                    <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10 Users</option>
                                    <option value="20" <?php echo $limit == 20 ? 'selected' : ''; ?>>20 Users</option>
                                    <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50 Users</option>
                                    <option value="999999" <?php echo $limit >= 1000 ? 'selected' : ''; ?>>All Users</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <?php if (!empty($search) || $role_filter !== 'all'): ?>
                                    <a href="?" class="btn btn-outline-secondary w-100">Clear Filters</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Users List -->
                    <div class="card">
                        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>System Users 
                                <small class="fs-6">(Showing <?php echo $users_result->num_rows; ?> of <?php echo $total_users; ?> users)</small>
                            </h5>
                            <div class="text-white">
                                Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if ($users_result->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th><i class="fas fa-hashtag"></i> ID</th>
                                                <th><i class="fas fa-user"></i> Username</th>
                                                <th><i class="fas fa-shield-alt"></i> Role</th>
                                                <th><i class="fas fa-calendar"></i> Created Date</th>
                                                <th><i class="fas fa-info-circle"></i> Status</th>
                                                <th><i class="fas fa-cog"></i> Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($user = $users_result->fetch_assoc()): ?>
                                                <?php 
                                                $is_current_user = ($user['username'] === $admin_name);
                                                $row_class = $is_current_user ? 'current-user' : '';
                                                ?>
                                                <tr class="<?php echo $row_class; ?>">
                                                    <td><strong><?php echo $user['id']; ?></strong></td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <i class="fas fa-user-circle me-2 text-muted"></i>
                                                            <?php echo htmlspecialchars($user['username']); ?>
                                                            <?php if ($is_current_user): ?>
                                                                <span class="badge bg-secondary ms-2">You</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge role-<?php echo $user['role']; ?>">
                                                            <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'crown' : ($user['role'] === 'manager' ? 'user-tie' : 'user'); ?> me-1"></i>
                                                            <?php echo ucfirst($user['role']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <i class="fas fa-clock me-1 text-muted"></i>
                                                        <?php echo date('M j, Y g:i A', strtotime($user['created_at'])); ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($is_current_user): ?>
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle me-1"></i>Active
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">
                                                                <i class="fas fa-user me-1"></i>Registered
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!$is_current_user): ?>
                                                            <a href="?<?php echo http_build_query(array_merge($_GET, ['delete_user' => $user['id']])); ?>" 
                                                               class="btn btn-danger btn-sm"
                                                               onclick="return confirmDelete('<?php echo htmlspecialchars($user['username']); ?>', '<?php echo $user['role']; ?>')"
                                                               title="Delete User">
                                                                <i class="fas fa-trash me-1"></i>Delete
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">
                                                                <i class="fas fa-ban me-1"></i>Current Session
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <?php if ($total_pages > 1): ?>
                                    <nav aria-label="User pagination">
                                        <ul class="pagination justify-content-center">
                                            <!-- Previous Page -->
                                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                                    <i class="fas fa-chevron-left"></i> Previous
                                                </a>
                                            </li>

                                            <!-- Page Numbers -->
                                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                                            <?php echo $i; ?>
                                                        </a>
                                                    </li>
                                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                                    <li class="page-item disabled">
                                                        <span class="page-link">...</span>
                                                    </li>
                                                <?php endif; ?>
                                            <?php endfor; ?>

                                            <!-- Next Page -->
                                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                                    Next <i class="fas fa-chevron-right"></i>
                                                </a>
                                            </li>
                                        </ul>
                                    </nav>
                                <?php endif; ?>

                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-users fa-3x mb-3"></i>
                                    <h5>No Users Found</h5>
                                    <p>
                                        <?php if (!empty($search) || $role_filter !== 'all'): ?>
                                            No users match your search criteria. 
                                            <a href="?" class="text-primary">Clear filters</a> to see all users.
                                        <?php else: ?>
                                            Start by adding new users using the form above.
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.display = 'none';
            });
        }, 5000);

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            var form = document.querySelector('form[method="POST"]');
            if (form) {
                form.addEventListener('submit', function(e) {
                    var password = document.querySelector('input[name="password"]').value;
                    var confirmPassword = document.querySelector('input[name="confirm_password"]').value;
                    
                    if (password !== confirmPassword) {
                        e.preventDefault();
                        alert('❌ Passwords do not match!');
                        return false;
                    }
                    
                    if (password.length < 6) {
                        e.preventDefault();
                        alert('❌ Password must be at least 6 characters long!');
                        return false;
                    }
                });
            }

            // Close alert messages
            var closeButtons = document.querySelectorAll('.btn-close');
            closeButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    this.parentElement.style.display = 'none';
                });
            });
        });

        // Enhanced delete confirmation with custom warning
        function confirmDelete(username, role) {
            var warningMessage = '⚠️ WARNING: Are you sure you want to delete user?\n\n' +
                               'Username: ' + username + '\n' +
                               'Role: ' + role + '\n\n' +
                               '🚫 This action will:\n' +
                               '• Permanently remove the user account\n' +
                               '• Delete all associated data\n' +
                               '• Cannot be undone!\n\n' +
                               'Type "DELETE" to confirm:';
            
            var userInput = prompt(warningMessage);
            if (userInput === 'DELETE') {
                return true;
            } else {
                if (userInput !== null) {
                    alert('❌ Deletion cancelled. You did not type "DELETE" correctly.');
                } else {
                    alert('❌ Deletion cancelled.');
                }
                return false;
            }
        }

        // Responsive adjustments for small screens
        function adjustForScreenSize() {
            var screenWidth = window.innerWidth;
            var tables = document.querySelectorAll('.table');
            
            tables.forEach(function(table) {
                if (screenWidth < 576) {
                    table.classList.add('table-sm');
                } else {
                    table.classList.remove('table-sm');
                }
            });
        }

        window.addEventListener('resize', adjustForScreenSize);
        window.addEventListener('load', adjustForScreenSize);
    </script>
</body>
</html>
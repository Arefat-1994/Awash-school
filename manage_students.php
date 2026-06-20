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

// Handle student deletion
if (isset($_GET['delete_student'])) {
    $student_id = intval($_GET['delete_student']);
    $table = $_GET['table'] ?? 'students';
    
    // Validate table name
    if (!in_array($table, ['students', 'branch_register'])) {
        $message = "❌ Invalid table specified.";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
        $delete_stmt->bind_param("i", $student_id);
        
        if ($delete_stmt->execute()) {
            $message = "✅ Student deleted successfully from $table!";
            
            // Also delete related deposits and payments
            $conn->query("DELETE FROM deposits WHERE student_id = $student_id");
            $conn->query("DELETE FROM payments WHERE student_id = $student_id");
        } else {
            $message = "❌ Error deleting student: " . $delete_stmt->error;
        }
    }
}

// Get current page and records per page
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$records_per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 3;
$records_per_page = in_array($records_per_page, [2, 3, 4, 5, 0]) ? $records_per_page : 3;
if ($records_per_page === 0) {
    $records_per_page = 1000000; // A large number to show all records
}

// Calculate offset
$offset = ($current_page - 1) * $records_per_page;

// Search functionality for students
$search_query = "";
$students_result = null;
$branch_students_result = null;
$total_students = 0;
$total_branch_students = 0;

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = $conn->real_escape_string($_GET['search']);
    
    // Search in students table
    $students_sql = "SELECT * FROM students WHERE 
        full_name LIKE '%$search_query%' OR 
        phone_number LIKE '%$search_query%' OR 
        mother_name LIKE '%$search_query%' OR
        account_number LIKE '%$search_query%'";
    
    // Get total count for pagination
    $count_result = $conn->query("SELECT COUNT(*) as total FROM students WHERE 
        full_name LIKE '%$search_query%' OR 
        phone_number LIKE '%$search_query%' OR 
        mother_name LIKE '%$search_query%' OR
        account_number LIKE '%$search_query%'");
    $total_students = $count_result->fetch_assoc()['total'];
    
    // Add pagination and ordering
    $students_sql .= " ORDER BY created_at DESC";
    if ($records_per_page > 0) {
        $students_sql .= " LIMIT $records_per_page OFFSET $offset";
    }
    
    $students_result = $conn->query($students_sql);
    
    // Search in branch_register table
    $branch_sql = "SELECT * FROM branch_register WHERE 
        full_name LIKE '%$search_query%' OR 
        phone_number LIKE '%$search_query%' OR 
        mother_name LIKE '%$search_query%' OR
        account_number LIKE '%$search_query%' OR
        branch_name LIKE '%$search_query%'";
    
    // Get total count for pagination
    $count_result = $conn->query("SELECT COUNT(*) as total FROM branch_register WHERE 
        full_name LIKE '%$search_query%' OR 
        phone_number LIKE '%$search_query%' OR 
        mother_name LIKE '%$search_query%' OR
        account_number LIKE '%$search_query%' OR
        branch_name LIKE '%$search_query%'");
    $total_branch_students = $count_result->fetch_assoc()['total'];
    
    // Add pagination and ordering
    $branch_sql .= " ORDER BY created_at DESC";
    if ($records_per_page > 0) {
        $branch_sql .= " LIMIT $records_per_page OFFSET $offset";
    }
    
    $branch_students_result = $conn->query($branch_sql);
} else {
    // Get students with pagination if no search
    $count_result = $conn->query("SELECT COUNT(*) as total FROM students");
    $total_students = $count_result->fetch_assoc()['total'];
    
    $students_sql = "SELECT * FROM students ORDER BY created_at DESC";
    if ($records_per_page > 0) {
        $students_sql .= " LIMIT $records_per_page OFFSET $offset";
    }
    $students_result = $conn->query($students_sql);
    
    // Get branch students with pagination
    $count_result = $conn->query("SELECT COUNT(*) as total FROM branch_register");
    $total_branch_students = $count_result->fetch_assoc()['total'];
    
    $branch_sql = "SELECT * FROM branch_register ORDER BY created_at DESC";
    if ($records_per_page > 0) {
        $branch_sql .= " LIMIT $records_per_page OFFSET $offset";
    }
    $branch_students_result = $conn->query($branch_sql);
}

// Calculate total pages
$total_student_pages = $records_per_page > 0 ? ceil($total_students / $records_per_page) : 1;
$total_branch_pages = $records_per_page > 0 ? ceil($total_branch_students / $records_per_page) : 1;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management - Awash Bank</title>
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
        
        .btn-danger {
            color: #fff;
            background-color: var(--danger);
            border-color: var(--danger);
        }
        
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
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
        
        .bg-light {
            background-color: var(--light) !important;
        }
        
        .bg-success {
            background-color: var(--success) !important;
        }
        
        .text-dark {
            color: var(--dark) !important;
        }
        
        .text-white {
            color: #fff !important;
        }
        
        .text-muted {
            color: #6c757d !important;
        }
        
        .text-center {
            text-align: center !important;
        }
        
        .d-flex {
            display: flex !important;
        }
        
        .justify-content-between {
            justify-content: space-between !important;
        }
        
        .justify-content-end {
            justify-content: flex-end !important;
        }
        
        .justify-content-center {
            justify-content: center !important;
        }
        
        .align-items-center {
            align-items: center !important;
        }
        
        .me-1 {
            margin-right: 0.25rem !important;
        }
        
        .me-2 {
            margin-right: 0.5rem !important;
        }
        
        .me-3 {
            margin-right: 1rem !important;
        }
        
        .ms-1 {
            margin-left: 0.25rem !important;
        }
        
        .ms-2 {
            margin-left: 0.5rem !important;
        }
        
        .mb-0 {
            margin-bottom: 0 !important;
        }
        
        .mb-1 {
            margin-bottom: 0.25rem !important;
        }
        
        .mb-2 {
            margin-bottom: 0.5rem !important;
        }
        
        .mb-3 {
            margin-bottom: 1rem !important;
        }
        
        .mb-4 {
            margin-bottom: 1.5rem !important;
        }
        
        .mb-5 {
            margin-bottom: 3rem !important;
        }
        
        .py-4 {
            padding-top: 1.5rem !important;
            padding-bottom: 1.5rem !important;
        }
        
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
        
        .col-md-6 {
            flex: 0 0 50%;
            max-width: 50%;
        }
        
        .col-lg-12 {
            flex: 0 0 100%;
            max-width: 100%;
        }
        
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
        
        .pagination-sm .page-link {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            line-height: 1.5;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            z-index: 10;
        }
        
        .search-input {
            padding-left: 40px;
        }
        
        .records-per-page {
            max-width: 120px;
        }
        
        .student-count {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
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
            
            .col-md-6 {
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
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="logo awash.png" alt="Logo" style="width: 40px;">
                <span class="ms-2">Student Management</span>
            </a>
            <div class="navbar-nav d-flex">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($admin_name ?? ''); ?>
                </span>
                <a href="admin_dashboard.php" class="btn btn-outline-primary btn-sm me-2">Dashboard</a>
                <a href="manage_staff.php" class="btn btn-outline-info btn-sm me-2">Manage Staff</a>
                <a href="shared_login.php" class="btn btn-outline-danger btn-sm">Logout</a>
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

                    <!-- Student Management -->
                    <div class="card">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-user-graduate me-2"></i>Student Management</h5>
                            <div class="student-count">
                                <span class="badge bg-light text-dark">Regular: <?php echo $total_students; ?></span>
                                <span class="badge bg-light text-dark ms-2">Branch: <?php echo $total_branch_students; ?></span>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Controls Row -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <!-- Search Form -->
                                    <form method="GET" action="" class="search-box">
                                        <div class="input-group">
                                            <span class="search-icon">
                                                <i class="fas fa-search"></i>
                                            </span>
                                            <input type="text" name="search" class="form-control search-input" 
                                                   placeholder="Search by name, phone, mother name, account number, or branch..." 
                                                   value="<?php echo htmlspecialchars($search_query); ?>">
                                            <button type="submit" class="btn btn-primary">
                                                Search
                                            </button>
                                            <?php if (!empty($search_query)): ?>
                                                <a href="?" class="btn btn-outline-secondary">Clear</a>
                                            <?php endif; ?>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-md-6 d-flex justify-content-end align-items-center">
                                    <!-- Records Per Page Selector -->
                                    <form method="GET" action="" class="d-flex align-items-center">
                                        <?php if (!empty($search_query)): ?>
                                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                                        <?php endif; ?>
                                        <label class="me-2 mb-0">Show:</label>
                                        <select name="per_page" class="form-select records-per-page" onchange="this.form.submit()">
                                            <option value="2" <?php echo $records_per_page == 2 ? 'selected' : ''; ?>>2</option>
                                            <option value="3" <?php echo $records_per_page == 3 ? 'selected' : ''; ?>>3</option>
                                            <option value="4" <?php echo $records_per_page == 4 ? 'selected' : ''; ?>>4</option>
                                            <option value="5" <?php echo $records_per_page == 5 ? 'selected' : ''; ?>>5</option>
                                            <option value="0" <?php echo $records_per_page == 0 || $records_per_page == 1000000 ? 'selected' : ''; ?>>All</option>
                                        </select>
                                    </form>
                                </div>
                            </div>

                            <!-- Regular Students -->
                            <div class="mb-5">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6>Regular Students</h6>
                                    <?php if ($total_student_pages > 1): ?>
                                        <nav>
                                            <ul class="pagination pagination-sm mb-0">
                                                <?php for ($i = 1; $i <= $total_student_pages; $i++): ?>
                                                    <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                                        <a class="page-link" 
                                                           href="?<?php 
                                                                echo http_build_query(array_merge(
                                                                    $_GET,
                                                                    ['page' => $i]
                                                                )); 
                                                            ?>">
                                                            <?php echo $i; ?>
                                                        </a>
                                                    </li>
                                                <?php endfor; ?>
                                            </ul>
                                        </nav>
                                    <?php endif; ?>
                                </div>
                                <div class="table-responsive mb-4">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Full Name</th>
                                                <th>Mother Name</th>
                                                <th>Phone</th>
                                                <th>Account No.</th>
                                                <th>Email</th>
                                                <th>Created Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($students_result && $students_result->num_rows > 0): ?>
                                                <?php while ($student = $students_result->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo $student['id']; ?></td>
                                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($student['mother_name'] ?? 'N/A'); ?></td>
                                                        <td><?php echo htmlspecialchars($student['phone_number']); ?></td>
                                                        <td><?php echo htmlspecialchars($student['account_number']); ?></td>
                                                        <td><?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></td>
                                                        <td><?php echo date('M j, Y', strtotime($student['created_at'])); ?></td>
                                                        <td>
                                                            <a href="?delete_student=<?php echo $student['id']; ?>&table=students&<?php echo http_build_query($_GET); ?>" 
                                                               class="btn btn-danger btn-sm"
                                                               onclick="return confirm('Are you sure you want to delete this student? This will also delete all their transactions!')">
                                                                <i class="fas fa-trash me-1"></i>Delete
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="8" class="text-center text-muted py-4">
                                                        <?php echo empty($search_query) ? 'No regular students found.' : 'No regular students match your search.'; ?>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Branch Students -->
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6>Branch Students</h6>
                                    <?php if ($total_branch_pages > 1): ?>
                                        <nav>
                                            <ul class="pagination pagination-sm mb-0">
                                                <?php for ($i = 1; $i <= $total_branch_pages; $i++): ?>
                                                    <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                                        <a class="page-link" 
                                                           href="?<?php 
                                                                echo http_build_query(array_merge(
                                                                    $_GET,
                                                                    ['page' => $i]
                                                                )); 
                                                            ?>">
                                                            <?php echo $i; ?>
                                                        </a>
                                                    </li>
                                                <?php endfor; ?>
                                            </ul>
                                        </nav>
                                    <?php endif; ?>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Full Name</th>
                                                <th>Mother Name</th>
                                                <th>Phone</th>
                                                <th>Account No.</th>
                                                <th>Branch</th>
                                                <th>Registered By</th>
                                                <th>Created Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($branch_students_result && $branch_students_result->num_rows > 0): ?>
                                                <?php while ($student = $branch_students_result->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo $student['id']; ?></td>
                                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($student['mother_name'] ?? 'N/A'); ?></td>
                                                        <td><?php echo htmlspecialchars($student['phone_number']); ?></td>
                                                        <td><?php echo htmlspecialchars($student['account_number']); ?></td>
                                                        <td><?php echo htmlspecialchars($student['branch_name'] ?? 'N/A'); ?></td>
                                                        <td><?php echo htmlspecialchars($student['registered_by'] ?? 'N/A'); ?></td>
                                                        <td><?php echo date('M j, Y', strtotime($student['created_at'])); ?></td>
                                                        <td>
                                                            <a href="?delete_student=<?php echo $student['id']; ?>&table=branch_register&<?php echo http_build_query($_GET); ?>" 
                                                               class="btn btn-danger btn-sm"
                                                               onclick="return confirm('Are you sure you want to delete this branch student? This will also delete all their transactions!')">
                                                                <i class="fas fa-trash me-1"></i>Delete
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="9" class="text-center text-muted py-4">
                                                        <?php echo empty($search_query) ? 'No branch students found.' : 'No branch students match your search.'; ?>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Simple confirmation for delete actions
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('a[href*="delete_student"]');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this student? This will also delete all their transactions!')) {
                        e.preventDefault();
                    }
                });
            });
            
            // Close alert messages
            const closeButtons = document.querySelectorAll('.btn-close');
            closeButtons.forEach(button => {
                button.addEventListener('click', function() {
                    this.parentElement.style.display = 'none';
                });
            });
        });
        
        // Responsive table handling for small screens
        function adjustTableForScreen() {
            const tables = document.querySelectorAll('.table');
            const screenWidth = window.innerWidth;
            
            tables.forEach(table => {
                if (screenWidth < 576) {
                    table.classList.add('table-sm');
                } else {
                    table.classList.remove('table-sm');
                }
            });
        }
        
        window.addEventListener('resize', adjustTableForScreen);
        window.addEventListener('load', adjustTableForScreen);
    </script>
</body>
</html>
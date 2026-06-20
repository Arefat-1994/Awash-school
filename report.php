<?php
include 'manager_sidebar.php';
include 'db.php'; // database connection

// Initialize variables
$search = "";
$table_type = isset($_GET['table_type']) ? $_GET['table_type'] : 'students';
$report_type = isset($_GET['report']) ? $_GET['report'] : 'students';
$payment_type = isset($_GET['payment_type']) ? $_GET['payment_type'] : 'all'; // New: payment type filter
$filter = $_GET['filter'] ?? 'all';
$view_id = $_GET['view_id'] ?? '';

// Handle search for student information
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    
    if ($table_type == 'students') {
        $sql = "SELECT * FROM students 
                WHERE full_name LIKE '%$search%' 
                   OR phone_number LIKE '%$search%' 
                   OR email LIKE '%$search%' 
                   OR account_number LIKE '%$search%' 
                   OR school_name LIKE '%$search%'";
    } else {
        $sql = "SELECT * FROM branch_register 
                WHERE full_name LIKE '%$search%' 
                   OR phone_number LIKE '%$search%' 
                   OR email LIKE '%$search%' 
                   OR account_number LIKE '%$search%' 
                   OR school_name LIKE '%$search%'
                   OR branch_name LIKE '%$search%'
                   OR branch_code LIKE '%$search%'";
    }
} else {
    if ($table_type == 'students') {
        $sql = "SELECT * FROM students";
    } else {
        $sql = "SELECT * FROM branch_register";
    }
}

$result = $conn->query($sql);

// ====================================
// REPORTING LOGIC
// ====================================
if ($report_type == 'students') {
    $query = "SELECT * FROM students WHERE 1";
    if (!empty($search)) {
        $query .= " AND (full_name LIKE '%$search%' OR school_name LIKE '%$search%' OR status LIKE '%$search%')";
    }
    if ($filter == 'approved') $query .= " AND status='approved'";
    elseif ($filter == 'pending') $query .= " AND status='pending'";
    elseif ($filter == 'rejected') $query .= " AND status='rejected'";
    $query .= " ORDER BY id ASC";
    
    $students_result = $conn->query($query);

    // Summary counts
    $total_students = $conn->query("SELECT COUNT(*) AS total FROM students")->fetch_assoc()['total'];
    $approved       = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='approved'")->fetch_assoc()['total'];
    $pending        = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='pending'")->fetch_assoc()['total'];
    $rejected       = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='rejected'")->fetch_assoc()['total'];
    $male           = $conn->query("SELECT COUNT(*) AS total FROM students WHERE sex='Male' OR sex='male'")->fetch_assoc()['total'];
    $female         = $conn->query("SELECT COUNT(*) AS total FROM students WHERE sex='Female' OR sex='female'")->fetch_assoc()['total'];
}

// ====================================
// PAYMENT REPORT LOGIC (INTEGRATED) - CORRECTED VERSION
// ====================================
if ($report_type == 'payments') {
    // Initialize combined payment data
    $all_payments = [];
    $total_amount_online = 0;
    $total_amount_branch = 0;
    
    // ONLINE PAYMENTS - CORRECTED STATUS CHECK
    if ($payment_type == 'all' || $payment_type == 'online') {
        $online_payments_query = "SELECT p.*, s.full_name, s.account_number, s.school_name, s.sex, 'online' as payment_source
                                FROM payments p 
                                LEFT JOIN students s ON p.student_id = s.id 
                                WHERE 1";
        if (!empty($search)) {
            $online_payments_query .= " AND (s.full_name LIKE '%$search%' OR p.phone_number LIKE '%$search%' OR p.school_account LIKE '%$search%' OR p.fee_type LIKE '%$search%')";
        }
        $online_payments_query .= " ORDER BY p.id DESC";
        
        $online_result = $conn->query($online_payments_query);
        
        if ($online_result && $online_result->num_rows > 0) {
            while($row = $online_result->fetch_assoc()) {
                $all_payments[] = $row;
                $total_amount_online += $row['amount'];
            }
        }
    }
    
    // BRANCH PAYMENTS - CORRECTED STATUS CHECK
    if ($payment_type == 'all' || $payment_type == 'branch') {
        $branch_payments_query = "SELECT *, 'branch' as payment_source FROM branch_payments WHERE 1";
        
        if (!empty($search)) {
            $branch_payments_query .= " AND (full_name LIKE '%$search%' OR phone LIKE '%$search%' OR school LIKE '%$search%' OR fee_type LIKE '%$search%')";
        }
        $branch_payments_query .= " ORDER BY id DESC";
        
        $branch_result = $conn->query($branch_payments_query);
        
        if ($branch_result && $branch_result->num_rows > 0) {
            while($row = $branch_result->fetch_assoc()) {
                $all_payments[] = $row;
                $total_amount_branch += $row['amount'];
            }
        }
    }

    // Summary counts - CORRECTED STATUS QUERIES
    $total_payments_online = $conn->query("SELECT COUNT(*) AS total FROM payments")->fetch_assoc()['total'];
    $total_payments_branch = $conn->query("SELECT COUNT(*) AS total FROM branch_payments")->fetch_assoc()['total'];
    $total_payments = $total_payments_online + $total_payments_branch;
    
    // Use actual status values from your tables
    $verified_payments_online = $conn->query("SELECT COUNT(*) AS total FROM payments WHERE status='admin_verified' OR status='manager_verified'")->fetch_assoc()['total'];
    $verified_payments_branch = $conn->query("SELECT COUNT(*) AS total FROM branch_payments WHERE status='manager_verified'")->fetch_assoc()['total'];
    $verified_payments = $verified_payments_online + $verified_payments_branch;
    
    $pending_payments_online = $conn->query("SELECT COUNT(*) AS total FROM payments WHERE status='pending'")->fetch_assoc()['total'];
    $pending_payments_branch = $conn->query("SELECT COUNT(*) AS total FROM branch_payments WHERE status='pending'")->fetch_assoc()['total'];
    $pending_payments = $pending_payments_online + $pending_payments_branch;
    
    // Total amounts
    $total_amount_result = $conn->query("SELECT SUM(amount) as total FROM payments")->fetch_assoc();
    $total_amount_online = $total_amount_result['total'] ?? 0;
    
    $total_amount_result = $conn->query("SELECT SUM(amount) as total FROM branch_payments")->fetch_assoc();
    $total_amount_branch = $total_amount_result['total'] ?? 0;
    
    $total_amount = $total_amount_online + $total_amount_branch;
    
    // FIX: Define the variables that are used in the display but were missing
    $completed_payments_online = $verified_payments_online;
    $completed_payments_branch = $verified_payments_branch;
    $completed_payments = $verified_payments;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information & Reporting System</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body { 
            font-family: Arial, sans-serif; 
            padding: 15px; 
            background: #f9f9f9; 
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .header img {
            width: 50px;
            height: auto;
        }
        
        .header h2 {
            color: #005baa;
            font-size: 1.5rem;
        }
        
        .nav-tabs {
            display: flex;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .nav-tab {
            flex: 1;
            text-align: center;
            padding: 15px;
            cursor: pointer;
            transition: background 0.3s;
            font-weight: bold;
            color: #555;
        }
        
        .nav-tab.active {
            background: #005baa;
            color: white;
        }
        
        .nav-tab:hover:not(.active) {
            background: #f0f0f0;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .filter-section {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-section select,
        .filter-section input[type="text"] { 
            padding: 8px 12px; 
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            min-width: 200px;
        }
        
        .filter-section button {
            padding: 8px 16px;
            background: #005baa;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .filter-section button:hover {
            background: #004080;
        }
        
        .filter-section a button {
            background: #6c757d;
        }
        
        .filter-section a button:hover {
            background: #5a6268;
        }
        
        table { 
            border-collapse: collapse; 
            width: 100%; 
            background: white; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        
        th, td { 
            border: 1px solid #ddd; 
            padding: 12px 8px; 
            text-align: center; 
            font-size: 14px;
        }
        
        th { 
            background: #005baa; 
            color: white; 
            font-weight: 600;
        }
        
        img { 
            width: 60px; 
            height: 60px; 
            object-fit: cover; 
            border-radius: 5px; 
        }
        
        .Awash {
            width: 20px;
            height: 10px;
        }
        
        .view-btn {
            background-color: #005baa;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: background 0.3s;
        }
        
        .view-btn:hover {
            background-color: #004080;
        }
        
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
        
        .footer {
            text-align: center;
            background: #005baa;
            color: white;
            margin-top: 40px;
            padding: 20px;
            border-radius: 8px;
        }
        
        .footer img {
            width: 25px;
            height: 25px;
            margin-bottom: 10px;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 8px;
            color: #666;
            font-size: 16px;
        }
        
        .search-results-info {
            background: #e7f3ff;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            border-left: 4px solid #005baa;
            font-size: 14px;
        }
        
        .table-info {
            background: #fff3cd;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            border-left: 4px solid #ffc107;
            font-size: 14px;
        }
        
        .report-box {
            background: white; 
            border-radius: 10px; 
            padding: 20px;
            box-shadow: 0 0 8px rgba(0,0,0,0.1); 
            width: 100%; 
            margin: 20px 0;
        }
        
        .filter-btn { 
            background: #888; 
            color: white; 
            padding: 6px 14px; 
            border-radius: 5px; 
            text-decoration: none; 
            display: inline-block;
        }
        
        .active { 
            background: #005baa !important; 
        }
        
        .print-btn { 
            background: #28a745; 
        }
        
        .pdf-btn { 
            background: #dc3545; 
            text-decoration: none; 
            display: inline-block; 
            padding: 8px 16px; 
            color: white; 
            border-radius: 5px; 
            margin: 5px;
        }
        
        .data-info {
            background: #d4edda;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #28a745;
            font-size: 14px;
        }
        
        .payment-source-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .online-badge {
            background: #d4edda;
            color: #155724;
        }
        
        .branch-badge {
            background: #cce7ff;
            color: #004085;
        }
        
        .filter-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
            margin: 15px 0;
        }
        
        /* Status colors */
        .status-approved { color: green; font-weight: bold; }
        .status-rejected { color: red; font-weight: bold; }
        .status-pending { color: orange; font-weight: bold; }
        
        /* Loading state */
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #005baa;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Print Styles */
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white;
                padding: 10px;
                font-size: 12px;
                margin: 0;
            }
            .container {
                max-width: 100%;
                margin: 0;
            }
            table {
                font-size: 9px;
                box-shadow: none;
            }
            th, td {
                padding: 4px 3px;
            }
            h2, h3 {
                color: black !important;
            }
            .logo-container img {
                width: 50px;
            }
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .container {
                padding: 0 10px;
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
            
            .report-box {
                padding: 15px;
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
            
            .header h2 {
                font-size: 1.3rem;
            }
            
            .nav-tabs {
                flex-direction: column;
            }
            
            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-section select,
            .filter-section input[type="text"] {
                min-width: 100%;
            }
            
            .filter-section .button-group {
                display: flex;
                gap: 10px;
            }
            
            .filter-section .button-group button {
                flex: 1;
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
            
            img {
                width: 50px;
                height: 50px;
            }
            
            .view-btn {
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
            
            .filter-group {
                flex-direction: column;
                align-items: center;
            }
            
            .filter-group .filter-btn {
                width: 100%;
                text-align: center;
            }
        }
        
        @media (max-width: 576px) {
            .header img {
                width: 40px;
            }
            
            .header h2 {
                font-size: 1.2rem;
            }
            
            th, td {
                padding: 6px 3px;
                font-size: 11px;
            }
            
            img {
                width: 40px;
                height: 40px;
            }
            
            .student-details {
                padding: 15px;
            }
            
            .detail-row {
                padding: 8px 0;
            }
            
            .filter-section .button-group {
                flex-direction: column;
            }
            
            .footer {
                padding: 15px;
                font-size: 14px;
            }
            
            .footer img {
                width: 20px;
                height: 20px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 5px;
            }
            
            .container {
                padding: 0 5px;
            }
            
            th, td {
                padding: 4px 2px;
                font-size: 10px;
            }
            
            .view-btn {
                padding: 3px 6px;
                font-size: 10px;
            }
            
            img {
                width: 35px;
                height: 35px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="logo awash.png" alt="Awash Bank Logo">
            <h2>Student Information & Reporting System</h2>
        </div>

        <!-- Navigation Tabs -->
        <div class="nav-tabs no-print">
            <div class="nav-tab active" data-tab="student-info">Student Information</div>
            <div class="nav-tab" data-tab="reports">Reports & Analytics</div>
        </div>

        <!-- Student Information Tab -->
        <div class="tab-content active" id="student-info">
            <form method="GET" class="filter-section" id="searchForm">
                <input type="hidden" name="tab" value="student-info">
                <select name="table_type" id="table_type">
                    <option value="students" <?php echo $table_type == 'students' ? 'selected' : ''; ?>>Online Registered Students</option>
                    <option value="branch_register" <?php echo $table_type == 'branch_register' ? 'selected' : ''; ?>>Branch Registered Students</option>
                </select>
                
                <input type="text" name="search" placeholder="Search by Name, Phone, Email, Account, School" value="<?php echo htmlspecialchars($search); ?>">
                
                <div class="button-group">
                    <button type="submit" id="searchBtn">Search</button>
                    <a href="view_information.php"><button type="button">Show All</button></a>
                </div>
            </form>

            <!-- Table Info -->
            <div class="table-info">
                <strong>Currently Viewing:</strong> 
                <?php echo $table_type == 'students' ? 'Online Registered Students' : 'Branch Registered Students'; ?>
            </div>

            <!-- Search Results Info -->
            <?php if(!empty($search)): ?>
                <div class="search-results-info">
                    <strong>Search Results for:</strong> "<?php echo htmlspecialchars($search); ?>" 
                    <strong>Found:</strong> <?php echo $result->num_rows; ?> record(s)
                </div>
            <?php endif; ?>

            <!-- Student Details View Section -->
            <?php if(isset($_GET['view_id'])): ?>
                <?php 
                $view_id = $conn->real_escape_string($_GET['view_id']);
                
                if ($table_type == 'students') {
                    $view_sql = "SELECT * FROM students WHERE id = '$view_id'";
                } else {
                    $view_sql = "SELECT * FROM branch_register WHERE id = '$view_id'";
                }
                
                $view_result = $conn->query($view_sql);
                if($view_result && $view_result->num_rows > 0):
                    $student = $view_result->fetch_assoc();
                ?>
                <div class="student-details">
                    <h3 style="color: #005baa; border-bottom: 2px solid #005baa; padding-bottom: 10px; margin-bottom: 20px;">
                        <?php echo $table_type == 'students' ? 'Online Registered Student' : 'Branch Registered Student'; ?> Complete Information
                    </h3>
                    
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
                    
                    <?php if($table_type == 'branch_register'): ?>
                    <div class="detail-row">
                        <div class="detail-label">Branch Name:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($student['branch_name']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Branch Code:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($student['branch_code']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Registered By:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($student['registered_by']); ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="detail-row">
                        <div class="detail-label">Registration Date:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($student['created_at']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Status:</div>
                        <div class="detail-value">
                            <?php 
                                if($student['status']=='approved') echo "<span class='status-approved'>Approved</span>";
                                elseif($student['status']=='rejected') echo "<span class='status-rejected'>Rejected</span>";
                                else echo "<span class='status-pending'>Pending</span>";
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
                    
                    <div style="margin-top: 25px; text-align: center;">
                        <a href="view_information.php?table_type=<?php echo $table_type; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                            <button class="view-btn">← Back to Student List</button>
                        </a>
                    </div>
                </div>
                <?php else: ?>
                    <div class="no-data" style="background: #ffdddd; color: #b30000;">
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
                                <?php if($table_type == 'branch_register'): ?>
                                    <th>Branch Name</th>
                                    <th>Branch Code</th>
                                <?php endif; ?>
                                <th>Action</th>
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
                                    <?php if($table_type == 'branch_register'): ?>
                                        <td><?php echo htmlspecialchars($row['branch_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['branch_code']); ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <a href="view_information.php?view_id=<?php echo $row['id']; ?>&table_type=<?php echo $table_type; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                            <button class="view-btn">View</button>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">
                        <?php if(!empty($search)): ?>
                            No records found for "<?php echo htmlspecialchars($search); ?>"
                        <?php else: ?>
                            No records found in the database
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Reports Tab -->
        <div class="tab-content" id="reports">
            <!-- Printable Content (Hidden for normal view) -->
            <div id="printable-content" style="display: none;">
                <?php if($report_type == 'students'): ?>
                    <div style="text-align: center; margin-bottom: 15px;">
                        <img src="logo awash.png" alt="Awash Bank Logo" style="width: 50px; height: auto;">
                    </div>
                    
                    <h2 style="text-align: center; color: #005baa; margin: 5px 0; font-size: 16px;">📊 STUDENT REGISTRATION REPORT</h2>
                    <p style="text-align: center; font-size: 11px; color: #666; margin: 0 0 15px 0;">
                        Generated on: <?php echo date('F j, Y \a\t g:i A'); ?>
                    </p>
                    
                    <!-- Compact Student Summary -->
                    <div style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #005baa; font-size: 11px;">
                        <table style="width: 100%; border: none; background: transparent; font-size: 11px;">
                            <tr>
                                <td style="border: none; padding: 2px;"><strong>Total:</strong> <?php echo $total_students; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Male:</strong> <?php echo $male; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Female:</strong> <?php echo $female; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Approved:</strong> <?php echo $approved; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Pending:</strong> <?php echo $pending; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Rejected:</strong> <?php echo $rejected; ?></td>
                            </tr>
                        </table>
                    </div>

                    <h3 style="color: #005baa; margin: 15px 0 8px 0; font-size: 14px;">Student Details</h3>
                    <table style="width: 100%; border-collapse: collapse; font-size: 9px;">
                        <thead>
                            <tr>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">ID</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Full Name</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">School</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Phone</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Account</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Status</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($students_result && $students_result->num_rows>0): ?>
                                <?php while($row = $students_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo $row['id']; ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo htmlspecialchars($row['school_name']); ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo htmlspecialchars($row['phone_number']); ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo htmlspecialchars($row['account_number']); ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;">
                                        <span style="
                                            padding: 2px 4px; 
                                            border-radius: 3px; 
                                            font-weight: bold; font-size: 8px;
                                            <?php 
                                            if($row['status'] == 'approved') echo 'background: #d4edda; color: #155724;';
                                            elseif($row['status'] == 'pending') echo 'background: #fff3cd; color: #856404;';
                                            else echo 'background: #f8d7da; color: #721c24;';
                                            ?>
                                        ">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="border: 1px solid #ddd; padding: 8px; text-align: center;">No records found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div style="text-align: center; margin-top: 15px; padding-top: 10px; border-top: 1px solid #ccc; font-size: 9px; color: #666;">
                        <p>Generated by Awash Bank School Fee Management System</p>
                        <p>© <?php echo date('Y'); ?> Awash Bank S.C. | Addis Ababa, Ethiopia</p>
                    </div>

                <?php else: ?>
                    <!-- PAYMENT REPORT PRINTABLE CONTENT - CORRECTED -->
                    <div style="text-align: center; margin-bottom: 15px;">
                        <img src="logo awash.png" alt="Awash Bank Logo" style="width: 50px; height: auto;">
                    </div>
                    
                    <h2 style="text-align: center; color: #005baa; margin: 5px 0; font-size: 16px;">💰 INTEGRATED PAYMENT REPORT</h2>
                    <p style="text-align: center; font-size: 11px; color: #666; margin: 0 0 15px 0;">
                        Generated on: <?php echo date('F j, Y \a\t g:i A'); ?> | 
                        Payment Type: <?php echo ucfirst($payment_type); ?>
                    </p>
                    
                    <!-- Compact Payment Summary - CORRECTED -->
                    <div style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #005baa; font-size: 11px;">
                        <table style="width: 100%; border: none; background: transparent; font-size: 11px;">
                            <tr>
                                <td style="border: none; padding: 2px;"><strong>Total Payments:</strong> <?php echo $total_payments; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Online:</strong> <?php echo $total_payments_online; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Branch:</strong> <?php echo $total_payments_branch; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Verified:</strong> <?php echo $verified_payments; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Pending:</strong> <?php echo $pending_payments; ?></td>
                                <td style="border: none; padding: 2px;"><strong>Total Amount:</strong> <?php echo number_format($total_amount, 2); ?> ETB</td>
                            </tr>
                        </table>
                    </div>

                    <h3 style="color: #005baa; margin: 15px 0 8px 0; font-size: 14px;">Payment Details</h3>
                    <table style="width: 100%; border-collapse: collapse; font-size: 9px;">
                        <thead>
                            <tr>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Source</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Full Name</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Account No.</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">School</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Fee Type</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Amount</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Status</th>
                                <th style="border: 1px solid #ddd; padding: 4px 3px; background: #005baa; color: white;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($all_payments) > 0): ?>
                                <?php foreach($all_payments as $row): 
                                    $status = $row['status'] ?? 'pending';
                                    $status_text = ($status == 'admin_verified' || $status == 'manager_verified') ? 'Verified' : 'Pending';
                                    $status_color = ($status == 'admin_verified' || $status == 'manager_verified') ? '#d4edda' : '#fff3cd';
                                    $status_text_color = ($status == 'admin_verified' || $status == 'manager_verified') ? '#155724' : '#856404';
                                ?>
                                <tr>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;">
                                        <span style="
                                            padding: 2px 4px; 
                                            border-radius: 3px; 
                                            font-weight: bold; font-size: 8px;
                                            <?php 
                                            if($row['payment_source'] == 'online') echo 'background: #d4edda; color: #155724;';
                                            else echo 'background: #cce7ff; color: #004085;';
                                            ?>
                                        ">
                                            <?php echo ucfirst($row['payment_source']); ?>
                                        </span>
                                    </td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo htmlspecialchars($row['full_name'] ?? 'N/A'); ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo htmlspecialchars($row['account_number'] ?? ($row['account'] ?? 'N/A')); ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo htmlspecialchars($row['school_name'] ?? ($row['school'] ?? 'N/A')); ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo htmlspecialchars($row['fee_type'] ?? 'N/A'); ?></td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px; font-weight: bold; color: #28a745; text-align: right;">
                                        <?php echo number_format($row['amount'] ?? 0, 2); ?> ETB
                                    </td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;">
                                        <span style="
                                            padding: 2px 4px; 
                                            border-radius: 3px; 
                                            font-weight: bold; font-size: 8px;
                                            background: <?php echo $status_color; ?>; 
                                            color: <?php echo $status_text_color; ?>;
                                        ">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td style="border: 1px solid #ddd; padding: 4px 3px;"><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="border: 1px solid #ddd; padding: 8px; text-align: center;">No payment records found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div style="text-align: center; margin-top: 15px; padding-top: 10px; border-top: 1px solid #ccc; font-size: 9px; color: #666;">
                        <p>Generated by Awash Bank School Fee Management System</p>
                        <p>© <?php echo date('Y'); ?> Awash Bank S.C. | Addis Ababa, Ethiopia</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Main Report Content (Non-printable) -->
            <div class="no-print">
                <!-- DROPDOWN SELECT -->
                <div class="filter-section">
                    <form method="get" class="search-bar">
                        <input type="hidden" name="tab" value="reports">
                        <label style="font-weight: bold; color: #005baa;">Select Report Type:</label>
                        <select name="report" onchange="this.form.submit()">
                            <option value="students" <?php echo $report_type=='students'?'selected':''; ?>>Registered Students Report</option>
                            <option value="payments" <?php echo $report_type=='payments'?'selected':''; ?>>Integrated Payment Report</option>
                        </select>
                    </form>
                </div>

                <?php if($report_type == 'payments'): ?>
                    <!-- PAYMENT TYPE FILTER -->
                    <div class="filter-section">
                        <form method="get" class="search-bar">
                            <input type="hidden" name="tab" value="reports">
                            <input type="hidden" name="report" value="payments">
                            <label style="font-weight: bold; color: #005baa;">Payment Source:</label>
                            <select name="payment_type" onchange="this.form.submit()">
                                <option value="all" <?php echo $payment_type=='all'?'selected':''; ?>>All Payments</option>
                                <option value="online" <?php echo $payment_type=='online'?'selected':''; ?>>Online Payments Only</option>
                                <option value="branch" <?php echo $payment_type=='branch'?'selected':''; ?>>Branch Payments Only</option>
                            </select>
                            
                            <input type="text" name="search" placeholder="Search by name, phone, school, or branch" value="<?php echo htmlspecialchars($search); ?>">
                            <div class="button-group">
                                <input type="submit" value="Search">
                                <a href="?tab=reports&report=payments"><button type="button">Reset</button></a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Search Results Info -->
                <?php if(!empty($search)): ?>
                    <div class="search-results-info">
                        <strong>Search Results for:</strong> "<?php echo htmlspecialchars($search); ?>" 
                        <strong>Found:</strong> 
                        <?php 
                        if($report_type == 'students') {
                            echo ($students_result ? $students_result->num_rows : 0) . ' student(s)';
                        } else {
                            echo count($all_payments) . ' payment(s)';
                        }
                        ?>
                    </div>
                <?php endif; ?>

                <?php if($report_type=='students'): ?>
                    <!-- ============================= -->
                    <!-- REGISTERED STUDENTS REPORT -->
                    <!-- ============================= -->
                    <div class="report-box">
                        <h3>General Report Summary</h3>
                        <p>👥 Total Students: <b><?php echo $total_students; ?></b></p>
                        <p>👨 Male Students: <b><?php echo $male; ?></b></p>
                        <p>👩 Female Students: <b><?php echo $female; ?></b></p>
                        <p>✅ Approved Students: <b><?php echo $approved; ?></b></p>
                        <p>⌛ Pending Students: <b><?php echo $pending; ?></b></p>
                        <p>🚫 Rejected Students: <b><?php echo $rejected; ?></b></p>
                        <div style="margin-top: 15px;">
                            <button class="print-btn" onclick="printReport()">🖨️ Print Report</button>
                            <a href="generate_pdf_professional.php?report=<?php echo $report_type; ?>&search=<?php echo urlencode($search); ?>&payment_type=<?php echo $payment_type; ?>&filter=<?php echo $filter; ?>" class="pdf-btn" target="_blank">📥 Download as PDF</a>
                        </div>
                    </div>

                    <div class="filter-section">
                        <form method="get" class="search-bar">
                            <input type="hidden" name="tab" value="reports">
                            <input type="hidden" name="report" value="students">
                            <input type="text" name="search" placeholder="Search by name, school, or status" value="<?php echo htmlspecialchars($search); ?>">
                            <div class="button-group">
                                <input type="submit" value="Search">
                                <a href="?tab=reports&report=students"><button type="button">Reset</button></a>
                            </div>
                        </form>
                        
                        <div class="filter-group">
                            <a href="?tab=reports&report=students&filter=all" class="filter-btn <?php echo $filter=='all'?'active':''; ?>">All</a>
                            <a href="?tab=reports&report=students&filter=approved" class="filter-btn <?php echo $filter=='approved'?'active':''; ?>">Approved</a>
                            <a href="?tab=reports&report=students&filter=pending" class="filter-btn <?php echo $filter=='pending'?'active':''; ?>">Pending</a>
                            <a href="?tab=reports&report=students&filter=rejected" class="filter-btn <?php echo $filter=='rejected'?'active':''; ?>">Rejected</a>
                        </div>
                    </div>

                    <h3 style="text-align:center;">Registered Students</h3>
                    
                    <?php if($students_result && $students_result->num_rows>0): ?>
                        <div class="data-info">
                            Showing <?php echo $students_result->num_rows; ?> student(s)
                        </div>
                        <table>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>School</th>
                                <th>Phone</th>
                                <th>Account</th>
                                <th>Status</th>
                                <th>Registered</th>
                            </tr>
                            <?php while($row = $students_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['school_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['account_number']); ?></td>
                                <td>
                                    <span style="
                                        padding: 4px 8px; 
                                        border-radius: 4px; 
                                        font-weight: bold;
                                        <?php 
                                        if($row['status'] == 'approved') echo 'background: #d4edda; color: #155724;';
                                        elseif($row['status'] == 'pending') echo 'background: #fff3cd; color: #856404;';
                                        else echo 'background: #f8d7da; color: #721c24;';
                                        ?>
                                    ">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </table>
                    <?php else: ?>
                        <div class="no-data">
                            <?php if(!empty($search)): ?>
                                No students found for "<?php echo htmlspecialchars($search); ?>"
                            <?php else: ?>
                                No students found in the database.
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- ============================= -->
                    <!-- INTEGRATED PAYMENT REPORT - CORRECTED -->
                    <!-- ============================= -->
                    <div class="report-box">
                        <h3>Integrated Payment Summary</h3>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-top: 15px;">
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #005baa;">
                                <h4 style="margin: 0 0 10px 0; color: #005baa;">📊 Total Overview</h4>
                                <p>💰 Total Payments: <b><?php echo $total_payments; ?></b></p>
                                <p>💳 Total Amount: <b style="color: #28a745;"><?php echo number_format($total_amount, 2); ?> ETB</b></p>
                                <p>✅ Verified: <b><?php echo $verified_payments; ?></b></p>
                                <p>⌛ Pending: <b><?php echo $pending_payments; ?></b></p>
                            </div>
                            
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;">
                                <h4 style="margin: 0 0 10px 0; color: #28a745;">🌐 Online Payments</h4>
                                <p>📈 Count: <b><?php echo $total_payments_online; ?></b></p>
                                <p>💵 Amount: <b><?php echo number_format($total_amount_online, 2); ?> ETB</b></p>
                                <p>✅ Verified: <b><?php echo $verified_payments_online; ?></b></p>
                            </div>
                            
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8;">
                                <h4 style="margin: 0 0 10px 0; color: #17a2b8;">🏦 Branch Payments</h4>
                                <p>📈 Count: <b><?php echo $total_payments_branch; ?></b></p>
                                <p>💵 Amount: <b><?php echo number_format($total_amount_branch, 2); ?> ETB</b></p>
                                <p>✅ Verified: <b><?php echo $verified_payments_branch; ?></b></p>
                            </div>
                        </div>
                        
                        <div style="margin-top: 15px;">
                            <button class="print-btn" onclick="printReport()">🖨️ Print Report</button>
                            <a href="generate_pdf_professional.php?report=<?php echo $report_type; ?>&search=<?php echo urlencode($search); ?>&payment_type=<?php echo $payment_type; ?>&filter=<?php echo $filter; ?>" class="pdf-btn" target="_blank">📥 Download as PDF</a>
                        </div>
                    </div>

                    <h3 style="text-align:center;">Integrated Payment Records</h3>
                    
                    <?php if(count($all_payments) > 0): ?>
                        <div class="data-info">
                            Showing <?php echo count($all_payments); ?> payment record(s) 
                            (<?php echo $payment_type == 'all' ? 'Online: ' . $total_payments_online . ', Branch: ' . $total_payments_branch : ucfirst($payment_type) . ' payments only'; ?>)
                        </div>
                        <table>
                            <tr>
                                <th>Payment Source</th>
                                <th>Full Name</th>
                                <th>Account Number</th>
                                <th>School Name</th>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Date</th>
                                <?php if($payment_type == 'all' || $payment_type == 'branch'): ?>
                                    <th>Branch</th>
                                <?php endif; ?>
                            </tr>
                            <?php foreach($all_payments as $row): 
                                $status = $row['status'] ?? 'pending';
                                $status_class = ($status == 'admin_verified' || $status == 'manager_verified') ? 'status-approved' : 'status-pending';
                                $status_text = ($status == 'admin_verified' || $status == 'manager_verified') ? 'Verified' : 'Pending';
                            ?>
                            <tr>
                                <td>
                                    <span class="payment-source-badge <?php echo $row['payment_source'] == 'online' ? 'online-badge' : 'branch-badge'; ?>">
                                        <?php echo ucfirst($row['payment_source']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($row['full_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['account_number'] ?? ($row['account'] ?? 'N/A')); ?></td>
                                <td><?php echo htmlspecialchars($row['school_name'] ?? ($row['school'] ?? 'N/A')); ?></td>
                                <td><?php echo htmlspecialchars($row['fee_type'] ?? 'N/A'); ?></td>
                                <td style="font-weight: bold; color: #28a745;"><?php echo number_format($row['amount'] ?? 0); ?> ETB</td>
                                <td><?php echo htmlspecialchars($row['phone_number'] ?? ($row['phone'] ?? 'N/A')); ?></td>
                                <td>
                                    <span class="<?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                                <?php if($payment_type == 'all' || $payment_type == 'branch'): ?>
                                    <td>
                                        <?php if($row['payment_source'] == 'branch'): ?>
                                            <?php echo htmlspecialchars($row['branch_name'] ?? 'N/A'); ?> (<?php echo htmlspecialchars($row['branch_code'] ?? 'N/A'); ?>)
                                        <?php else: ?>
                                            <span style="color: #6c757d;">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php else: ?>
                        <div class="no-data">
                            <?php if(!empty($search)): ?>
                                No payments found for "<?php echo htmlspecialchars($search); ?>"
                            <?php else: ?>
                                No payments found in the database.
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="footer no-print">
        <img src="logo awash.png" class="Awash" alt="Awash Bank Logo">
        © <span id="year"></span> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia 
        <br>
        <span id="datetime"></span>
    </div>

    <script>
    // Display current year
    document.getElementById("year").textContent = new Date().getFullYear();

    // Display live date and time
    function updateDateTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', year: 'numeric', month: 'long', 
            day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit'
        };
        document.getElementById("datetime").textContent = now.toLocaleString('en-US', options);
    }
    setInterval(updateDateTime, 1000);
    updateDateTime();

    // Tab navigation
    document.addEventListener('DOMContentLoaded', function() {
        const tabs = document.querySelectorAll('.nav-tab');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                const tabId = this.getAttribute('data-tab');
                
                // Remove active class from all tabs and contents
                tabs.forEach(t => t.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                // Add active class to current tab and content
                this.classList.add('active');
                document.getElementById(tabId).classList.add('active');
            });
        });

        // Add loading state to buttons
        const searchForm = document.getElementById('searchForm');
        const searchBtn = document.getElementById('searchBtn');
        
        if (searchForm && searchBtn) {
            searchForm.addEventListener('submit', function(e) {
                const originalText = searchBtn.innerHTML;
                searchBtn.innerHTML = '<span class="loading"></span> Searching...';
                searchBtn.disabled = true;
            });
        }

        // For view buttons
        const viewButtons = document.querySelectorAll('.view-btn');
        viewButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                if (!this.closest('.filter-section')) {
                    const originalText = this.innerHTML;
                    this.innerHTML = '<span class="loading"></span> Loading...';
                    this.disabled = true;
                    
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.disabled = false;
                    }, 1500);
                }
            });
        });
    });

    function printReport() {
        const printContent = document.getElementById('printable-content').innerHTML;
        const originalContent = document.body.innerHTML;
        
        // Create a clean print document
        const printDocument = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>${document.title}</title>
                <style>
                    @page { size: A4; margin: 15mm; }
                    body { 
                        font-family: Arial, sans-serif; 
                        margin: 0; padding: 0; 
                        font-size: 10px; 
                        line-height: 1.3;
                    }
                    .header { text-align: center; border-bottom: 2px solid #004d99; padding-bottom: 8px; margin-bottom: 12px; }
                    .logo { max-width: 60px; height: auto; }
                    .report-title { text-align: center; color: #005baa; margin: 5px 0; font-size: 14px; font-weight: bold; }
                    .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 12px 0; font-size: 9px; }
                    .summary-item { background: #f8f9fa; padding: 6px; border-radius: 4px; border-left: 3px solid #005baa; text-align: center; }
                    table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 8px; }
                    th, td { border: 1px solid #ddd; padding: 4px 3px; text-align: left; }
                    th { background: #005baa; color: white; font-weight: bold; }
                    .footer { text-align: center; border-top: 1px solid #ccc; padding-top: 8px; margin-top: 15px; font-size: 8px; color: #666; }
                    .amount { text-align: right; font-weight: bold; }
                    .status-badge, .source-badge { padding: 2px 4px; border-radius: 3px; font-size: 7px; font-weight: bold; }
                </style>
            </head>
            <body>${printContent}</body>
            </html>
        `;
        
        document.body.innerHTML = printDocument;
        window.print();
        document.body.innerHTML = originalContent;
        window.location.reload();
    }
    </script>
</body>
</html>

<?php $conn->close(); ?>
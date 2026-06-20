<?php
include 'db.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    die("Access denied");
}

// Get report parameters
$report_type = $_GET['report'] ?? 'students';
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? 'all';
$payment_type = $_GET['payment_type'] ?? 'all';

// ====================================
// STUDENT REPORT LOGIC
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
    $approved = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='approved'")->fetch_assoc()['total'];
    $pending = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='pending'")->fetch_assoc()['total'];
    $rejected = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='rejected'")->fetch_assoc()['total'];
    $male = $conn->query("SELECT COUNT(*) AS total FROM students WHERE sex='Male' OR sex='male'")->fetch_assoc()['total'];
    $female = $conn->query("SELECT COUNT(*) AS total FROM students WHERE sex='Female' OR sex='female'")->fetch_assoc()['total'];
}

// ====================================
// INTEGRATED PAYMENT REPORT LOGIC
// ====================================
if ($report_type == 'payments') {
    // Initialize combined payment data
    $all_payments = [];
    $total_amount_online = 0;
    $total_amount_branch = 0;
    
    // ONLINE PAYMENTS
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
    
    // BRANCH PAYMENTS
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

    // Summary counts
    $total_payments_online = $conn->query("SELECT COUNT(*) AS total FROM payments")->fetch_assoc()['total'];
    $total_payments_branch = $conn->query("SELECT COUNT(*) AS total FROM branch_payments")->fetch_assoc()['total'];
    $total_payments = $total_payments_online + $total_payments_branch;
    
    // Use actual status values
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
}

// HTML content for PDF (Professional one-page layout)
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>' . ($report_type == 'students' ? 'Student Registration Report' : 'Integrated Payment Report') . '</title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }
        body { 
            font-family: "DejaVu Sans", Arial, sans-serif; 
            margin: 0;
            padding: 0;
            font-size: 10px;
            line-height: 1.3;
            color: #000;
        }
        .header { 
            text-align: center; 
            border-bottom: 2px solid #004d99; 
            padding-bottom: 8px; 
            margin-bottom: 12px; 
        }
        .logo-container {
            text-align: center;
            margin-bottom: 8px;
        }
        .logo-container img {
            max-width: 60px;
            height: auto;
        }
        .report-title {
            text-align: center;
            color: #005baa;
            margin: 5px 0;
            font-size: 14px;
            font-weight: bold;
        }
        .report-subtitle {
            text-align: center;
            color: #666;
            margin: 0 0 10px 0;
            font-size: 10px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin: 12px 0;
            font-size: 9px;
        }
        .summary-item {
            background: #f8f9fa;
            padding: 6px;
            border-radius: 4px;
            border-left: 3px solid #005baa;
            text-align: center;
        }
        .summary-item h4 {
            margin: 0 0 3px 0;
            font-size: 9px;
            color: #005baa;
        }
        .summary-item p {
            margin: 0;
            font-weight: bold;
            font-size: 10px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 10px 0;
            font-size: 8px;
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 4px 3px; 
            text-align: left; 
        }
        th { 
            background: #005baa; 
            color: white; 
            font-weight: bold;
            font-size: 8px;
            padding: 5px 3px;
        }
        tr:nth-child(even) {
            background: #f8f9fa;
        }
        .footer { 
            text-align: center; 
            border-top: 1px solid #ccc; 
            padding-top: 8px; 
            margin-top: 15px; 
            font-size: 8px; 
            color: #666; 
        }
        .date-info {
            text-align: right;
            font-size: 9px;
            color: #666;
            margin-bottom: 8px;
        }
        .amount {
            text-align: right;
            font-weight: bold;
        }
        .status-badge {
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: bold;
        }
        .status-verified { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .source-badge {
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: bold;
        }
        .source-online { background: #e7f3ff; color: #004085; }
        .source-branch { background: #fff3cd; color: #856404; }
        .compact-table {
            font-size: 7px;
        }
        .compact-table th,
        .compact-table td {
            padding: 3px 2px;
        }
        .no-data {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="logo-container">
        <img src="' . realpath('logo awash.png') . '" alt="Awash Bank Logo">
    </div>
    
    <div class="report-title">
        ' . ($report_type == 'students' ? 'STUDENT REGISTRATION REPORT' : 'INTEGRATED PAYMENT REPORT') . '
    </div>
    
    <div class="report-subtitle">
        Awash Bank School Fee Management System
    </div>
    
    <div class="date-info">
        Generated on: ' . date('M j, Y g:i A') . '
        ' . (!empty($search) ? ' | Search: "' . htmlspecialchars($search) . '"' : '') . '
    </div>';

if($report_type == 'students') {
    $html .= '
    <div class="summary-grid">
        <div class="summary-item">
            <h4>Total Students</h4>
            <p>' . $total_students . '</p>
        </div>
        <div class="summary-item">
            <h4>Male</h4>
            <p>' . $male . '</p>
        </div>
        <div class="summary-item">
            <h4>Female</h4>
            <p>' . $female . '</p>
        </div>
        <div class="summary-item">
            <h4>Approved</h4>
            <p>' . $approved . '</p>
        </div>
        <div class="summary-item">
            <h4>Pending</h4>
            <p>' . $pending . '</p>
        </div>
        <div class="summary-item">
            <h4>Rejected</h4>
            <p>' . $rejected . '</p>
        </div>
    </div>

    <table class="compact-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>School</th>
                <th>Phone</th>
                <th>Account No</th>
                <th>Status</th>
                <th>Registered</th>
            </tr>
        </thead>
        <tbody>';

    if($students_result && $students_result->num_rows > 0) {
        while($row = $students_result->fetch_assoc()) {
            $status_class = 'status-' . $row['status'];
            $status_text = ucfirst($row['status']);
            $html .= '
            <tr>
                <td>' . $row['id'] . '</td>
                <td>' . htmlspecialchars($row['full_name']) . '</td>
                <td>' . htmlspecialchars(substr($row['school_name'], 0, 20)) . '</td>
                <td>' . htmlspecialchars($row['phone_number']) . '</td>
                <td>' . htmlspecialchars($row['account_number']) . '</td>
                <td><span class="status-badge ' . $status_class . '">' . $status_text . '</span></td>
                <td>' . date('m/d/Y', strtotime($row['created_at'])) . '</td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="7" class="no-data">No student records found</td></tr>';
    }

    $html .= '
        </tbody>
    </table>';

} else {
    $html .= '
    <div class="summary-grid">
        <div class="summary-item">
            <h4>Total Payments</h4>
            <p>' . $total_payments . '</p>
        </div>
        <div class="summary-item">
            <h4>Online</h4>
            <p>' . $total_payments_online . '</p>
        </div>
        <div class="summary-item">
            <h4>Branch</h4>
            <p>' . $total_payments_branch . '</p>
        </div>
        <div class="summary-item">
            <h4>Verified</h4>
            <p>' . $verified_payments . '</p>
        </div>
        <div class="summary-item">
            <h4>Pending</h4>
            <p>' . $pending_payments . '</p>
        </div>
        <div class="summary-item">
            <h4>Total Amount</h4>
            <p>' . number_format($total_amount, 2) . ' ETB</p>
        </div>
    </div>

    <table class="compact-table">
        <thead>
            <tr>
                <th>Source</th>
                <th>Full Name</th>
                <th>Account No</th>
                <th>School</th>
                <th>Fee Type</th>
                <th>Amount</th>
                <th>Phone</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>';

    if(count($all_payments) > 0) {
        foreach($all_payments as $row) {
            $source_class = 'source-' . $row['payment_source'];
            $status = $row['status'] ?? 'pending';
            $status_class = ($status == 'admin_verified' || $status == 'manager_verified') ? 'status-verified' : 'status-pending';
            $status_text = ($status == 'admin_verified' || $status == 'manager_verified') ? 'Verified' : 'Pending';
            
            $html .= '
            <tr>
                <td><span class="source-badge ' . $source_class . '">' . ucfirst($row['payment_source']) . '</span></td>
                <td>' . htmlspecialchars(substr($row['full_name'] ?? 'N/A', 0, 15)) . '</td>
                <td>' . htmlspecialchars(substr($row['account_number'] ?? 'N/A', 0, 10)) . '</td>
                <td>' . htmlspecialchars(substr($row['school_name'] ?? ($row['school'] ?? 'N/A'), 0, 15)) . '</td>
                <td>' . htmlspecialchars(substr($row['fee_type'] ?? 'N/A', 0, 12)) . '</td>
                <td class="amount">' . number_format($row['amount'] ?? 0, 2) . '</td>
                <td>' . htmlspecialchars(substr($row['phone_number'] ?? ($row['phone'] ?? 'N/A'), 0, 12)) . '</td>
                <td>' . date('m/d/Y', strtotime($row['created_at'])) . '</td>
                <td><span class="status-badge ' . $status_class . '">' . $status_text . '</span></td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="9" class="no-data">No payment records found</td></tr>';
    }

    $html .= '
        </tbody>
    </table>';
}

$html .= '
    <div class="footer">
        <p>Generated by Awash Bank School Fee Management System | Page 1 of 1</p>
        <p>© ' . date('Y') . ' Awash Bank S.C. | Confidential</p>
    </div>
</body>
</html>';

// For HTML output (users can print as PDF)
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="' . ($report_type == 'students' ? 'student_report' : 'payment_report') . '_' . date('Y-m-d') . '.html"');

echo $html;

$conn->close();
?>
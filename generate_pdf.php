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
    $approved       = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='approved'")->fetch_assoc()['total'];
    $pending        = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='pending'")->fetch_assoc()['total'];
    $rejected       = $conn->query("SELECT COUNT(*) AS total FROM students WHERE status='rejected'")->fetch_assoc()['total'];
    $male           = $conn->query("SELECT COUNT(*) AS total FROM students WHERE sex='Male' OR sex='male'")->fetch_assoc()['total'];
    $female         = $conn->query("SELECT COUNT(*) AS total FROM students WHERE sex='Female' OR sex='female'")->fetch_assoc()['total'];
}

// ====================================
// PAYMENT REPORT LOGIC
// ====================================
if ($report_type == 'payments') {
    $payments_query = "SELECT p.*, s.full_name, s.account_number, s.school_name, s.sex 
                      FROM payments p 
                      LEFT JOIN students s ON p.student_id = s.id 
                      WHERE 1";
    if (!empty($search)) {
        $payments_query .= " AND (s.full_name LIKE '%$search%' OR p.phone_number LIKE '%$search%' OR p.school_account LIKE '%$search%' OR p.fee_type LIKE '%$search%')";
    }
    $payments_query .= " ORDER BY p.id DESC";
    
    $payments_result = $conn->query($payments_query);

    // Summary counts
    $total_payments = $conn->query("SELECT COUNT(*) AS total FROM payments")->fetch_assoc()['total'];
    $completed_payments = $conn->query("SELECT COUNT(*) AS total FROM payments WHERE status='completed'")->fetch_assoc()['total'];
    $pending_payments = $conn->query("SELECT COUNT(*) AS total FROM payments WHERE status='pending'")->fetch_assoc()['total'];
    $verified_payments = $conn->query("SELECT COUNT(*) AS total FROM payments WHERE admin_verified_by IS NOT NULL")->fetch_assoc()['total'];
    
    // Gender counts from payments (via student table)
    $male_payments = $conn->query("SELECT COUNT(*) AS total FROM payments p 
                                  JOIN students s ON p.student_id = s.id 
                                  WHERE s.sex='Male' OR s.sex='male'")->fetch_assoc()['total'];
    $female_payments = $conn->query("SELECT COUNT(*) AS total FROM payments p 
                                    JOIN students s ON p.student_id = s.id 
                                    WHERE s.sex='Female' OR s.sex='female'")->fetch_assoc()['total'];
}

// HTML content for PDF (print-friendly)
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>' . ($report_type == 'students' ? 'Student Registration Report' : 'Payment Report') . '</title>
    <style>
        @page {
            size: A4;
            margin: 20mm;
        }
        body { 
            font-family: Arial, sans-serif; 
            margin: 0;
            padding: 0;
            font-size: 12px;
            line-height: 1.4;
            color: #000;
        }
        .header { 
            text-align: center; 
            border-bottom: 2px solid #004d99; 
            padding-bottom: 10px; 
            margin-bottom: 20px; 
        }
        .summary { 
            background: #f8f9fa; 
            padding: 15px; 
            border-radius: 5px; 
            margin: 15px 0; 
            border-left: 4px solid #005baa;
        }
        .summary h3 {
            margin-top: 0;
            color: #005baa;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 15px 0;
            font-size: 10px;
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 6px 4px; 
            text-align: left; 
        }
        th { 
            background: #005baa; 
            color: white; 
            font-weight: bold;
        }
        tr:nth-child(even) {
            background: #f8f9fa;
        }
        .footer { 
            text-align: center; 
            border-top: 1px solid #ccc; 
            padding-top: 10px; 
            margin-top: 30px; 
            font-size: 9px; 
            color: #666; 
        }
        .logo {
            text-align: center;
            margin-bottom: 15px;
        }
        .logo img {
            max-width: 80px;
            height: auto;
        }
        .report-title {
            text-align: center;
            color: #005baa;
            margin: 10px 0;
            font-size: 16px;
            font-weight: bold;
        }
        .date-info {
            text-align: right;
            font-size: 10px;
            color: #666;
            margin-bottom: 10px;
        }
        .page-break {
            page-break-after: always;
        }
        .amount {
            text-align: right;
            font-weight: bold;
        }
        .status-approved { background: #d4edda; color: #155724; padding: 2px 6px; border-radius: 3px; }
        .status-pending { background: #fff3cd; color: #856404; padding: 2px 6px; border-radius: 3px; }
        .status-rejected { background: #f8d7da; color: #721c24; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="logo">
        <img src="' . realpath('logo awash.png') . '" alt="Awash Bank Logo">
    </div>
    
    <div class="report-title">
        ' . ($report_type == 'students' ? '📊 STUDENT REGISTRATION REPORT' : '💰 PAYMENT REPORT') . '
    </div>
    
    <div class="date-info">
        Generated on: ' . date('F j, Y \a\t g:i A') . '
    </div>';

if($report_type == 'students') {
    $html .= '
    <div class="summary">
        <h3>📈 Report Summary</h3>
        <table style="border: none; background: transparent;">
            <tr>
                <td style="border: none; padding: 3px;"><strong>Total Students:</strong></td>
                <td style="border: none; padding: 3px;">' . $total_students . '</td>
                <td style="border: none; padding: 3px;"><strong>Male Students:</strong></td>
                <td style="border: none; padding: 3px;">' . $male . '</td>
                <td style="border: none; padding: 3px;"><strong>Female Students:</strong></td>
                <td style="border: none; padding: 3px;">' . $female . '</td>
            </tr>
            <tr>
                <td style="border: none; padding: 3px;"><strong>Approved:</strong></td>
                <td style="border: none; padding: 3px;">' . $approved . '</td>
                <td style="border: none; padding: 3px;"><strong>Pending:</strong></td>
                <td style="border: none; padding: 3px;">' . $pending . '</td>
                <td style="border: none; padding: 3px;"><strong>Rejected:</strong></td>
                <td style="border: none; padding: 3px;">' . $rejected . '</td>
            </tr>
        </table>
    </div>

    <h3 style="color: #005baa; margin: 20px 0 10px 0;">Student Details</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>School</th>
                <th>Phone</th>
                <th>Account No.</th>
                <th>Status</th>
                <th>Registered Date</th>
            </tr>
        </thead>
        <tbody>';

    if($students_result && $students_result->num_rows > 0) {
        while($row = $students_result->fetch_assoc()) {
            $status_class = 'status-' . $row['status'];
            $html .= '
            <tr>
                <td>' . $row['id'] . '</td>
                <td>' . htmlspecialchars($row['full_name']) . '</td>
                <td>' . htmlspecialchars($row['school_name']) . '</td>
                <td>' . htmlspecialchars($row['phone_number']) . '</td>
                <td>' . htmlspecialchars($row['account_number']) . '</td>
                <td><span class="' . $status_class . '">' . ucfirst($row['status']) . '</span></td>
                <td>' . date('M j, Y', strtotime($row['created_at'])) . '</td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="7" style="text-align: center;">No student records found</td></tr>';
    }

    $html .= '
        </tbody>
    </table>';

} else {
    $html .= '
    <div class="summary">
        <h3>📈 Payment Summary</h3>
        <table style="border: none; background: transparent;">
            <tr>
                <td style="border: none; padding: 3px;"><strong>Total Payments:</strong></td>
                <td style="border: none; padding: 3px;">' . $total_payments . '</td>
                <td style="border: none; padding: 3px;"><strong>Male Payments:</strong></td>
                <td style="border: none; padding: 3px;">' . $male_payments . '</td>
                <td style="border: none; padding: 3px;"><strong>Female Payments:</strong></td>
                <td style="border: none; padding: 3px;">' . $female_payments . '</td>
            </tr>
            <tr>
                <td style="border: none; padding: 3px;"><strong>Completed:</strong></td>
                <td style="border: none; padding: 3px;">' . $completed_payments . '</td>
                <td style="border: none; padding: 3px;"><strong>Pending:</strong></td>
                <td style="border: none; padding: 3px;">' . $pending_payments . '</td>
                <td style="border: none; padding: 3px;"><strong>Verified:</strong></td>
                <td style="border: none; padding: 3px;">' . $verified_payments . '</td>
            </tr>
        </table>
    </div>

    <h3 style="color: #005baa; margin: 20px 0 10px 0;">Payment Details</h3>
    <table>
        <thead>
            <tr>
                <th>Full Name</th>
                <th>Account Number</th>
                <th>School Name</th>
                <th>Fee Type</th>
                <th>Amount</th>
                <th>Phone</th>
                <th>Payment Date</th>
            </tr>
        </thead>
        <tbody>';

    if($payments_result && $payments_result->num_rows > 0) {
        while($row = $payments_result->fetch_assoc()) {
            $html .= '
            <tr>
                <td>' . htmlspecialchars($row['full_name'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($row['account_number'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($row['school_name'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($row['fee_type'] ?? 'N/A') . '</td>
                <td class="amount">' . number_format($row['amount'] ?? 0, 2) . ' ETB</td>
                <td>' . htmlspecialchars($row['phone_number'] ?? 'N/A') . '</td>
                <td>' . date('M j, Y', strtotime($row['created_at'])) . '</td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="7" style="text-align: center;">No payment records found</td></tr>';
    }

    $html .= '
        </tbody>
    </table>';
}

$html .= '
    <div class="footer">
        <p>Generated by Awash Bank School Fee Management System</p>
        <p>© ' . date('Y') . ' Awash Bank S.C. | Addis Ababa, Ethiopia</p>
    </div>
</body>
</html>';

// For HTML output (users can print as PDF)
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="' . ($report_type == 'students' ? 'student_report' : 'payment_report') . '_' . date('Y-m-d') . '.html"');

echo $html;

// If you want server-side PDF generation, install mPDF via Composer and use:
/*
require_once 'vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf([
    'mode' => 'utf-8',
    'format' => 'A4',
    'margin_top' => 20,
    'margin_bottom' => 20,
    'margin_left' => 15,
    'margin_right' => 15
]);
$mpdf->WriteHTML($html);
$mpdf->Output(($report_type == 'students' ? 'student_report' : 'payment_report') . '_' . date('Y-m-d') . '.pdf', 'D');
*/
?>
<?php
include 'db.php';
session_start();

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    die("Access denied. Please login first.");
}

$student_id = $_SESSION['student_id'];
$user_table = $_SESSION['user_table'] ?? 'students';

// Get payment ID from URL
$payment_id = $_GET['id'] ?? null;

if (!$payment_id) {
    die("Payment ID is required.");
}

// Fetch student info
if ($user_table === 'branch_register') {
    $student_stmt = $conn->prepare("SELECT * FROM branch_register WHERE id=?");
} else {
    $student_stmt = $conn->prepare("SELECT * FROM students WHERE id=?");
}
$student_stmt->bind_param("i", $student_id);
$student_stmt->execute();
$student = $student_stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student not found.");
}

// Fetch the specific payment
$pay_stmt = $conn->prepare("SELECT p.* FROM payments p WHERE p.id=? AND p.student_id=?");
$pay_stmt->bind_param("ii", $payment_id, $student_id);
$pay_stmt->execute();
$payment = $pay_stmt->get_result()->fetch_assoc();

if (!$payment) {
    die("Payment not found or access denied.");
}

// Fetch school account
$school_account = '';
if (!empty($student['school_name'])) {
    $school_stmt = $conn->prepare("SELECT school_account FROM schools WHERE school_name = ?");
    $school_stmt->bind_param("s", $student['school_name']);
    $school_stmt->execute();
    $school_result = $school_stmt->get_result();
    $school = $school_result->fetch_assoc();
    $school_account = $school['school_account'] ?? 'Not found';
}

// HTML content for PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payment Receipt - Awash Bank</title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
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
        .receipt-details { 
            margin: 20px 0;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 15px;
        }
        .detail-item {
            margin-bottom: 5px;
        }
        .detail-label {
            font-weight: bold;
            color: #005baa;
        }
        .amount-highlight {
            color: #28a745;
            font-weight: bold;
            font-size: 14px;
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
            margin-bottom: 10px;
        }
        .receipt-title {
            text-align: center;
            color: #005baa;
            margin: 10px 0;
            font-size: 16px;
            font-weight: bold;
        }
        .qr-code {
            text-align: center;
            margin: 15px 0;
        }
        .branch-info {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #28a745;
        }
        .registration-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 5px;
        }
        .badge-branch {
            background-color: #28a745;
            color: white;
        }
        .badge-online {
            background-color: #17a2b8;
            color: white;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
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
    </style>
</head>
<body>
    <div class="logo">
        <h3>Awash Bank</h3>
    </div>
    
    <div class="receipt-title">
        SCHOOL FEE PAYMENT RECEIPT
    </div>
    
    <div style="text-align: center; margin-bottom: 15px; font-size: 10px; color: #666;">
        Receipt No: RCPT_' . str_pad($payment['id'], 8, "0", STR_PAD_LEFT) . ' | Date: ' . date("F j, Y", strtotime($payment['created_at'])) . '
    </div>

    <div class="receipt-details">
        <div class="detail-grid">
            <div class="detail-item">
                <span class="detail-label">Student Name:</span> ' . htmlspecialchars($student['full_name']) . '
            </div>
            <div class="detail-item">
                <span class="detail-label">Age:</span> ' . ($student['age'] ?? 'N/A') . '
            </div>
            <div class="detail-item">
                <span class="detail-label">School:</span> ' . htmlspecialchars($student['school_name'] ?? 'N/A') . '
            </div>
            <div class="detail-item">
                <span class="detail-label">School Account:</span> ' . htmlspecialchars($school_account) . '
            </div>
            <div class="detail-item">
                <span class="detail-label">Student Account:</span> ' . htmlspecialchars($student['account_number'] ?? 'N/A') . '
            </div>
            <div class="detail-item">
                <span class="detail-label">Phone:</span> ' . htmlspecialchars($student['phone_number'] ?? 'N/A') . '
            </div>
            <div class="detail-item">
                <span class="detail-label">Fee Type:</span> ' . htmlspecialchars($payment['fee_type'] ?? 'N/A') . '
            </div>
            <div class="detail-item">
                <span class="detail-label">Amount Paid:</span> 
                <span class="amount-highlight">ETB ' . number_format($payment['amount'], 2) . '</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">NID:</span> ' . htmlspecialchars($student['nid_number'] ?? 'N/A') . '
            </div>
            <div class="detail-item">
                <span class="detail-label">Email:</span> ' . htmlspecialchars($student['email'] ?? 'N/A') . '
            </div>
            <div class="detail-item">
                <span class="detail-label">Status:</span> ' . ucfirst($payment['status']) . '
            </div>
            <div class="detail-item">
                <span class="detail-label">Registration Type:</span> 
                <span class="registration-badge ' . ($user_table === 'branch_register' ? 'badge-branch' : 'badge-online') . '">
                    ' . ($user_table === 'branch_register' ? 'Branch Registration' : 'Online Registration') . '
                </span>
            </div>
        </div>';

// Add branch info if applicable
if ($user_table === 'branch_register' && isset($student['branch_name'])) {
    $html .= '
        <div class="branch-info">
            <strong>🏦 Branch Registration Details</strong><br>
            <strong>Branch:</strong> ' . htmlspecialchars($student['branch_name'] ?? 'N/A') . ' | 
            <strong>Branch Code:</strong> ' . htmlspecialchars($student['branch_code'] ?? 'N/A') . ' | 
            <strong>Registered By:</strong> ' . htmlspecialchars($student['registered_by'] ?? 'N/A') . '
        </div>';
}

$html .= '
    </div>

    <div class="qr-code">
        <p><strong>Digital Verification QR Code</strong></p>
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=AwashBankReceipt:' . $payment['id'] . '|Student:' . urlencode($student['full_name']) . '|Amount:' . $payment['amount'] . '|Date:' . $payment['created_at'] . '" alt="QR Code">
    </div>

    <div class="footer">
        <p><strong>Official Receipt - Awash Bank School Fees System</strong></p>
        <p>Generated on ' . date('F j, Y \a\t g:i A') . '</p>
        <p>© ' . date('Y') . ' Awash Bank S.C. | Addis Ababa, Ethiopia</p>
    </div>
</body>
</html>';

// For HTML output (students can print as PDF)
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="receipt_' . $payment_id . '.html"');

echo $html;

// If you want server-side PDF generation, uncomment below and install mPDF:
/*
require_once 'vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf([
    'mode' => 'utf-8',
    'format' => 'A4',
    'margin_top' => 15,
    'margin_bottom' => 15,
    'margin_left' => 15,
    'margin_right' => 15
]);
$mpdf->WriteHTML($html);
$mpdf->Output('receipt_' . $payment_id . '.pdf', 'D');
*/
?>
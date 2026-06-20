<?php
include 'header.php';
include 'db.php';

$student_id = $_SESSION['student_id'] ?? null;
$user_table = $_SESSION['user_table'] ?? 'students'; // Get which table user is from

if(!$student_id){
    header("Location: login.php");
    exit;
}

// Fetch student info based on registration type
if ($user_table === 'branch_register') {
    $student_stmt = $conn->prepare("SELECT * FROM branch_register WHERE id=?");
} else {
    $student_stmt = $conn->prepare("SELECT * FROM students WHERE id=?");
}
$student_stmt->bind_param("i", $student_id);
$student_stmt->execute();
$student = $student_stmt->get_result()->fetch_assoc();

if (!$student) {
    header("Location: login.php");
    exit;
}

// Fetch school account
$school_account = '';
if ($student && !empty($student['school_name'])) {
    $school_stmt = $conn->prepare("SELECT school_account FROM schools WHERE school_name = ?");
    $school_stmt->bind_param("s", $student['school_name']);
    $school_stmt->execute();
    $school_result = $school_stmt->get_result();
    $school = $school_result->fetch_assoc();
    $school_account = $school['school_account'] ?? 'Not found';
}

// Handle single receipt view or history
$payment_id = $_GET['payment_id'] ?? null;

// Get number of records to show from dropdown
$records_limit = $_GET['records'] ?? '3'; // Default to 3 records
$limit_clause = $records_limit === 'all' ? '' : "LIMIT " . intval($records_limit);

if ($payment_id) {
    // Fetch specific payment
    $pay_stmt = $conn->prepare("SELECT p.* FROM payments p WHERE p.id=? AND p.student_id=?");
    $pay_stmt->bind_param("ii", $payment_id, $student_id);
    $pay_stmt->execute();
    $payment = $pay_stmt->get_result()->fetch_assoc();
    
    if (!$payment) {
        echo "<div class='alert alert-danger'>Payment not found.</div>";
        exit;
    }
} else {
    // History with date filter and records limit
    $date_filter = $_GET['date'] ?? '';
    $where_clause = "WHERE student_id=?";
    $params = [$student_id];
    $types = "i";
    
    if (!empty($date_filter)) {
        $where_clause .= " AND DATE(created_at) = ?";
        $params[] = $date_filter;
        $types .= "s";
    }
    
    $sql = "SELECT * FROM payments $where_clause ORDER BY created_at DESC $limit_clause";
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipts - Awash Bank</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(to bottom, #e6f2ff, #ffffff);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
        }
        .topbar {
            background: #005baa;
            color: white;
            padding: 15px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .topbar-left {
            display: flex;
            align-items: center;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-badge {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .registration-type {
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .menu-btn { 
            font-size: 25px; 
            cursor: pointer; 
            margin-right: 20px;
            color: white;
        }
        .top-welcome {
            margin-right: 20px;
        }
        .main-content {
            margin-top: 80px;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .receipt-paper {
            background: white;
            border: 1px solid #ccc;
            padding: 30px;
            margin: 20px 0;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            border-radius: 8px;
            font-family: Arial, sans-serif;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #004d99;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .receipt-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 25px;
        }
        .receipt-footer {
            text-align: center;
            border-top: 1px solid #ccc;
            padding-top: 15px;
            font-size: 0.9em;
            color: #666;
            margin-top: 25px;
        }
        .qr-code {
            text-align: center;
            margin: 20px 0;
        }
        .qr-code img {
            border: 1px solid #ddd;
            border-radius: 5px;
            max-width: 150px;
        }
        .btn-group {
            margin-top: 20px;
            text-align: center;
        }
        .nav-links {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .nav-links a {
            text-decoration: none;
            color: #005baa;
            font-weight: bold;
            padding: 10px 15px;
            border-radius: 5px;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        .nav-links a:hover {
            background: #005baa;
            color: white;
        }
        .nav-links a.active {
            background: #005baa;
            color: white;
        }
        .branch-info {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .branch-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            font-size: 14px;
        }
        .registration-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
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
        footer {
            background: #343a40;
            color: white;
            text-align: center;
            padding: 15px;
            margin-top: 40px;
        }
        
        /* History Records Selector */
        .records-selector {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #005baa;
        }
        .records-selector label {
            font-weight: 600;
            margin-right: 10px;
            color: #005baa;
        }
        .records-selector select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: white;
            font-size: 14px;
        }
        
        @media print {
            .btn-group, .nav-links, .topbar, .branch-info, .records-selector, footer { 
                display: none !important; 
            }
            body { 
                background: white; 
                margin: 0;
                padding: 0;
            }
            .main-content { 
                margin-top: 0; 
                padding: 0;
            }
            .container {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            .receipt-paper { 
                box-shadow: none; 
                border: 1px solid #000;
                margin: 0;
                padding: 20px;
                page-break-inside: avoid;
            }
            .receipt-footer {
                margin-top: 15px;
                padding-top: 10px;
            }
            /* Ensure it fits on one page */
            @page {
                margin: 0.5cm;
                size: A4 portrait;
            }
            html, body {
                width: 210mm;
                height: 297mm;
            }
        }
        
        @media (max-width: 768px) {
            .receipt-details {
                grid-template-columns: 1fr;
            }
            .nav-links {
                flex-direction: column;
            }
            .nav-links a {
                text-align: center;
            }
            .branch-details {
                grid-template-columns: 1fr;
            }
            .records-selector {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <div class="topbar">
        <div class="topbar-left">
            <img src="logo awash.png" alt="Awash Bank Logo" style="width: 20px; margin-right: 10px;">
            <span class="menu-btn" onclick="toggleMenu()">☰</span>
        </div>
        
        <div class="topbar-right">
            <div class="user-badge">
                <span class="top-welcome">Welcome, <?php echo htmlspecialchars($student['full_name'] ?? 'Student'); ?></span>
                <span class="registration-type">
                    <?= $user_table === 'branch_register' ? 'Branch' : 'Online' ?>
                </span>
                <a href="logout.php" style="color:white; text-decoration:none; padding: 6px 12px; background: rgba(255,255,255,0.2); border-radius: 6px; font-size: 13px;">Logout</a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <!-- Navigation Links -->
            <div class="nav-links">
                <img src="logo awash.png" alt="Awash Bank Logo" style="width: 60px;">
                <a href="deposit.php">💰 Deposit Money</a>
                <a href="payment.php">💳 Make Payment</a>
                <a href="receipt.php" class="active">📄 View Receipts</a>
                <a href="dashboard.php">🏠 Dashboard</a>
            </div>

            <?php if ($user_table === 'branch_register' && isset($student['branch_name'])): ?>
            <!-- Branch Information -->
            <div class="branch-info">
                <h6>🏦 Branch Registration Details</h6>
                <div class="branch-details">
                    <div><strong>Branch:</strong> <?php echo htmlspecialchars($student['branch_name'] ?? 'N/A'); ?></div>
                    <div><strong>Branch Code:</strong> <?php echo htmlspecialchars($student['branch_code'] ?? 'N/A'); ?></div>
                    <div><strong>Registered By:</strong> <?php echo htmlspecialchars($student['registered_by'] ?? 'N/A'); ?></div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($payment_id && $payment): ?>
                <!-- Single Receipt View -->
                <div class="receipt-paper">
                    <div class="receipt-header">
                        <h4><img src="logo awash.png" alt="Awash Bank Logo" style="width: 40px;">Awash Bank School Fee Receipt</h4>
                        <p><strong>Receipt No:</strong> <?= "RCPT_" . str_pad($payment['id'], 8, '0', STR_PAD_LEFT) ?></p>
                        <p><strong>Date:</strong> <?= date('F j, Y \a\t g:i A', strtotime($payment['created_at'])) ?></p>
                        <p>
                            <strong>Registration Type:</strong> 
                            <span class="registration-badge <?= ($payment['registration_type'] ?? 'students') === 'branch_register' ? 'badge-branch' : 'badge-online' ?>">
                                <?= ($payment['registration_type'] ?? 'students') === 'branch_register' ? 'Branch Registration' : 'Online Registration' ?>
                            </span>
                        </p>
                    </div>

                    <div class="receipt-details">
                        <div><strong>Student Name:</strong> <?= htmlspecialchars($student['full_name'] ?? 'N/A') ?></div>
                        <div><strong>Age:</strong> <?= $student['age'] ?? 'N/A' ?></div>
                        <div><strong>School:</strong> <?= htmlspecialchars($student['school_name'] ?? 'N/A') ?></div>
                        <div><strong>School Account:</strong> <?= htmlspecialchars($school_account) ?></div>
                        <div><strong>Student Account:</strong> <?= htmlspecialchars($student['account_number'] ?? 'N/A') ?></div>
                        <div><strong>Phone:</strong> <?= htmlspecialchars($student['phone_number'] ?? 'N/A') ?></div>
                        <div><strong>Fee Type:</strong> <?= htmlspecialchars($payment['fee_type'] ?? 'N/A') ?></div>
                        <div><strong>Amount Paid:</strong> <span style="color: green; font-weight: bold;">ETB <?= number_format($payment['amount'], 2) ?></span></div>
                        <div><strong>NID:</strong> <?= htmlspecialchars($student['nid_number'] ?? 'N/A') ?></div>
                        <div><strong>Email:</strong> <?= htmlspecialchars($student['email'] ?? 'N/A') ?></div>
                        <div><strong>Status:</strong> <span style="color: green;"><?= ucfirst($payment['status']) ?></span></div>
                        <div><strong>Transaction ID:</strong> <?= $payment['id'] ?></div>
                        
                        <?php if ($user_table === 'branch_register' && isset($student['branch_name'])): ?>
                        <div><strong>Branch Name:</strong> <?= htmlspecialchars($student['branch_name'] ?? 'N/A') ?></div>
                        <div><strong>Branch Code:</strong> <?= htmlspecialchars($student['branch_code'] ?? 'N/A') ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="qr-code">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=AwashBankReceipt:<?= $payment['id'] ?>|Student:<?= urlencode($student['full_name']) ?>|Amount:<?= $payment['amount'] ?>|Date:<?= $payment['created_at'] ?>" alt="QR Code">
                        <p>Scan for digital verification</p>
                    </div>

                    <div class="receipt-footer">
                        <p><strong>Official Receipt - Awash Bank School Fees System</strong></p>
                        <p>Generated on <?= date('F j, Y \a\t g:i A') ?></p>
                    </div>
                </div>

                <div class="btn-group">
                    <button class="btn btn-primary" onclick="window.print()">🖨️ Print Receipt</button>
                    <a href="generate_student_pdf.php?id=<?= $payment['id'] ?>" class="btn btn-success" target="_blank">📥 Download PDF</a>
                    <a href="receipt.php" class="btn btn-secondary">📋 Back to History</a>
                </div>

            <?php else: ?>
                <!-- History View -->
                <h3>📄 Payment History 
                    <span class="registration-badge <?= $user_table === 'branch_register' ? 'badge-branch' : 'badge-online' ?>" style="font-size: 0.8rem;">
                        <?= $user_table === 'branch_register' ? 'Branch Account' : 'Online Account' ?>
                    </span>
                </h3>
                
                <!-- Records Selector -->
                <div class="records-selector">
                    <form method="GET" class="d-flex align-items-center flex-wrap gap-3">
                        <div class="d-flex align-items-center">
                            <label for="records">Show:</label>
                            <select name="records" id="records" onchange="this.form.submit()" class="ms-2">
                                <option value="3" <?= $records_limit == '3' ? 'selected' : '' ?>>3 Records</option>
                                <option value="4" <?= $records_limit == '4' ? 'selected' : '' ?>>4 Records</option>
                                <option value="5" <?= $records_limit == '5' ? 'selected' : '' ?>>5 Records</option>
                                <option value="6" <?= $records_limit == '6' ? 'selected' : '' ?>>6 Records</option>
                                <option value="7" <?= $records_limit == '7' ? 'selected' : '' ?>>7 Records</option>
                                <option value="8" <?= $records_limit == '8' ? 'selected' : '' ?>>8 Records</option>
                                <option value="10" <?= $records_limit == '10' ? 'selected' : '' ?>>10 Records</option>
                                <option value="all" <?= $records_limit == 'all' ? 'selected' : '' ?>>All Records</option>
                            </select>
                        </div>
                        
                        <div class="d-flex align-items-center">
                            <label for="date" class="ms-3">Filter by Date:</label>
                            <input type="date" name="date" class="form-control ms-2" style="width: auto;" value="<?= htmlspecialchars($date_filter) ?>">
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                            <?php if (!empty($date_filter) || $records_limit != '3'): ?>
                            <a href="receipt.php" class="btn btn-secondary btn-sm">Clear All</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <?php if($result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Receipt No</th>
                                <th>Date</th>
                                <th>Fee Type</th>
                                <th>Amount (ETB)</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($payment = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= "RCPT_" . str_pad($payment['id'], 8, '0', STR_PAD_LEFT) ?></td>
                                <td><?= date('M j, Y', strtotime($payment['created_at'])) ?></td>
                                <td><?= htmlspecialchars($payment['fee_type']) ?></td>
                                <td class="fw-bold"><?= number_format($payment['amount'], 2) ?></td>
                                <td>
                                    <span class="registration-badge <?= ($payment['registration_type'] ?? 'students') === 'branch_register' ? 'badge-branch' : 'badge-online' ?>">
                                        <?= ($payment['registration_type'] ?? 'students') === 'branch_register' ? 'Branch' : 'Online' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $payment['status'] == 'admin_verified' ? 'success' : 
                                        ($payment['status'] == 'manager_verified' ? 'info' : 'warning') 
                                    ?>">
                                        <?= ucfirst(str_replace('_', ' ', $payment['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="receipt.php?payment_id=<?= $payment['id'] ?>" class="btn btn-info btn-sm">👁️ View</a>
                                   <a href="generate_student_pdf.php?id=<?= $payment['id'] ?>" class="btn btn-primary btn-sm" target="_blank">📥 PDF</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info text-center">
                    <h5>No payments found</h5>
                    <p><?= !empty($date_filter) ? 'for the selected date.' : 'Start by making your first payment!' ?></p>
                    <?php if (empty($date_filter)): ?>
                    <a href="payment.php" class="btn btn-success">Make Your First Payment</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <img src="logo awash.png" alt="Awash Bank Logo" style="width: 20px; margin-bottom: 10px;">
        <p>&copy; <?= date('Y'); ?> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleMenu() {
            console.log('Menu toggle clicked');
        }
    </script>
</body>
</html>
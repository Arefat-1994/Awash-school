<?php
// payment.php - For online students to make payments
session_start();
include 'db.php';

$student_id = $_SESSION['student_id'] ?? null;
$user_table = $_SESSION['user_table'] ?? 'students';

if(!$student_id){
    header("Location: login.php");
    exit;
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

// Get current balance
$balance_stmt = $conn->prepare("SELECT balance FROM deposits WHERE student_id = ? ORDER BY id DESC LIMIT 1");
$balance_stmt->bind_param("i", $student_id);
$balance_stmt->execute();
$balance_result = $balance_stmt->get_result();

$current_balance = 0.00;
if ($balance_result->num_rows > 0) {
    $last_transaction = $balance_result->fetch_assoc();
    $current_balance = $last_transaction['balance'];
}

$message = '';
$show_receipt = false;
$receipt_data = null;

// Handle payment form submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['make_payment'])) {
    $fee_type = $_POST['fee_type'];
    $amount = floatval($_POST['amount']);
    
    // Validate amount
    if($amount <= 0) {
        $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i>Please enter a valid amount.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif($amount > $current_balance) {
        $message = '<div class="alert alert-warning alert-dismissible fade show">
            <i class="fas fa-money-bill-wave me-2"></i>Insufficient balance! Please deposit first.
            <div class="mt-2">
                <strong>Current Balance:</strong> ETB ' . number_format($current_balance, 2) . '<br>
                <strong>Payment Amount:</strong> ETB ' . number_format($amount, 2) . '<br>
                <strong>Shortage:</strong> ETB ' . number_format($amount - $current_balance, 2) . '
            </div>
            <div class="mt-2">
                <a href="deposit.php" class="btn btn-success btn-sm">
                    <i class="fas fa-plus-circle me-1"></i>Deposit Money
                </a>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } else {
        // Process payment (deduct from balance)
        $new_balance = $current_balance - $amount;
        $negative_amount = -$amount;
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert into deposits table as negative amount for balance tracking ONLY
            $deposit_stmt = $conn->prepare("INSERT INTO deposits (student_id, full_name, account_number, deposit_amount, balance, fee_type, transaction_date) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $deposit_stmt->bind_param("issdds", $student_id, $student['full_name'], $student['account_number'], $negative_amount, $new_balance, $fee_type);
            $deposit_stmt->execute();
            
            // Get school account if available
            $school_account = '';
            if (!empty($student['school_name'])) {
                $school_stmt = $conn->prepare("SELECT school_account FROM schools WHERE school_name = ?");
                $school_stmt->bind_param("s", $student['school_name']);
                $school_stmt->execute();
                $school_result = $school_stmt->get_result();
                if ($school_result->num_rows > 0) {
                    $school = $school_result->fetch_assoc();
                    $school_account = $school['school_account'] ?? '';
                }
            }
            
            // Prepare variables for binding
            $school_name = $student['school_name'] ?? '';
            $nid_number = $student['nid_number'] ?? '';
            $email = $student['email'] ?? '';
            $status = 'pending'; // Set status to pending
            
            // Insert into payments table with ALL fields
            $payment_stmt = $conn->prepare("INSERT INTO payments (
                student_id, 
                full_name, 
                account_number, 
                school_name, 
                school_account, 
                fee_type, 
                amount, 
                phone_number, 
                nid_number, 
                email, 
                status, 
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            
            // Bind parameters for all fields - 11 parameters total
            $payment_stmt->bind_param(
                "isssssdssss",
                $student_id,
                $student['full_name'],
                $student['account_number'],
                $school_name,
                $school_account,
                $fee_type,
                $amount,
                $student['phone_number'],
                $nid_number,
                $email,
                $status
            );
            
            if($payment_stmt->execute()) {
                $payment_id = $payment_stmt->insert_id;
                
                // Commit transaction
                $conn->commit();
                
                $current_balance = $new_balance;
                
                // Prepare receipt data
                $receipt_data = [
                    'id' => $payment_id,
                    'fee_type' => $fee_type,
                    'amount' => $amount,
                    'new_balance' => $new_balance,
                    'transaction_date' => date('Y-m-d H:i:s'),
                    'status' => 'pending'
                ];
                $show_receipt = true;
                
            } else {
                throw new Exception($payment_stmt->error);
            }
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $message = '<div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>Error processing payment: ' . $e->getMessage() . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Payment - Awash Bank School</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
        }
        .topbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
        }
        .main-content {
            margin-top: 100px;
            padding: 20px;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 25px;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }
        .balance-card {
            background: linear-gradient(135deg, #005baa 0%, #003366 100%);
            color: white;
            transition: transform 0.3s ease;
        }
        .balance-card:hover {
            transform: translateY(-5px);
        }
        .payment-card {
            border-left: 4px solid #28a745;
        }
        .info-card {
            border-left: 4px solid #17a2b8;
        }
        .btn-payment {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-payment:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #005baa;
            box-shadow: 0 0 0 0.2rem rgba(0, 91, 170, 0.25);
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        /* Receipt Styles */
        .receipt-paper {
            background: white;
            border: 2px solid #005baa;
            padding: 30px;
            margin: 20px 0;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border-radius: 12px;
            font-family: 'Courier New', monospace;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 3px double #005baa;
            padding-bottom: 20px;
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
            border-top: 3px double #005baa;
            padding-top: 20px;
            font-size: 0.9em;
            color: #666;
            margin-top: 25px;
        }
        .qr-code {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .btn-group {
            margin-top: 20px;
            text-align: center;
        }
        .registration-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-branch {
            background-color: #28a745;
            color: white;
        }
        .badge-online {
            background-color: #17a2b8;
            color: white;
        }
        
        @media print {
            .btn-group, .topbar, .payment-form { display: none; }
            body { background: white; }
            .main-content { margin-top: 0; }
            .receipt-paper { box-shadow: none; border: 2px solid #000; }
        }
        @media (max-width: 768px) {
            .receipt-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <div class="topbar">
        <div class="container">
            <div class="row align-items-center">
                <div class="col">
                    <div class="d-flex align-items-center">
                        <img src="logo awash.png" alt="Awash Bank Logo" style="width: 40px; margin-right: 15px;">
                        <div>
                            <h5 class="mb-0" style="color: #005baa; font-weight: 700;">Awash Bank School</h5>
                            <small class="text-muted">Fee Payment System</small>
                        </div>
                    </div>
                </div>
                <div class="col-auto">
                    <div class="d-flex align-items-center gap-3">
                        <div class="text-end">
                            <div style="font-weight: 600; color: #005baa;"><?php echo htmlspecialchars($student['full_name']); ?></div>
                            <small class="text-muted">Acc: <?php echo htmlspecialchars($student['account_number']); ?></small>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-12">
                    <?php echo $message; ?>

                    <!-- Balance Overview -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card balance-card">
                                <div class="card-body text-center">
                                    <h6 class="card-title"><i class="fas fa-wallet me-2"></i>Current Balance</h6>
                                    <h2 class="card-text">ETB <?php echo number_format($current_balance, 2); ?></h2>
                                    <small>Available for fee payments</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;">
                                <div class="card-body text-center">
                                    <h6 class="card-title"><i class="fas fa-user-graduate me-2"></i>Student Account</h6>
                                    <h4 class="card-text"><?php echo htmlspecialchars($student['account_number']); ?></h4>
                                    <small>Use this for deposits</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($show_receipt && $receipt_data): ?>
                    <!-- Receipt Display -->
                    <div class="receipt-paper">
                        <div class="receipt-header">
                            <h4><img src="logo awash.png" alt="Awash Bank Logo" style="width: 50px; margin-right: 15px;">Awash Bank School Fee Receipt</h4>
                            <p><strong>Receipt No:</strong> <?= "RCPT_" . str_pad($receipt_data['id'], 8, '0', STR_PAD_LEFT) ?></p>
                            <p><strong>Date:</strong> <?= date('F j, Y \a\t g:i A', strtotime($receipt_data['transaction_date'])) ?></p>
                            <p>
                                <strong>Registration Type:</strong> 
                                <span class="registration-badge <?= $user_table === 'branch_register' ? 'badge-branch' : 'badge-online' ?>">
                                    <?= $user_table === 'branch_register' ? 'Branch Registration' : 'Online Registration' ?>
                                </span>
                            </p>
                        </div>

                        <div class="receipt-details">
                            <div><strong>Student Name:</strong> <?= htmlspecialchars($student['full_name'] ?? 'N/A') ?></div>
                            <div><strong>Student Account:</strong> <?= htmlspecialchars($student['account_number'] ?? 'N/A') ?></div>
                            <div><strong>Phone Number:</strong> <?= htmlspecialchars($student['phone_number'] ?? 'N/A') ?></div>
                            <div><strong>School Name:</strong> <?= htmlspecialchars($student['school_name'] ?? 'N/A') ?></div>
                            <div><strong>Fee Type:</strong> <?= htmlspecialchars($receipt_data['fee_type'] ?? 'N/A') ?></div>
                            <div><strong>Amount Paid:</strong> <span style="color: #28a745; font-weight: bold; font-size: 1.2em;">ETB <?= number_format($receipt_data['amount'], 2) ?></span></div>
                            <div><strong>New Balance:</strong> ETB <?= number_format($receipt_data['new_balance'], 2) ?></div>
                            <div><strong>Transaction ID:</strong> <?= $receipt_data['id'] ?></div>
                            <div><strong>Status:</strong> <span style="color: #ffc107; font-weight: bold;">Pending Verification</span></div>
                            <?php if (!empty($student['nid_number'])): ?>
                            <div><strong>NID Number:</strong> <?= htmlspecialchars($student['nid_number']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($student['email'])): ?>
                            <div><strong>Email:</strong> <?= htmlspecialchars($student['email']) ?></div>
                            <?php endif; ?>
                            
                            <?php if ($user_table === 'branch_register' && isset($student['branch_name'])): ?>
                            <div><strong>Branch Name:</strong> <?= htmlspecialchars($student['branch_name'] ?? 'N/A') ?></div>
                            <div><strong>Branch Code:</strong> <?= htmlspecialchars($student['branch_code'] ?? 'N/A') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="qr-code">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=AwashBankPayment:<?= $receipt_data['id'] ?>|Student:<?= urlencode($student['full_name']) ?>|Amount:<?= $receipt_data['amount'] ?>|Date:<?= $receipt_data['transaction_date'] ?>" alt="QR Code">
                            <p><strong>Scan for verification</strong></p>
                        </div>

                        <div class="receipt-footer">
                            <p><strong>Thank you for your payment!</strong></p>
                            <p>This is an official receipt from Awash Bank School Fees System.</p>
                            <p>Generated on <?= date('F j, Y \a\t g:i A') ?></p>
                        </div>
                    </div>

                    <div class="btn-group">
                        <button class="btn btn-primary btn-lg" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Print Receipt
                        </button>
                        <a href="receipt.php?payment_id=<?= $receipt_data['id'] ?>" class="btn btn-info btn-lg">
                            <i class="fas fa-external-link-alt me-2"></i>View Full Receipt
                        </a>
                        <a href="receipt.php" class="btn btn-warning btn-lg">
                            <i class="fas fa-history me-2"></i>View All Receipts
                        </a>
                        <button class="btn btn-success btn-lg" onclick="location.reload()">
                            <i class="fas fa-plus me-2"></i>Make Another Payment
                        </button>
                    </div>

                    <?php else: ?>
                    <!-- Payment Form -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card payment-card payment-form">
                                <div class="card-body">
                                    <h4 class="card-title mb-4" style="color: #005baa;">
                                        <i class="fas fa-credit-card me-2"></i>Make Fee Payment
                                    </h4>
                                    
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Fee Type</label>
                                                    <select name="fee_type" class="form-control" required>
                                                        <option value="">Select Fee Type</option>
                                                        <option value="Tuition Fee">Tuition Fee</option>
                                                        <option value="Registration Fee">Registration Fee</option>
                                                        <option value="Monthly Fee">Monthly Fee</option>
                                                        <option value="Exam Fee">Exam Fee</option>
                                                        <option value="Library Fee">Library Fee</option>
                                                        <option value="Sports Fee">Sports Fee</option>
                                                        <option value="Transport Fee">Transport Fee</option>
                                                        <option value="Penalty Fee">Penalty Fee</option>
                                                        <option value="Other Fee">Other Fee</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Amount (ETB)</label>
                                                    <input type="number" name="amount" class="form-control" 
                                                           step="0.01" min="1" max="<?php echo $current_balance; ?>" 
                                                           placeholder="Enter amount" required>
                                                    <small class="text-muted">Maximum: ETB <?php echo number_format($current_balance, 2); ?></small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Payment Summary</label>
                                            <div class="alert alert-info">
                                                <div class="row text-center">
                                                    <div class="col-6">
                                                        <small>Current Balance</small>
                                                        <h6 class="text-primary mb-0">ETB <?php echo number_format($current_balance, 2); ?></h6>
                                                    </div>
                                                    <div class="col-6">
                                                        <small>After Payment</small>
                                                        <h6 class="text-success mb-0" id="afterPayment">ETB <?php echo number_format($current_balance, 2); ?></h6>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                            <a href="deposit.php" class="btn btn-outline-primary me-md-2">
                                                <i class="fas fa-plus-circle me-1"></i>Deposit Money
                                            </a>
                                            <button type="submit" name="make_payment" class="btn btn-payment">
                                                <i class="fas fa-paper-plane me-1"></i>Process Payment
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Student Information -->
                        <div class="col-lg-4">
                            <div class="card info-card">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Student Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <strong>Full Name:</strong><br>
                                        <?php echo htmlspecialchars($student['full_name']); ?>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Account Number:</strong><br>
                                        <span class="text-primary fw-bold"><?php echo htmlspecialchars($student['account_number']); ?></span>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Phone Number:</strong><br>
                                        <?php echo htmlspecialchars($student['phone_number']); ?>
                                    </div>
                                    <?php if (isset($student['school_name'])): ?>
                                    <div class="mb-3">
                                        <strong>School:</strong><br>
                                        <?php echo htmlspecialchars($student['school_name']); ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($student['nid_number'])): ?>
                                    <div class="mb-3">
                                        <strong>NID Number:</strong><br>
                                        <?php echo htmlspecialchars($student['nid_number']); ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($student['email'])): ?>
                                    <div class="mb-3">
                                        <strong>Email:</strong><br>
                                        <?php echo htmlspecialchars($student['email']); ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($user_table === 'branch_register' && isset($student['branch_name'])): ?>
                                    <div>
                                        <strong>Branch:</strong><br>
                                        <?php echo htmlspecialchars($student['branch_name']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Quick Actions -->
                            <div class="card mt-3">
                                <div class="card-header bg-warning text-dark">
                                    <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <a href="deposit.php" class="btn btn-success btn-sm">
                                            <i class="fas fa-plus-circle me-1"></i>Add Money
                                        </a>
                                        <a href="receipt.php" class="btn btn-info btn-sm">
                                            <i class="fas fa-history me-1"></i>View Receipts
                                        </a>
                                        <a href="dashboard.php" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Real-time balance calculation
        document.addEventListener('DOMContentLoaded', function() {
            const amountInput = document.querySelector('input[name="amount"]');
            const afterPayment = document.getElementById('afterPayment');
            const currentBalance = <?php echo $current_balance; ?>;

            function updateBalancePreview() {
                const amount = parseFloat(amountInput.value) || 0;
                const newBalance = currentBalance - amount;
                
                if (newBalance >= 0) {
                    afterPayment.textContent = 'ETB ' + newBalance.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                    afterPayment.className = 'text-success mb-0';
                } else {
                    afterPayment.textContent = 'ETB ' + newBalance.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                    afterPayment.className = 'text-danger mb-0';
                }
            }

            if (amountInput && afterPayment) {
                amountInput.addEventListener('input', updateBalancePreview);
                // Initial calculation
                updateBalancePreview();
            }
        });
    </script>
</body>
</html>
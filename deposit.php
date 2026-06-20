<?php
session_start();
include 'db.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$user_table = $_SESSION['user_table'] ?? 'students';
$message = "";
$current_balance = 0.00;

// Get student information
if ($user_table === 'branch_register') {
    $student_stmt = $conn->prepare("SELECT id, full_name, account_number, phone_number, branch_name, branch_code, registered_by FROM branch_register WHERE id = ?");
} else {
    $student_stmt = $conn->prepare("SELECT id, full_name, account_number, phone_number FROM students WHERE id = ?");
}
$student_stmt->bind_param("i", $student_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();
$student = $student_result->fetch_assoc();

if (!$student) {
    header("Location: login.php");
    exit();
}

// Get current balance from deposits table
$balance_stmt = $conn->prepare("SELECT balance FROM deposits WHERE student_id = ? ORDER BY id DESC LIMIT 1");
$balance_stmt->bind_param("i", $student_id);
$balance_stmt->execute();
$balance_result = $balance_stmt->get_result();

if ($balance_result->num_rows > 0) {
    $last_transaction = $balance_result->fetch_assoc();
    $current_balance = $last_transaction['balance'];
} else {
    $current_balance = 0.00;
}

// Calculate total deposit without altering the table
$total_deposit_stmt = $conn->prepare("SELECT COALESCE(SUM(deposit_amount), 0) as total_deposit FROM deposits WHERE student_id = ?");
$total_deposit_stmt->bind_param("i", $student_id);
$total_deposit_stmt->execute();
$total_deposit_result = $total_deposit_stmt->get_result();
$total_deposit_row = $total_deposit_result->fetch_assoc();
$total_deposit = $total_deposit_row['total_deposit'] ?? 0;

// Replace the deposit code generation section with this:

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['request_deposit'])) {
        $deposit_amount = floatval($_POST['deposit_amount']);
        $deposit_method = $_POST['deposit_method'];
        
        if ($deposit_amount <= 0) {
            $message = "❌ Amount must be greater than zero.";
        } elseif ($deposit_amount > 50000) {
            $message = "❌ Maximum deposit amount is ETB 50,000 per transaction.";
        } else {
            // Generate UNIQUE deposit code with student ID prefix
            $max_attempts = 10;
            $deposit_code = '';
            
            for ($i = 0; $i < $max_attempts; $i++) {
                $random_code = sprintf("%06d", mt_rand(1, 999999));
                $session_file = session_save_path() . '/sess_deposit_' . $random_code;
                
                // Check if code is already in use
                if (!file_exists($session_file)) {
                    $deposit_code = $random_code;
                    break;
                }
            }
            
            if (empty($deposit_code)) {
                $message = "❌ Unable to generate unique deposit code. Please try again.";
            } else {
                // **SECURITY FIX: Include student_id in session data for verification**
                $deposit_session_data = [
                    'deposit_amount' => $deposit_amount,
                    'student_info' => $student,
                    'user_table' => $user_table,
                    'student_id' => $student_id, // CRITICAL: Add student ID
                    'created_at' => time(),
                    'expires_at' => time() + (24 * 60 * 60),
                    'session_id' => uniqid() // Additional uniqueness
                ];
                
                // Create session file
                $session_file = session_save_path() . '/sess_deposit_' . $deposit_code;
                file_put_contents($session_file, 'deposit_data|' . serialize($deposit_session_data));
                
                $_SESSION['deposit_code'] = $deposit_code;
                $_SESSION['deposit_amount'] = $deposit_amount;
                
                $message = "✅ Deposit code generated successfully! Your code: <strong>$deposit_code</strong>";
                
                header("Location: deposit_instructions.php");
                exit();
            }
        }
    }
    // ... rest of your code

    
    // Handle direct deposit
    if (isset($_POST['direct_deposit'])) {
        $deposit_amount = floatval($_POST['direct_deposit_amount']);
        $fee_type = $_POST['direct_fee_type'] ?? 'Deposit';
        
        if ($deposit_amount <= 0) {
            $message = "❌ Amount must be greater than zero.";
        } else {
            $new_balance = $current_balance + $deposit_amount;
            
            // Insert directly into deposits table
            $stmt = $conn->prepare("INSERT INTO deposits (student_id, full_name, account_number, deposit_amount, balance, fee_type, transaction_date) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("issdds", $student_id, $student['full_name'], $student['account_number'], $deposit_amount, $new_balance, $fee_type);
            
            if ($stmt->execute()) {
                $message = "✅ Deposit completed successfully! ETB " . number_format($deposit_amount, 2) . " has been added to your account.";
                $current_balance = $new_balance;
                
                // Clear form
                $_POST['direct_deposit_amount'] = '';
                $_POST['direct_fee_type'] = 'Deposit';
            } else {
                $message = "❌ Database Error: " . $stmt->error;
            }
        }
    }
}

// Get transaction history
$history_stmt = $conn->prepare("SELECT * FROM deposits WHERE student_id = ? ORDER BY transaction_date DESC LIMIT 10");
$history_stmt->bind_param("i", $student_id);
$history_stmt->execute();
$history_result = $history_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Money - Awash Bank School</title>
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
        }
        .method-card {
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            border-radius: 12px;
            height: 100%;
        }
        .method-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .method-card.selected {
            border-color: #005baa;
            background: linear-gradient(135deg, #e6f2ff 0%, #ffffff 100%);
        }
        .instruction-box {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 20px;
            margin-top: 15px;
            border-left: 4px solid #005baa;
        }
        .step-box {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #005baa;
        }
        .step-number {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #005baa;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 10px;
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
                            <small class="text-muted">Fee Management System</small>
                        </div>
                    </div>
                </div>
                <div class="col-auto">
                    <div class="d-flex align-items-center gap-3">
                        <div class="text-end">
                            <div style="font-weight: 600; color: #005baa;"><?php echo htmlspecialchars($student['full_name']); ?></div>
                            <small class="text-muted">Acc: <?php echo htmlspecialchars($student['account_number']); ?></small>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-primary btn-sm">Dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <?php if ($message): ?>
                <div class="alert alert-dismissible alert-info">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Left Column - Deposit Options -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title mb-4" style="color: #005baa;">
                                <i class="fas fa-money-bill-wave me-2"></i>Deposit Money to Your School Account
                            </h4>
                            
                            <!-- Balance Overview -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="card balance-card">
                                        <div class="card-body text-center">
                                            <h6 class="card-title">Current Balance</h6>
                                            <h2 class="card-text">ETB <?php echo number_format($current_balance, 2); ?></h2>
                                            <small>Available for fee payments</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;">
                                        <div class="card-body text-center">
                                            <h6 class="card-title">Your Account Number</h6>
                                            <h4 class="card-text"><?php echo htmlspecialchars($student['account_number']); ?></h4>
                                            <small>Use this for bank deposits</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Deposit Method Tabs -->
                            <ul class="nav nav-pills mb-4 justify-content-center" id="depositTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="bank-tab" data-bs-toggle="pill" data-bs-target="#bank" type="button">
                                        <i class="fas fa-university me-2"></i>Bank Teller Deposit
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="direct-tab" data-bs-toggle="pill" data-bs-target="#direct" type="button">
                                        <i class="fas fa-plus-circle me-2"></i>Direct Deposit
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content" id="depositTabsContent">
                                <!-- Bank Teller Deposit Tab -->
                                <div class="tab-pane fade show active" id="bank" role="tabpanel">
                                    <form method="POST" action="">
                                        <div class="mb-4">
                                            <label class="form-label fw-bold">Deposit Amount (ETB)</label>
                                            <input type="number" name="deposit_amount" class="form-control form-control-lg" 
                                                   step="0.01" min="1" max="50000" placeholder="Enter amount you want to deposit" required
                                                   style="border-radius: 10px; padding: 15px;">
                                        </div>

                                        <input type="hidden" name="deposit_method" value="bank_teller">

                                        <!-- Bank Teller Instructions -->
                                        <div class="instruction-box">
                                            <h5 class="fw-bold mb-3">Bank Teller Deposit Instructions</h5>
                                            
                                            <div class="step-box">
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="step-number">1</div>
                                                    <h6 class="mb-0">Generate 6-Digit Deposit Code</h6>
                                                </div>
                                                <p class="mb-0">Click the button below to get your unique 6-digit code.</p>
                                            </div>
                                            
                                            <div class="step-box">
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="step-number">2</div>
                                                    <h6 class="mb-0">Visit Any Bank Branch</h6>
                                                </div>
                                                <p class="mb-0">Go to any bank branch (Awash Bank, CBE, Dashen, etc.) with your deposit amount in cash.</p>
                                            </div>
                                            
                                            <div class="step-box">
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="step-number">3</div>
                                                    <h6 class="mb-0">Provide Details to Teller</h6>
                                                </div>
                                                <p class="mb-0">Tell the bank teller these details:</p>
                                                <div class="alert alert-info mt-2">
                                                    <p class="mb-1"><strong>Your 6-digit deposit code</strong> (will be shown after you click the button)</p>
                                                    <p class="mb-1"><strong>Your phone number:</strong> <?php echo htmlspecialchars($student['phone_number']); ?></p>
                                                    <p class="mb-1"><strong>Your account number:</strong> <?php echo htmlspecialchars($student['account_number']); ?></p>
                                                    <p class="mb-0"><strong>Deposit amount:</strong> <span id="displayAmount">ETB 0.00</span></p>
                                                </div>
                                            </div>
                                            
                                            <div class="step-box">
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="step-number">4</div>
                                                    <h6 class="mb-0">Get Receipt & Wait</h6>
                                                </div>
                                                <p class="mb-0">Collect your deposit receipt. The amount will be credited to your school account within 2 hours.</p>
                                            </div>
                                        </div>

                                        <button type="submit" name="request_deposit" class="btn btn-primary btn-lg w-100 mt-4" style="border-radius: 10px; padding: 15px;">
                                            <i class="fas fa-qrcode me-2"></i>Generate 6-Digit Deposit Code
                                        </button>
                                    </form>
                                </div>

                                <!-- Direct Deposit Tab -->
                                <div class="tab-pane fade" id="direct" role="tabpanel">
                                    <form method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Deposit Amount (ETB)</label>
                                                    <input type="number" name="direct_deposit_amount" class="form-control form-control-lg" 
                                                           step="0.01" min="1" value="<?php echo $_POST['direct_deposit_amount'] ?? ''; ?>" 
                                                           placeholder="Enter amount" required style="border-radius: 10px; padding: 15px;">
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Deposit Type</label>
                                                    <select name="direct_fee_type" class="form-control form-control-lg" style="border-radius: 10px; padding: 15px;">
                                                        <option value="Deposit" <?= ($_POST['direct_fee_type'] ?? 'Deposit') == 'Deposit' ? 'selected' : '' ?>>General Deposit</option>
                                                        <option value="Tuition Fee" <?= ($_POST['direct_fee_type'] ?? '') == 'Tuition Fee' ? 'selected' : '' ?>>Tuition Fee</option>
                                                        <option value="Registration Fee" <?= ($_POST['direct_fee_type'] ?? '') == 'Registration Fee' ? 'selected' : '' ?>>Registration Fee</option>
                                                    </select>
                                                </div>

                                                <button type="submit" name="direct_deposit" class="btn btn-success btn-lg w-100" style="border-radius: 10px; padding: 15px;">
                                                    <i class="fas fa-plus-circle me-2"></i>Process Direct Deposit
                                                </button>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="alert alert-warning">
                                                    <h6><i class="fas fa-exclamation-triangle me-2"></i>Direct Deposit</h6>
                                                    <p class="mb-2">This will immediately add funds to your account.</p>
                                                    <p class="mb-0">Use this for testing or if you've already deposited money at the bank.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="col-lg-4">
                    <!-- Student Information -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-user me-2"></i>Your Information</h5>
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
                            <?php if ($user_table === 'branch_register' && isset($student['branch_name'])): ?>
                            <div>
                                <strong>Branch:</strong><br>
                                <?php echo htmlspecialchars($student['branch_name']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Transaction History -->
                    <div class="card">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Transactions</h5>
                            <div class="d-flex align-items-center gap-2">
                                <small class="text-white-50">Show:</small>
                                <select id="transactionLimit" class="form-select form-select-sm" style="width: auto;">
                                    <option value="3">Last 3</option>
                                    <option value="5">Last 5</option>
                                    <option value="10" selected>Last 10</option>
                                    <option value="all">All</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if ($history_result->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Type</th>
                                                <th>Amount</th>
                                                <th>Balance</th>
                                            </tr>
                                        </thead>
                                        <tbody id="transactionTable">
                                            <!-- Transactions will be loaded by JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                                
                                                               <!-- Quick Stats -->
                                <!-- Quick Stats -->
<div class="mt-3 p-3 bg-light rounded">
    <div class="row text-center">
        <div class="col-4">
            <small>Total Deposited</small>
            <h6 class="text-success mb-0" id="totalDeposits">ETB 0.00</h6>
        </div>
        <div class="col-4">
            <small>Total Paid</small>
            <h6 class="text-danger mb-0" id="totalPayments">ETB 0.00</h6>
        </div>
        <div class="col-4">
            <small>Current Balance</small>
            <h6 class="text-primary mb-0">ETB <?php echo number_format($current_balance, 2); ?></h6>
        </div>
    </div>
    <div class="row text-center mt-2">
        <div class="col-12">
            <small>Total Transactions</small>
            <h6 class="text-info mb-0" id="transactionCount">0</h6>
        </div>
    </div>
</div>

<!-- Hidden data for JavaScript -->
<div id="transactionData" style="display: none;">
    <?php 
    // Get payments data from payments table
    $payments_stmt = $conn->prepare("SELECT created_at, fee_type, amount FROM payments WHERE student_id = ? AND status IN ('completed', 'admin_verified', 'manager_verified') ORDER BY created_at DESC");
    $payments_stmt->bind_param("i", $student_id);
    $payments_stmt->execute();
    $payments_result = $payments_stmt->get_result();
    
    $all_transactions = [];
    
    // Add deposits
    $deposits_stmt = $conn->prepare("SELECT transaction_date, fee_type, deposit_amount, balance FROM deposits WHERE student_id = ? ORDER BY transaction_date DESC");
    $deposits_stmt->bind_param("i", $student_id);
    $deposits_stmt->execute();
    $deposits_result = $deposits_stmt->get_result();
    
    while ($deposit = $deposits_result->fetch_assoc()) {
        $all_transactions[] = [
            'date' => $deposit['transaction_date'],
            'type' => 'deposit',
            'amount' => floatval($deposit['deposit_amount']),
            'balance' => floatval($deposit['balance']),
            'fee_type' => $deposit['fee_type']
        ];
    }
    
    // Add payments
    while ($payment = $payments_result->fetch_assoc()) {
        $all_transactions[] = [
            'date' => $payment['created_at'],
            'type' => 'payment',
            'amount' => -floatval($payment['amount']), // Negative for payments
            'balance' => 0, // We'll calculate this in JS
            'fee_type' => $payment['fee_type']
        ];
    }
    
    // Sort by date descending
    usort($all_transactions, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
    
    echo htmlspecialchars(json_encode($all_transactions));
    ?>
</div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No transaction history yet.</p>
                                    <p class="text-muted small">Your transactions will appear here.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
   <script>
// Update displayed amount in real-time
function updateDisplayAmount() {
    const amountInput = document.querySelector('input[name="deposit_amount"]');
    const displayAmount = document.getElementById('displayAmount');
    
    if (displayAmount && amountInput) {
        const amount = parseFloat(amountInput.value) || 0;
        displayAmount.textContent = 'ETB ' + amount.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }
}

// Global variable to store all transactions
let allTransactions = [];

// Function to update transaction table with both deposits and payments
function updateTransactionTable(limit = 3) {
    const transactionData = document.getElementById('transactionData');
    if (!transactionData) return;
    
    // Parse transactions only once
    if (allTransactions.length === 0) {
        allTransactions = JSON.parse(transactionData.textContent);
    }
    
    const tableBody = document.getElementById('transactionTable');
    
    if (allTransactions.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No transactions found</td></tr>';
        return;
    }
    
    // Clear existing rows
    tableBody.innerHTML = '';
    
    // Filter transactions based on limit
    const displayTransactions = limit === 'all' ? allTransactions : allTransactions.slice(0, parseInt(limit));
    
    // Calculate balances correctly
    const transactionsWithBalance = calculateBalances(displayTransactions);
    
    // Display in reverse chronological order (newest first)
    transactionsWithBalance.forEach(transaction => {
        const row = document.createElement('tr');
        
        const dateCell = document.createElement('td');
        dateCell.textContent = new Date(transaction.date).toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric'
        });
        
        const typeCell = document.createElement('td');
        const badge = document.createElement('span');
        badge.className = 'badge ' + (transaction.type === 'deposit' ? 'bg-success' : 'bg-warning');
        badge.textContent = transaction.fee_type;
        typeCell.appendChild(badge);
        
        const amountCell = document.createElement('td');
        amountCell.className = transaction.type === 'deposit' ? 'text-success fw-bold' : 'text-danger fw-bold';
        amountCell.textContent = (transaction.type === 'deposit' ? '+' : '-') + 
            ' ETB ' + Math.abs(transaction.amount).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        
        const balanceCell = document.createElement('td');
        balanceCell.className = 'text-primary';
        balanceCell.textContent = 'ETB ' + transaction.calculated_balance.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        
        row.appendChild(dateCell);
        row.appendChild(typeCell);
        row.appendChild(amountCell);
        row.appendChild(balanceCell);
        
        tableBody.appendChild(row);
    });
    
    // Update quick stats for ALL transactions, not just displayed ones
    updateQuickStats(allTransactions);
}

// Correct balance calculation function
function calculateBalances(transactions) {
    if (transactions.length === 0) return [];
    
    // Sort transactions chronologically (oldest first)
    const chronologicalTransactions = [...transactions].sort((a, b) => 
        new Date(a.date) - new Date(b.date)
    );
    
    let runningBalance = 0;
    const transactionsWithBalance = [];
    
    // Calculate balances from the beginning
    chronologicalTransactions.forEach(transaction => {
        if (transaction.type === 'deposit') {
            runningBalance += transaction.amount;
        } else if (transaction.type === 'payment') {
            runningBalance -= Math.abs(transaction.amount); // payments are already negative
        }
        
        transactionsWithBalance.push({
            ...transaction,
            calculated_balance: runningBalance
        });
    });
    
    // Return in reverse chronological order (newest first)
    return transactionsWithBalance.reverse();
}

// Function to update quick statistics - FIXED VERSION
function updateQuickStats(transactions) {
    // Calculate total deposits (only positive deposit amounts)
    const totalDeposits = transactions
        .filter(t => t.type === 'deposit')
        .reduce((sum, t) => sum + parseFloat(t.amount), 0);
        
    // Calculate total payments (absolute values of payment amounts)
    const totalPayments = transactions
        .filter(t => t.type === 'payment')
        .reduce((sum, t) => sum + Math.abs(parseFloat(t.amount)), 0);
    
    // Update the stats display
    const totalDepositsElement = document.getElementById('totalDeposits');
    const totalPaymentsElement = document.getElementById('totalPayments');
    const transactionCountElement = document.getElementById('transactionCount');
    
    if (totalDepositsElement) {
        totalDepositsElement.textContent = 'ETB ' + totalDeposits.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }
    
    if (totalPaymentsElement) {
        totalPaymentsElement.textContent = 'ETB ' + totalPayments.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }
    
    if (transactionCountElement) {
        transactionCountElement.textContent = transactions.length;
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Add event listener for amount input
    const amountInput = document.querySelector('input[name="deposit_amount"]');
    if (amountInput) {
        amountInput.addEventListener('input', updateDisplayAmount);
        // Initial amount display
        updateDisplayAmount();
    }
    
    // Add event listener for transaction limit selector
    const transactionLimitSelect = document.getElementById('transactionLimit');
    if (transactionLimitSelect) {
        transactionLimitSelect.addEventListener('change', function() {
            updateTransactionTable(this.value);
        });
    }
    
    // Initial transaction table load (show 3 by default)
    updateTransactionTable(3);
});
</script>
</body>
</html>
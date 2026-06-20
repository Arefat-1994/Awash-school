<?php
session_start();
include 'db.php';

// SIMPLIFIED AUTHENTICATION CHECK
if (!isset($_SESSION['role'])) {
    header("Location: shared_login.php");
    exit();
}

$teller_name = $_SESSION['username'] ?? 'Teller';
$message = "";
$student_info = null;
$deposit_amount = 0;

// Define the processDeposit function at the top level
function processDeposit($student, $amount, $session_file, $conn, $teller_name) {
    global $message, $student_info, $deposit_amount;
    
    // Get current balance
    $balance_stmt = $conn->prepare("SELECT balance FROM deposits WHERE student_id = ? ORDER BY id DESC LIMIT 1");
    $balance_stmt->bind_param("i", $student['id']);
    $balance_stmt->execute();
    $balance_result = $balance_stmt->get_result();
    
    $current_balance = 0.00;
    if ($balance_result->num_rows > 0) {
        $last_transaction = $balance_result->fetch_assoc();
        $current_balance = $last_transaction['balance'];
    }
    
    $new_balance = $current_balance + $amount;
    
    // Insert into deposits table using VERIFIED student data
    $stmt = $conn->prepare("INSERT INTO deposits (student_id, full_name, account_number, deposit_amount, balance, fee_type, transaction_date) VALUES (?, ?, ?, ?, ?, 'Bank Deposit', NOW())");
    $stmt->bind_param("issdd", $student['id'], $student['full_name'], $student['account_number'], $amount, $new_balance);
    
    if ($stmt->execute()) {
        $message = "✅ Deposit processed successfully! ETB " . number_format($amount, 2) . " has been added to " . htmlspecialchars($student['full_name']) . "'s account.";
        
        // Clean up deposit session file
        unlink($session_file);
        
        // Clear verification session
        unset($_SESSION['verified_deposit']);
        
        $student_info = null;
        $deposit_amount = 0;
        
        // Log successful transaction
        error_log("SUCCESS: Deposit of ETB $amount processed for student ID: " . $student['id'] . " by teller: $teller_name");
    } else {
        $message = "❌ Error processing deposit: " . $stmt->error;
    }
}

// Handle deposit verification and processing
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['verify_deposit'])) {
        $phone_number = $_POST['phone_number'];
        $deposit_code = $_POST['deposit_code'];
        
        // Clean the deposit code
        $deposit_code = preg_replace('/[^0-9]/', '', $deposit_code);
        
        // **FIXED: Read deposit session file directly**
        $session_file = session_save_path() . '/sess_deposit_' . $deposit_code;
        
        if (file_exists($session_file)) {
            $session_data = file_get_contents($session_file);
            
            // Parse session data
            if (preg_match('/deposit_data\|(.*)$/', $session_data, $matches)) {
                $deposit_data = unserialize($matches[1]);
                
                // Check if session is expired (24 hours)
                if (time() > $deposit_data['expires_at']) {
                    $message = "❌ Deposit code has expired. Please generate a new code.";
                    // Clean up expired session
                    unlink($session_file);
                } else {
                    $student_info = $deposit_data['student_info'];
                    $deposit_amount = $deposit_data['deposit_amount'];
                    
                    // Verify phone number matches
                    if ($student_info['phone_number'] === $phone_number) {
                        $message = "success";
                        // Store verification in current session
                        $_SESSION['verified_deposit'] = [
                            'code' => $deposit_code,
                            'phone' => $phone_number,
                            'verified_at' => time()
                        ];
                    } else {
                        $message = "❌ Phone number does not match the deposit request.";
                        $student_info = null;
                        $deposit_amount = 0;
                    }
                }
            } else {
                $message = "❌ Invalid deposit session data.";
            }
        } else {
            $message = "❌ Invalid deposit code or code has expired. Please check the code and try again.";
        }
    }
    
    // Process the deposit
    if (isset($_POST['process_deposit'])) {
        $phone_number = $_POST['phone_number'];
        $deposit_code = $_POST['deposit_code'];
        $actual_amount = floatval($_POST['actual_amount']);
        
        // Clean the deposit code
        $deposit_code = preg_replace('/[^0-9]/', '', $deposit_code);
        
        // Check if deposit was previously verified
        if (!isset($_SESSION['verified_deposit']) || $_SESSION['verified_deposit']['code'] !== $deposit_code) {
            $message = "❌ Please verify the deposit code first.";
        } else {
            // Read deposit session file
            $session_file = session_save_path() . '/sess_deposit_' . $deposit_code;
            
            if (file_exists($session_file)) {
                $session_data = file_get_contents($session_file);
                
                if (preg_match('/deposit_data\|(.*)$/', $session_data, $matches)) {
                    $deposit_data = unserialize($matches[1]);
                    $student_info = $deposit_data['student_info'];
                    
                    // **SECURITY FIX: Verify student ID matches the session data**
                    if (!isset($deposit_data['student_id']) || $student_info['id'] != $deposit_data['student_id']) {
                        $message = "❌ Security Error: Student ID mismatch. Cannot process deposit.";
                    } else {
                        // **SECURITY FIX: Double-check student exists in database**
                        $verify_stmt = $conn->prepare("SELECT id, full_name, account_number FROM students WHERE id = ? AND phone_number = ?");
                        $verify_stmt->bind_param("is", $student_info['id'], $phone_number);
                        $verify_stmt->execute();
                        $verify_result = $verify_stmt->get_result();
                        
                        if ($verify_result->num_rows === 0) {
                            // Check branch_register table if not found in students
                            $verify_stmt2 = $conn->prepare("SELECT id, full_name, account_number FROM branch_register WHERE id = ? AND phone_number = ?");
                            $verify_stmt2->bind_param("is", $student_info['id'], $phone_number);
                            $verify_stmt2->execute();
                            $verify_result2 = $verify_stmt2->get_result();
                            
                            if ($verify_result2->num_rows === 0) {
                                $message = "❌ Security Error: Student verification failed. Cannot process deposit.";
                                error_log("SECURITY ALERT: Deposit code $deposit_code attempted for invalid student ID: " . $student_info['id']);
                            } else {
                                $real_student = $verify_result2->fetch_assoc();
                                processDeposit($real_student, $actual_amount, $session_file, $conn, $teller_name);
                            }
                        } else {
                            $real_student = $verify_result->fetch_assoc();
                            processDeposit($real_student, $actual_amount, $session_file, $conn, $teller_name);
                        }
                    }
                } else {
                    $message = "❌ Invalid deposit session data.";
                }
            } else {
                $message = "❌ Deposit session expired. Please verify the code again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teller Deposit - Awash Bank School</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', sans-serif;
        }
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
        }
        .main-content {
            margin-top: 80px;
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
        .student-info {
            background: linear-gradient(135deg, #e6f2ff 0%, #ffffff 100%);
            border-radius: 10px;
            padding: 25px;
            border: 3px solid #005baa;
            margin-top: 20px;
        }
        .amount-box {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        .balance-info {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
        .teller-info {
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            border-radius: 8px;
            padding: 10px 15px;
            margin: 10px 0;
            border-left: 4px solid #ff6b00;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="logo awash.png" alt="Logo" style="width: 40px;">
                <span class="ms-2 fw-bold text-primary">Bank Teller - Deposit Processing</span>
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($teller_name ?? ''); ?>
                </span>
                <a href="shared_login.php" class="btn btn-outline-danger btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body p-4">
                            <h3 class="card-title text-center mb-4 text-primary">
                                <i class="fas fa-money-bill-wave me-2"></i>Process Student Deposit
                            </h3>

                            <?php if ($message && $message !== "success"): ?>
                                <div class="alert alert-dismissible alert-info">
                                    <?php echo $message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <!-- Teller Information -->
                            <div class="teller-info">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong><i class="fas fa-user-tie me-2"></i>Teller:</strong> 
                                        <?php echo htmlspecialchars($teller_name ?? ''); ?>
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <small class="text-muted">Session: <?php echo date('M j, Y g:i A'); ?></small>
                                    </div>
                                </div>
                            </div>

                            <!-- Deposit Verification Form -->
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Student Phone Number</label>
                                            <input type="tel" name="phone_number" class="form-control form-control-lg" 
                                                   value="<?php echo htmlspecialchars($_POST['phone_number'] ?? ''); ?>"
                                                   placeholder="Enter student's phone number" required
                                                   style="border-radius: 10px; padding: 15px;">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">6-Digit Deposit Code</label>
                                            <input type="text" name="deposit_code" class="form-control form-control-lg" 
                                                   value="<?php echo htmlspecialchars($_POST['deposit_code'] ?? ''); ?>"
                                                   maxlength="6" pattern="[0-9]{6}" placeholder="Enter 6-digit code" required
                                                   style="border-radius: 10px; padding: 15px; font-size: 18px; letter-spacing: 5px; text-align: center;">
                                        </div>
                                    </div>
                                </div>

                                <div class="text-center">
                                    <button type="submit" name="verify_deposit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-search me-2"></i>Verify Deposit Request
                                    </button>
                                </div>
                            </form>

                            <!-- Display Student Information when verified -->
                            <?php if ($message === "success" && $student_info): ?>
                                <div class="student-info">
                                    <h5 class="text-success mb-3 text-center">
                                        <i class="fas fa-check-circle me-2"></i>Student Verified Successfully
                                    </h5>
                                    
                                    <div class="amount-box">
                                        <h4>Requested Deposit Amount</h4>
                                        <h1 class="mb-0">ETB <?php echo number_format($deposit_amount, 2); ?></h1>
                                        <small>As requested by student online</small>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="balance-info">
                                                <strong>Student Information:</strong>
                                                <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($student_info['full_name'] ?? ''); ?></p>
                                                <p class="mb-1"><strong>Account:</strong> <?php echo htmlspecialchars($student_info['account_number'] ?? ''); ?></p>
                                                <p class="mb-0"><strong>Phone:</strong> <?php echo htmlspecialchars($student_info['phone_number'] ?? ''); ?></p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <?php
                                            // Get current balance
                                            $balance_stmt = $conn->prepare("SELECT balance FROM deposits WHERE student_id = ? ORDER BY id DESC LIMIT 1");
                                            $balance_stmt->bind_param("i", $student_info['id']);
                                            $balance_stmt->execute();
                                            $balance_result = $balance_stmt->get_result();
                                            
                                            $current_balance = 0.00;
                                            if ($balance_result->num_rows > 0) {
                                                $last_transaction = $balance_result->fetch_assoc();
                                                $current_balance = $last_transaction['balance'];
                                            }
                                            $new_balance = $current_balance + $deposit_amount;
                                            ?>
                                            
                                            <div class="balance-info">
                                                <strong>Balance Information:</strong>
                                                <p class="mb-1"><strong>Current Balance:</strong> ETB <?php echo number_format($current_balance, 2); ?></p>
                                                <p class="mb-0"><strong>New Balance:</strong> ETB <?php echo number_format($new_balance, 2); ?></p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Confirm Deposit Form -->
                                    <form method="POST" action="" class="mt-4">
                                        <input type="hidden" name="phone_number" value="<?php echo htmlspecialchars($_POST['phone_number'] ?? ''); ?>">
                                        <input type="hidden" name="deposit_code" value="<?php echo htmlspecialchars($_POST['deposit_code'] ?? ''); ?>">
                                        
                                        <div class="row align-items-end">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Actual Amount Received (ETB)</label>
                                                    <input type="number" name="actual_amount" class="form-control form-control-lg" 
                                                           step="0.01" min="1" value="<?php echo $deposit_amount; ?>"
                                                           required style="border-radius: 10px; padding: 15px;">
                                                    <small class="text-muted">Adjust if different from requested amount</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <button type="submit" name="process_deposit" class="btn btn-success btn-lg w-100 py-3">
                                                    <i class="fas fa-check me-2"></i>Confirm & Process Deposit
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Instructions -->
                    <div class="card mt-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Quick Instructions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Process:</h6>
                                    <ol class="small">
                                        <li>Enter student phone number</li>
                                        <li>Enter 6-digit deposit code</li>
                                        <li>Click "Verify Deposit Request"</li>
                                        <li>Confirm student information</li>
                                        <li>Enter actual amount received</li>
                                        <li>Click "Confirm & Process Deposit"</li>
                                    </ol>
                                </div>
                                <div class="col-md-6">
                                    <h6>Notes:</h6>
                                    <ul class="small">
                                        <li>Deposit codes expire after 24 hours</li>
                                        <li>Always verify phone number matches</li>
                                        <li>Amount can be adjusted if needed</li>
                                        <li>Transaction is immediate</li>
                                        <li>Processed by: <?php echo htmlspecialchars($teller_name ?? ''); ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
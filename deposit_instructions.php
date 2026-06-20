<?php
session_start();
include 'db.php';

// Check if student is logged in and has generated a deposit code
if (!isset($_SESSION['student_id']) || !isset($_SESSION['deposit_code'])) {
    header("Location: deposit.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$user_table = $_SESSION['user_table'] ?? 'students';
$deposit_code = $_SESSION['deposit_code'];
$deposit_amount = $_SESSION['deposit_amount'] ?? 0;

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Instructions - Awash Bank School</title>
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
        .deposit-code {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin: 20px 0;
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
        .info-card {
            background: linear-gradient(135deg, #e6f2ff 0%, #ffffff 100%);
            border-radius: 10px;
            padding: 20px;
            border: 2px solid #005baa;
            margin-bottom: 20px;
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
                            <div style="font-weight: 600; color: #005baa;"><?php echo htmlspecialchars($student['full_name'] ?? ''); ?></div>
                            <small class="text-muted">Acc: <?php echo htmlspecialchars($student['account_number'] ?? ''); ?></small>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-primary btn-sm">Dashboard</a>
                        <a href="deposit.php" class="btn btn-outline-success btn-sm">New Deposit</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="card">
                        <div class="card-body p-4">
                            <h3 class="card-title text-center mb-4 text-primary">
                                <i class="fas fa-qrcode me-2"></i>Your Deposit Code is Ready!
                            </h3>

                            <!-- Deposit Code Display -->
                            <div class="deposit-code">
                                <h4 class="mb-3">Your 6-Digit Deposit Code</h4>
                                <h1 class="display-1 fw-bold mb-3" style="letter-spacing: 10px; font-family: 'Courier New', monospace;">
                                    <?php echo htmlspecialchars($deposit_code); ?>
                                </h1>
                                <h4 class="mb-0">ETB <?php echo number_format($deposit_amount, 2); ?></h4>
                                <small>Valid for 24 hours</small>
                            </div>

                            <!-- Student Information -->
                            <div class="info-card">
                                <h5 class="text-primary mb-3"><i class="fas fa-user me-2"></i>Your Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-2"><strong>Full Name:</strong> <?php echo htmlspecialchars($student['full_name'] ?? ''); ?></p>
                                        <p class="mb-2"><strong>Account Number:</strong> <span class="text-primary fw-bold"><?php echo htmlspecialchars($student['account_number'] ?? ''); ?></span></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-2"><strong>Phone Number:</strong> <?php echo htmlspecialchars($student['phone_number'] ?? ''); ?></p>
                                        <?php if ($user_table === 'branch_register' && isset($student['branch_name'])): ?>
                                        <p class="mb-0"><strong>Branch:</strong> <?php echo htmlspecialchars($student['branch_name'] ?? ''); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Bank Teller Instructions -->
                            <div class="instruction-box">
                                <h5 class="fw-bold mb-3">Bank Teller Deposit Instructions</h5>
                                
                                <div class="step-box">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="step-number">1</div>
                                        <h6 class="mb-0">Visit Any Bank Branch</h6>
                                    </div>
                                    <p class="mb-0">Go to any bank branch (Awash Bank, CBE, Dashen, etc.) with your deposit amount in cash.</p>
                                </div>
                                
                                <div class="step-box">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="step-number">2</div>
                                        <h6 class="mb-0">Provide Details to Teller</h6>
                                    </div>
                                    <p class="mb-0">Tell the bank teller these exact details:</p>
                                    <div class="alert alert-info mt-2">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>6-digit deposit code:</strong></p>
                                                <h4 class="text-primary fw-bold"><?php echo htmlspecialchars($deposit_code); ?></h4>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>Your phone number:</strong></p>
                                                <h5 class="text-dark"><?php echo htmlspecialchars($student['phone_number'] ?? ''); ?></h5>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>Your account number:</strong></p>
                                                <h5 class="text-dark"><?php echo htmlspecialchars($student['account_number'] ?? ''); ?></h5>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>Deposit amount:</strong></p>
                                                <h5 class="text-success">ETB <?php echo number_format($deposit_amount, 2); ?></h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="step-box">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="step-number">3</div>
                                        <h6 class="mb-0">Get Receipt</h6>
                                    </div>
                                    <p class="mb-0">Collect your deposit receipt from the bank teller. Keep it for your records.</p>
                                </div>
                                
                                <div class="step-box">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="step-number">4</div>
                                        <h6 class="mb-0">Wait for Processing</h6>
                                    </div>
                                    <p class="mb-0">The amount will be credited to your school account within 2 hours. You can check your balance on the dashboard.</p>
                                </div>
                            </div>

                            <!-- Important Notes -->
                            <div class="alert alert-warning mt-4">
                                <h6><i class="fas fa-exclamation-triangle me-2"></i>Important Notes</h6>
                                <ul class="mb-0">
                                    <li>This deposit code is valid for <strong>24 hours only</strong></li>
                                    <li>Do not share your deposit code with anyone</li>
                                    <li>The amount can be adjusted by the teller if needed</li>
                                    <li>You can generate a new code if this one expires</li>
                                    <li>Contact support if you encounter any issues</li>
                                </ul>
                            </div>

                            <!-- Action Buttons -->
                            <div class="text-center mt-4">
                                <div class="row">
                                    <div class="col-md-4">
                                        <a href="dashboard.php" class="btn btn-outline-primary btn-lg w-100">
                                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                                        </a>
                                    </div>
                                    <div class="col-md-4">
                                        <a href="deposit.php" class="btn btn-success btn-lg w-100">
                                            <i class="fas fa-plus-circle me-2"></i>New Deposit
                                        </a>
                                    </div>
                                    <div class="col-md-4">
                                        <button onclick="window.print()" class="btn btn-info btn-lg w-100">
                                            <i class="fas fa-print me-2"></i>Print Instructions
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Help -->
                    <div class="card mt-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>Need Help?</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Common Questions:</h6>
                                    <ul>
                                        <li><strong>What if I lose my code?</strong> - Generate a new one</li>
                                        <li><strong>What if the amount is different?</strong> - Teller can adjust</li>
                                        <li><strong>How long does it take?</strong> - Usually within 2 hours</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Contact Support:</h6>
                                    <ul>
                                        <li><i class="fas fa-phone me-2"></i>+251-XXX-XXXXXX</li>
                                        <li><i class="fas fa-envelope me-2"></i>support@awashschool.edu.et</li>
                                        <li><i class="fas fa-clock me-2"></i>Mon-Fri: 8:00 AM - 5:00 PM</li>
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
    <script>
        // Auto-refresh page every 5 minutes to check for deposit status
        setTimeout(function() {
            window.location.reload();
        }, 300000); // 5 minutes

        // Print functionality
        function printInstructions() {
            window.print();
        }

        // Copy deposit code to clipboard
        function copyDepositCode() {
            const code = '<?php echo $deposit_code; ?>';
            navigator.clipboard.writeText(code).then(function() {
                alert('Deposit code copied to clipboard!');
            }, function() {
                alert('Failed to copy deposit code.');
            });
        }
    </script>
</body>
</html>
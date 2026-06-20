<?php
session_start();
include('config.php');

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$user_table = $_SESSION['user_table'] ?? 'students'; // Get which table user is from

// Fetch student info based on which table they're from
if ($user_table === 'branch_register') {
    $stmt = $conn->prepare("SELECT * FROM branch_register WHERE id = ?");
} else {
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
}
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Get current balance
$current_balance = 0.00;
$balance_stmt = $conn->prepare("SELECT balance FROM deposits WHERE student_id = ? ORDER BY id DESC LIMIT 1");
$balance_stmt->bind_param("i", $student_id);
$balance_stmt->execute();
$balance_result = $balance_stmt->get_result();

if ($balance_result->num_rows > 0) {
    $last_transaction = $balance_result->fetch_assoc();
    $current_balance = $last_transaction['balance'];
}

// Get recent news (limit to 3)
$newsResult = $conn->query("SELECT * FROM news WHERE status = 'active' ORDER BY created_at DESC LIMIT 3");

// Check if monthly payment is due
$last_payment_stmt = $conn->prepare("
    SELECT created_at FROM payments 
    WHERE student_id = ? AND fee_type = 'Monthly' 
    ORDER BY created_at DESC LIMIT 1
");
$last_payment_stmt->bind_param("i", $student_id);
$last_payment_stmt->execute();
$last_payment_result = $last_payment_stmt->get_result();

$show_payment_reminder = false;
if ($last_payment_result->num_rows > 0) {
    $last_payment = $last_payment_result->fetch_assoc();
    $last_payment_date = new DateTime($last_payment['created_at']);
    $current_date = new DateTime();
    $days_diff = $current_date->diff($last_payment_date)->days;
    
    if ($days_diff >= 30) {
        $show_payment_reminder = true;
    }
} else {
    // No monthly payment ever made
    $show_payment_reminder = true;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard - Awash Bank</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #005baa;
            --primary-dark: #003e7e;
            --secondary-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .topbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 12px 20px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 15px rgba(0, 91, 170, 0.3);
        }
        
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        
        .registration-type {
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .menu-btn {
            font-size: 20px;
            cursor: pointer;
            background: rgba(255,255,255,0.1);
            border: none;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .menu-btn:hover {
            background: rgba(255,255,255,0.2);
            transform: scale(1.05);
        }
        
        .main-content {
            margin-top: 70px;
            padding: 20px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .welcome-section {
            text-align: center;
            margin-bottom: 30px;
            padding: 30px 20px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.8);
        }
        
        .welcome-section img {
            width: 120px;
            height: 120px;
            object-fit: contain;
            margin-bottom: 20px;
        }
        
        .welcome-section h1 {
            color: var(--primary-color);
            margin-bottom: 10px;
            font-size: 2.2em;
            font-weight: 700;
        }
        
        .welcome-section p {
            color: #666;
            font-size: 1.1em;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .registration-info {
            margin-top: 15px;
            padding: 10px;
            background: rgba(0, 91, 170, 0.1);
            border-radius: 8px;
            display: inline-block;
        }
        
        /* Two Column Grid Layout */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }
        
        /* Main Actions Grid */
        .main-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .action-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.8);
            text-align: center;
            text-decoration: none;
            color: inherit;
            position: relative;
            overflow: hidden;
        }
        
        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            text-decoration: none;
            color: inherit;
        }
        
        .action-card:hover::before {
            transform: scaleX(1);
        }
        
        .action-icon {
            font-size: 48px;
            margin-bottom: 15px;
            display: block;
        }
        
        .action-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .action-description {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* Balance Card */
        .balance-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            text-align: center;
            margin-bottom: 25px;
        }
        
        .balance-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 8px;
        }
        
        .balance-amount {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .balance-account {
            font-size: 13px;
            opacity: 0.8;
        }
        
        /* Three Twins Grid */
        .twins-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .twin-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.8);
            transition: all 0.3s ease;
        }
        
        .twin-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.12);
        }
        
        .twin-icon {
            font-size: 32px;
            margin-bottom: 15px;
            display: block;
            text-align: center;
        }
        
        .twin-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 10px;
            text-align: center;
        }
        
        .twin-description {
            color: #666;
            font-size: 13px;
            text-align: center;
            line-height: 1.5;
        }
        
        /* News Section */
        .news-section {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.8);
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .view-all-btn {
            padding: 8px 16px;
            background: rgba(0, 91, 170, 0.1);
            color: var(--primary-color);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .view-all-btn:hover {
            background: var(--primary-color);
            color: white;
            text-decoration: none;
        }
        
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .news-item {
            background: white;
            border-radius: 8px;
            padding: 15px;
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }
        
        .news-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .news-category {
            display: inline-block;
            background: var(--primary-color);
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        
        .news-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 8px;
            line-height: 1.4;
        }
        
        .news-date {
            font-size: 11px;
            color: #999;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        /* Payment Reminder */
        .payment-reminder {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 1px solid var(--warning-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            display: <?= $show_payment_reminder ? 'block' : 'none' ?>;
        }
        
        .reminder-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .reminder-icon {
            font-size: 24px;
            color: var(--warning-color);
        }
        
        .reminder-title {
            font-size: 16px;
            font-weight: 600;
            color: #856404;
        }
        
        .reminder-message {
            color: #856404;
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .reminder-btn {
            padding: 10px 20px;
            background: var(--warning-color);
            color: #212529;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .reminder-btn:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }
        
        /* Feedback Section */
        .feedback-section {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.8);
        }
        
        .feedback-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .form-label {
            font-size: 14px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .form-control {
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s ease;
            resize: vertical;
            min-height: 100px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
        }
        
        .submit-btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            align-self: flex-start;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 91, 170, 0.3);
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            margin-top: 50px;
            border-radius: 12px 12px 0 0;
        }
        
        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1050;
            max-width: 350px;
        }
        
        .toast {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            border-left: 4px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 12px;
            transform: translateX(400px);
            transition: transform 0.3s ease;
        }
        
        .toast.show {
            transform: translateX(0);
        }
        
        .toast.success { border-left-color: var(--secondary-color); }
        .toast.error { border-left-color: var(--danger-color); }
        .toast.warning { border-left-color: var(--warning-color); }
        
        .toast-icon {
            font-size: 18px;
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .twins-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
                margin-top: 60px;
            }
            
            .main-actions {
                grid-template-columns: 1fr;
            }
            
            .twins-grid {
                grid-template-columns: 1fr;
            }
            
            .news-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-section h1 {
                font-size: 1.8em;
            }
            
            .topbar-right {
                flex-direction: column;
                gap: 10px;
                align-items: flex-end;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                padding: 10px;
            }
            
            .welcome-section {
                padding: 20px 15px;
            }
            
            .welcome-section h1 {
                font-size: 1.5em;
            }
            
            .action-card, .twin-card, .news-section, .feedback-section {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
<div class="topbar">
    <div class="topbar-left">
        <img src="logo awash.png" alt="Awash Bank Logo" style="width:35px; height:35px; object-fit:contain; filter: brightness(0) invert(1);">
        <span style="font-weight: 600;">Awash Bank Student Portal</span>
    </div>
    <div class="topbar-right">
        <div class="user-badge">
            <span>Welcome, <?= htmlspecialchars($student['full_name']) ?></span>
            <span class="registration-type">
                <?= $user_table === 'branch_register' ? 'Branch' : 'Online' ?>
            </span>
        </div>
        <a href="logout.php" style="color:white; text-decoration:none; padding: 6px 12px; background: rgba(255,255,255,0.2); border-radius: 6px; font-size: 13px; transition: all 0.3s ease;">Logout</a>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<div class="main-content">
    <!-- Welcome Section -->
     <!-- Toast Container -->
<div class="toast-container" id="toastContainer">
    <?php if (isset($_SESSION['feedback_success'])): ?>
        <div class="toast success show">
            <div class="toast-icon">✅</div>
            <div><?= $_SESSION['feedback_success'] ?></div>
        </div>
        <?php unset($_SESSION['feedback_success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['feedback_error'])): ?>
        <div class="toast error show">
            <div class="toast-icon">❌</div>
            <div><?= $_SESSION['feedback_error'] ?></div>
        </div>
        <?php unset($_SESSION['feedback_error']); ?>
    <?php endif; ?>
</div>
    <div class="welcome-section">
        <img src="logo awash.png" alt="Awash Bank Logo">
        <h1>Welcome to Awash Bank School Management</h1>
        <p>Secure and convenient school fee payment platform. Manage your payments, view receipts, and stay updated with the latest announcements.</p>
        
        <?php if ($user_table === 'branch_register'): ?>
            <div class="registration-info">
                <strong>Branch Registration</strong> - 
                <?= htmlspecialchars($student['branch_name']) ?> 
                (<?= htmlspecialchars($student['branch_code']) ?>)
            </div>
        <?php else: ?>
            <div class="registration-info">
                <strong>Online Registration</strong> - Complete digital enrollment
            </div>
        <?php endif; ?>
    </div>

    <!-- Payment Reminder -->
    <div class="payment-reminder" id="paymentReminder">
        <div class="reminder-header">
            <div class="reminder-icon">⏰</div>
            <div class="reminder-title">Monthly Payment Due</div>
        </div>
        <div class="reminder-message">
            Your monthly school fee payment is due. Please make the payment to avoid any inconvenience. You can pay now using the button below.
        </div>
        <button class="reminder-btn" onclick="makePayment()">💳 Pay Monthly Fee Now</button>
    </div>

    <!-- Balance Card -->
    <div class="balance-card">
        <div class="balance-label">Current Balance</div>
        <div class="balance-amount">ETB <?= number_format($current_balance, 2) ?></div>
        <div class="balance-account">Account: <?= htmlspecialchars($student['account_number']) ?></div>
    </div>

    <!-- Two Column Main Actions -->
    <div class="main-actions">
        <a href="deposit.php" class="action-card">
            <span class="action-icon">💰</span>
            <div class="action-title">Deposit Money</div>
            <div class="action-description">Add funds to your account for fee payments and other transactions</div>
        </a>
        
        <a href="payment.php" class="action-card">
            <span class="action-icon">💳</span>
            <div class="action-title">Make Payment</div>
            <div class="action-description">Pay school fees, registration fees, and other charges</div>
        </a>
        
        <a href="receipt.php" class="action-card">
            <span class="action-icon">📄</span>
            <div class="action-title">View Receipts</div>
            <div class="action-description">Access and download your payment receipts and transaction history</div>
        </a>
        
        <a href="student_info.php" class="action-card">
            <span class="action-icon">👤</span>
            <div class="action-title">My Information</div>
            <div class="action-description">View and update your personal information and account details</div>
        </a>
    </div>

    <div class="dashboard-grid">
        <div>
            <!-- Three Twins Grid -->
            <div class="twins-grid">
                <div class="twin-card">
                    <a href="info.php" class="twin-card" style="text-decoration: none; color: inherit;">
                    <span class="twin-icon">🏫</span>
                    <div class="twin-title">Bank Info</div>
                    <div class="twin-description">View Bank details, fee structure, and Bank calendar and vision</div>
    </a>
                </div>
                
                <div class="twin-card">
                    <a href="contact.php" class="twin-card" style="text-decoration: none; color: inherit;">
                    <span class="twin-icon">ℹ️</span>
                    <div class="twin-title">About Us</div>
                    <div class="twin-description">Learn about Awash Bank and our school partnership</div>
    </a>
                </div>
                
                <a href="student_news.php" class="twin-card" style="text-decoration: none; color: inherit;">
                    <span class="twin-icon">📰</span>
                    <div class="twin-title">News & Updates</div>
                    <div class="twin-description">Stay informed with the latest announcements and news</div>
                </a>
            </div>

            <!-- Recent News Section -->
            <div class="news-section">
                <div class="section-header">
                    <div class="section-title">
                        <span>📰</span>
                        Recent News & Announcements
                    </div>
                    <a href="student_news.php" class="view-all-btn">View All News</a>
                </div>
                <div class="news-grid" id="newsGrid">
                    <?php if ($newsResult && $newsResult->num_rows > 0): ?>
                        <?php while($row = $newsResult->fetch_assoc()): ?>
                            <div class="news-item">
                                <div class="news-category"><?= $row['category'] ?></div>
                                <div class="news-title"><?= htmlspecialchars($row['title']) ?></div>
                                <div class="news-date">
                                    <span>🕒</span>
                                    <?= date('M j, Y', strtotime($row['created_at'])) ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 20px; color: #666; grid-column: 1 / -1;">
                            <div>📰</div>
                            <p>No recent news available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

               <!-- Feedback Section -->
        <div class="feedback-section">
            <div class="section-header">
                <div class="section-title">
                    <span>💬</span>
                    Send Feedback
                </div>
            </div>
            <form class="feedback-form" id="feedbackForm" method="POST" action="submit_feedback.php">
                <input type="hidden" name="student_id" value="<?= $student_id ?>">
                <input type="hidden" name="user_table" value="<?= $user_table ?>">
                
                <div class="form-group">
                    <label class="form-label">Your Feedback</label>
                    <textarea class="form-control" name="feedback" placeholder="Share your thoughts, suggestions, or report issues..." required minlength="10" maxlength="1000"></textarea>
                    <small style="color: #666; margin-top: 5px;">Minimum 10 characters, maximum 1000 characters</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Contact Email (Optional)</label>
                    <input type="email" class="form-control" name="email" placeholder="your@email.com" value="<?= htmlspecialchars($student['email']) ?>">
                </div>
                <button type="submit" class="submit-btn">Submit Feedback</button>
            </form>
        </div>
    </div>
</div>



<script>
// Toast Notification System
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${type === 'success' ? '✅' : type === 'error' ? '❌' : '⚠️'}</div>
        <div>${message}</div>
    `;
    
    toastContainer.appendChild(toast);
    
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

// AJAX Feedback Submission
document.getElementById('feedbackForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('.submit-btn');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.innerHTML = '<span class="loading"></span> Sending...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('submit_feedback.php', {
            method: 'POST',
            body: formData
        });
        
        if (response.redirected) {
            // PHP redirect happened, reload the page to show success/error message
            window.location.href = 'dashboard.php';
        } else {
            const result = await response.json();
            if (result.success) {
                showToast('Thank you for your feedback! We will review it soon.', 'success');
                this.reset();
            } else {
                showToast(result.message || 'Error sending feedback. Please try again.', 'error');
            }
        }
        
    } catch (error) {
        console.error('Error:', error);
        showToast('Error sending feedback. Please try again.', 'error');
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
});

// Make Payment Function
function makePayment() {
    window.location.href = 'payment.php?fee_type=Monthly';
}

// Notify Me Functionality
function setupPaymentReminder() {
    const reminder = document.getElementById('paymentReminder');
    if (reminder.style.display !== 'none') {
        // Add notify me button functionality
        const notifyBtn = document.createElement('button');
        notifyBtn.className = 'reminder-btn';
        notifyBtn.style.marginLeft = '10px';
        notifyBtn.style.background = 'transparent';
        notifyBtn.style.border = '1px solid var(--warning-color)';
        notifyBtn.style.color = '#856404';
        notifyBtn.innerHTML = '🔔 Notify Me Later';
        notifyBtn.onclick = function() {
            showToast('We will remind you again in 3 days.', 'info');
            reminder.style.display = 'none';
            // Store preference in localStorage
            localStorage.setItem('paymentReminderDismissed', new Date().toISOString());
        };
        
        reminder.querySelector('.reminder-message').parentNode.appendChild(notifyBtn);
    }
}

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    // Set current year and datetime
    document.getElementById("year").textContent = new Date().getFullYear();
    updateDateTime();
    setInterval(updateDateTime, 60000);
    
    // Setup payment reminder
    setupPaymentReminder();
    
    // Check if reminder was previously dismissed
    const dismissed = localStorage.getItem('paymentReminderDismissed');
    if (dismissed) {
        const dismissDate = new Date(dismissed);
        const currentDate = new Date();
        const daysDiff = (currentDate - dismissDate) / (1000 * 60 * 60 * 24);
        
        if (daysDiff < 3) {
            document.getElementById('paymentReminder').style.display = 'none';
        } else {
            localStorage.removeItem('paymentReminderDismissed');
        }
    }
});

function updateDateTime() {
    const now = new Date();
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric', 
        hour: '2-digit', 
        minute: '2-digit'
    };
    document.getElementById("datetime").textContent = now.toLocaleString('en-US', options);
}

// Simulate real-time balance updates
function updateBalance() {
    // This would typically make an AJAX call to get updated balance
    setTimeout(() => {
        const balanceElement = document.querySelector('.balance-amount');
        if (balanceElement) {
            // Simulate small balance change
            const currentBalance = parseFloat(balanceElement.textContent.replace('ETB ', '').replace(',', ''));
            const newBalance = currentBalance + (Math.random() - 0.5) * 10;
            balanceElement.textContent = 'ETB ' + newBalance.toFixed(2);
        }
    }, 30000); // Update every 30 seconds
}

// Start balance updates
setInterval(updateBalance, 30000);
</script>
<!-- Footer Section -->
<footer style="
    background: linear-gradient(135deg, #003366 0%, #005baa 100%);
    color: white;
    padding: 30px 20px;
    margin-top: 50px;
    border-top: 4px solid #ffcc00;
">
    <div style="
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 20px;
        text-align: center;
    ">
        <!-- Logo and Bank Name -->
        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
            <img src="logo awash.png" alt="Awash Bank Logo" style="
                width: 50px;
                height: 50px;
                object-fit: contain;
                filter: brightness(0) invert(1);
            ">
            <div>
                <h3 style="margin: 0; font-weight: 700; color: white;">Awash Bank</h3>
                <p style="margin: 5px 0 0 0; font-size: 14px; opacity: 0.9;">
                    School Fee Management System
                </p>
            </div>
        </div>

        <!-- Contact Information -->
        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 30px; margin: 15px 0;">
            <div style="font-size: 14px;">
                <strong>📞 Customer Service</strong><br>
                <span style="opacity: 0.9;">+251 11 5 57 57 57</span>
            </div>
            <div style="font-size: 14px;">
                <strong>📧 Email</strong><br>
                <span style="opacity: 0.9;">info@awashbank.com</span>
            </div>
            <div style="font-size: 14px;">
                <strong>🌐 Website</strong><br>
                <span style="opacity: 0.9;">www.awashbank.com</span>
            </div>
        </div>

        <!-- Copyright -->
        <div style="
            border-top: 1px solid rgba(255,255,255,0.2);
            padding-top: 20px;
            width: 100%;
            font-size: 13px;
            opacity: 0.8;
        ">
            <p style="margin: 0;">
                &copy; <?php echo date('Y'); ?> Awash International Bank S.C. All rights reserved. 
                | School Fee Management System v2.0
            </p>
            <p style="margin: 8px 0 0 0; font-size: 12px;">
                This system is designed for educational fee management and administrative purposes.
            </p>
        </div>
    </div>
</footer>
</body>
</html>
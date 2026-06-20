<?php
// manager_dashboard.php - FIXED VERSION WITH REAL DATA
session_start();

// Enhanced session validation
if (!isset($_SESSION['role'])) {
    header("Location: shared_login.php?error=not_logged_in");
    exit();
}

// Check if user has manager role
if ($_SESSION['role'] !== 'manager') {
    // If user is logged in but not manager, redirect to appropriate dashboard
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'staff') {
        header("Location: staff_dashboard.php");
        exit();
    } else {
        header("Location: shared_login.php?error=access_denied");
        exit();
    }
}

// Check if user is actually logged in
if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
    header("Location: shared_login.php?error=invalid_session");
    exit();
}

// Set manager name
$manager_name = $_SESSION['username'] ?? 'Manager';

// Include database connection
include 'db.php';

// Get real statistics from database
// Total payments count
$total_payments_result = $conn->query("SELECT COUNT(*) as count FROM branch_payments");
$total_payments = $total_payments_result->fetch_assoc()['count'];

// Pending payments count
$pending_payments_result = $conn->query("SELECT COUNT(*) as count FROM branch_payments WHERE status='pending'");
$pending_payments = $pending_payments_result->fetch_assoc()['count'];

// Approved payments count
$approved_payments_result = $conn->query("SELECT COUNT(*) as count FROM branch_payments WHERE status='manager_verified'");
$approved_payments = $approved_payments_result->fetch_assoc()['count'];

// Rejected payments count (if you have rejection functionality)
$rejected_payments_result = $conn->query("SELECT COUNT(*) as count FROM branch_payments WHERE status='rejected'");
$rejected_payments = $rejected_payments_result->fetch_assoc()['count'];

// Total registered students
$total_students_result = $conn->query("SELECT COUNT(*) as count FROM branch_register");
$total_students = $total_students_result->fetch_assoc()['count'];

// Pending student registrations
$pending_students_result = $conn->query("SELECT COUNT(*) as count FROM branch_register WHERE status='pending'");
$pending_students = $pending_students_result->fetch_assoc()['count'];

// Verified student registrations
$verified_students_result = $conn->query("SELECT COUNT(*) as count FROM branch_register WHERE status='manager_verified'");
$verified_students = $verified_students_result->fetch_assoc()['count'];

// Total amount processed
$total_amount_result = $conn->query("SELECT SUM(amount) as total FROM branch_payments WHERE status='manager_verified'");
$total_amount = $total_amount_result->fetch_assoc()['total'] ?? 0;

// Recent activities (last 5 activities)
$recent_activities_result = $conn->query("
    (SELECT 'payment' as type, full_name, 'Payment Verified' as action, manager_verified_at as date 
     FROM branch_payments 
     WHERE manager_verified_by = '$manager_name' 
     ORDER BY manager_verified_at DESC LIMIT 3)
    UNION
    (SELECT 'student' as type, full_name, 'Student Verified' as action, created_at as date 
     FROM branch_register 
     WHERE status = 'manager_verified' 
     ORDER BY created_at DESC LIMIT 2)
    ORDER BY date DESC LIMIT 5
");
$recent_activities = $recent_activities_result->fetch_all(MYSQLI_ASSOC);

// Optional: Check session expiration (1 hour)
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 3600)) {
    session_unset();
    session_destroy();
    header("Location: shared_login.php?error=session_expired");
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manager Dashboard - Awash Bank</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* ======== GLOBAL ======== */
:root {
  --primary: #005baa;
  --primary-dark: #003e7e;
  --primary-light: #4a90e2;
  --secondary: #ffd700;
  --accent: #28a745;
  --danger: #dc3545;
  --warning: #ffc107;
  --info: #17a2b8;
  --light: #f8f9fa;
  --dark: #343a40;
  --gray: #6c757d;
  --shadow: 0 4px 12px rgba(0,0,0,0.1);
  --radius: 12px;
  --transition: all 0.3s ease;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: "Segoe UI", "Roboto", Arial, sans-serif;
  background: linear-gradient(135deg, #f3f6f9 0%, #e9ecef 100%);
  color: #333;
  line-height: 1.6;
  min-height: 100vh;
}

/* ======== TOPBAR ======== */
.topbar {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  padding: 15px 20px;
  position: fixed;
  top: 0; 
  left: 0; 
  right: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: space-between;
  box-shadow: var(--shadow);
  backdrop-filter: blur(10px);
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
}

.brand-logo {
  width: 40px;
  height: 40px;
  background: white;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  color: var(--primary);
}

.brand-text {
  font-size: 18px;
  font-weight: 600;
}

.menu-btn {
  font-size: 20px;
  cursor: pointer;
  background: rgba(255,255,255,0.2);
  border: none;
  color: white;
  padding: 8px 12px;
  border-radius: 8px;
  transition: var(--transition);
}

.menu-btn:hover {
  background: rgba(255,255,255,0.3);
  transform: scale(1.05);
}

.top-welcome {
  display: flex;
  align-items: center;
  gap: 15px;
}

.user-badge {
  background: rgba(255,255,255,0.2);
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.logout-btn {
  background: var(--danger);
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 6px;
  cursor: pointer;
  transition: var(--transition);
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 500;
  text-decoration: none;
}

.logout-btn:hover {
  background: #c82333;
  transform: translateY(-2px);
}

/* ======== SIDEBAR ======== */
.sidebar {
  position: fixed;
  top: 0; 
  left: -280px;
  width: 280px;
  height: 100%;
  background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  transition: var(--transition);
  padding-top: 70px;
  z-index: 999;
  overflow-y: auto;
  box-shadow: 4px 0 15px rgba(0,0,0,0.1);
}

.sidebar.active { 
  left: 0; 
}

.sidebar-header {
  padding: 20px;
  text-align: center;
  border-bottom: 1px solid rgba(255,255,255,0.1);
  margin-bottom: 10px;
}

.sidebar-header h3 {
  font-size: 18px;
  margin-bottom: 5px;
}

.sidebar-header p {
  font-size: 12px;
  opacity: 0.8;
}

.sidebar a {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 20px;
  color: white;
  text-decoration: none;
  transition: var(--transition);
  font-size: 15px;
  border-left: 3px solid transparent;
}

.sidebar a:hover, .sidebar a.active { 
  background: rgba(255,255,255,0.1);
  border-left-color: var(--secondary);
  padding-left: 25px;
}

.sidebar a i {
  width: 20px;
  text-align: center;
  font-size: 16px;
}

.sidebar .close-btn {
  position: absolute;
  top: 15px; 
  right: 20px;
  font-size: 24px;
  color: white;
  background: none;
  border: none;
  cursor: pointer;
  transition: var(--transition);
}

.sidebar .close-btn:hover {
  transform: rotate(90deg);
}

/* ======== MAIN CONTENT ======== */
.main-content {
  margin-top: 70px;
  padding: 25px;
  transition: var(--transition);
  min-height: calc(100vh - 70px);
}

.content-shift { 
  margin-left: 280px; 
}

/* ======== DASHBOARD HEADER ======== */
.dashboard-header {
  margin-bottom: 30px;
}

.dashboard-header h1 {
  font-size: 28px;
  color: var(--primary);
  margin-bottom: 8px;
  font-weight: 700;
}

.dashboard-header p {
  color: var(--gray);
  font-size: 16px;
}

/* ======== STATS CARDS ======== */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.stat-card {
  background: white;
  padding: 25px;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  transition: var(--transition);
  border-top: 4px solid var(--primary);
  position: relative;
  overflow: hidden;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

.stat-card.pending {
  border-top-color: var(--warning);
}

.stat-card.approved {
  border-top-color: var(--accent);
}

.stat-card.rejected {
  border-top-color: var(--danger);
}

.stat-card.total {
  border-top-color: var(--info);
}

.stat-card.students {
  border-top-color: var(--primary-light);
}

.stat-icon {
  position: absolute;
  top: 20px;
  right: 20px;
  font-size: 40px;
  opacity: 0.2;
  color: var(--primary);
}

.stat-card.pending .stat-icon { color: var(--warning); }
.stat-card.approved .stat-icon { color: var(--accent); }
.stat-card.rejected .stat-icon { color: var(--danger); }
.stat-card.total .stat-icon { color: var(--info); }
.stat-card.students .stat-icon { color: var(--primary-light); }

.stat-number {
  font-size: 32px;
  font-weight: 700;
  margin-bottom: 5px;
  color: var(--dark);
}

.stat-label {
  font-size: 14px;
  color: var(--gray);
  font-weight: 500;
}

.stat-change {
  font-size: 12px;
  margin-top: 8px;
  display: flex;
  align-items: center;
  gap: 5px;
}

.stat-change.positive { color: var(--accent); }
.stat-change.negative { color: var(--danger); }

.amount-display {
  font-size: 14px;
  color: var(--success);
  font-weight: 600;
  margin-top: 5px;
}

/* ======== QUICK ACTIONS GRID ======== */
.section-title {
  font-size: 22px;
  color: var(--primary);
  margin: 30px 0 20px;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 10px;
}

.actions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.action-card {
  background: white;
  padding: 25px;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  transition: var(--transition);
  text-decoration: none;
  color: inherit;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  position: relative;
  overflow: hidden;
}

.action-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0,0,0,0.15);
  color: inherit;
}

.action-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
  background: linear-gradient(90deg, var(--primary), var(--primary-light));
}

.action-icon {
  font-size: 32px;
  margin-bottom: 15px;
  color: var(--primary);
  background: rgba(0,91,170,0.1);
  width: 60px;
  height: 60px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.action-title {
  font-size: 18px;
  font-weight: 600;
  margin-bottom: 8px;
  color: var(--dark);
}

.action-desc {
  font-size: 14px;
  color: var(--gray);
  line-height: 1.5;
}

.action-badge {
  position: absolute;
  top: 20px;
  right: 20px;
  background: var(--secondary);
  color: var(--dark);
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

/* ======== RECENT ACTIVITY ======== */
.activity-section {
  background: white;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 25px;
  margin-bottom: 30px;
}

.activity-list {
  margin-top: 15px;
}

.activity-item {
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 15px 0;
  border-bottom: 1px solid #eee;
}

.activity-item:last-child {
  border-bottom: none;
}

.activity-icon {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: rgba(0,91,170,0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--primary);
  font-size: 16px;
}

.activity-content {
  flex: 1;
}

.activity-title {
  font-weight: 500;
  margin-bottom: 4px;
}

.activity-time {
  font-size: 12px;
  color: var(--gray);
}

.activity-badge {
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 500;
}

.activity-badge.success { background: #d4edda; color: #155724; }
.activity-badge.warning { background: #fff3cd; color: #856404; }
.activity-badge.info { background: #d1ecf1; color: #0c5460; }

/* ======== EVENTS & ANNOUNCEMENTS ======== */
.events-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
}

.event-card {
  background: white;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  overflow: hidden;
  transition: var(--transition);
}

.event-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.event-header {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
  color: white;
  padding: 15px 20px;
}

.event-date {
  font-size: 12px;
  opacity: 0.9;
  margin-bottom: 5px;
}

.event-title {
  font-size: 18px;
  font-weight: 600;
}

.event-body {
  padding: 20px;
}

.event-desc {
  color: var(--gray);
  margin-bottom: 15px;
  font-size: 14px;
}

.event-meta {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  color: var(--gray);
}

/* ======== RESPONSIVE ======== */
@media (max-width: 1024px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .sidebar { 
    width: 100%; 
    left: -100%; 
  }
  
  .main-content { 
    margin-left: 0 !important; 
    padding: 20px 15px;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .actions-grid {
    grid-template-columns: 1fr;
  }
  
  .topbar {
    padding: 12px 15px;
  }
  
  .brand-text {
    font-size: 16px;
  }
  
  .user-badge {
    display: none;
  }
  
  .dashboard-header h1 {
    font-size: 24px;
  }
}

@media (max-width: 480px) {
  .main-content {
    padding: 15px 10px;
  }
  
  .stat-card {
    padding: 20px;
  }
  
  .action-card {
    padding: 20px;
  }
  
  .activity-section, .event-card {
    padding: 15px;
  }
}

/* Animation for fade-in */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

.fade-in {
  animation: fadeIn 0.6s ease-out forwards;
}

/* Real-time update indicator */
.real-time-badge {
  background: var(--success);
  color: white;
  padding: 2px 8px;
  border-radius: 10px;
  font-size: 10px;
  margin-left: 8px;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% { opacity: 1; }
  50% { opacity: 0.7; }
  100% { opacity: 1; }
}
</style>
</head>
<body>

<!-- TOP BAR -->
<div class="topbar">
  <div class="brand">
    <button class="menu-btn" onclick="toggleSidebar()">
      <i class="fas fa-bars"></i>
    </button>
    <div class="brand-logo">AB</div>
    <div class="brand-text">Awash Bank - Manager Portal</div>
  </div>
  
  <div class="top-welcome">
    <div class="user-badge">
      <i class="fas fa-user-tie"></i>
      <?php echo htmlspecialchars($manager_name); ?>
    </div>
    <a href="shared_logout.php" class="logout-btn">
      <i class="fas fa-sign-out-alt"></i> Logout
    </a>
  </div>
</div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
  <button class="close-btn" onclick="toggleSidebar()">
    <i class="fas fa-times"></i>
  </button>
  
  <div class="sidebar-header">
    <h3>Manager Dashboard</h3>
    <p>Awash Bank System</p>
  </div>
  
  <a href="manager_dashboard.php" class="active">
    <i class="fas fa-home"></i> Dashboard
  </a>
  <a href="manager_verify_payment.php">
    <i class="fas fa-check-circle"></i> Verify Payments
  </a>
  <a href="manager_verify_register.php">
    <i class="fas fa-user-check"></i> Verify Students
  </a>
  <a href="report.php">
    <i class="fas fa-chart-bar"></i> Reports & Analytics
  </a>
  <a href="view.php">
    <i class="fas fa-eye"></i> View Information
  </a>
  <a href="reset.php">
    <i class="fas fa-key"></i> Reset Password
  </a>
  <a href="update.php">
    <i class="fas fa-edit"></i> Update School
  </a>
</div>

<!-- MAIN CONTENT -->
<div class="main-content" id="main-content">
  <!-- Dashboard Header -->
  <div class="dashboard-header">
    <h1>Welcome back, <?php echo htmlspecialchars($manager_name); ?>! <span class="real-time-badge">Live</span></h1>
    <p>Here's what's happening with your school fee management system today.</p>
  </div>

  <!-- Stats Overview -->
  <div class="stats-grid">
    <div class="stat-card total">
      <div class="stat-icon">
        <i class="fas fa-money-bill-wave"></i>
      </div>
      <div class="stat-number"><?php echo $total_payments; ?></div>
      <div class="stat-label">Total Payments</div>
      <div class="amount-display">ETB <?php echo number_format($total_amount, 2); ?></div>
    </div>
    
    <div class="stat-card pending">
      <div class="stat-icon">
        <i class="fas fa-clock"></i>
      </div>
      <div class="stat-number"><?php echo $pending_payments; ?></div>
      <div class="stat-label">Pending Payments</div>
      <div class="stat-change <?php echo $pending_payments > 0 ? 'negative' : 'positive'; ?>">
        <i class="fas fa-<?php echo $pending_payments > 0 ? 'exclamation' : 'check'; ?>-circle"></i>
        <?php echo $pending_payments > 0 ? 'Action Required' : 'All Clear'; ?>
      </div>
    </div>
    
    <div class="stat-card approved">
      <div class="stat-icon">
        <i class="fas fa-check-circle"></i>
      </div>
      <div class="stat-number"><?php echo $approved_payments; ?></div>
      <div class="stat-label">Approved Payments</div>
      <div class="stat-change positive">
        <i class="fas fa-chart-line"></i> Processed
      </div>
    </div>
    
    <div class="stat-card students">
      <div class="stat-icon">
        <i class="fas fa-users"></i>
      </div>
      <div class="stat-number"><?php echo $total_students; ?></div>
      <div class="stat-label">Total Students</div>
      <div class="stat-change info">
        <i class="fas fa-user-check"></i> <?php echo $verified_students; ?> Verified
      </div>
    </div>
  </div>

  <!-- Quick Actions -->
  <h2 class="section-title">
    <i class="fas fa-bolt"></i> Quick Actions
  </h2>
  
  <div class="actions-grid">
    <a href="manager_verify_payment.php" class="action-card">
      <div class="action-icon">
        <i class="fas fa-check-double"></i>
      </div>
      <div class="action-title">Verify Payments</div>
      <div class="action-desc">Review and approve pending payment transactions from students and branches.</div>
      <?php if ($pending_payments > 0): ?>
        <div class="action-badge"><?php echo $pending_payments; ?> Pending</div>
      <?php endif; ?>
    </a>
    
    <a href="manager_verify_register.php" class="action-card">
      <div class="action-icon">
        <i class="fas fa-user-check"></i>
      </div>
      <div class="action-title">Verify Students</div>
      <div class="action-desc">Review and approve student registrations from branch offices.</div>
      <?php if ($pending_students > 0): ?>
        <div class="action-badge"><?php echo $pending_students; ?> Pending</div>
      <?php endif; ?>
    </a>
    
    <a href="report.php" class="action-card">
      <div class="action-icon">
        <i class="fas fa-chart-pie"></i>
      </div>
      <div class="action-title">Generate Reports</div>
      <div class="action-desc">Create comprehensive reports for payments, students, and branch activities.</div>
    </a>
    
    <a href="view.php" class="action-card">
      <div class="action-icon">
        <i class="fas fa-database"></i>
      </div>
      <div class="action-title">View Information</div>
      <div class="action-desc">Access student records, payment history, and branch registration data.</div>
    </a>
  </div>

  <!-- Recent Activity & System Overview -->
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
    <!-- Recent Activity -->
    <div class="activity-section">
      <h2 class="section-title" style="margin: 0 0 20px 0;">
        <i class="fas fa-history"></i> Recent Activity
      </h2>
      
      <div class="activity-list">
        <?php if (!empty($recent_activities)): ?>
          <?php foreach($recent_activities as $activity): ?>
            <div class="activity-item">
              <div class="activity-icon">
                <i class="fas fa-<?php echo $activity['type'] === 'payment' ? 'money-bill-wave' : 'user-check'; ?>"></i>
              </div>
              <div class="activity-content">
                <div class="activity-title"><?php echo htmlspecialchars($activity['action']); ?></div>
                <div class="activity-desc"><?php echo htmlspecialchars($activity['full_name']); ?></div>
                <div class="activity-time"><?php echo date('M j, Y g:i A', strtotime($activity['date'])); ?></div>
              </div>
              <div class="activity-badge success">Done</div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-info-circle"></i>
            </div>
            <div class="activity-content">
              <div class="activity-title">No Recent Activity</div>
              <div class="activity-desc">Your recent activities will appear here</div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- System Overview -->
    <div class="activity-section">
      <h2 class="section-title" style="margin: 0 0 20px 0;">
        <i class="fas fa-chart-bar"></i> System Overview
      </h2>
      
      <div class="events-grid" style="grid-template-columns: 1fr; gap: 15px;">
        <div class="event-card">
          <div class="event-header">
            <div class="event-date">Today • <?php echo date('g:i A'); ?></div>
            <div class="event-title">Performance Summary</div>
          </div>
          <div class="event-body">
            <div class="event-desc">
              <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                <div>
                  <strong>Payments:</strong><br>
                  <span style="color: var(--success);">✓ <?php echo $approved_payments; ?> Approved</span><br>
                  <span style="color: var(--warning);">⏳ <?php echo $pending_payments; ?> Pending</span>
                </div>
                <div>
                  <strong>Students:</strong><br>
                  <span style="color: var(--success);">✓ <?php echo $verified_students; ?> Verified</span><br>
                  <span style="color: var(--warning);">⏳ <?php echo $pending_students; ?> Pending</span>
                </div>
              </div>
              Total Amount Processed: <strong>ETB <?php echo number_format($total_amount, 2); ?></strong>
            </div>
            <div class="event-meta">
              <span><i class="fas fa-sync-alt"></i> Auto-updating</span>
              <span><i class="fas fa-shield-alt"></i> Secure</span>
            </div>
          </div>
        </div>
        
        <div class="event-card">
          <div class="event-header">
            <div class="event-date">System • Status</div>
            <div class="event-title">Quick Stats</div>
          </div>
          <div class="event-body">
            <div class="event-desc">
              <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span>Payment Completion:</span>
                <span><strong><?php echo $total_payments > 0 ? round(($approved_payments / $total_payments) * 100) : 0; ?>%</strong></span>
              </div>
              <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span>Student Verification:</span>
                <span><strong><?php echo $total_students > 0 ? round(($verified_students / $total_students) * 100) : 0; ?>%</strong></span>
              </div>
              <div style="display: flex; justify-content: space-between;">
                <span>Pending Actions:</span>
                <span><strong><?php echo $pending_payments + $pending_students; ?></strong></span>
              </div>
            </div>
            <div class="event-meta">
              <span><i class="fas fa-tachometer-alt"></i> Performance</span>
              <span><i class="fas fa-chart-line"></i> Metrics</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- SCRIPT -->
<script>
function toggleSidebar() {
  document.getElementById("sidebar").classList.toggle("active");
  document.getElementById("main-content").classList.toggle("content-shift");
}

// Auto-refresh dashboard every 30 seconds
setTimeout(function() {
  window.location.reload();
}, 30000);

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
  const sidebar = document.getElementById('sidebar');
  const menuBtn = document.querySelector('.menu-btn');
  
  if (window.innerWidth <= 768 && sidebar.classList.contains('active')) {
    if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
      sidebar.classList.remove('active');
      document.getElementById('main-content').classList.remove('content-shift');
    }
  }
});

// Add some interactive animations
document.addEventListener('DOMContentLoaded', function() {
  // Animate stats cards on load
  const statCards = document.querySelectorAll('.stat-card');
  statCards.forEach((card, index) => {
    card.style.animationDelay = `${index * 0.1}s`;
    card.classList.add('fade-in');
  });
  
  // Add hover effects to action cards
  const actionCards = document.querySelectorAll('.action-card');
  actionCards.forEach(card => {
    card.addEventListener('mouseenter', function() {
      this.style.transform = 'translateY(-8px)';
    });
    
    card.addEventListener('mouseleave', function() {
      this.style.transform = 'translateY(0)';
    });
  });

  // Real-time update indicator
  const realTimeBadge = document.querySelector('.real-time-badge');
  if (realTimeBadge) {
    setInterval(() => {
      realTimeBadge.style.animation = 'none';
      setTimeout(() => {
        realTimeBadge.style.animation = 'pulse 2s infinite';
      }, 10);
    }, 5000);
  }
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
  // Ctrl + 1: Dashboard
  if (e.ctrlKey && e.key === '1') {
    e.preventDefault();
    window.location.href = 'manager_dashboard.php';
  }
  // Ctrl + 2: Verify Payments
  if (e.ctrlKey && e.key === '2') {
    e.preventDefault();
    window.location.href = 'manager_verify_payment.php';
  }
  // Ctrl + 3: Verify Students
  if (e.ctrlKey && e.key === '3') {
    e.preventDefault();
    window.location.href = 'manager_verify_register.php';
  }
});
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
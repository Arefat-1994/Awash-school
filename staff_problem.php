<?php
session_start();
include('config.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: shared_login.php");
    exit();
}

// Fix for user_id - get it from session or find from users table
if (!isset($_SESSION['user_id'])) {
    $username = $_SESSION['username'];
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND role = 'staff'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['id'];
        $staff_id = $user['id'];
    } else {
        // If still not found, use username as identifier
        $_SESSION['user_id'] = 0;
        $staff_id = 0;
    }
} else {
    $staff_id = $_SESSION['user_id'];
}

$staff_name = $_SESSION['username'];

// Get staff's reported problems - FIXED QUERY (using users table)
$problems_query = "SELECT p.*, u.username as admin_name 
                   FROM problems p 
                   LEFT JOIN users u ON p.admin_id = u.id 
                   WHERE p.staff_id = ? 
                   ORDER BY created_at DESC";
$stmt = $conn->prepare($problems_query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$problems_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Problem Reports - Staff Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* ======== GLOBAL ======== */
:root {
  --primary-color: #005baa;
  --primary-dark: #003e7e;
  --secondary-color: #28a745;
  --accent-color: #ff6b35;
  --light-color: #f8f9fa;
  --dark-color: #343a40;
  --success-color: #28a745;
  --warning-color: #ffc107;
  --danger-color: #dc3545;
  --info-color: #17a2b8;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: "Segoe UI", Arial, sans-serif;
  background: linear-gradient(135deg, #f3f6f9 0%, #e9ecef 100%);
  margin: 0;
  padding: 0;
  min-height: 100vh;
  color: #333;
}

/* ======== TOPBAR ======== */
.topbar {
  background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
  color: white;
  padding: 15px 25px;
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: space-between;
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.topbar-left {
  display: flex;
  align-items: center;
  gap: 15px;
}

.logo-container {
  display: flex;
  align-items: center;
  gap: 10px;
}

.logo-container img {
  width: 35px;
  height: 35px;
  border-radius: 50%;
  background: white;
  padding: 5px;
}

.menu-btn {
  font-size: 22px;
  cursor: pointer;
  background: rgba(255,255,255,0.2);
  border: none;
  color: white;
  padding: 8px 12px;
  border-radius: 8px;
  transition: all 0.3s ease;
}

.menu-btn:hover {
  background: rgba(255,255,255,0.3);
  transform: scale(1.05);
}

.top-welcome {
  font-size: 16px;
  font-weight: 500;
}

.top-welcome a {
  color: #ffd700;
  text-decoration: none;
  margin-left: 15px;
  padding: 6px 12px;
  background: rgba(255,255,255,0.2);
  border-radius: 6px;
  transition: all 0.3s ease;
}

.top-welcome a:hover {
  background: rgba(255,255,255,0.3);
  transform: translateY(-2px);
}

/* ======== SIDEBAR ======== */
.sidebar {
  position: fixed;
  top: 0;
  left: -280px;
  width: 280px;
  height: 100%;
  background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
  color: white;
  transition: 0.4s ease;
  padding-top: 80px;
  z-index: 999;
  overflow-y: auto;
  box-shadow: 5px 0 15px rgba(0,0,0,0.1);
}

.sidebar.active {
  left: 0;
}

.sidebar-header {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  padding: 20px;
  background: rgba(0,0,0,0.2);
  display: flex;
  align-items: center;
  gap: 10px;
}

.sidebar-header img {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: white;
  padding: 3px;
}

.sidebar a {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 25px;
  color: white;
  text-decoration: none;
  transition: all 0.3s ease;
  font-size: 15px;
  border-left: 4px solid transparent;
}

.sidebar a:hover {
  background: rgba(255,255,255,0.1);
  border-left-color: #ffd700;
  padding-left: 30px;
}

.sidebar a.active {
  background: rgba(255,255,255,0.15);
  border-left-color: #ffd700;
}

.sidebar a i {
  width: 20px;
  text-align: center;
  font-size: 18px;
}

.sidebar .close-btn {
  position: absolute;
  top: 20px;
  right: 20px;
  font-size: 24px;
  color: white;
  background: rgba(255,255,255,0.2);
  border: none;
  border-radius: 50%;
  width: 40px;
  height: 40px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.sidebar .close-btn:hover {
  background: rgba(255,255,255,0.3);
  transform: rotate(90deg);
}

/* ======== MAIN CONTENT ======== */
.main-content {
  margin-top: 80px;
  padding: 30px;
  transition: margin-left 0.3s ease;
}

.content-shift {
  margin-left: 280px;
}

.welcome-section {
  text-align: center;
  margin-bottom: 40px;
  padding: 30px;
  background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
  border-radius: 15px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
  border: 1px solid rgba(255,255,255,0.8);
}

.welcome-section h1 {
  color: var(--primary-color);
  margin-bottom: 15px;
  font-size: 2.5rem;
  font-weight: 700;
}

.welcome-section p {
  color: #666;
  font-size: 1.2rem;
  max-width: 600px;
  margin: 0 auto;
}

/* Problem Cards Styling */
.problem-card {
  background: white;
  border-radius: 12px;
  padding: 25px;
  margin-bottom: 20px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  transition: all 0.3s ease;
  border-left: 5px solid var(--primary-color);
}

.problem-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.priority-urgent { border-left-color: #dc3545; background: #fff5f5; }
.priority-high { border-left-color: #fd7e14; background: #fff9f0; }
.priority-medium { border-left-color: #ffc107; background: #fffef0; }
.priority-low { border-left-color: #28a745; background: #f8fff8; }

.status-badge {
  padding: 6px 15px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
}

.status-pending { background: #fff3cd; color: #856404; }
.status-in_progress { background: #cce7ff; color: #004085; }
.status-resolved { background: #d4edda; color: #155724; }

.btn-primary {
  background: var(--primary-color);
  color: white;
  padding: 10px 20px;
  border: none;
  border-radius: 6px;
  text-decoration: none;
  display: inline-block;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-primary:hover {
  background: var(--primary-dark);
  transform: translateY(-2px);
  text-decoration: none;
  color: white;
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #666;
}

.empty-state-icon {
  font-size: 64px;
  margin-bottom: 20px;
  opacity: 0.5;
}

/* ======== RESPONSIVE DESIGN ======== */
@media (max-width: 768px) {
  .sidebar {
    width: 100%;
    left: -100%;
  }

  .sidebar.active {
    left: 0;
  }

  .main-content {
    margin-left: 0 !important;
    padding: 20px 15px;
  }

  .menu-btn {
    font-size: 20px;
    padding: 8px;
  }

  .topbar {
    padding: 12px 15px;
  }

  .welcome-section h1 {
    font-size: 2rem;
  }

  .welcome-section p {
    font-size: 1rem;
  }

  .problem-card {
    padding: 20px;
  }
}

@media (max-width: 480px) {
  .topbar {
    flex-direction: column;
    gap: 10px;
    padding: 10px;
  }

  .topbar-left {
    width: 100%;
    justify-content: space-between;
  }

  .welcome-section {
    padding: 20px 15px;
  }

  .welcome-section h1 {
    font-size: 1.8rem;
  }
}
</style>
</head>
<body>

<!-- ======== TOPBAR ======== -->
<div class="topbar">
  <div class="topbar-left">
    <div class="logo-container">
      <img src="logo awash.png" alt="Awash Bank Logo">
      <span style="font-weight: 600;">Awash Bank Staff Portal</span>
    </div>
    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
  </div>
  <div class="top-welcome">
    Welcome, <?php echo htmlspecialchars($staff_name); ?> (Staff)
    <a href="shared_login.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</div>

<!-- ======== SIDEBAR ======== -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <img src="logo awash.png" alt="Awash Bank Logo">
    <span style="font-weight: 600;">Staff Menu</span>
  </div>
  <button class="close-btn" onclick="toggleSidebar()">×</button>
  
  <a href="staff_dashboard.php"><i class="fas fa-home"></i> Dashboard Home</a>
  <a href="record_payment.php"><i class="fas fa-money-bill-wave"></i> Branch Payments</a>
  <a href="verify_student.php"><i class="fas fa-search"></i> Student Verification</a>
  <a href="pending_to_manager.php"><i class="fas fa-paper-plane"></i> Forward Transactions</a>
  <a href="branch_register.php"><i class="fas fa-user-plus"></i> Branch Registration</a>
  <a href="teller_deposit.php"><i class="fas fa-cash-register"></i> Teller Deposit</a>
  <a href="staff_problems.php" class="active"><i class="fas fa-life-ring"></i> My Problem Reports</a>
</div>

<!-- ======== MAIN CONTENT ======== -->
<div class="main-content" id="main-content">
  <!-- Welcome Section -->
  <div class="welcome-section">
    <h1>My Problem Reports</h1>
    <p>Track the status of your reported technical issues and view admin responses</p>
  </div>

  <?php if ($problems_result && $problems_result->num_rows > 0): ?>
    <?php while($problem = $problems_result->fetch_assoc()): ?>
      <div class="problem-card priority-<?= $problem['priority'] ?>">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
          <div style="flex: 1;">
            <h3 style="margin: 0 0 10px 0; color: var(--primary-color);">
              #<?= $problem['id'] ?>: <?= htmlspecialchars($problem['title']) ?>
            </h3>
            <div style="display: flex; gap: 20px; flex-wrap: wrap; font-size: 14px;">
              <span><strong>Type:</strong> <?= ucfirst($problem['problem_type']) ?></span>
              <span><strong>Priority:</strong> 
                <span style="color: 
                  <?= $problem['priority'] == 'urgent' ? '#dc3545' : 
                     ($problem['priority'] == 'high' ? '#fd7e14' : 
                     ($problem['priority'] == 'medium' ? '#ffc107' : '#28a745')) ?>; font-weight: 600;">
                  <?= ucfirst($problem['priority']) ?>
                </span>
              </span>
              <span><strong>Branch:</strong> <?= htmlspecialchars($problem['branch_name']) ?></span>
              <span><strong>Reported:</strong> <?= date('M j, Y g:i A', strtotime($problem['created_at'])) ?></span>
              <?php if ($problem['resolved_at']): ?>
                <span><strong>Resolved:</strong> <?= date('M j, Y g:i A', strtotime($problem['resolved_at'])) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <span class="status-badge status-<?= $problem['status'] ?>">
            <?= str_replace('_', ' ', ucfirst($problem['status'])) ?>
          </span>
        </div>
        
        <div style="margin-bottom: 20px;">
          <strong style="color: var(--primary-color);">Your Description:</strong>
          <div style="margin: 10px 0; padding: 15px; background: #f8f9fa; border-radius: 8px; line-height: 1.6;">
            <?= nl2br(htmlspecialchars($problem['description'])) ?>
          </div>
        </div>
        
        <?php if ($problem['admin_response']): ?>
          <div style="padding: 15px; background: #e7f3ff; border-radius: 8px; border-left: 4px solid var(--info-color);">
            <strong style="color: var(--info-color);">
              Admin Response 
              <?php if ($problem['admin_name']): ?>
                (by <?= htmlspecialchars($problem['admin_name']) ?>)
              <?php endif; ?>
              :
            </strong>
            <div style="margin: 10px 0 0 0; line-height: 1.6;">
              <?= nl2br(htmlspecialchars($problem['admin_response'])) ?>
            </div>
            <?php if ($problem['updated_at'] && $problem['updated_at'] != $problem['created_at']): ?>
              <div style="margin-top: 10px; font-size: 12px; color: #666;">
                Last updated: <?= date('M j, Y g:i A', strtotime($problem['updated_at'])) ?>
              </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div style="padding: 15px; background: #fff3cd; border-radius: 8px; text-align: center;">
            <i class="fas fa-clock" style="margin-right: 8px;"></i>
            <strong>Waiting for admin response</strong>
            <p style="margin: 8px 0 0 0; font-size: 14px;">
              Your problem has been reported and is awaiting review by the admin team.
              You will be notified when there's an update.
            </p>
          </div>
        <?php endif; ?>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="empty-state">
      <div class="empty-state-icon">
        <i class="fas fa-inbox"></i>
      </div>
      <h3>No Problems Reported Yet</h3>
      <p>You haven't reported any technical issues yet.</p>
      <a href="staff_dashboard.php" class="btn-primary" style="margin-top: 20px;">
        <i class="fas fa-plus-circle"></i> Report a New Problem
      </a>
    </div>
  <?php endif; ?>
</div>

<!-- ======== SCRIPT ======== -->
<script>
function toggleSidebar() {
  const sidebar = document.getElementById("sidebar");
  const content = document.getElementById("main-content");
  sidebar.classList.toggle("active");
  content.classList.toggle("content-shift");
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
  const sidebar = document.getElementById('sidebar');
  const menuBtn = document.querySelector('.menu-btn');
  
  if (window.innerWidth <= 768 && sidebar.classList.contains('active')) {
    if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
      toggleSidebar();
    }
  }
});

// Auto-hide sidebar on mobile when a link is clicked
document.querySelectorAll('.sidebar a').forEach(link => {
  link.addEventListener('click', () => {
    if (window.innerWidth <= 768) {
      toggleSidebar();
    }
  });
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
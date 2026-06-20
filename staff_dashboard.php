<?php
// staff_dashboard.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: shared_login.php");
    exit();
}
$staff_name = $_SESSION['username'] ?? 'Staff';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard - Awash Bank</title>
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
  backdrop-filter: blur(10px);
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

/* ======== GRID LAYOUT ======== */
.dashboard-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 25px;
  margin-bottom: 40px;
}

.grid-card {
  background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
  border-radius: 15px;
  padding: 30px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
  border: 1px solid rgba(255,255,255,0.8);
  transition: all 0.3s ease;
  text-decoration: none;
  color: inherit;
  position: relative;
  overflow: hidden;
}

.grid-card::before {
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

.grid-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 15px 35px rgba(0,0,0,0.15);
  text-decoration: none;
  color: inherit;
}

.grid-card:hover::before {
  transform: scaleX(1);
}

.card-icon {
  font-size: 48px;
  margin-bottom: 20px;
  display: block;
  text-align: center;
}

.card-title {
  font-size: 20px;
  font-weight: 600;
  color: var(--dark-color);
  margin-bottom: 15px;
  text-align: center;
}

.card-description {
  color: #666;
  font-size: 14px;
  line-height: 1.6;
  text-align: center;
}

/* ======== PROBLEM REPORTING SECTION ======== */
.problem-report {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border-radius: 15px;
  padding: 30px;
  margin-bottom: 40px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
  position: relative;
  overflow: hidden;
}

.problem-report::before {
  content: '';
  position: absolute;
  top: -50%;
  right: -50%;
  width: 100%;
  height: 200%;
  background: rgba(255,255,255,0.1);
  transform: rotate(45deg);
}

.problem-report-content {
  position: relative;
  z-index: 1;
}

.problem-report h3 {
  font-size: 24px;
  margin-bottom: 15px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.problem-report p {
  margin-bottom: 20px;
  font-size: 16px;
  opacity: 0.9;
}

.problem-form {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-label {
  font-weight: 600;
  font-size: 14px;
}

.form-control {
  padding: 12px 15px;
  border: 1px solid rgba(255,255,255,0.3);
  border-radius: 8px;
  background: rgba(255,255,255,0.1);
  color: white;
  font-size: 14px;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
}

.form-control::placeholder {
  color: rgba(255,255,255,0.7);
}

.form-control:focus {
  outline: none;
  border-color: rgba(255,255,255,0.6);
  background: rgba(255,255,255,0.15);
}

textarea.form-control {
  min-height: 120px;
  resize: vertical;
  font-family: inherit;
}

.submit-btn {
  background: rgba(255,255,255,0.2);
  color: white;
  border: 2px solid rgba(255,255,255,0.3);
  padding: 12px 25px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 16px;
  font-weight: 600;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
  align-self: flex-start;
}

.submit-btn:hover {
  background: rgba(255,255,255,0.3);
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.submit-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

/* ======== STATS SECTION ======== */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 40px;
}

.stat-card {
  background: white;
  border-radius: 12px;
  padding: 25px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.08);
  text-align: center;
  border-left: 5px solid var(--primary-color);
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.stat-number {
  font-size: 32px;
  font-weight: 700;
  color: var(--primary-color);
  margin-bottom: 8px;
}

.stat-label {
  color: #666;
  font-size: 14px;
  font-weight: 600;
}

/* ======== RESPONSIVE DESIGN ======== */
@media (max-width: 1200px) {
  .dashboard-grid {
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  }
}

@media (max-width: 768px) {
  .sidebar {
    width: 100%;
    left: -100%;
    background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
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

  .dashboard-grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }

  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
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

  .grid-card {
    padding: 20px;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .problem-report {
    padding: 20px;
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
  <a href="staff_problems.php"><i class="fas fa-life-ring"></i> My Problem Reports</a>
</div>

<!-- ======== MAIN CONTENT ======== -->
<div class="main-content" id="main-content">
  <!-- Welcome Section -->
  <div class="welcome-section">
    <h1>Staff Dashboard</h1>
    <p>Manage branch operations, process payments, and assist customers efficiently</p>
  </div>

  <!-- Quick Stats -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-number">24</div>
      <div class="stat-label">Today's Transactions</div>
    </div>
    <div class="stat-card">
      <div class="stat-number">156</div>
      <div class="stat-label">Weekly Payments</div>
    </div>
    <div class="stat-card">
      <div class="stat-number">12</div>
      <div class="stat-label">Pending Approvals</div>
    </div>
    <div class="stat-card">
      <div class="stat-number">98%</div>
      <div class="stat-label">Success Rate</div>
    </div>
  </div>

  <!-- Grid Layout for Quick Actions -->
  <div class="dashboard-grid">
    <a href="record_payment.php" class="grid-card">
      <span class="card-icon">💰</span>
      <div class="card-title">Record Payments</div>
      <div class="card-description">Process new branch payments and fee collections from students and parents</div>
    </a>
    
    <a href="verify_student.php" class="grid-card">
      <span class="card-icon">🔍</span>
      <div class="card-title">Verify Students</div>
      <div class="card-description">Check student information, validate documents, and update records</div>
    </a>
    
    <a href="pending_to_manager.php" class="grid-card">
      <span class="card-icon">🕒</span>
      <div class="card-title">Forward Transactions</div>
      <div class="card-description">Send pending transactions to manager for review and approval</div>
    </a>
    
    <a href="branch_register.php" class="grid-card">
      <span class="card-icon">📝</span>
      <div class="card-title">Branch Registration</div>
      <div class="card-description">Register new students directly at the branch with complete documentation</div>
    </a>
    
    <a href="teller_deposit.php" class="grid-card">
      <span class="card-icon">🏦</span>
      <div class="card-title">Teller Deposit</div>
      <div class="card-description">Process cash deposits, manage teller operations, and handle daily transactions</div>
    </a>
  </div>

  <!-- Problem Reporting Section -->
<div class="problem-report">
    <div class="problem-report-content">
        <h3><i class="fas fa-exclamation-circle"></i> Report a Technical Problem</h3>
        <p>Report hardware, software, system, or other technical issues. Our admin team will respond within 24 hours.</p>
        
        <form class="problem-form" id="problemForm" method="POST" action="submit_problem.php">
            <div class="form-group">
                <label class="form-label">Your Name</label>
                <input type="text" class="form-control" name="staff_name" value="<?php echo htmlspecialchars($staff_name); ?>" readonly>
            </div>
            
            <div class="form-group">
                <label class="form-label">Branch/Department</label>
                <select class="form-control" name="branch_name" required>
                    <option value="">Select your branch</option>
                    <option value="Addis Ababa Main">Addis Ababa Main Branch</option>
                    <option value="Merkato">Merkato Branch</option>
                    <option value="Bole">Bole Branch</option>
                    <option value="Mexico">Mexico Branch</option>
                    <option value="Piassa">Piassa Branch</option>
                    <option value="Dire Dawa">Dire Dawa Branch</option>
                    <option value="Hawassa">Hawassa Branch</option>
                    <option value="Bahir Dar">Bahir Dar Branch</option>
                    <option value="Mekelle">Mekelle Branch</option>
                    <option value="Other">Other Branch</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Problem Type</label>
                <select class="form-control" name="problem_type" id="problemType" required onchange="showProblemSubtypes()">
                    <option value="">Select problem type</option>
                    <option value="hardware">Hardware Issue</option>
                    <option value="software">Software Problem</option>
                    <option value="system">System Error</option>
                    <option value="network">Network Problem</option>
                    <option value="payment">Payment System Issue</option>
                    <option value="other">Other Problem</option>
                </select>
            </div>
            
            <div class="form-group" id="subtypeGroup" style="display: none;">
                <label class="form-label">Specific Issue</label>
                <select class="form-control" name="problem_subtype" id="problemSubtype">
                    <!-- Options will be populated by JavaScript -->
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Problem Title</label>
                <input type="text" class="form-control" name="problem_title" placeholder="Brief title of the problem..." required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Priority Level</label>
                <select class="form-control" name="priority" required>
                    <option value="low">Low - Minor inconvenience</option>
                    <option value="medium" selected>Medium - Affects workflow</option>
                    <option value="high">High - Critical function impaired</option>
                    <option value="urgent">Urgent - System down</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Detailed Description</label>
                <textarea class="form-control" name="description" placeholder="Please describe the problem in detail, including steps to reproduce, error messages, and when it started..." required rows="5"></textarea>
            </div>
            
            <button type="submit" class="submit-btn" id="submitBtn">
                <i class="fas fa-paper-plane"></i> Submit Problem Report
            </button>
        </form>
    </div>
</div>
</div>

<!-- ======== SCRIPT ======== -->
<script>
function toggleSidebar() {
  const sidebar = document.getElementById("sidebar");
  const content = document.getElementById("main-content");
  sidebar.classList.toggle("active");
  content.classList.toggle("content-shift");
}

// Problem reporting form
document.getElementById('problemForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  const submitBtn = document.getElementById('submitBtn');
  const originalText = submitBtn.innerHTML;
  
  // Get form values
  const branch = document.getElementById('branchSelect').value;
  const problemType = document.getElementById('problemType').value;
  const description = document.getElementById('problemDescription').value;
  
  if (!branch || !problemType || !description) {
    alert('Please fill in all fields before submitting.');
    return;
  }
  
  // Show loading state
  submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
  submitBtn.disabled = true;
  
  // Simulate API call
  setTimeout(() => {
    // Success message
    alert('✅ Your problem report has been sent to the administrator! You will receive a response within 24 hours.');
    
    // Reset form
    document.getElementById('problemForm').reset();
    
    // Reset button
    submitBtn.innerHTML = originalText;
    submitBtn.disabled = false;
  }, 2000);
});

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
// Problem subtypes configuration
const problemSubtypes = {
    hardware: [
        'Printer not working',
        'Computer not starting',
        'Keyboard/mouse issue',
        'Monitor problem',
        'Network cable issue',
        'Power supply problem',
        'Other hardware'
    ],
    software: [
        'Application crashing',
        'Slow performance',
        'Installation issue',
        'Update problem',
        'Compatibility issue',
        'Other software'
    ],
    system: [
        'Login problem',
        'Access denied',
        'Data not saving',
        'System freezing',
        'Error messages',
        'Other system issue'
    ],
    network: [
        'No internet connection',
        'Slow network',
        'WiFi problem',
        'Server unavailable',
        'VPN issue',
        'Other network'
    ],
    payment: [
        'Payment not processing',
        'Transaction failed',
        'Receipt not generating',
        'Balance incorrect',
        'Other payment issue'
    ],
    other: [
        'Training needed',
        'Documentation request',
        'Feature suggestion',
        'Other issue'
    ]
};

function showProblemSubtypes() {
    const problemType = document.getElementById('problemType').value;
    const subtypeGroup = document.getElementById('subtypeGroup');
    const problemSubtype = document.getElementById('problemSubtype');
    
    if (problemType && problemSubtypes[problemType]) {
        // Clear existing options
        problemSubtype.innerHTML = '<option value="">Select specific issue</option>';
        
        // Add new options
        problemSubtypes[problemType].forEach(subtype => {
            const option = document.createElement('option');
            option.value = subtype;
            option.textContent = subtype;
            problemSubtype.appendChild(option);
        });
        
        subtypeGroup.style.display = 'block';
    } else {
        subtypeGroup.style.display = 'none';
    }
}

// Enhanced form submission with validation
document.getElementById('problemForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    
    // Show loading state
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    submitBtn.disabled = true;
    
    // Submit form via AJAX
    const formData = new FormData(this);
    
    fetch('submit_problem.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Show success message
        alert('✅ Problem reported successfully! Your ticket has been logged and will be addressed within 24 hours.');
        
        // Reset form
        this.reset();
        document.getElementById('subtypeGroup').style.display = 'none';
        
        // Redirect to problems page
        setTimeout(() => {
            window.location.href = 'staff_problems.php';
        }, 2000);
    })
    .catch(error => {
        alert('❌ Error submitting problem. Please try again.');
        console.error('Error:', error);
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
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
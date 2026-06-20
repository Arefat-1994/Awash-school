<?php
// admin_sidebar.php
// Include this file on admin pages with: include 'admin_sidebar.php';
session_start();
$admin_name = $_SESSION['admin'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - Awash Bank School Fees</title>
<style>
/* ======== GLOBAL ======== */
:root {
  --primary-color: #005baa;
  --primary-dark: #003e7e;
  --primary-light: #e6f0fa;
  --secondary-color: #003366;
  --text-color: #333;
  --light-text: #fff;
  --success-color: #28a745;
  --danger-color: #dc3545;
  --warning-color: #ffc107;
  --border-color: #ddd;
  --shadow: 0 2px 10px rgba(0,0,0,0.1);
  --transition: all 0.3s ease;
}

* {
  box-sizing: border-box;
}

body {
  font-family: "Segoe UI", Arial, sans-serif;
  background-color: #f3f6f9;
  margin: 0;
  padding: 0;
  color: var(--text-color);
  line-height: 1.6;
}

/* ======== TOPBAR ======== */
.topbar {
  background: var(--primary-color);
  color: var(--light-text);
  padding: 12px 20px;
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: space-between;
  box-shadow: var(--shadow);
  height: 60px;
}

.menu-btn {
  font-size: 20px;
  cursor: pointer;
  background: none;
  border: none;
  color: var(--light-text);
  padding: 6px;
  border-radius: 4px;
  transition: var(--transition);
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 40px;
  min-height: 40px;
}

.menu-btn:hover {
  background-color: rgba(255, 255, 255, 0.1);
}

.top-welcome {
  font-size: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.top-welcome a {
  color: #ffd700;
  text-decoration: none;
  padding: 6px 10px;
  border-radius: 4px;
  transition: var(--transition);
  font-size: 13px;
}

.top-welcome a:hover {
  background-color: rgba(255, 255, 255, 0.1);
}

/* ======== COMPACT SIDEBAR ======== */
.sidebar {
  position: fixed;
  top: 0;
  left: -220px;
  width: 220px;
  height: 100%;
  background-color: var(--primary-color);
  color: var(--light-text);
  transition: var(--transition);
  padding-top: 60px;
  z-index: 999;
  overflow-y: auto;
  box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

.sidebar.active {
  left: 0;
}

.sidebar a {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 15px;
  color: var(--light-text);
  text-decoration: none;
  transition: var(--transition);
  font-size: 14px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  min-height: 42px;
}

.sidebar a:hover {
  background-color: var(--primary-dark);
  padding-left: 18px;
}

.sidebar .close-btn {
  position: absolute;
  top: 12px;
  right: 15px;
  font-size: 22px;
  color: var(--light-text);
  background: none;
  border: none;
  cursor: pointer;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 4px;
  transition: var(--transition);
}

.sidebar .close-btn:hover {
  background-color: rgba(255, 255, 255, 0.1);
}

/* Overlay for mobile */
.overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 998;
  display: none;
}

.overlay.active {
  display: block;
}

/* ======== MAIN CONTENT ======== */
.main-content {
  margin-top: 60px;
  padding: 20px;
  transition: var(--transition);
  min-height: calc(100vh - 60px);
}

/* When sidebar active */
.content-shift {
  margin-left: 220px;
}

/* ======== TABLE STYLE ======== */
.table-container {
  overflow-x: auto;
  margin-top: 20px;
  border-radius: 8px;
  box-shadow: var(--shadow);
}

table {
  border-collapse: collapse;
  width: 100%;
  background: white;
  min-width: 600px;
}

th, td {
  padding: 10px 12px;
  border: 1px solid var(--border-color);
  text-align: center;
  font-size: 14px;
}

th {
  background-color: var(--secondary-color);
  color: white;
  position: sticky;
  top: 0;
}

tr:nth-child(even) {
  background-color: #f9f9f9;
}

tr:hover {
  background-color: var(--primary-light);
}

.approved { color: var(--success-color); font-weight: bold; }
.rejected { color: var(--danger-color); font-weight: bold; }
.pending { color: var(--warning-color); font-weight: bold; }

.btn {
  padding: 6px 12px;
  border: none;
  border-radius: 4px;
  color: white;
  cursor: pointer;
  font-weight: bold;
  margin: 2px;
  transition: var(--transition);
  font-size: 13px;
  min-height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.btn:hover {
  opacity: 0.9;
  transform: translateY(-1px);
}

.approve { background-color: var(--success-color); }
.reject { background-color: var(--danger-color); }

/* ======== RESPONSIVE DESIGN ======== */

/* Tablets and smaller desktops */
@media (max-width: 1024px) {
  .sidebar {
    width: 200px;
    left: -200px;
  }
  
  .content-shift {
    margin-left: 200px;
  }
  
  .main-content {
    padding: 15px;
  }
  
  .sidebar a {
    padding: 9px 12px;
    font-size: 13px;
    min-height: 40px;
  }
}

/* Mobile devices */
@media (max-width: 768px) {
  .sidebar {
    width: 85%;
    left: -85%;
    max-width: 280px;
  }

  .sidebar.active {
    left: 0;
  }

  .content-shift {
    margin-left: 0 !important;
  }

  .menu-btn {
    font-size: 18px;
  }

  .topbar {
    padding: 10px 15px;
    height: 56px;
  }
  
  .main-content {
    padding: 12px;
    margin-top: 56px;
  }
  
  th, td {
    padding: 8px 10px;
    font-size: 13px;
  }
  
  .btn {
    padding: 5px 10px;
    font-size: 12px;
    min-height: 30px;
  }
  
  .sidebar a {
    padding: 12px 15px;
    font-size: 14px;
    min-height: 44px;
  }
  
  .sidebar .close-btn {
    top: 10px;
    right: 12px;
    width: 32px;
    height: 32px;
    font-size: 20px;
  }
}

/* Small mobile devices */
@media (max-width: 480px) {
  .topbar {
    padding: 8px 12px;
    height: 52px;
  }
  
  .main-content {
    margin-top: 52px;
    padding: 10px;
  }
  
  .top-welcome {
    font-size: 13px;
    flex-direction: column;
    gap: 4px;
    align-items: flex-end;
  }
  
  .top-welcome a {
    font-size: 12px;
    padding: 4px 8px;
  }
  
  .menu-btn {
    min-width: 36px;
    min-height: 36px;
    padding: 4px;
    font-size: 16px;
  }
  
  th, td {
    padding: 6px 8px;
    font-size: 12px;
  }
  
  .btn {
    padding: 4px 8px;
    font-size: 11px;
    min-height: 28px;
  }
  
  .sidebar {
    width: 90%;
    left: -90%;
  }
  
  .sidebar a {
    padding: 10px 12px;
    font-size: 13px;
    min-height: 40px;
    gap: 8px;
  }
}

/* Large screens */
@media (min-width: 1200px) {
  .main-content {
    padding: 20px 25px;
  }
}

/* Print styles */
@media print {
  .topbar, .sidebar {
    display: none;
  }
  
  .main-content {
    margin: 0;
    padding: 0;
  }
}
</style>
</head>
<body>

<!-- ======== TOP BAR ======== -->
<div class="topbar">
  <button class="menu-btn" onclick="toggleSidebar()" aria-label="Toggle menu">☰</button>
  <div class="top-welcome">
    Welcome, <?php echo htmlspecialchars($admin_name); ?>
    <a href="shared_login.php">Logout</a>
  </div>
</div>

<!-- ======== COMPACT SIDEBAR ======== -->
<div class="sidebar" id="sidebar">
  <button class="close-btn" onclick="toggleSidebar()" aria-label="Close menu">×</button>
  <a href="admin_dashboard.php"><span>🏠</span> Home</a>
  <a href="view_information.php"><span>📖</span> View Information</a>
  <a href="approve_registration.php"><span>✅</span> Approve Regstration</a>
  <a href="approve_payments.php"><span>💰</span>  Verify Payments</a>
  <a href="generate_report.php"><span>📊</span>Generate Reports</a>
  <a href="update_school.php"><span>🏫</span> School Info</a>
  <a href="reset_password.php"><span>🔐</span>reset Password</a>
  <a href="manage_students.php"><span></span>Manage Students</a>
  <a href="manage_staff.php"><span></span>Manage Staff</a>
  
</div>

<!-- Overlay for mobile -->
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- ======== MAIN CONTENT ======== -->
<div class="main-content" id="main-content">
  <!-- Page-specific content will appear here -->
</div>

<!-- ======== SCRIPT ======== -->
<script>
function toggleSidebar() {
  const sidebar = document.getElementById("sidebar");
  const content = document.getElementById("main-content");
  const overlay = document.getElementById("overlay");
  
  sidebar.classList.toggle("active");
  content.classList.toggle("content-shift");
  overlay.classList.toggle("active");
  
  // Prevent body scroll when sidebar is open on mobile
  if (sidebar.classList.contains("active") && window.innerWidth <= 768) {
    document.body.style.overflow = "hidden";
  } else {
    document.body.style.overflow = "auto";
  }
}

// Close sidebar when clicking on a link (mobile)
document.querySelectorAll('.sidebar a').forEach(link => {
  link.addEventListener('click', () => {
    if (window.innerWidth <= 768) {
      toggleSidebar();
    }
  });
});

// Close sidebar when window is resized to desktop size
window.addEventListener('resize', () => {
  const sidebar = document.getElementById("sidebar");
  const content = document.getElementById("main-content");
  const overlay = document.getElementById("overlay");
  
  if (window.innerWidth > 768) {
    sidebar.classList.remove("active");
    content.classList.remove("content-shift");
    overlay.classList.remove("active");
    document.body.style.overflow = "auto";
  }
});
</script>

</body>
</html>
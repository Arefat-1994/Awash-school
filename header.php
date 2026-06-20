<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['student_id'])) { 
    header("Location: login.php"); 
    exit; 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Awash School Fee System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background: #f8f9fa; }
  .sidebar {
    height: 100%;
    width: 0;
    position: fixed;
    z-index: 1050;
    top: 0;
    left: 0;
    background-color: #0d6efd;
    overflow-x: hidden;
    transition: 0.4s;
    padding-top: 60px;
  }
  .sidebar a {
    padding: 12px 20px;
    text-decoration: none;
    font-size: 18px;
    color: #fff;
    display: block;
    transition: 0.3s;
  }
  .sidebar a:hover { background: #0b5ed7; }
  .sidebar .closebtn {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 30px;
  }
  .openbtn {
    font-size: 22px;
    cursor: pointer;
    background-color: #0d6efd;
    color: white;
    border: none;
    padding: 8px 15px;
  }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <!-- Left: Hamburger Menu -->
  <button class="openbtn" onclick="openNav()">☰</button>

  <!-- Middle: Title -->
  <a class="navbar-brand mx-3" href="dashboard.php">Awash School Fee</a>

  <!-- Right: Language + Logout -->
  <div class="ms-auto d-flex align-items-center">
    <div class="dropdown me-3">
      <a class="btn btn-light dropdown-toggle" href="#" id="langMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Language
      </a>
      <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="langMenu">
        <li><a class="dropdown-item" href="dashboard.php">English</a></li>
        <li><a class="dropdown-item" href="Amharic.php">Amharic</a></li>
        <li><a class="dropdown-item" href="oromifa.php">Oromifa</a></li>
      </ul>
    </div>
    <a class="btn btn-danger" href="logout.php">Logout</a>
  </div>
</nav>

<!-- Sidebar -->
<div id="mySidebar" class="sidebar">
  <a href="javascript:void(0)" class="closebtn text-white" onclick="closeNav()">×</a>
  <a href="dashboard.php">🏠 Home</a>
  <a href="deposit.php">💳 Deposit</a>
  <a href="payment.php">💳 Payment</a>
  <a href="receipt.php">🧾 Receipt</a>
  <a href="info.php">ℹ️ Info</a>
  <a href="contact.php">📖 Contact Us</a>
   <a href="student_news.php">📖 News</a>
    <a href="student_info.php">📖 About Me</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openNav() { document.getElementById("mySidebar").style.width = "250px"; }
function closeNav() { document.getElementById("mySidebar").style.width = "0"; }
</script>

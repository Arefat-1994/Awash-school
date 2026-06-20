<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        html { height: 100%; }
        body { 
            background: #f9f9f9; 
            margin: 0; 
            padding: 0; 
            transition: margin-left 0.3s;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .topbar {
            background: #005baa;
            color: white;
            padding: 15px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .topbar img {
            width: 50px;
        }
        .menu-btn { 
            font-size: 25px; 
            cursor: pointer; 
            float: left; 
            margin-right: 20px;
            color: white;
        }
        .top-welcome {
            float: right;
            margin-right: 20px;
        }
        .topbar .top-title {
            float: left;
            margin-left: 20px;
            margin-right: 20px;
        }
        .sidebar {
            width: 250px;
            background: #222;
            color: white;
            position: fixed;
            top: 60px; /* Below topbar */
            bottom: 0;
            left: -250px;
            transition: left 0.3s;
            padding-top: 20px;
            z-index: 999;
            overflow-y: auto;
        }
        .closebtn {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 24px;
            cursor: pointer;
            color: white;
            z-index: 1;
        }
        .sidebar a {
            display: block;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            transition: background 0.3s;
            border-bottom: 1px solid #333;
        }
        .sidebar a:nth-child(2n) {
            background: rgba(255, 255, 255, 0.05);
        }
        .sidebar a:hover { 
            background: #005baa; 
        }
        .main-content {
            margin-left: 0;
            margin-top: 60px; /* Space for topbar */
            padding: 20px;
            transition: margin-left 0.3s;
            flex: 1;
        }
        footer {
            background: #343a40;
            color: white;
            text-align: center;
            padding: 5px;
            margin-top: auto;
            font-size: 12px;
        }

        /* Responsive Styles */
        @media screen and (max-width: 768px) {
            .topbar {
                padding: 10px;
            }
            .menu-btn {
                margin-right: 10px;
            }
            .top-welcome {
                font-size: 14px;
                margin-right: 10px;
            }
            .topbar .top-title {
                margin-left: 10px;
                margin-right: 10px;
            }
            .sidebar {
                width: 100vw;
                left: -100vw;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 10px;
            }
            .c{
              width: 50px;
              height: 50px;
              align-content: center;
            }
            footer {
                font-size: 10px;
                padding: 3px;
            }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <img src="logo awash.png" alt="Awash Bank Logo">
        <span class="top-title">Awash School Fee</span>
        <span class="menu-btn" onclick="toggleMenu()">☰</span>
        <span class="top-welcome">Welcome | <a href="logout.php" style="color:white;">Logout</a></span>
    </div>
    
    <div class="sidebar" id="sidebar">
        <span class="closebtn" onclick="closeNav()">×</span>
        <a href="dashboard.php">🏠 Home</a>
        <a href="payment.php">💰 Payment</a>
        <a href="receipt.php">📄 Receipt</a>
        <a href="info.php">ℹ️ About Us</a>
        <a href="contact.php">📞 Contact</a>
        <div style="padding: 10px; border-top: 1px solid #333; margin-top: 10px;">
            
        </div>
    </div>

    <div class="main-content" id="main-content">
        <div class="container p-4">
            <img src="logo awash.png" class="C" alt="Awash Bank Logo";>
            <h3>Welcome to Awash Bank School Fee Management System</h3>
            <p>This platform allows secure payment of school fees through Awash Bank.</p>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <img src="logo awash.png" alt="Awash Bank Logo" style="width: 20px; margin-bottom: 5px;">
        <p>&copy; <span id="year"></span> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleMenu() {
            var sidebar = document.getElementById('sidebar');
            var mainContent = document.getElementById('main-content');
            var screenWidth = window.innerWidth;
            if (screenWidth > 768) {
                var computedLeft = window.getComputedStyle(sidebar).left;
                if (computedLeft === '0px') {
                    sidebar.style.left = '-250px';
                    mainContent.style.marginLeft = '0px';
                } else {
                    sidebar.style.left = '0px';
                    mainContent.style.marginLeft = '250px';
                }
            } else {
                var computedLeft = window.getComputedStyle(sidebar).left;
                if (computedLeft === '0px') {
                    sidebar.style.left = '-100vw';
                } else {
                    sidebar.style.left = '0px';
                }
            }
        }

        function closeNav() {
            var sidebar = document.getElementById('sidebar');
            var mainContent = document.getElementById('main-content');
            var screenWidth = window.innerWidth;
            if (screenWidth > 768) {
                sidebar.style.left = '-250px';
                mainContent.style.marginLeft = '0px';
            } else {
                sidebar.style.left = '-100vw';
            }
        }

        // Display current year
        document.getElementById("year").textContent = new Date().getFullYear();
    </script>
</body>
</html>
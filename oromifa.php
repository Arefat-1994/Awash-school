<?php
session_start();
include 'header.php';
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="om">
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
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .topbar-left {
            display: flex;
            align-items: center;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .menu-btn { 
            font-size: 25px; 
            cursor: pointer; 
            margin-right: 20px;
            color: white;
        }
        .top-welcome {
            margin-right: 20px;
        }
        .language-dropdown {
            position: relative;
            display: inline-block;
        }
        .language-btn {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .language-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 160px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            z-index: 1001;
            border-radius: 5px;
            overflow: hidden;
        }
        .dropdown-content a {
            color: #333;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            border-bottom: 1px solid #eee;
            transition: background 0.3s;
        }
        .dropdown-content a:hover {
            background-color: #f1f1f1;
        }
        .language-dropdown:hover .dropdown-content {
            display: block;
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
            width: 100%;
        }

        /* Responsive Styles */
        @media screen and (max-width: 768px) {
            .topbar {
                padding: 10px;
                flex-wrap: wrap;
            }
            .topbar-left, .topbar-right {
                width: 100%;
                justify-content: space-between;
                margin-bottom: 5px;
            }
            .menu-btn {
                margin-right: 10px;
            }
            .top-welcome {
                font-size: 14px;
                margin-right: 10px;
            }
            .language-btn {
                padding: 6px 12px;
                font-size: 14px;
            }
            .sidebar {
                width: 100vw;
                left: -100vw;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 10px;
            }
            .B{
              width: 50;
              height: 50;
              align-items: center;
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
        <div class="topbar-left">
            <img src="logo awash.png" alt="Awash Bank Logo" style="width: 20px; margin-right: 10px;">
            <span class="menu-btn" onclick="toggleMenu()">☰</span>
        </div>
        
        <div class="topbar-right">
            <span class="top-welcome">Baga Nagaan Dhuftan | <a href="logout.php" style="color:white;">Ba'uu</a></span>
            
            <div class="language-dropdown">
                <button class="language-btn">🏳️ Afaan</button>
                <div class="dropdown-content">
                    <a href="dashboard.php">English</a>
                    <a href="amharic.php">አማርኛ</a>
                    <a href="oromifa.php">Oromiffa</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="sidebar" id="sidebar">
        <span class="closebtn" onclick="closeNav()">×</span>
        <a href="Oromiffa.php">🏠 Mana</a>
        <a href="payment.php">💰 Kaffaltii</a>
        <a href="deposit.php">💰Kuufama</a>
        <a href="receipt.php">📄 Nagahee</a>
        <a href="info.php">ℹ️ Odeeffannoo</a>
        <a href="contact.php">📞 Waa'ee Keenya</a>
        <a href="student_news.php">📞 Oduu</a>
    </div>

    <div class="main-content" id="main-content">
        <div class="container p-4">
          <img src="logo awash.png" class="B" alt="Awash Bank Logo">
            <h3>Baga Nagaan Gara Platformii Awwaash Baankii Kaffaltii Mana Barumsaa Keenya Nagaan dhuftan</h3>
            <p>Pilaatfoormii kana fayyadamuun kaffaltii mana barumsaa Bakka feetan Teessanii Kaffaluu Dandeessu</p>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <img src="logo awash.png" alt="Awash Bank Logo" style="width: 20px; margin-bottom: 10px;">
        <p>&copy; <span id="year"></span>Mirgi hundi kan Awash Baankiiti. | Finfinnee, Itoophiyaa</p>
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

        // Display live date and time if needed
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', year: 'numeric', month: 'long', 
                day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit'
            };
            // Add datetime span if needed
        }
        setInterval(updateDateTime, 1000);
        updateDateTime();

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            var dropdowns = document.getElementsByClassName('dropdown-content');
            for (var i = 0; i < dropdowns.length; i++) {
                var openDropdown = dropdowns[i];
                if (openDropdown.style.display === 'block' && !event.target.matches('.language-btn')) {
                    openDropdown.style.display = 'none';
                }
            }
        });
    </script>
</body>
</html>
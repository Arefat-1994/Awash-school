<?php
include 'db.php';
session_start();
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $pass = $_POST['password'];
    
    // Check in both students and branch_register tables
    $res1 = $conn->query("SELECT * FROM students WHERE email='$email'");
    $res2 = $conn->query("SELECT * FROM branch_register WHERE email='$email'");
    
    $user = null;
    $table = '';
    
    if ($res1 && $res1->num_rows > 0) {
        $user = $res1->fetch_assoc();
        $table = 'students';
    } elseif ($res2 && $res2->num_rows > 0) {
        $user = $res2->fetch_assoc();
        $table = 'branch_register';
    }
    
    if ($user && password_verify($pass, $user['password_hash'])) {
        $_SESSION['student_id'] = $user['id'];
        $_SESSION['user_table'] = $table; // Store which table the user is from
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        
        // Store additional branch info if from branch_register
        if ($table === 'branch_register') {
            $_SESSION['branch_name'] = $user['branch_name'];
            $_SESSION['branch_code'] = $user['branch_code'];
        }
        
        header("Location: dashboard.php");
        exit;
    }
    
    $msg = "Invalid login credentials. Please try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Awash Bank Student Login</title>
    <style>
        :root {
            --primary-color: #005baa;
            --secondary-color: #e6f2ff;
            --accent-color: #ff6b35;
            --success-color: #28a745;
            --light-color: #f0f8ff;
            --dark-color: #333;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(-45deg, #005baa, #003f7f, #ff6b35, #28a745);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Animated background elements */
        .bg-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }

        .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            animation: float 6s ease-in-out infinite;
        }

        .shape:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .shape:nth-child(2) {
            width: 120px;
            height: 120px;
            top: 60%;
            left: 80%;
            animation-delay: 1.5s;
        }

        .shape:nth-child(3) {
            width: 60px;
            height: 60px;
            top: 80%;
            left: 20%;
            animation-delay: 3s;
        }

        .shape:nth-child(4) {
            width: 100px;
            height: 100px;
            top: 30%;
            left: 85%;
            animation-delay: 4.5s;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .login-container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 450px;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            position: relative;
            z-index: 2;
            animation: slideUp 0.8s ease-out;
            transform-style: preserve-3d;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .logo-header {
            text-align: center;
            margin-bottom: 30px;
            animation: fadeIn 1s ease-out 0.3s both;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo-header img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: white;
            padding: 12px;
            box-shadow: 0 8px 25px rgba(0, 91, 170, 0.4);
            margin-bottom: 20px;
            transition: transform 0.3s ease;
            animation: pulse 2s infinite;
        }

        .logo-header img:hover {
            transform: scale(1.1) rotate(5deg);
        }

        @keyframes pulse {
            0% { box-shadow: 0 8px 25px rgba(0, 91, 170, 0.4); }
            50% { box-shadow: 0 8px 35px rgba(0, 91, 170, 0.6); }
            100% { box-shadow: 0 8px 25px rgba(0, 91, 170, 0.4); }
        }

        .logo-header h1 {
            color: var(--primary-color);
            font-size: 2.2rem;
            margin-bottom: 8px;
            font-weight: 800;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }

        .logo-header p {
            color: var(--dark-color);
            font-size: 1.1rem;
            opacity: 0.8;
            font-weight: 500;
        }

        .alert {
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            border: none;
            font-weight: 600;
            font-size: 0.95rem;
            animation: shake 0.5s ease-in-out;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .alert.success {
            background: linear-gradient(135deg, var(--success-color), #219a3f);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }

        .form-group {
            margin-bottom: 25px;
            animation: slideIn 0.6s ease-out 0.5s both;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .form-group:nth-child(2) {
            animation-delay: 0.7s;
        }

        .form-label {
            display: block;
            margin-bottom: 10px;
            color: var(--dark-color);
            font-weight: 600;
            font-size: 1rem;
            transition: color 0.3s ease;
        }

        .form-control {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(0, 91, 170, 0.15);
            transform: translateY(-2px);
            background: white;
        }

        .form-control:valid {
            border-color: var(--success-color);
        }

        .btn-primary {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--primary-color), #004080);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(0, 91, 170, 0.4);
            position: relative;
            overflow: hidden;
            animation: slideIn 0.6s ease-out 0.9s both;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #004080, #003366);
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0, 91, 170, 0.6);
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .btn-primary:active {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(0, 91, 170, 0.5);
        }

        .login-links {
            text-align: center;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid rgba(225, 229, 233, 0.8);
            animation: fadeIn 1s ease-out 1.1s both;
        }

        .login-links a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            margin: 0 12px;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 8px;
            position: relative;
            overflow: hidden;
        }

        .login-links a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }

        .login-links a:hover {
            background-color: rgba(0, 91, 170, 0.08);
            transform: translateY(-2px);
        }

        .login-links a:hover::before {
            width: 100%;
        }

        .welcome-text {
            text-align: center;
            margin-top: 20px;
            color: var(--dark-color);
            font-size: 0.95rem;
            opacity: 0.8;
            animation: fadeIn 1s ease-out 1.3s both;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .login-container {
                padding: 30px 25px;
                border-radius: 15px;
            }
            
            .logo-header h1 {
                font-size: 1.8rem;
            }
            
            .logo-header img {
                width: 80px;
                height: 80px;
            }
            
            .form-control {
                padding: 14px 16px;
            }
            
            .btn-primary {
                padding: 16px;
            }
            
            .login-links a {
                display: block;
                margin: 8px 0;
                text-align: center;
            }
        }

        /* Loading animation for form submission */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Animated Background Shapes -->
    <div class="bg-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="login-container">
        <div class="logo-header">
            <img src="logo awash.png" alt="Awash Bank Logo">
            <h1>Awash Bank</h1>
            <p>Student Portal Login</p>
        </div>

        <?php if($msg): ?>
            <div class="alert">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input class="form-control" name="email" type="email" placeholder="Enter your email" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input class="form-control" name="password" type="password" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn-primary" id="loginBtn">
                <span id="btnText">Login to Dashboard</span>
            </button>
        </form>

        <div class="login-links">
            <a href="forgot_password.php">Forgot Password?</a>
            <a href="help.php">Need Help?</a>
        </div>

        <div class="welcome-text">
            Secure access for all registered students
        </div>
        <h6>Have not Yet account? Register here</h6><a href="register.php">register</a> 
    </div>

    <script>
        // Add loading state to login button
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            const btnText = document.getElementById('btnText');
            
            btn.disabled = true;
            btnText.innerHTML = '<span class="loading"></span> Logging in...';
            btn.style.opacity = '0.8';
        });

        // Add input focus effects
        const inputs = document.querySelectorAll('.form-control');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('.form-label').style.color = 'var(--primary-color)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelector('.form-label').style.color = 'var(--dark-color)';
            });
        });

        // Add parallax effect to background shapes
        document.addEventListener('mousemove', function(e) {
            const shapes = document.querySelectorAll('.shape');
            const mouseX = e.clientX / window.innerWidth;
            const mouseY = e.clientY / window.innerHeight;
            
            shapes.forEach((shape, index) => {
                const speed = (index + 1) * 0.5;
                const x = (mouseX * speed * 20) - 10;
                const y = (mouseY * speed * 20) - 10;
                
                shape.style.transform = `translate(${x}px, ${y}px) rotate(${x}deg)`;
            });
        });
    </script>
</body>
</html>
<?php
include 'db.php';
session_start();
$msg = "";
$success_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['request_otp'])) {
        $email = trim($_POST['email']);
        
        // Check if email exists in either table
        $res1 = $conn->query("SELECT * FROM students WHERE email='$email'");
        $res2 = $conn->query("SELECT * FROM branch_register WHERE email='$email'");
        
        if ($res1->num_rows > 0 || $res2->num_rows > 0) {
            // Generate 6-digit OTP
            $otp = sprintf("%06d", mt_rand(1, 999999));
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            
            // Delete any existing OTPs for this email
            $conn->query("DELETE FROM password_resets WHERE email='$email'");
            
            // Insert new OTP
            $stmt = $conn->prepare("INSERT INTO password_resets (email, otp_code, token, expires_at) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $email, $otp, $token, $expires_at);
            
            if ($stmt->execute()) {
                // In a real application, send email here
                // For demo purposes, we'll show the OTP on screen
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_token'] = $token;
                $success_msg = "OTP sent to your email! Your OTP is: <strong>$otp</strong> (This would be emailed in production)";
            } else {
                $msg = "Error generating OTP. Please try again.";
            }
        } else {
            $msg = "Email not found in our system.";
        }
    }
    
    if (isset($_POST['verify_otp'])) {
        $email = $_POST['email'];
        $otp = $_POST['otp'];
        
        $stmt = $conn->prepare("SELECT * FROM password_resets WHERE email = ? AND otp_code = ? AND used = 0 AND expires_at > NOW()");
        $stmt->bind_param("ss", $email, $otp);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $reset_data = $result->fetch_assoc();
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_token'] = $reset_data['token'];
            $_SESSION['otp_verified'] = true;
            header("Location: reset_password.php");
            exit;
        } else {
            $msg = "Invalid or expired OTP. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Awash Bank</title>
    <style>
        /* Reuse the same styles from login page with modifications */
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
        }

        .container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 450px;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .logo-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-header img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: white;
            padding: 10px;
            box-shadow: 0 8px 25px rgba(0, 91, 170, 0.4);
            margin-bottom: 15px;
        }

        .logo-header h1 {
            color: var(--primary-color);
            font-size: 1.8rem;
            margin-bottom: 5px;
        }

        .logo-header p {
            color: var(--dark-color);
            font-size: 1rem;
            opacity: 0.8;
        }

        .alert {
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .alert.success {
            background: linear-gradient(135deg, var(--success-color), #219a3f);
        }

        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .steps::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 25%;
            right: 25%;
            height: 2px;
            background: #e0e0e0;
            z-index: 1;
        }

        .step {
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .step-number {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e0e0e0;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .step.active .step-number {
            background: var(--primary-color);
            color: white;
        }

        .step.completed .step-number {
            background: var(--success-color);
            color: white;
        }

        .step-label {
            font-size: 0.8rem;
            color: #666;
        }

        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark-color);
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
        }

        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), #004080);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #004080, #003366);
            transform: translateY(-2px);
        }

        .otp-inputs {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-bottom: 20px;
        }

        .otp-input {
            width: 50px;
            height: 50px;
            text-align: center;
            font-size: 1.2rem;
            font-weight: bold;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .otp-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
            outline: none;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        .demo-note {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 0.85rem;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-header">
            <img src="logo awash.png" alt="Awash Bank Logo">
            <h1>Reset Password</h1>
            <p>Awash Bank Student Portal</p>
        </div>

        <div class="steps">
            <div class="step active">
                <div class="step-number">1</div>
                <div class="step-label">Request OTP</div>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-label">Verify OTP</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-label">New Password</div>
            </div>
        </div>

        <?php if($msg): ?>
            <div class="alert"><?php echo $msg; ?></div>
        <?php endif; ?>

        <?php if($success_msg): ?>
            <div class="alert success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <?php if(!isset($_SESSION['reset_email'])): ?>
            <!-- Step 1: Request OTP -->
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Enter Your Email</label>
                    <input type="email" class="form-control" name="email" placeholder="your@email.com" required>
                </div>
                <button type="submit" name="request_otp" class="btn btn-primary">Send OTP Code</button>
            </form>
        <?php else: ?>
            <!-- Step 2: Verify OTP -->
            <div class="demo-note">
                💡 Demo: OTP is shown above. In production, this would be sent via email.
            </div>
            <form method="POST">
                <input type="hidden" name="email" value="<?php echo $_SESSION['reset_email']; ?>">
                <div class="form-group">
                    <label class="form-label">Enter 6-digit OTP</label>
                    <input type="text" class="form-control" name="otp" placeholder="000000" maxlength="6" required pattern="[0-9]{6}">
                </div>
                <button type="submit" name="verify_otp" class="btn btn-primary">Verify OTP</button>
            </form>
        <?php endif; ?>

        <div class="back-link">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>
</body>
</html>
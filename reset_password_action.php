<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager') {
    header("Location: shared_login.php");
    exit();
}

$manager_name = $_SESSION['username'] ?? 'Manager';
include 'db.php';

// Check if we have the required parameters
if (!isset($_GET['id']) || !isset($_GET['source'])) {
    header("Location: reset_password.php");
    exit();
}

$id = intval($_GET['id']);
$source = $_GET['source']; // 'online' or 'branch'

// Fetch the selected student's info based on source
if ($source === 'online') {
    $query = "SELECT * FROM students WHERE id = ?";
    $table_name = "Online Students";
} else {
    $query = "SELECT * FROM branch_register WHERE id = ?";
    $table_name = "Branch Students";
}

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('Student not found.'); window.location.href='reset_password.php';</script>";
    exit();
}

$student = $result->fetch_assoc();

// Handle password update
if (isset($_POST['new_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate passwords
    if (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } elseif ($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password based on source table
        if ($source === 'online') {
            $update_sql = "UPDATE students SET password_hash = ? WHERE id = ?";
        } else {
            $update_sql = "UPDATE branch_register SET password_hash = ? WHERE id = ?";
        }
        
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $hashed_password, $id);
        
        if ($update_stmt->execute()) {
            $success = "Password successfully reset for {$student['full_name']}!";
        } else {
            $error = "Error updating password. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - <?php echo htmlspecialchars($student['full_name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #005baa;
            --secondary: #003366;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --light: #f8f9fa;
            --dark: #343a40;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, #f3f6f9 0%, #e9ecef 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background: var(--primary);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .topbar .welcome-text {
            font-size: 16px;
            font-weight: 500;
        }

        .logout-link {
            color: #ffd700 !important;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            background: rgba(255,255,255,0.1);
        }

        .main-content {
            flex: 1;
            padding: 30px 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            border: 1px solid rgba(0,0,0,0.05);
        }

        h2 {
            color: var(--secondary);
            margin-bottom: 25px;
            text-align: center;
        }

        .student-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary);
        }

        .info-item {
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-label {
            font-weight: 600;
            color: var(--dark);
            min-width: 100px;
        }

        .info-value {
            color: #495057;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark);
            display: block;
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            color: white;
            cursor: pointer;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            width: 100%;
        }

        .btn-primary {
            background: var(--primary);
        }

        .btn-primary:hover {
            background: #004494;
            transform: translateY(-2px);
        }

        .btn-warning {
            background: var(--warning);
            color: var(--dark);
        }

        .btn-warning:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        .footer {
            text-align: center;
            padding: 20px;
            background: var(--primary);
            color: white;
            margin-top: auto;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .source-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
            margin-left: 10px;
        }

        .source-online {
            background: #e7f3ff;
            color: var(--primary);
        }

        .source-branch {
            background: #e8f5e8;
            color: var(--success);
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px 15px;
            }
            
            .card {
                padding: 25px 20px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .topbar {
                padding: 12px 15px;
            }
            
            .card {
                padding: 20px 15px;
            }
            
            .student-info {
                padding: 15px;
            }
            
            .info-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            
            .info-label {
                min-width: auto;
            }
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="welcome-text">
        Welcome, <?php echo htmlspecialchars($manager_name); ?>
    </div>
    <a href="reset_password.php" class="logout-link">
        <i class="fas fa-arrow-left"></i> Back to Search
    </a>
</div>

<div class="main-content">
    <div class="card">
        <h2>
            <i class="fas fa-key"></i> Reset Student Password
            <span class="source-badge <?= $source === 'online' ? 'source-online' : 'source-branch' ?>">
                <?= $source === 'online' ? '🎓 Online' : '🏦 Branch' ?>
            </span>
        </h2>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $success ?>
            </div>
            <script>
                setTimeout(function() {
                    window.location.href = 'reset_password.php';
                }, 2000);
            </script>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <div class="student-info">
            <h3 style="margin-top: 0; color: var(--primary);">
                <i class="fas fa-user"></i> <?= htmlspecialchars($student['full_name']) ?>
            </h3>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-id-card"></i> ID:</span>
                <span class="info-value">#<?= $student['id'] ?></span>
            </div>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-phone"></i> Phone:</span>
                <span class="info-value"><?= htmlspecialchars($student['phone_number']) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-envelope"></i> Email:</span>
                <span class="info-value"><?= htmlspecialchars($student['email']) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-id-badge"></i> NID:</span>
                <span class="info-value"><?= htmlspecialchars($student['nid_number'] ?? 'N/A') ?></span>
            </div>
            <?php if (isset($student['account_number'])): ?>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-credit-card"></i> Account:</span>
                <span class="info-value"><?= htmlspecialchars($student['account_number']) ?></span>
            </div>
            <?php endif; ?>
            <?php if (isset($student['school_name'])): ?>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-school"></i> School:</span>
                <span class="info-value"><?= htmlspecialchars($student['school_name']) ?></span>
            </div>
            <?php endif; ?>
            <?php if (isset($student['branch_name'])): ?>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-building"></i> Branch:</span>
                <span class="info-value"><?= htmlspecialchars($student['branch_name']) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-lock"></i> New Password
                </label>
                <input type="password" name="new_password" class="form-input" 
                       placeholder="Enter new password (minimum 6 characters)" 
                       required minlength="6">
            </div>

            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-lock"></i> Confirm Password
                </label>
                <input type="password" name="confirm_password" class="form-input" 
                       placeholder="Confirm new password" 
                       required minlength="6">
            </div>

            <div class="action-buttons">
                <a href="reset_password.php" class="btn btn-primary" style="background: #6c757d;">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-key"></i> Reset Password
                </button>
            </div>
        </form>
    </div>
</div>

<div class="footer">
    <img src="logo awash.png" alt="Awash Bank Logo" style="width: 20px; margin-bottom: 10px;">
    <p style="margin: 5px 0;">
        © <span id="year"></span> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia
    </p>
    <p style="margin: 5px 0; font-size: 14px;">
        <span id="datetime"></span>
    </p>
</div>

<script>
// Display current year
document.getElementById("year").textContent = new Date().getFullYear();

// Display live date and time
function updateDateTime() {
    const now = new Date();
    const options = { 
        weekday: 'long', year: 'numeric', month: 'long', 
        day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit'
    };
    document.getElementById("datetime").textContent = now.toLocaleString('en-US', options);
}
setInterval(updateDateTime, 1000);
updateDateTime();

// Password confirmation validation
document.querySelector('form').addEventListener('submit', function(e) {
    const password = this.new_password.value;
    const confirmPassword = this.confirm_password.value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match! Please confirm your password.');
        this.confirm_password.focus();
    }
});
</script>
</body>
</html>
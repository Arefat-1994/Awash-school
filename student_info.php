<?php

// student_info.php - Student Information Display Page

// Database connection and session initialization
session_start();

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "awash";
$port = 3307;


$conn = new mysqli($servername, $username, $password, $dbname, $port);


if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$user_table = $_SESSION['user_table'] ?? 'students';
$student = [];


if ($user_table === 'branch_register') {
    $stmt = $conn->prepare("SELECT * FROM branch_register WHERE id = ?");
} else {
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
}

$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $student = $result->fetch_assoc();
} else {
    
    echo "<script>alert('Student information not found!'); window.location.href='login.php';</script>";
    exit();
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information - Awash Bank</title>
    <style>
        :root {
            --primary-color: #005baa;
            --secondary-color: #e6f2ff;
            --light-color: #f0f8ff;
            --dark-color: #333;
            --border-color: #ddd;
            --branch-color: #28a745;
            --online-color: #17a2b8;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            line-height: 1.6;
            color: var(--dark-color);
            padding: 20px;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 8px 8px 0 0;
            margin-bottom: 0;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo-container img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            padding: 3px;
        }
        
        .logo-container h1 {
            font-size: 1.4rem;
            font-weight: 600;
        }
        
        .paper-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 0 0 8px 8px;
            overflow: hidden;
        }
        
        .paper-content {
            padding: 30px;
        }
        
        .student-photo {
            float: right;
            width: 150px;
            height: 180px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            margin-left: 20px;
            margin-bottom: 20px;
            object-fit: cover;
            background-color: #f9f9f9;
        }
        
        .info-section {
            margin-bottom: 25px;
            clear: both;
        }
        
        .section-title {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--secondary-color);
            font-weight: 600;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .info-item {
            margin-bottom: 12px;
        }
        
        .info-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
            font-size: 0.9rem;
        }
        
        .info-value {
            background: var(--light-color);
            padding: 10px 12px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            min-height: 42px;
            display: flex;
            align-items: center;
            font-weight: 500;
        }
        
        .full-width {
            grid-column: 1 / span 2;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .status-approved {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .registration-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 10px;
        }
        
        .registration-branch {
            background-color: var(--branch-color);
            color: white;
        }
        
        .registration-online {
            background-color: var(--online-color);
            color: white;
        }
        
        .button-group {
            display: flex;
            justify-content: center;
            margin-top: 30px;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            border: none;
            font-size: 0.95rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #004080;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        
        .footer {
            text-align: center;
            padding: 15px;
            background: var(--primary-color);
            color: white;
            font-size: 0.85rem;
            margin-top: 30px;
            border-radius: 0 0 8px 8px;
        }
        
        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .footer img {
            width: 28px;
            vertical-align: middle;
            border-radius: 50%;
            background: white;
            padding: 3px;
        }
        
        .footer-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .paper-container {
                box-shadow: none;
                max-width: 100%;
            }
            
            .button-group {
                display: none;
            }
            
            .footer {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .full-width {
                grid-column: 1;
            }
            
            .student-photo {
                float: none;
                display: block;
                margin: 0 auto 20px;
            }
            
            .header {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .footer-content {
                flex-direction: column;
                gap: 10px;
            }
        }
        
        @media (max-width: 576px) {
            .paper-content {
                padding: 20px;
            }
            
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="paper-container">
        <div class="header">
            <div class="logo-container">
                <img src="logo awash.png" alt="Awash Bank Logo">
                <h1>Awash Bank Student Information</h1>
            </div>
            <div id="datetime"></div>
        </div>
        
        <div class="paper-content">
            <?php if (!empty($student['photo'])): ?>
                <img src="<?php echo htmlspecialchars($student['photo']); ?>" alt="Student Photo" class="student-photo">
            <?php else: ?>
                <div class="student-photo" style="display: flex; align-items: center; justify-content: center; color: #999;">
                    No Photo
                </div>
            <?php endif; ?>
            
            <div class="info-section">
                <h2 class="section-title">
                    Personal Information
                    <span class="registration-badge registration-<?php echo $user_table === 'branch_register' ? 'branch' : 'online'; ?>">
                        <?php echo $user_table === 'branch_register' ? 'Branch Registration' : 'Online Registration'; ?>
                    </span>
                </h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['full_name']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Age</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['age']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Gender</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['sex']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Mother's Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['mother_name']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">National ID</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['nid_number']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Phone Number</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['phone_number']); ?></div>
                    </div>
                    
                    <div class="info-item full-width">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['email']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="info-section">
                <h2 class="section-title">School & Account Information</h2>
                <div class="info-grid">
                    <div class="info-item full-width">
                        <div class="info-label">School Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['school_name']); ?></div>
                    </div>
                    
                    <div class="info-item full-width">
                        <div class="info-label">Awash Bank Account Number</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['account_number']); ?></div>
                    </div>
                </div>
            </div>

            <?php if ($user_table === 'branch_register'): ?>
            <div class="info-section">
                <h2 class="section-title">Branch Registration Details</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Branch Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['branch_name']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Branch Code</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['branch_code']); ?></div>
                    </div>
                    
                    <div class="info-item full-width">
                        <div class="info-label">Registered By (Tailor)</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['registered_by']); ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="info-section">
                <h2 class="section-title">Registration Details</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Registration Date</div>
                        <div class="info-value"><?php echo date('F j, Y', strtotime($student['created_at'])); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Registration Status</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo strtolower($student['status']); ?>">
                                <?php echo htmlspecialchars($student['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="button-group">
                <button class="btn btn-primary" onclick="window.print()">Print Information</button>
                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
        
        <div class="footer">
            <div class="footer-content">
                <div class="footer-info">
                    <img src="logo awash.png" alt="Awash Bank Logo">
                    <span>© <?php echo date('Y'); ?> Awash Bank S.C. All rights reserved.</span>
                </div>
                <div class="footer-time">
                    Addis Ababa, Ethiopia | <span id="footerDatetime"></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric', 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit' 
            };
            const datetimeString = now.toLocaleString('en-US', options);
            document.getElementById("datetime").textContent = datetimeString;
            document.getElementById("footerDatetime").textContent = datetimeString;
        }
        
        setInterval(updateDateTime, 1000);
        updateDateTime();
    </script>
</body>
</html>
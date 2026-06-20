<?php
// Database connection and initialization
$message = ""; // Initialize message variable to prevent undefined error

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "awash";
$port=3307;

// Create connection
$conn = new mysqli($servername, $username, $password,$dbname,$port);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['register'])) {
        $full_name   = trim($_POST['full_name']);
        $age         = intval($_POST['age']);
        $mother_name = trim($_POST['mother_name']);
        $sex         = trim($_POST['sex']);
        $school_name = trim($_POST['school_name']);
        $nid_number  = trim($_POST['nid']);
        $email       = trim($_POST['email']);
        $password    = $_POST['password'];
        $confirm     = $_POST['confirm_password'];
        $phone_number= trim($_POST['phone']);
        $awashChoice = $_POST['awash_choice'];
        $branch_name = trim($_POST['branch_name']);
        $branch_code = trim($_POST['branch_code']);
        $registered_by = trim($_POST['registered_by']);

        $account_number = ($awashChoice === "Yes" && !empty($_POST['account_number'])) 
            ? $_POST['account_number'] 
            : (!empty($_POST['generated_account']) ? $_POST['generated_account'] : "013" . substr(str_shuffle("0123456789"), 0, 10));

        if ($password !== $confirm) {
            $message = "❌ Passwords do not match. Please try again.";
        } else {
            $password_hash = password_hash($password, PASSWORD_BCRYPT);

            $photo = "";
            if (!empty($_FILES['photo']['name'])) {
                $uploadDir = "assets/uploads/";
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $photo = $uploadDir . 'photo_' . time() . '_' . basename($_FILES['photo']['name']);
                if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo)) {
                    $message = "❌ Failed to upload photo. Please try again.";
                    $photo = "";
                }
            }

            $check = $conn->prepare("SELECT * FROM branch_register WHERE email=? OR phone_number=? OR nid_number=?");
            $check->bind_param("sss", $email, $phone_number, $nid_number);
            $check->execute();
            $res = $check->get_result();
            if ($res->num_rows > 0) {
                $message = "⚠️ A student with this email, phone or NID already exists!";
            } else {
                $stmt = $conn->prepare("INSERT INTO branch_register 
                    (full_name, age, mother_name, sex, school_name, nid_number, email, password_hash, phone_number, account_number, photo, branch_name, branch_code, registered_by, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                
                $stmt->bind_param("sissssssssssss", 
                    $full_name, 
                    $age, 
                    $mother_name, 
                    $sex, 
                    $school_name, 
                    $nid_number, 
                    $email, 
                    $password_hash, 
                    $phone_number, 
                    $account_number, 
                    $photo,
                    $branch_name,
                    $branch_code,
                    $registered_by
                );

                if ($stmt->execute()) {
                    echo "<script>
                        alert('✅ Registration successful! Awash Account: $account_number');
                        window.location.href='branch_registration.php';
                    </script>";
                    exit;
                } else {
                    $message = "❌ Database Error: " . $stmt->error;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Awash Bank Branch Registration</title>
    <style>
        :root {
            --primary-color: #005baa;
            --secondary-color: #e6f2ff;
            --light-color: #f0f8ff;
            --dark-color: #333;
            --danger-color: #ffdddd;
            --danger-text: #b30000;
            --success-color: #d4edda;
            --success-text: #155724;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            background: linear-gradient(to bottom, var(--secondary-color), #ffffff);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            line-height: 1.6;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 12px 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            flex-wrap: wrap;
            position: sticky;
            top: 0;
            z-index: 100;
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
        
        .main-container {
            display: flex;
            flex: 1;
            padding: 20px;
            gap: 20px;
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
        }
        
        .form-section {
            flex: 1.2;
            background: var(--light-color);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            padding: 25px;
            overflow-y: auto;
            max-height: calc(100vh - 160px);
            transition: all 0.3s ease;
        }
        
        .preview-section {
            flex: 0.8;
            background: var(--light-color);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            padding: 25px;
            overflow-y: auto;
            max-height: calc(100vh - 160px);
            display: none;
            transition: all 0.3s ease;
        }
        
        h3 { 
            text-align: center; 
            color: var(--primary-color); 
            margin-bottom: 20px;
            font-size: 1.6rem;
            font-weight: 700;
            position: relative;
            padding-bottom: 8px;
        }
        
        h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 70px;
            height: 3px;
            background: var(--primary-color);
            border-radius: 2px;
        }
        
        .form-label { 
            font-weight: 600; 
            color: var(--dark-color);
            display: block;
            margin-bottom: 6px;
            font-size: 0.9rem;
        }
        
        .form-control, select {
            width: 100%; 
            padding: 10px 12px; 
            margin-bottom: 15px;
            border: 1px solid #ccc; 
            border-radius: 8px; 
            box-sizing: border-box;
            font-family: inherit;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
            height: 42px;
        }
        
        .form-control:focus, select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
            transform: translateY(-1px);
        }
        
        .btn-primary {
            background-color: var(--primary-color); 
            border: none; 
            color: white; 
            padding: 10px 20px;
            border-radius: 8px; 
            cursor: pointer; 
            font-size: 0.95rem;
            font-weight: 600;
            margin-right: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .btn-primary:hover { 
            background-color: #004080; 
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0,0,0,0.15);
        }
        
        .btn-success {
            background-color: #28a745; 
            border: none; 
            color: white; 
            padding: 10px 20px;
            border-radius: 8px; 
            cursor: pointer; 
            font-size: 0.95rem;
            font-weight: 600;
            margin-right: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .btn-success:hover { 
            background-color: #218838; 
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0,0,0,0.15);
        }
        
        .btn-secondary {
            background-color: #6c757d; 
            border: none; 
            color: white; 
            padding: 10px 20px;
            border-radius: 8px; 
            cursor: pointer; 
            font-size: 0.95rem;
            font-weight: 600;
            margin-right: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .btn-secondary:hover { 
            background-color: #5a6268; 
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0,0,0,0.15);
        }
        
        .btn-link { 
            display: block; 
            text-align: center; 
            margin-top: 12px; 
            color: var(--primary-color); 
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 6px;
            border-radius: 5px;
            font-size: 0.9rem;
        }
        
        .btn-link:hover { 
            text-decoration: underline; 
            background: rgba(0, 91, 170, 0.1);
        }
        
        .alert { 
            background-color: var(--danger-color); 
            color: var(--danger-text); 
            padding: 10px 12px; 
            border-radius: 6px; 
            margin-bottom: 15px; 
            border-left: 5px solid var(--danger-text);
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .alert.success {
            background-color: var(--success-color);
            color: var(--success-text);
            border-left-color: var(--success-text);
        }
        
        .footer { 
            text-align: center; 
            padding: 15px; 
            background: var(--primary-color); 
            color: white; 
            font-size: 0.85rem;
            margin-top: auto;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
        }
        
        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
            flex-wrap: wrap;
            gap: 12px;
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
        
        .footer-time {
            font-size: 0.8rem;
            opacity: 0.9;
        }
        
        /* Two Column Layout - Reduced gap */
        .two-column-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .column {
            display: flex;
            flex-direction: column;
        }
        
        .full-width-column {
            grid-column: 1 / span 2;
        }
        
        .button-group {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .preview-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .preview-item {
            margin-bottom: 15px;
        }
        
        .preview-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 6px;
            font-size: 0.9rem;
        }
        
        .preview-value {
            background: white;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #ddd;
            min-height: 42px;
            display: flex;
            align-items: center;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .preview-photo {
            max-width: 160px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-top: 6px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        /* Responsive styles */
        @media (max-width: 1200px) {
            .two-column-grid {
                gap: 15px;
            }
            
            .main-container {
                gap: 15px;
                padding: 15px;
            }
        }
        
        @media (max-width: 992px) {
            .main-container {
                flex-direction: column;
            }
            
            .form-section, .preview-section {
                max-height: none;
                flex: 1;
            }
            
            .footer-content {
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }
        }
        
        @media (max-width: 768px) {
            .two-column-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .full-width-column {
                grid-column: 1;
            }
            
            .header h1 {
                font-size: 1.2rem;
            }
            
            .header {
                flex-direction: column;
                gap: 8px;
                text-align: center;
                padding: 10px 12px;
            }
            
            h3 {
                font-size: 1.4rem;
            }
        }
        
        @media (max-width: 576px) {
            .main-container {
                padding: 12px;
            }
            
            .form-section, .preview-section {
                padding: 18px;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .button-group button {
                width: 100%;
                margin-right: 0;
            }
            
            .form-control, select {
                padding: 8px 10px;
                height: 38px;
            }
        }
        
        /* Form validation styles */
        .form-control:invalid:not(:focus):not(:placeholder-shown) {
            border-color: #dc3545;
            background-color: rgba(220, 53, 69, 0.05);
        }
        
        .form-control:valid:not(:focus):not(:placeholder-shown) {
            border-color: #28a745;
            background-color: rgba(40, 167, 69, 0.05);
        }
        
        .required::after {
            content: " *";
            color: #dc3545;
        }
        
        .form-note {
            font-size: 0.8rem;
            color: #666;
            margin-top: -8px;
            margin-bottom: 12px;
            font-style: italic;
        }
        
        /* Loading animation */
        .loading {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .section-title {
            font-size: 1.1rem;
            color: var(--primary-color);
            margin-bottom: 15px;
            padding-bottom: 6px;
            border-bottom: 2px solid var(--secondary-color);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo-container">
            <img src="logo awash.png" alt="Awash Bank Logo">
            <h1>Awash Bank Branch Registration</h1>
        </div>
        <div id="datetime"></div>
    </div>
    
    <div class="main-container">
        <div class="form-section" id="formSection">
            <h3>Branch Student Registration Form</h3>
            <?php 
            if(!empty($message)) {
                $alertClass = strpos($message, '❌') !== false ? 'alert' : (strpos($message, '✅') !== false ? 'alert success' : 'alert');
                echo "<div class='$alertClass'>$message</div>"; 
            }
            ?>
            <form id="regForm" method="POST" enctype="multipart/form-data">
                <div class="two-column-grid">
                    <!-- First Column: Full Name, Age, Gender, NID, Phone, Awash Account -->
                    <div class="column">
                        <div class="section-title">Personal Information</div>
                        
                        <div>
                            <label class="form-label required">Full Name</label>
                            <input name="full_name" class="form-control" required placeholder="Enter student full name">
                        </div>
                        
                        <div>
                            <label class="form-label required">Age</label>
                            <input name="age" type="number" class="form-control" min="5" max="30" required placeholder="Age">
                        </div>
                        
                        <div>
                            <label class="form-label required">Gender</label>
                            <select name="sex" class="form-control" required>
                                <option value="">Select Gender</option>
                                <option>Male</option>
                                <option>Female</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="form-label required">National ID</label>
                            <input name="nid" class="form-control" required placeholder="Enter National ID number">
                        </div>
                        
                        <div>
                            <label class="form-label required">Phone</label>
                            <input name="phone" class="form-control" required placeholder="Enter phone number">
                        </div>
                        
                        <div>
                            <label class="form-label required">Do you have an Awash Account?</label>
                            <select name="awash_choice" id="awash_choice" class="form-control" onchange="toggleAccount()" required>
                                <option value="">Select</option>
                                <option>No</option>
                                <option>Yes</option>
                            </select>
                        </div>
                        
                        <input type="hidden" name="generated_account" id="generated_account" value="">
                        
                        <div id="account_div" style="display:none;">
                            <label class="form-label">Account Number</label>
                            <input name="account_number" id="account_number" class="form-control" placeholder="Enter Your Account Number">
                        </div>
                    </div>
                    
                    <!-- Second Column: Mother Name, Select School, Email, Password, Confirm Password, Photo, Branch Info -->
                    <div class="column">
                        <div class="section-title">Account, School & Branch Details</div>
                        
                        <div>
                            <label class="form-label required">Mother Name</label>
                            <input name="mother_name" class="form-control" required placeholder="Enter mother's full name">
                        </div>
                        
                        <div>
                            <label class="form-label required">Select School</label>
                            <select name="school_name" class="form-control" required>
                                <option value="">Select School</option>
                                <option>Geeze</option>
                                <option>Mewada</option>
                                <option>South</option>
                                <option>Sitra</option>
                                <option>Nolawi</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="form-label required">Email</label>
                            <input name="email" type="email" class="form-control" required placeholder="Enter email address">
                        </div>
                        
                        <div>
                            <label class="form-label required">Password</label>
                            <input name="password" type="password" class="form-control" minlength="6" required placeholder="Create password">
                            <div class="form-note">Minimum 6 characters</div>
                        </div>
                        
                        <div>
                            <label class="form-label required">Confirm Password</label>
                            <input name="confirm_password" type="password" class="form-control" minlength="6" required placeholder="Confirm password">
                        </div>
                        
                        <div>
                            <label class="form-label">Photo</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                            <div class="form-note">Optional: Upload a recent passport-size photo</div>
                        </div>
                    </div>
                </div>

                <!-- Branch Information Section -->
                <div class="full-width-column">
                    <div class="section-title">Branch Information</div>
                    <div class="two-column-grid">
                        <div class="column">
                            <div>
                                <label class="form-label required">Branch Name</label>
                                <select name="branch_name" class="form-control" required onchange="updateBranchCode()">
                                    <option value="">Select Branch</option>
                                    <option value="Addis Ababa Main Branch">Addis Ababa Main Branch</option>
                                    <option value="Merkato Branch">Merkato Branch</option>
                                    <option value="Bole Branch">Bole Branch</option>
                                    <option value="Mexico Branch">Mexico Branch</option>
                                    <option value="Piassa Branch">Piassa Branch</option>
                                    <option value="Gofa Branch">Gofa Branch</option>
                                    <option value="Dire Dawa Branch">Dire Dawa Branch</option>
                                    <option value="Hawassa Branch">Hawassa Branch</option>
                                    <option value="Bahir Dar Branch">Bahir Dar Branch</option>
                                    <option value="Mekelle Branch">Mekelle Branch</option>
                                </select>
                            </div>
                        </div>
                        <div class="column">
                            <div>
                                <label class="form-label required">Branch Code</label>
                                <input name="branch_code" id="branch_code" class="form-control" required readonly placeholder="Branch code will auto-fill">
                            </div>
                        </div>
                    </div>
                    <div class="two-column-grid">
                        <div class="full-width-column">
                            <div>
                                <label class="form-label required">Registered By (Tailor Name)</label>
                                <input name="registered_by" class="form-control" required placeholder="Enter your full name as tailor">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="button-group">
                    <button type="button" class="btn-primary" onclick="previewForm()" id="previewBtn">
                        Preview Information
                    </button>
                    <button type="submit" name="register" class="btn-success" id="registerBtn" style="display:none;">
                        Complete Registration
                    </button>
                </div>
            </form>
            <a href="shared_login.php" class="btn-link">Branch Staff Login</a>
        </div>
        
        <div id="preview" class="preview-section">
            <h3>Review Student Information</h3>
            <div id="previewContent"></div>
            <div class="button-group">
                <button type="button" class="btn-secondary" onclick="editForm()">Edit Information</button>
                <button type="button" class="btn-success" onclick="registerForm()" id="finalRegisterBtn">
                    Confirm Registration
                </button>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <div class="footer-content">
            <div class="footer-info">
                <img src="logo awash.png" alt="Awash Bank Logo">
                <span>© <span id="year"></span> Awash Bank S.C. All rights reserved.</span>
            </div>
            <div class="footer-time">
                Addis Ababa, Ethiopia | <span id="footerDatetime"></span>
            </div>
        </div>
    </div>

    <script>
        // Initialize message variable to prevent undefined errors
        let message = "<?php echo $message; ?>";
        
        // Branch code mapping
        const branchCodes = {
            'Addis Ababa Main Branch': 'AAB001',
            'Merkato Branch': 'AAB002',
            'Bole Branch': 'AAB003',
            'Mexico Branch': 'AAB004',
            'Piassa Branch': 'AAB005',
            'Gofa Branch': 'AAB006',
            'Dire Dawa Branch': 'DDB001',
            'Hawassa Branch': 'HSB001',
            'Bahir Dar Branch': 'BDB001',
            'Mekelle Branch': 'MKB001'
        };
        
        function updateBranchCode() {
            const branchSelect = document.querySelector('select[name="branch_name"]');
            const branchCodeInput = document.getElementById('branch_code');
            const selectedBranch = branchSelect.value;
            
            if (selectedBranch && branchCodes[selectedBranch]) {
                branchCodeInput.value = branchCodes[selectedBranch];
            } else {
                branchCodeInput.value = '';
            }
        }
        
        function toggleAccount() {
            const select = document.getElementById('awash_choice');
            const div = document.getElementById('account_div');
            const hidden = document.getElementById('generated_account');
            if (select.value === 'Yes') {
                div.style.display = 'block';
                hidden.value = '';
            } else if (select.value === 'No') {
                div.style.display = 'none';
                if (!hidden.value) {
                    const randomNum = '013' + Math.floor(1000000000 + Math.random() * 9000000000);
                    hidden.value = randomNum;
                }
            } else {
                div.style.display = 'none';
                hidden.value = '';
            }
        }

        function previewForm() {
            // Validate form before preview
            const form = document.getElementById('regForm');
            if (!form.checkValidity()) {
                // Show validation messages
                form.reportValidity();
                return;
            }

            // Check password match
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                alert('❌ Passwords do not match. Please try again.');
                return;
            }

            const data = new FormData(form);
            let html = '<div class="preview-grid">';
            
            // Create an array of field names for consistent ordering
            const fieldOrder = [
                'full_name', 'age', 'mother_name', 'sex', 'school_name', 
                'nid', 'email', 'phone', 'awash_choice', 'branch_name', 'branch_code', 'registered_by'
            ];
            
            fieldOrder.forEach(fieldName => {
                const value = data.get(fieldName);
                if (value) {
                    const label = fieldName.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    html += `
                        <div class="preview-item">
                            <div class="preview-label">${label}:</div>
                            <div class="preview-value">${value}</div>
                        </div>
                    `;
                }
            });
            
            const awashChoice = data.get('awash_choice');
            let accountPreview;
            if (awashChoice === 'Yes') {
                accountPreview = data.get('account_number') || 'Account number will be provided';
            } else if (awashChoice === 'No') {
                accountPreview = data.get('generated_account') || 'New account will be generated';
            } else {
                accountPreview = 'Please select an option';
            }
            
            html += `
                <div class="preview-item full-width-column">
                    <div class="preview-label">Awash Account:</div>
                    <div class="preview-value">${accountPreview}</div>
                </div>
            `;
            
            const file = data.get('photo');
            if(file && file.name){
                const imgUrl = URL.createObjectURL(file);
                html += `
                    <div class="preview-item full-width-column">
                        <div class="preview-label">Photo Preview:</div>
                        <img src='${imgUrl}' class='preview-photo'>
                    </div>
                `;
            }
            
            html += '</div>';
            document.getElementById('previewContent').innerHTML = html;
            document.getElementById('formSection').style.display = 'none';
            document.getElementById('preview').style.display = 'block';
        }
        
        function editForm(){
            document.getElementById('formSection').style.display = 'block';
            document.getElementById('preview').style.display = 'none';
        }
        
        function registerForm(){ 
            // Show loading state
            const btn = document.getElementById('finalRegisterBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading"></span> Processing...';
            btn.disabled = true;
            
            // Submit the form
            document.getElementById('registerBtn').click(); 
            
            // Reset button after 3 seconds if still on page
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 3000);
        }
        
        // Form validation
        document.getElementById('regForm').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('❌ Passwords do not match. Please try again.');
                return false;
            }
            
            // Show loading state
            const btn = document.getElementById('registerBtn');
            btn.innerHTML = '<span class="loading"></span> Registering...';
            
            return true;
        });
        
        // Initialize year and datetime
        document.getElementById("year").textContent = new Date().getFullYear();
        
        function updateDateTime(){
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
        
        // Initialize form
        document.addEventListener('DOMContentLoaded', function() {
            toggleAccount(); // Set initial state
            updateBranchCode(); // Initialize branch code
            
            // Add input event listeners for real-time validation
            const inputs = document.querySelectorAll('.form-control');
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    this.classList.add('validated');
                });
            });
        });
    </script>
</body>
</html>
<?php
include 'manager_sidebar.php';
include 'db.php'; // database connection

$search = "";
$table_type = isset($_GET['table_type']) ? $_GET['table_type'] : 'students';
$sql = "";

// Handle search
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    
    if ($table_type == 'students') {
        $sql = "SELECT * FROM students 
                WHERE full_name LIKE '%$search%' 
                   OR phone_number LIKE '%$search%' 
                   OR email LIKE '%$search%' 
                   OR account_number LIKE '%$search%' 
                   OR school_name LIKE '%$search%'";
    } else {
        $sql = "SELECT * FROM branch_register 
                WHERE full_name LIKE '%$search%' 
                   OR phone_number LIKE '%$search%' 
                   OR email LIKE '%$search%' 
                   OR account_number LIKE '%$search%' 
                   OR school_name LIKE '%$search%'
                   OR branch_name LIKE '%$search%'
                   OR branch_code LIKE '%$search%'";
    }
} else {
    if ($table_type == 'students') {
        $sql = "SELECT * FROM students";
    } else {
        $sql = "SELECT * FROM branch_register";
    }
}

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body { 
            font-family: Arial, sans-serif; 
            padding: 15px; 
            background: #f9f9f9; 
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .header img {
            width: 50px;
            height: auto;
        }
        
        .header h2 {
            color: #005baa;
            font-size: 1.5rem;
        }
        
        .filter-section {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-section select,
        .filter-section input[type="text"] { 
            padding: 8px 12px; 
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            min-width: 200px;
        }
        
        .filter-section button {
            padding: 8px 16px;
            background: #005baa;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .filter-section button:hover {
            background: #004080;
        }
        
        .filter-section a button {
            background: #6c757d;
        }
        
        .filter-section a button:hover {
            background: #5a6268;
        }
        
        table { 
            border-collapse: collapse; 
            width: 100%; 
            background: white; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        
        th, td { 
            border: 1px solid #ddd; 
            padding: 12px 8px; 
            text-align: center; 
            font-size: 14px;
        }
        
        th { 
            background: #005baa; 
            color: white; 
            font-weight: 600;
        }
        
        img { 
            width: 60px; 
            height: 60px; 
            object-fit: cover; 
            border-radius: 5px; 
        }
        
        .Awash {
            width: 20px;
            height: 10px;
        }
        
        .view-btn {
            background-color: #005baa;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: background 0.3s;
        }
        
        .view-btn:hover {
            background-color: #004080;
        }
        
        .student-details {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .detail-row {
            display: flex;
            margin-bottom: 12px;
            padding: 10px;
            border-bottom: 1px solid #eee;
            flex-wrap: wrap;
        }
        
        .detail-label {
            font-weight: bold;
            width: 200px;
            color: #005baa;
            font-size: 14px;
        }
        
        .detail-value {
            flex: 1;
            font-size: 14px;
            min-width: 200px;
        }
        
        .footer {
            text-align: center;
            background: #005baa;
            color: white;
            margin-top: 40px;
            padding: 20px;
            border-radius: 8px;
        }
        
        .footer img {
            width: 25px;
            height: 25px;
            margin-bottom: 10px;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 8px;
            color: #666;
            font-size: 16px;
        }
        
        .search-results-info {
            background: #e7f3ff;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            border-left: 4px solid #005baa;
            font-size: 14px;
        }
        
        .table-info {
            background: #fff3cd;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            border-left: 4px solid #ffc107;
            font-size: 14px;
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .container {
                padding: 0 10px;
            }
        }
        
        @media (max-width: 992px) {
            .detail-label {
                width: 180px;
            }
            
            th, td {
                padding: 10px 6px;
                font-size: 13px;
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .header h2 {
                font-size: 1.3rem;
            }
            
            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-section select,
            .filter-section input[type="text"] {
                min-width: 100%;
            }
            
            .filter-section .button-group {
                display: flex;
                gap: 10px;
            }
            
            .filter-section .button-group button {
                flex: 1;
            }
            
            /* Responsive table */
            table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            
            th, td {
                padding: 8px 4px;
                font-size: 12px;
            }
            
            img {
                width: 50px;
                height: 50px;
            }
            
            .view-btn {
                padding: 4px 8px;
                font-size: 12px;
            }
            
            .detail-row {
                flex-direction: column;
                gap: 5px;
            }
            
            .detail-label {
                width: 100%;
                margin-bottom: 5px;
            }
            
            .detail-value {
                min-width: 100%;
            }
        }
        
        @media (max-width: 576px) {
            .header img {
                width: 40px;
            }
            
            .header h2 {
                font-size: 1.2rem;
            }
            
            th, td {
                padding: 6px 3px;
                font-size: 11px;
            }
            
            img {
                width: 40px;
                height: 40px;
            }
            
            .student-details {
                padding: 15px;
            }
            
            .detail-row {
                padding: 8px 0;
            }
            
            .filter-section .button-group {
                flex-direction: column;
            }
            
            .footer {
                padding: 15px;
                font-size: 14px;
            }
            
            .footer img {
                width: 20px;
                height: 20px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 5px;
            }
            
            .container {
                padding: 0 5px;
            }
            
            th, td {
                padding: 4px 2px;
                font-size: 10px;
            }
            
            .view-btn {
                padding: 3px 6px;
                font-size: 10px;
            }
            
            img {
                width: 35px;
                height: 35px;
            }
        }
        
        /* Status colors */
        .status-approved { color: green; font-weight: bold; }
        .status-rejected { color: red; font-weight: bold; }
        .status-pending { color: orange; font-weight: bold; }
        
        /* Loading state */
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #005baa;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="logo awash.png" alt="Awash Bank Logo">
            <h2>Student Information System</h2>
        </div>

        <form method="GET" class="filter-section" id="searchForm">
            <select name="table_type" id="table_type">
                <option value="students" <?php echo $table_type == 'students' ? 'selected' : ''; ?>>Online Registered Students</option>
                <option value="branch_register" <?php echo $table_type == 'branch_register' ? 'selected' : ''; ?>>Branch Registered Students</option>
            </select>
            
            <input type="text" name="search" placeholder="Search by Name, Phone, Email, Account, School" value="<?php echo htmlspecialchars($search); ?>">
            
            <div class="button-group">
                <button type="submit" id="searchBtn">Search</button>
                <a href="view_information.php"><button type="button">Show All</button></a>
            </div>
        </form>

        <!-- Table Info -->
        <div class="table-info">
            <strong>Currently Viewing:</strong> 
            <?php echo $table_type == 'students' ? 'Online Registered Students' : 'Branch Registered Students'; ?>
        </div>

        <!-- Search Results Info -->
        <?php if(!empty($search)): ?>
            <div class="search-results-info">
                <strong>Search Results for:</strong> "<?php echo htmlspecialchars($search); ?>" 
                <strong>Found:</strong> <?php echo $result->num_rows; ?> record(s)
            </div>
        <?php endif; ?>

        <!-- Student Details View Section -->
        <?php if(isset($_GET['view_id'])): ?>
            <?php 
            $view_id = $conn->real_escape_string($_GET['view_id']);
            
            if ($table_type == 'students') {
                $view_sql = "SELECT * FROM students WHERE id = '$view_id'";
            } else {
                $view_sql = "SELECT * FROM branch_register WHERE id = '$view_id'";
            }
            
            $view_result = $conn->query($view_sql);
            if($view_result && $view_result->num_rows > 0):
                $student = $view_result->fetch_assoc();
            ?>
            <div class="student-details">
                <h3 style="color: #005baa; border-bottom: 2px solid #005baa; padding-bottom: 10px; margin-bottom: 20px;">
                    <?php echo $table_type == 'students' ? 'Online Registered Student' : 'Branch Registered Student'; ?> Complete Information
                </h3>
                
                <div class="detail-row">
                    <div class="detail-label">Full Name:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['full_name']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Mother's Name:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['mother_name']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Age:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['age']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Gender:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['sex']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">School Name:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['school_name']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">National ID:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['nid_number']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Email:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['email']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Phone Number:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['phone_number']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Account Number:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['account_number']); ?></div>
                </div>
                
                <?php if($table_type == 'branch_register'): ?>
                <div class="detail-row">
                    <div class="detail-label">Branch Name:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['branch_name']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Branch Code:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['branch_code']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Registered By:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['registered_by']); ?></div>
                </div>
                <?php endif; ?>
                
                <div class="detail-row">
                    <div class="detail-label">Registration Date:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['created_at']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Status:</div>
                    <div class="detail-value">
                        <?php 
                            if($student['status']=='approved') echo "<span class='status-approved'>Approved</span>";
                            elseif($student['status']=='rejected') echo "<span class='status-rejected'>Rejected</span>";
                            else echo "<span class='status-pending'>Pending</span>";
                        ?>
                    </div>
                </div>
                
                <?php if(!empty($student['photo'])): ?>
                <div class="detail-row">
                    <div class="detail-label">Photo:</div>
                    <div class="detail-value">
                        <img src="<?php echo htmlspecialchars($student['photo']); ?>" alt="Student Photo">
                    </div>
                </div>
                <?php endif; ?>
                
                <div style="margin-top: 25px; text-align: center;">
                    <a href="view_information.php?table_type=<?php echo $table_type; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                        <button class="view-btn">← Back to Student List</button>
                    </a>
                </div>
            </div>
            <?php else: ?>
                <div class="no-data" style="background: #ffdddd; color: #b30000;">
                    Student not found.
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Main Student Table -->
        <?php if(!isset($_GET['view_id'])): ?>
            <?php if($result && $result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Age</th>
                            <th>School</th>
                            <th>Phone</th>
                            <th>Account Number</th>
                            <?php if($table_type == 'branch_register'): ?>
                                <th>Branch Name</th>
                                <th>Branch Code</th>
                            <?php endif; ?>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['age']); ?></td>
                                <td><?php echo htmlspecialchars($row['school_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['account_number']); ?></td>
                                <?php if($table_type == 'branch_register'): ?>
                                    <td><?php echo htmlspecialchars($row['branch_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['branch_code']); ?></td>
                                <?php endif; ?>
                                <td>
                                    <a href="view_information.php?view_id=<?php echo $row['id']; ?>&table_type=<?php echo $table_type; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                        <button class="view-btn">View</button>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <?php if(!empty($search)): ?>
                        No records found for "<?php echo htmlspecialchars($search); ?>"
                    <?php else: ?>
                        No records found in the database
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="footer">
        <img src="logo awash.png" class="Awash" alt="Awash Bank Logo">
        © <span id="year"></span> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia 
        <br>
        <span id="datetime"></span>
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

    // Add loading state to buttons - FIXED VERSION
    document.addEventListener('DOMContentLoaded', function() {
        const searchForm = document.getElementById('searchForm');
        const searchBtn = document.getElementById('searchBtn');
        
        if (searchForm && searchBtn) {
            searchForm.addEventListener('submit', function(e) {
                // Only show loading for search button, not for view buttons
                const originalText = searchBtn.innerHTML;
                searchBtn.innerHTML = '<span class="loading"></span> Searching...';
                searchBtn.disabled = true;
                
                // Allow the form to submit normally
                // The loading state will reset when page reloads
            });
        }

        // For view buttons - only apply to actual view buttons, not search button
        const viewButtons = document.querySelectorAll('.view-btn');
        viewButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                // Only prevent default if it's not a search button
                if (!this.closest('.filter-section')) {
                    const originalText = this.innerHTML;
                    this.innerHTML = '<span class="loading"></span> Loading...';
                    this.disabled = true;
                    
                    // Allow navigation to happen
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.disabled = false;
                    }, 1500);
                }
            });
        });
    });
    </script>
</body>
</html>

<?php $conn->close(); ?>
<?php 
include('config.php'); 
include 'admin_sidebar.php';

$search = ""; 
if (isset($_GET['search'])) { 
    $search = $conn->real_escape_string($_GET['search']); 
} 

// Fetch schools based on search or all if empty 
$sql = "SELECT * FROM schools WHERE school_name LIKE '%$search%' OR school_account LIKE '%$search%'"; 
$result = $conn->query($sql); 

if (isset($_POST['action']) && $_POST['action'] == 'add') {
    $school_name = $conn->real_escape_string($_POST['school_name']);
    $school_account = $conn->real_escape_string($_POST['school_account']);
    if (isset($_POST['id']) && !empty($_POST['id'])) {
        $id = intval($_POST['id']);
        $fields = "(id, school_name, school_account)";
        $values = "($id, '$school_name', '$school_account')";
    } else {
        $fields = "(school_name, school_account)";
        $values = "('$school_name', '$school_account')";
    }
    $insert_sql = "INSERT INTO schools $fields VALUES $values";
    if ($conn->query($insert_sql) === TRUE) {
        header('Location: update_school.php');
        exit;
    } else {
        $error = "Error: " . $insert_sql . "<br>" . $conn->error;
    }
}
?> 

<!DOCTYPE html> 
<html> 
<head> 
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update School Info</title> 
    <style> 
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body { 
            font-family: Arial, sans-serif; 
            background: #f9f9f9; 
            padding: 15px;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .header img {
            width: 60px;
            height: auto;
            margin-bottom: 10px;
        }
        
        h2 {
            color: #005baa;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .search-container {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
        }
        
        input[type="text"], input[type="number"] {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            flex: 1;
            min-width: 200px;
        }
        
        button, .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s;
            display: inline-block;
            text-align: center;
        }
        
        .search-btn {
            background: #005baa;
            color: white;
        }
        
        .search-btn:hover {
            background: #004080;
        }
        
        .action-btn {
            background: #28a745;
            color: white;
            margin: 2px;
        }
        
        .action-btn:hover {
            background: #218838;
        }
        
        .cancel-btn {
            background: #6c757d;
            color: white;
        }
        
        .cancel-btn:hover {
            background: #5a6268;
        }
        
        table {
            border-collapse: collapse;
            width: 100%;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        
        th, td {
            border: 1px solid #ddd;
            padding: 12px 8px;
            text-align: center;
        }
        
        th {
            background-color: #005baa;
            color: white;
            font-weight: 600;
        }
        
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .add-form {
            margin: 20px 0;
            padding: 20px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #005baa;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        
        .error {
            color: #dc3545;
            background: #f8d7da;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #dc3545;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 8px;
            color: #666;
            font-size: 16px;
            margin: 20px 0;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            background: #005baa;
            color: white;
            margin-top: 40px;
            border-radius: 8px;
        }
        
        .footer img {
            width: 25px;
            margin-bottom: 10px;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .container {
                padding: 0 10px;
            }
        }
        
        @media (max-width: 992px) {
            .search-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            input[type="text"], input[type="number"] {
                min-width: 100%;
                width: 100%;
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
            
            h2 {
                font-size: 1.3rem;
            }
            
            .header img {
                width: 50px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions button,
            .form-actions a {
                width: 100%;
                margin: 5px 0;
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
            
            button, .btn {
                padding: 8px 12px;
                font-size: 13px;
            }
        }
        
        @media (max-width: 576px) {
            body {
                padding: 5px;
            }
            
            .header img {
                width: 40px;
            }
            
            h2 {
                font-size: 1.2rem;
            }
            
            .search-container,
            .add-form {
                padding: 12px;
            }
            
            th, td {
                padding: 6px 3px;
                font-size: 11px;
            }
            
            input[type="text"], input[type="number"] {
                padding: 8px 10px;
                font-size: 13px;
            }
            
            .action-btn {
                padding: 6px 10px;
                font-size: 12px;
            }
        }
        
        @media (max-width: 480px) {
            th, td {
                padding: 4px 2px;
                font-size: 10px;
            }
            
            button, .btn {
                padding: 6px 10px;
                font-size: 12px;
            }
            
            .footer {
                padding: 15px;
                font-size: 14px;
            }
            
            .footer img {
                width: 20px;
            }
        }
        
        @media (max-width: 360px) {
            .search-form .button-group {
                display: flex;
                flex-direction: column;
                width: 100%;
            }
            
            .search-form .button-group button,
            .search-form .button-group a {
                width: 100%;
                margin: 2px 0;
            }
        }
    </style> 
</head> 
<body> 
    <div class="container">
        <div class="header">
            <img src="logo awash.png" alt="Awash Bank Logo">
            <h2>Update School Information</h2> 
        </div>
        
        <div class="search-container">
            <form method="get" class="search-form">
                <input type="text" name="search" placeholder="Search by school name or account" value="<?php echo htmlspecialchars($search); ?>">
                <div class="button-group">
                    <button type="submit" class="search-btn">Search</button>
                    <a href="update_school.php" class="btn action-btn">Show All</a>
                    <a href="update_school.php?add=1" class="btn action-btn">Add New School</a>
                </div>
            </form>
        </div>
        
        <?php if (isset($_GET['add'])): ?>
            <div class="add-form">
                <h3>Add New School</h3>
                <form method="post">
                    <div class="form-group">
                        <label>ID (optional, leave empty for auto):</label>
                        <input type="number" name="id" placeholder="Optional ID" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label>School Name:</label>
                        <input type="text" name="school_name" placeholder="School Name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>School Account:</label>
                        <input type="text" name="school_account" placeholder="School Account" required>
                    </div>
                    
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-actions">
                        <button type="submit" class="action-btn">Add School</button>
                        <a href="update_school.php" class="btn cancel-btn">Cancel</a>
                    </div>
                </form>
                
                <?php if (isset($error)): ?> 
                    <div class="error"><?php echo $error; ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if($result && $result->num_rows > 0): ?>
            <table> 
                <thead>
                    <tr> 
                        <th>ID</th> 
                        <th>School Name</th> 
                        <th>Account Number</th> 
                        <th>Action</th> 
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?> 
                        <tr> 
                            <td><?php echo $row['id']; ?></td> 
                            <td><?php echo htmlspecialchars($row['school_name']); ?></td> 
                            <td><?php echo htmlspecialchars($row['school_account']); ?></td> 
                            <td>
                                <a href="edit_school.php?id=<?php echo $row['id']; ?>" class="btn action-btn">Edit</a>
                            </td> 
                        </tr> 
                    <?php endwhile; ?>
                </tbody>
            </table> 
        <?php else: ?> 
            <div class="no-data">
                <?php if(!empty($search)): ?>
                    No schools found for "<?php echo htmlspecialchars($search); ?>"
                <?php else: ?>
                    No schools found in the database
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="footer">
            <img src="logo awash.png" alt="Awash Bank Logo">
            <div>© <span id="year"></span> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia</div>
            <div id="datetime" style="font-size: 12px; margin-top: 5px;"></div>
        </div>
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
    </script>
</body> 
</html>
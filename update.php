<?php 
session_start();
include('config.php'); 

// Restrict access to manager
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager') {
    header("Location: shared_login.php");
    exit();
}

$manager_name = $_SESSION['username'] ?? 'Manager';

// Search functionality
$search = ""; 
if (isset($_GET['search'])) { 
    $search = $conn->real_escape_string($_GET['search']); 
} 

// Fetch schools
$sql = "SELECT * FROM schools WHERE school_name LIKE '%$search%' OR school_account LIKE '%$search%'";
$result = $conn->query($sql); 

// Add new school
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
<html lang="en"> 
<head> 
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Update School Info - Manager</title> 
<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
}

/* --- Header --- */
.header {
    background-color: #003366;
    color: white;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: fixed;
    width: 100%;
    top: 0;
    left: 0;
    z-index: 1001;
}
.header-left {
    display: flex;
    align-items: center;
    gap: 10px;
}
.header-left img {
    width: 45px;
    height: 45px;
    object-fit: contain;
}
.header-right {
    font-size: 15px;
}
.header-right a {
    color: white;
    text-decoration: none;
    margin-left: 8px;
}
.header-right a:hover {
    text-decoration: underline;
}

/* Sidebar */
.sidebar {
    height: 100%;
    width: 230px;
    position: fixed;
    top: 60px;
    left: 0;
    background-color: #002244;
    color: white;
    transition: all 0.3s ease;
    padding-top: 20px;
    z-index: 1000;
}
.sidebar a {
    color: white;
    padding: 15px 20px;
    text-decoration: none;
    display: block;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}
.sidebar a:hover {
    background-color: #005baa;
}
.sidebar a.active {
    background-color: #004080;
}

/* Toggle button for mobile */
.toggle-btn {
    position: fixed;
    top: 15px;
    left: 15px;
    font-size: 24px;
    color: #003366;
    background: white;
    border: none;
    cursor: pointer;
    z-index: 1100;
    display: none;
    padding: 5px 10px;
    border-radius: 5px;
    box-shadow: 0 0 5px rgba(0,0,0,0.3);
}

/* Main content */
.main-content {
    margin-left: 230px;
    margin-top: 80px;
    padding: 20px;
    transition: margin-left 0.3s ease;
}

/* Table & form styling */
input, button {
    padding: 8px;
    margin: 5px;
}
table {
    border-collapse: collapse;
    width: 100%;
    background: white;
}
th, td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: center;
}
th {
    background-color: #005baa;
    color: white;
}
a.btn {
    text-decoration: none;
    color: white;
    padding: 6px 10px;
    background: #28a745;
    border-radius: 3px;
}
a.btn:hover {
    background: #218838;
}

/* Footer */
.footer {
    text-align: center;
    padding: 15px;
    background: #005baa;
    color: white;
    margin-top: 40px;
    border-radius: 5px;
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar {
        left: -230px;
        width: 230px;
    }
    .sidebar.active {
        left: 0;
    }
    .toggle-btn {
        display: block;
    }
    .main-content {
        margin-left: 0;
        padding-top: 80px;
    }
}
</style>
</head>

<body>
<!-- Header -->
<div class="header">
    <div class="header-left">
        <button class="toggle-btn" onclick="toggleSidebar()">☰</button>
        <img src="logo awash.png" alt="Awash Bank Logo">
        <strong>Awash Bank Manager Panel</strong>
    </div>
    <div class="header-right">
        Welcome, <?= htmlspecialchars($manager_name) ?> |
        <a href="logout.php">Logout</a>
    </div>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <a href="manager_dashboard.php">🏠 Home</a>
    <a href="view.php">📖 View Information</a>
    <a href="manager_verify_payment.php">💰 Verify Payments</a>
    <a href="manager_verify_register.php">💰 Verify Register</a>
    <a href="report.php">📊 Generate Report</a>
    <a href="update.php" class="active">🏫 Update School Info</a>
    <a href="reset.php">🔐 Reset Password</a>
    
</div>

<!-- Main Content -->
<div class="main-content">
    <h2>Update School Information</h2> 
    <form method="get"> 
        <input type="text" name="search" placeholder="Search by school name or account" value="<?php echo htmlspecialchars($search); ?>"> 
        <button type="submit">Search</button> 
        <a href="update_school.php" class="btn">Show All</a> 
        <a href="update_school.php?add=1" class="btn">Add New School</a> 
    </form> 
    <hr> 

    <?php if (isset($_GET['add'])): ?>
    <form method="post" style="margin: 20px 0; padding: 15px; background: white; border: 1px solid #ddd; border-radius: 5px;"> 
        <h3>Add New School</h3> 
        <label>ID (optional, leave empty for auto):</label><br> 
        <input type="number" name="id" placeholder="Optional ID" min="1"><br> 
        <label>School Name:</label><br> 
        <input type="text" name="school_name" placeholder="School Name" required><br> 
        <label>School Account:</label><br> 
        <input type="text" name="school_account" placeholder="School Account" required><br> 
        <input type="hidden" name="action" value="add"> 
        <button type="submit" style="background: #28a745; color: white; border: none; border-radius: 3px;">Add School</button> 
        <a href="update_school.php" style="background: #6c757d; color: white; text-decoration: none; border-radius: 3px; padding: 6px 10px;">Cancel</a> 
    </form> 
    <?php if (isset($error)): ?> 
        <p style="color: red;"><?php echo $error; ?></p> 
    <?php endif; ?> 
    <hr> 
    <?php endif; ?> 

    <table> 
        <tr> 
            <th>ID</th> 
            <th>School Name</th> 
            <th>Account Number</th> 
            <th>Action</th> 
        </tr> 
        <?php if($result && $result->num_rows > 0): ?> 
            <?php while($row = $result->fetch_assoc()): ?> 
                <tr> 
                    <td><?php echo $row['id']; ?></td> 
                    <td><?php echo htmlspecialchars($row['school_name']); ?></td> 
                    <td><?php echo htmlspecialchars($row['school_account']); ?></td> 
                    <td><a href="edit_school.php?id=<?php echo $row['id']; ?>" class="btn">Edit</a></td> 
                </tr> 
            <?php endwhile; ?> 
        <?php else: ?> 
            <tr><td colspan="4">No schools found</td></tr> 
        <?php endif; ?> 
    </table> 

    <div class="footer">
        <img src="logo awash.png" alt="Awash Bank Logo" style="width: 25px;">
        © <span id="year"></span> Awash Bank S.C. | Addis Ababa, Ethiopia 
        <br><span id="datetime"></span>
    </div>
</div>

<script>
// Sidebar toggle
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("active");
}

// Display current year
document.getElementById("year").textContent = new Date().getFullYear();

// Live date/time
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

<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff'){
    header("Location: shared_login.php");
    exit();
}
include 'db.php';

$searchResults = [];
$receipt = "";

if(isset($_POST['search'])){
    $keyword = $conn->real_escape_string($_POST['keyword']);
    
    // Search in both students and branch_register tables
    $sql_students = "SELECT *, 'students' as source_table FROM students 
                     WHERE full_name LIKE '%$keyword%' 
                        OR phone_number LIKE '%$keyword%' 
                        OR email LIKE '%$keyword%' 
                        OR account_number LIKE '%$keyword%'";
    
    $sql_branch = "SELECT *, 'branch_register' as source_table FROM branch_register 
                   WHERE full_name LIKE '%$keyword%' 
                      OR phone_number LIKE '%$keyword%' 
                      OR email LIKE '%$keyword%' 
                      OR account_number LIKE '%$keyword%'";
    
    // Execute both queries
    $res_students = $conn->query($sql_students);
    $res_branch = $conn->query($sql_branch);
    
    // Combine results
    if($res_students && $res_students->num_rows > 0){
        while($row = $res_students->fetch_assoc()){
            $searchResults[] = $row;
        }
    }
    
    if($res_branch && $res_branch->num_rows > 0){
        while($row = $res_branch->fetch_assoc()){
            $searchResults[] = $row;
        }
    }
}

if(isset($_POST['pay'])){
    $student_id = $_POST['student_id'];
    $source_table = $_POST['source_table'];
    $amount = $_POST['amount'];
    $fee_type = $_POST['fee_type'];

    // Fetch student info from the correct table
    if($source_table === 'students') {
        $res = $conn->query("SELECT * FROM students WHERE id='$student_id'");
    } else {
        $res = $conn->query("SELECT * FROM branch_register WHERE id='$student_id'");
    }
    
    $student = $res->fetch_assoc();

    // ALL payments go to branch_payments table regardless of registration type
    $stmt = $conn->prepare("INSERT INTO branch_payments (full_name, phone, email, account, school, fee_type, amount, manager_verified_by, manager_verified_at, status, created_at) 
                           VALUES(?,?,?,?,?,?,?,?,NULL,'pending',NOW())");
    
    $manager_verified_by = $_SESSION['username'];
    
    $stmt->bind_param(
        "sssssdss",
        $student['full_name'],
        $student['phone_number'],
        $student['email'],
        $student['account_number'],
        $student['school_name'],
        $fee_type,
        $amount,
        $manager_verified_by
    );
    
    if($stmt->execute()) {
        // Generate receipt
        $receipt = "Receipt Generated:<br>
                    <b>Student:</b> {$student['full_name']}<br>
                    <b>Account:</b> {$student['account_number']}<br>
                    <b>School:</b> {$student['school_name']}<br>
                    <b>Fee Type:</b> $fee_type<br>
                    <b>Amount Paid:</b> $amount<br>
                    <b>Registration Type:</b> " . ($source_table === 'students' ? 'Online' : 'Branch') . "<br>";
        
        // Add branch info if from branch_register
        if($source_table === 'branch_register' && isset($student['branch_name'])) {
            $receipt .= "<b>Branch:</b> {$student['branch_name']} ({$student['branch_code']})<br>";
        }
        
        $receipt .= "<b>Status:</b> Pending Manager Verification<br>
                    <b>Processed by:</b> {$_SESSION['username']}<br>
                    <b>Date:</b> ".date('Y-m-d H:i:s')."<br>
                    <b>Storage:</b> branch_payments table";
    } else {
        echo "Error processing payment: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Record Payment</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family: Arial; margin:0; background:#f9fbfd;}
.container{max-width:900px; margin:auto; padding:20px;}
input, select, button{padding:10px; margin:5px 0; width:100%; border-radius:5px; border:1px solid #ccc;}
button{background:#005baa; color:white; cursor:pointer; border:none;}
button:hover{background:#004080;}
.card{background:white; padding:20px; border-radius:10px; margin-top:15px; box-shadow:0 0 10px rgba(0,0,0,0.1);}
table{width:100%; border-collapse: collapse;}
th, td{padding:10px; border:1px solid #ddd; text-align:center;}
th{background:#005baa; color:white;}
.registration-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
}
.badge-online { background-color: #17a2b8; color: white; }
.badge-branch { background-color: #28a745; color: white; }

/* Dashboard Button Styles */
.dashboard-btn {
    position: absolute;
    top: 20px;
    right: 20px;
    background: #28a745;
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
    transition: all 0.3s ease;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}
.dashboard-btn:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.3);
}

@media(max-width:768px){
    table, th, td{font-size:12px;}
    .dashboard-btn {
        position: relative;
        top: auto;
        right: auto;
        display: inline-block;
        margin-bottom: 15px;
    }
}

@media print {
    body * {
        visibility: hidden;
    }
    .card, .card * {
        visibility: visible;
    }
    .card {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        box-shadow: none;
        border: 1px solid #000;
    }
    button {
        display: none;
    }
    .container {
        padding: 0;
        margin: 0;
    }
    .dashboard-btn {
        display: none;
    }
}
</style>
</head>
<body>

<!-- Dashboard Button -->
<a href="staff_dashboard.php" class="dashboard-btn">
    <i class="fas fa-tachometer-alt"></i> Dashboard
</a>

<div class="container">
<h2>Record New Payment</h2>

<form method="POST">
    <input type="text" name="keyword" placeholder="Search by Name, Phone, Email, Account" required>
    <button type="submit" name="search">Search Student</button>
</form>

<?php if($searchResults): ?>
<div class="card">
<h3>Search Results</h3>
<table>
<tr>
<th>Name</th><th>Phone</th><th>Email</th><th>Account</th><th>School</th><th>Registration Type</th><th>Action</th>
</tr>
<?php foreach($searchResults as $s): ?>
<tr>
<td><?php echo $s['full_name']; ?></td>
<td><?php echo $s['phone_number']; ?></td>
<td><?php echo $s['email']; ?></td>
<td><?php echo $s['account_number']; ?></td>
<td><?php echo $s['school_name']; ?></td>
<td>
    <span class="registration-badge <?= $s['source_table'] === 'students' ? 'badge-online' : 'badge-branch' ?>">
        <?= $s['source_table'] === 'students' ? 'Online' : 'Branch' ?>
    </span>
</td>
<td>
<form method="POST">
    <input type="hidden" name="student_id" value="<?php echo $s['id']; ?>">
    <input type="hidden" name="source_table" value="<?php echo $s['source_table']; ?>">
    <input type="text" name="amount" placeholder="Amount" required>
    <select name="fee_type" required>
        <option value="">Select Fee Type</option>
        <option value="Registration">Registration Fee</option>
        <option value="Monthly">Monthly Fee</option>
        <option value="Yearly">Yearly Fee</option>
        <option value="Penalty">Penalty Fee</option>
        <option value="Other">Other</option>
    </select>
    <button type="submit" name="pay">Process Payment</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</table>
</div>
<?php endif; ?>

<?php if($receipt): ?>
<div class="card">
<h3>Payment Receipt</h3>
<p><?php echo $receipt; ?></p>
<button onclick="window.print()">Print Receipt</button>
</div>
<?php endif; ?>

</div>

<!-- Add Font Awesome for the dashboard icon -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</body>
</html>
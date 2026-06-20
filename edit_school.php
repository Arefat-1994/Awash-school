<?php
include 'admin_sidebar.php';
include('config.php');

if(!isset($_GET['id'])) {
    header("Location: update_school.php");
    exit();
}

$id = intval($_GET['id']);
$message = "";

// Handle form submission
if(isset($_POST['update'])) {
    $school_name = $conn->real_escape_string($_POST['school_name']);
    $school_account = $conn->real_escape_string($_POST['school_account']);

    $sql_update = "UPDATE schools SET school_name='$school_name', school_account='$school_account' WHERE id=$id";
    if($conn->query($sql_update)) {
        $message = "School information updated successfully!";
    } else {
        $message = "Error: " . $conn->error;
    }
}

// Fetch current school info
$sql = "SELECT * FROM schools WHERE id=$id";
$result = $conn->query($sql);
$school = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit School Info <img src="logo awash.png" alt="Awash Bank Logo" style="width: 50px; margin-top: 50px;"></title>
<style>
body { font-family: Arial; background: #f9f9f9; padding: 20px; }
form { background: white; padding: 20px; border-radius: 5px; width: 400px; }
input, button { padding: 8px; margin: 5px; width: 100%; }
button { background: #28a745; color: white; border: none; cursor: pointer; }
button:hover { background: #218838; }
</style>
</head>
<body>

<h2>Edit School Information</h2>

<?php if($message) echo "<p style='color:green;'>$message</p>"; ?>

<form method="post">
    <label>School Name:</label>
    <input type="text" name="school_name" value="<?php echo htmlspecialchars($school['school_name']); ?>" required>
    
    <label>Account Number:</label>
    <input type="text" name="school_account" value="<?php echo htmlspecialchars($school['school_account']); ?>" required>
    
    <button type="submit" name="update">Update School</button>
</form>

<a href="update_school.php">Back to School List</a>
<div class="footer" style="text-align:center; padding:10px; background:#005baa; color:white; margin-top:40px; border-radius:5px;">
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
</script>

</body>
</html>


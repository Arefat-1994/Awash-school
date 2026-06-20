<?php
session_start();
include('config.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: shared_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_name = $_POST['staff_name'];
    
    // Get staff_id from session or users table
    if (isset($_SESSION['user_id'])) {
        $staff_id = $_SESSION['user_id'];
    } else {
        $username = $_SESSION['username'];
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND role = 'staff'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $staff_id = $user['id'];
            $_SESSION['user_id'] = $staff_id;
        } else {
            $staff_id = 0;
        }
    }
    
    $branch_name = $_POST['branch_name'];
    $problem_type = $_POST['problem_type'];
    $problem_title = $_POST['problem_title'];
    $priority = $_POST['priority'];
    $description = $_POST['description'];
    
    $stmt = $conn->prepare("INSERT INTO problems (staff_name, staff_id, branch_name, problem_type, title, description, priority) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sisssss", $staff_name, $staff_id, $branch_name, $problem_type, $problem_title, $description, $priority);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Problem reported successfully! Ticket #" . $conn->insert_id . " has been created.";
    } else {
        $_SESSION['error_message'] = "Error submitting problem: " . $conn->error;
    }
    
    header("Location: staff_dashboard.php");
    exit();
}
?>
<?php
session_start();
include('config.php');

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'];
    $feedback_text = trim($_POST['feedback']);
    $email = trim($_POST['email'] ?? '');
    $user_table = $_POST['user_table'] ?? 'students';
    
    // Validate feedback
    if (empty($feedback_text) || strlen($feedback_text) < 10) {
        $_SESSION['feedback_error'] = 'Feedback must be at least 10 characters long.';
        header("Location: dashboard.php");
        exit();
    }
    
    if (strlen($feedback_text) > 1000) {
        $_SESSION['feedback_error'] = 'Feedback cannot exceed 1000 characters.';
        header("Location: dashboard.php");
        exit();
    }
    
    // If email is empty, get it from student record
    if (empty($email)) {
        if ($user_table === 'branch_register') {
            $stmt = $conn->prepare("SELECT email FROM branch_register WHERE id = ?");
        } else {
            $stmt = $conn->prepare("SELECT email FROM students WHERE id = ?");
        }
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $student_data = $result->fetch_assoc();
            $email = $student_data['email'];
        }
    }
    
    try {
        // Insert feedback into database
        $stmt = $conn->prepare("INSERT INTO feedback (student_id, feedback, email, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("iss", $student_id, $feedback_text, $email);
        
        if ($stmt->execute()) {
            $_SESSION['feedback_success'] = 'Thank you for your feedback! We will review it soon.';
        } else {
            $_SESSION['feedback_error'] = 'Error submitting feedback. Please try again.';
        }
    } catch (Exception $e) {
        $_SESSION['feedback_error'] = 'Database error. Please try again.';
        error_log("Feedback submission error: " . $e->getMessage());
    }
    
    header("Location: dashboard.php");
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}
?>
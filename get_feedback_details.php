<?php
session_start();
include('config.php');

// Check if admin is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Feedback ID required']);
    exit();
}

$feedback_id = $_GET['id'];

// Fetch feedback details
$query = "
    SELECT f.*, 
           COALESCE(s.full_name, br.full_name) as full_name,
           COALESCE(s.email, br.email) as student_email,
           COALESCE(s.account_number, br.account_number) as account_number
    FROM feedback f 
    LEFT JOIN students s ON f.student_id = s.id AND f.student_id IS NOT NULL
    LEFT JOIN branch_register br ON f.student_id = br.id AND f.student_id IS NOT NULL
    WHERE f.id = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $feedback_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $feedback = $result->fetch_assoc();
    
    // If reviewed_by exists, show the admin name
    if ($feedback['reviewed_by']) {
        $feedback['reviewer_name'] = 'Admin: ' . $feedback['reviewed_by'];
    } else {
        $feedback['reviewer_name'] = 'Not reviewed';
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'feedback' => $feedback]);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Feedback not found']);
}
?>
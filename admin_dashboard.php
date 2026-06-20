<?php
session_start();
ob_start();
include('config.php');

// Redirect if not logged in as admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: shared_login.php");
    exit();
}

// Use the username from shared login
$admin_name = $_SESSION['username'] ?? 'Admin';

// ====================================
// DASHBOARD STATISTICS CALCULATIONS
// ====================================

// Student Statistics
$total_students = $conn->query("SELECT COUNT(*) as total FROM students")->fetch_assoc()['total'];
$approved_students = $conn->query("SELECT COUNT(*) as total FROM students WHERE status='approved'")->fetch_assoc()['total'];
$pending_students = $conn->query("SELECT COUNT(*) as total FROM students WHERE status='pending'")->fetch_assoc()['total'];
$rejected_students = $conn->query("SELECT COUNT(*) as total FROM students WHERE status='rejected'")->fetch_assoc()['total'];

// Payment Statistics - FIXED VERSION
$total_payments = $conn->query("SELECT COUNT(*) as total FROM payments")->fetch_assoc()['total'];
$verified_payments = $conn->query("SELECT COUNT(*) as total FROM payments WHERE status='admin_verified'")->fetch_assoc()['total'];
$manager_verified = $conn->query("SELECT COUNT(*) as total FROM payments WHERE status='manager_verified'")->fetch_assoc()['total'];
$pending_payments = $conn->query("SELECT COUNT(*) as total FROM payments WHERE status='pending'")->fetch_assoc()['total'];

// Financial Statistics - FIXED VERSION
$total_revenue = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status='admin_verified'")->fetch_assoc()['total'];
$pending_revenue = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status='pending'")->fetch_assoc()['total'];
$manager_revenue = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status='manager_verified'")->fetch_assoc()['total'];

// Rest of your code continues...


// Create upload directories
$uploadDir = 'uploads/';
$imageDir = $uploadDir . 'images/';
$videoDir = $uploadDir . 'videos/';

if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
if (!is_dir($imageDir)) mkdir($imageDir, 0755, true);
if (!is_dir($videoDir)) mkdir($videoDir, 0755, true);

// News categories
$news_categories = ['General', 'Announcement', 'Event', 'Payment', 'Academic', 'Holiday'];

// Handle AJAX requests
if (isset($_POST['ajax_request'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] == 'add_news') {
        $title = trim($_POST['newsTitle']);
        $content = trim($_POST['newsContent']);
        $category = trim($_POST['newsCategory']);
        $mediaType = trim($_POST['newsType']);
        $videoLink = trim($_POST['newsVideoLink'] ?? '');
        
        $response = ['success' => false, 'message' => ''];
        
        if (empty($title) || empty($content)) {
            $response['message'] = "Title and content are required!";
            echo json_encode($response);
            exit;
        }
        
        // Initialize file paths
        $imagePath = null;
        $videoPath = null;
        $finalVideoLink = null;
        
        try {
            // Handle image upload
            if ($mediaType === 'image' && isset($_FILES['newsImage']) && $_FILES['newsImage']['error'] === UPLOAD_ERR_OK) {
                $imageFile = $_FILES['newsImage'];
                
                // Validate image
                $allowedImageTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                $imageType = mime_content_type($imageFile['tmp_name']);
                
                if (!in_array($imageType, $allowedImageTypes)) {
                    throw new Exception("Invalid image format. Allowed: JPG, PNG, GIF, WEBP");
                }
                
                // Generate unique filename
                $imageExt = pathinfo($imageFile['name'], PATHINFO_EXTENSION);
                $imageFilename = 'img_' . time() . '_' . uniqid() . '.' . $imageExt;
                $imagePath = $imageDir . $imageFilename;
                
                if (!move_uploaded_file($imageFile['tmp_name'], $imagePath)) {
                    throw new Exception("Failed to upload image");
                }
            }
            
            // Handle video upload
            if ($mediaType === 'video' && isset($_FILES['newsVideo']) && $_FILES['newsVideo']['error'] === UPLOAD_ERR_OK) {
                $videoFile = $_FILES['newsVideo'];
                
                // Validate video
                $allowedVideoTypes = ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo', 'video/webm'];
                $videoType = mime_content_type($videoFile['tmp_name']);
                
                if (!in_array($videoType, $allowedVideoTypes)) {
                    throw new Exception("Invalid video format. Allowed: MP4, MPEG, MOV, AVI, WEBM");
                }
                
                // Generate unique filename
                $videoExt = pathinfo($videoFile['name'], PATHINFO_EXTENSION);
                $videoFilename = 'vid_' . time() . '_' . uniqid() . '.' . $videoExt;
                $videoPath = $videoDir . $videoFilename;
                
                if (!move_uploaded_file($videoFile['tmp_name'], $videoPath)) {
                    throw new Exception("Failed to upload video");
                }
            }
            
            // Handle video link
            if ($mediaType === 'video_link' && !empty($videoLink)) {
                if (!filter_var($videoLink, FILTER_VALIDATE_URL)) {
                    throw new Exception("Please provide a valid video URL");
                }
                $finalVideoLink = $videoLink;
            }
            
            // Insert into database
            $stmt = $conn->prepare("
                INSERT INTO news (title, content, category, media_type, image_path, video_path, video_link) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->bind_param("sssssss", $title, $content, $category, $mediaType, $imagePath, $videoPath, $finalVideoLink);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = "News added successfully!";
            } else {
                throw new Exception("Database error: " . $stmt->error);
            }
            
            $stmt->close();
            
        } catch (Exception $e) {
            // Clean up uploaded files if there was an error
            if (!empty($imagePath) && file_exists($imagePath)) unlink($imagePath);
            if (!empty($videoPath) && file_exists($videoPath)) unlink($videoPath);
            $response['message'] = $e->getMessage();
        }
        
        echo json_encode($response);
        exit;
    }
    
    // Get news for display
    if ($_POST['action'] == 'get_news') {
        $category = $_POST['category'] ?? 'all';
        
        $query = "SELECT * FROM news WHERE status = 'active'";
        $params = [];
        $types = "";
        
        if ($category !== 'all') {
            $query .= " AND category = ?";
            $params[] = $category;
            $types .= "s";
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $news = [];
        while ($row = $result->fetch_assoc()) {
            $news[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'content' => $row['content'],
                'category' => $row['category'],
                'media_type' => $row['media_type'],
                'image' => $row['image_path'],
                'video' => $row['video_path'],
                'video_link' => $row['video_link'],
                'created_at' => date('M j, Y g:i A', strtotime($row['created_at']))
            ];
        }
        
        echo json_encode($news);
        exit;
    }
    
    // Delete news
    if ($_POST['action'] == 'delete_news') {
        $delete_id = intval($_POST['delete_id']);
        
        try {
            // Get file paths to delete them
            $stmt = $conn->prepare("SELECT image_path, video_path FROM news WHERE id = ?");
            $stmt->bind_param("i", $delete_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            if ($row) {
                if (!empty($row['image_path']) && file_exists($row['image_path'])) {
                    unlink($row['image_path']);
                }
                if (!empty($row['video_path']) && file_exists($row['video_path'])) {
                    unlink($row['video_path']);
                }
            }
            
            // Delete from database
            $del_stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
            $del_stmt->bind_param("i", $delete_id);
            
            if ($del_stmt->execute()) {
                $response = ['success' => true, 'message' => "News deleted successfully!"];
            } else {
                throw new Exception("Database error: " . $del_stmt->error);
            }
            
            $del_stmt->close();
            
        } catch (Exception $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        
        echo json_encode($response);
        exit;
    }
}

// Fetch all news for initial load
$newsResult = $conn->query("SELECT * FROM news WHERE status = 'active' ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Awash Bank School Fees Management System</title>
    <style>
        :root {
            --primary-color: #005baa;
            --primary-dark: #003e7e;
            --secondary-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        html, body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            min-height: 100vh; 
            background-color: #f7f9fb; 
        }
        
        body { 
            display: flex; 
            flex-direction: column; 
        }
        
        .topbar { 
            background:#005baa; 
            color:white; 
            padding:12px 20px; 
            position:fixed; 
            top:0; 
            left:0; 
            right:0; 
            z-index:1000; 
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .sidebar { 
            width:220px; 
            background:#222; 
            color:white; 
            position:fixed; 
            top:0; 
            bottom:0; 
            left:-220px; 
            transition:left 0.3s; 
            padding-top:60px; 
            z-index:999; 
            overflow:auto; 
        }
        
        .sidebar a { 
            display:block; 
            color:white; 
            padding:10px 15px; 
            text-decoration:none; 
            border-bottom:1px solid #333; 
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .sidebar a:hover { 
            background:#005baa; 
            padding-left: 20px;
        }
        
        .menu-btn { 
            font-size:20px; 
            cursor:pointer; 
            background: none;
            border: none;
            color: white;
            padding: 6px;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        .menu-btn:hover {
            background: rgba(255,255,255,0.1);
        }
        
        #main { 
            flex:1; 
            margin-left:0; 
            margin-top:60px; 
            transition:margin-left 0.3s; 
            padding:15px; 
            padding-bottom:60px; 
        }
        
        .content-shift {
            margin-left: 220px;
        }
        
        .footer { 
            text-align:center; 
            padding:12px; 
            background:#005baa; 
            color:white; 
            font-size:12px; 
            position:relative;
            margin-top: 30px;
        }
        
        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 70px;
            right: 15px;
            z-index: 1050;
            max-width: 300px;
        }
        
        .toast {
            background: white;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            border-left: 3px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            font-size: 13px;
        }
        
        .toast.show {
            transform: translateX(0);
        }
        
        .toast.success { border-left-color: var(--secondary-color); }
        .toast.error { border-left-color: var(--danger-color); }
        .toast.warning { border-left-color: var(--warning-color); }
        
        .toast-icon {
            font-size: 16px;
        }
        
        /* Compact Widget Styles */
        .widgets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .widget {
            background: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 3px solid var(--primary-color);
        }
        
        .widget:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .widget.students { border-left-color: var(--info-color); }
        .widget.payments { border-left-color: var(--secondary-color); }
        
        .widget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .widget-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .widget-icon {
            font-size: 18px;
            padding: 6px;
            border-radius: 6px;
            background: rgba(0, 91, 170, 0.1);
        }
        
        .widget-value {
            font-size: 22px;
            font-weight: 700;
            color: var(--primary-color);
            margin: 8px 0;
        }
        
        .widget-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 10px;
        }
        
        .stat-item {
            text-align: center;
            padding: 8px 5px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        
        .stat-value {
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 2px;
        }
        
        .stat-label {
            color: #666;
            font-size: 11px;
        }
        
        /* Compact Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 12px;
            margin: 15px 0;
        }
        
        .action-btn {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: var(--dark-color);
        }
        
        .action-btn:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .action-icon {
            font-size: 18px;
            margin-bottom: 5px;
            display: block;
        }
        
        .action-text {
            font-size: 12px;
            font-weight: 500;
        }
        
        /* Compact News Management */
        .news-management {
            background: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        
        .news-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .news-categories {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }
        
        .category-btn {
            padding: 6px 12px;
            border: 1px solid #ddd;
            border-radius: 16px;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 12px;
        }
        
        .category-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        /* Compact 4-Column Grid Layout */
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .news-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #e9ecef;
            transition: all 0.3s;
            position: relative;
            display: flex;
            flex-direction: column;
            height: 200px;
            overflow: hidden;
        }
        
        .news-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .news-category {
            position: absolute;
            top: 8px;
            right: 8px;
            background: var(--primary-color);
            color: white;
            padding: 3px 6px;
            border-radius: 10px;
            font-size: 9px;
        }
        
        .news-title {
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--dark-color);
            font-size: 13px;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .news-content {
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex-grow: 1;
            line-height: 1.4;
        }
        
        .news-media {
            margin: 6px 0;
            border-radius: 6px;
            overflow: hidden;
            max-height: 80px;
        }
        
        .news-media img, .news-media video {
            width: 100%;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .news-date {
            font-size: 10px;
            color: #999;
            margin-bottom: 8px;
        }
        
        .news-actions {
            display: flex;
            gap: 6px;
            margin-top: auto;
        }
        
        .btn {
            padding: 4px 8px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 11px;
            transition: all 0.3s;
        }
        
        .btn-view {
            background: var(--primary-color);
            color: white;
            flex: 2;
        }
        
        .btn-delete {
            background: var(--danger-color);
            color: white;
            flex: 1;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        /* Compact Modal Styles */
        .modal { 
            display:none; 
            position:fixed; 
            top:0; 
            left:0; 
            right:0; 
            bottom:0; 
            background: rgba(0,0,0,0.5); 
            justify-content:center; 
            align-items:center; 
            z-index:2000; 
        }
        
        .modal-content { 
            background:white; 
            padding:20px; 
            border-radius:8px; 
            width:90%; 
            max-width:400px; 
            text-align:left; 
            max-height:85vh; 
            overflow-y:auto; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        
        .form-group {
            margin-bottom: 12px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 4px;
            font-weight: 600;
            color: var(--dark-color);
            font-size: 13px;
        }
        
        .form-control {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
            box-sizing: border-box;
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .modal-buttons {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .modal-buttons button {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
        }
        
        .btn-preview {
            background: #4CAF50;
            color: white;
        }
        
        .btn-save {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-cancel {
            background: #6c757d;
            color: white;
        }
        
        /* Compact Preview Modal */
        .preview-content {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin: 12px 0;
        }
        
        .preview-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 8px;
        }
        
        .preview-category {
            display: inline-block;
            background: var(--primary-color);
            color: white;
            padding: 3px 6px;
            border-radius: 10px;
            font-size: 11px;
            margin-bottom: 8px;
        }
        
        .preview-text {
            line-height: 1.5;
            color: #333;
            font-size: 13px;
        }
        
        .preview-media {
            margin: 10px 0;
            text-align: center;
        }
        
        .preview-media img, .preview-media video {
            max-width: 100%;
            max-height: 150px;
            border-radius: 6px;
        }
        
        /* Loading States */
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            #main {
                padding: 10px;
            }
            
            .widgets-grid {
                grid-template-columns: 1fr;
            }
            
            .widget-stats {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .news-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .news-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .toast-container {
                right: 10px;
                left: 10px;
                max-width: none;
            }
        }
        
        @media (max-width: 480px) {
            #main {
                padding: 8px;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .news-grid {
                grid-template-columns: 1fr;
            }
            
            .widget {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
<div class="topbar">
    <div style="display: flex; align-items: center; gap: 12px;">
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
        <img src="logo awash.png" alt="Awash Bank Logo" style="width:35px; height:35px; object-fit:contain;">
    </div>
    <div style="display: flex; align-items: center; gap: 15px; font-size: 14px;">
        <span>Welcome, <?=htmlspecialchars($admin_name)?></span>
        <a href="admin_logout.php" style="color:white; text-decoration:none; padding: 6px 12px; background: rgba(255,255,255,0.1); border-radius: 4px; font-size: 13px;">Logout</a>
    </div>
</div>

<div class="sidebar" id="sidebar">
    <a href="admin_dashboard.php" style="background:#005baa;">🏠 Dashboard</a>
    <a href="view_information.php">📖 View Information</a>
    <a href="approve_registration.php">✅ Approve Registration</a>
    <a href="approve_payments.php">💰 Approve Payments</a>
    <a href="generate_report.php">📊 Generate Report</a>
    <a href="update_school.php">🏫 Update School Info</a>
    <a href="reset_password.php">🔐 Reset Password</a>
    <a href="manage_students.php">Manage Students</a>
    <a href="manage_staff.php">Mnage Staff</a>
    <a href="view_survey.php">feedBack</a>
    <a href="admin_problems.php"><i class="fas fa-life-ring"></i> Problem Management</a>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<div id="main">
    <!-- Compact Header Section -->
    <div style="text-align: center; margin-bottom: 20px;">
        <img src="logo awash.png" alt="Awash Bank Logo" style="width:80px; height:80px; object-fit:contain;">
        <h1 style="color: #005baa; margin: 8px 0 4px 0; font-size: 20px;">Awash Bank School Management</h1>
        <p style="color: #666; font-size: 14px;">Admin Dashboard</p>
    </div>

    <!-- Compact Quick Actions -->
    <div class="quick-actions">
        <a href="approve_registration.php" class="action-btn">
            <span class="action-icon">✅</span>
            <span class="action-text">Approve Registrations</span>
        </a>
        <a href="approve_payments.php" class="action-btn">
            <span class="action-icon">💰</span>
            <span class="action-text">Verify Payments</span>
        </a>
        <a href="manage_students.php" class="action-btn">
            <span class="action-icon">👥</span>
            <span class="action-text">Manage Students</span>
        </a>
        <a href="manage_staff.php" class="action-btn">
            <span class="action-icon">👨‍💼</span>
            <span class="action-text">Manage Staff</span>
        </a>
        <button class="action-btn" onclick="openNewsModal()">
            <span class="action-icon">📰</span>
            <span class="action-text">Add News</span>
        </button>
    </div>

    <!-- Compact Statistics Widgets -->
<div class="widgets-grid">
    <div class="widget students">
        <div class="widget-header">
            <div class="widget-title">👥 Student Management</div>
            <div class="widget-icon">📊</div>
        </div>
        <div class="widget-value"><?= $total_students ?></div>
        <div class="widget-stats">
            <div class="stat-item">
                <div class="stat-value" style="color: var(--secondary-color);"><?= $approved_students ?></div>
                <div class="stat-label">Approved</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: var(--warning-color);"><?= $pending_students ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: var(--danger-color);"><?= $rejected_students ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>
    </div>

    <div class="widget payments">
        <div class="widget-header">
            <div class="widget-title">💰 Payment Overview</div>
            <div class="widget-icon">💳</div>
        </div>
        <div class="widget-value"><?= $total_payments ?></div>
        <div class="widget-stats">
            <div class="stat-item">
                <div class="stat-value" style="color: var(--secondary-color);"><?= $verified_payments ?></div>
                <div class="stat-label">Verified</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: var(--info-color);"><?= $manager_verified ?></div>
                <div class="stat-label">Manager Verified</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: var(--warning-color);"><?= $pending_payments ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
        <!-- Revenue Summary -->
        <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #eee;">
            <div style="display: flex; justify-content: space-between; font-size: 12px;">
                <span style="color: #666;">Verified Revenue:</span>
                <span style="font-weight: 600; color: var(--secondary-color);">ETB <?= number_format($total_revenue, 0) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; margin-top: 4px;">
                <span style="color: #666;">Pending Revenue:</span>
                <span style="font-weight: 600; color: var(--warning-color);">ETB <?= number_format($pending_revenue, 0) ?></span>
            </div>
        </div>
    </div>
</div>
    <!-- Compact News Management Section -->
    <div class="news-management">
        <div class="news-header">
            <h2 style="color: #005baa; margin: 0; font-size: 18px;">📰 News & Announcements</h2>
            <div>
                <button onclick="openNewsModal()" style="padding: 8px 16px; background: var(--primary-color); color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px;">
                    + Add News
                </button>
            </div>
        </div>
        
        <div class="news-categories">
            <button class="category-btn active" onclick="filterNews('all')">All News</button>
            <?php foreach($news_categories as $category): ?>
                <button class="category-btn" onclick="filterNews('<?= $category ?>')"><?= $category ?></button>
            <?php endforeach; ?>
        </div>
        
        <div class="news-grid" id="newsGrid">
            <?php if ($newsResult && $newsResult->num_rows > 0): ?>
                <?php while($row = $newsResult->fetch_assoc()): ?>
                    <div class="news-card">
                        <div class="news-category"><?= $row['category'] ?></div>
                        <div class="news-title"><?= htmlspecialchars($row['title']) ?></div>
                        
                        <?php if ($row['media_type'] === 'image' && !empty($row['image_path'])): ?>
                            <div class="news-media">
                                <img src="<?= $row['image_path'] ?>" alt="<?= htmlspecialchars($row['title']) ?>">
                            </div>
                        <?php elseif ($row['media_type'] === 'video' && !empty($row['video_path'])): ?>
                            <div class="news-media">
                                <video controls>
                                    <source src="<?= $row['video_path'] ?>" type="video/mp4">
                                </video>
                            </div>
                        <?php elseif ($row['media_type'] === 'video_link' && !empty($row['video_link'])): ?>
                            <div class="news-media">
                                <a href="<?= $row['video_link'] ?>" target="_blank" style="color: #005baa; text-decoration: none; font-size: 11px;">
                                    📹 Watch Video
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <div class="news-content"><?= nl2br(htmlspecialchars($row['content'])) ?></div>
                        <div class="news-date"><?= date('M j, Y g:i A', strtotime($row['created_at'])) ?></div>
                        <div class="news-actions">
                            <button class="btn btn-view" onclick="viewNews(<?= $row['id'] ?>)">View</button>
                            <button class="btn btn-delete" onclick="deleteNews(<?= $row['id'] ?>)">Delete</button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 30px; color: #666; grid-column: 1 / -1;">
                    <div style="font-size: 24px; margin-bottom: 8px;">📰</div>
                    <h3 style="font-size: 16px; margin-bottom: 8px;">No News Available</h3>
                    <p style="font-size: 13px;">Click the "Add News" button to create your first announcement.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>



<!-- Compact Add News Modal -->
<div class="modal" id="newsModal">
    <div class="modal-content">
        <h3 style="text-align:center; color:#005baa; margin-bottom:15px; font-size: 16px;">Add News/Announcement</h3>
        <form id="newsForm" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group full-width">
                    <label>Title</label>
                    <input type="text" name="newsTitle" id="newsTitle" class="form-control" placeholder="Enter news title" required>
                </div>
                
                <div class="form-group">
                    <label>Category</label>
                    <select name="newsCategory" id="newsCategory" class="form-control">
                        <?php foreach($news_categories as $category): ?>
                            <option value="<?= $category ?>"><?= $category ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Type</label>
                    <select name="newsType" id="newsType" onchange="toggleNewsFields()" class="form-control">
                        <option value="text">Text Only</option>
                        <option value="image">With Image</option>
                        <option value="video">With Video</option>
                        <option value="video_link">With Video Link</option>
                    </select>
                </div>
                
                <div class="form-group full-width" id="contentField">
                    <label>Content</label>
                    <textarea name="newsContent" id="newsContent" class="form-control" placeholder="Enter news content" required></textarea>
                </div>
                
                <div class="form-group full-width" id="imageField" style="display: none;">
                    <label>Image Upload</label>
                    <input type="file" name="newsImage" id="newsImage" accept="image/*" class="form-control">
                </div>
                
                <div class="form-group full-width" id="videoField" style="display: none;">
                    <label>Video Upload</label>
                    <input type="file" name="newsVideo" id="newsVideo" accept="video/*" class="form-control">
                </div>
                
                <div class="form-group full-width" id="linkField" style="display: none;">
                    <label>Video Link (YouTube, Vimeo, etc.)</label>
                    <input type="text" name="newsVideoLink" id="newsVideoLink" placeholder="https://youtube.com/..." class="form-control">
                </div>
            </div>
            
            <div class="modal-buttons">
                <button type="button" class="btn-preview" onclick="previewNews()">Preview</button>
                <button type="submit" class="btn-save" id="submitNewsBtn">Save News</button>
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Compact Preview Modal -->
<div class="modal" id="previewModal">
    <div class="modal-content">
        <h3 style="text-align:center; color:#005baa; margin-bottom:15px; font-size: 16px;">Preview News</h3>
        <div id="previewContent"></div>
        <div class="modal-buttons">
            <button type="button" class="btn-save" onclick="closePreview()" style="flex: 1;">Close Preview</button>
        </div>
    </div>
</div>

<script>
// Global variables
let currentNewsCategory = 'all';

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    // Set current year and datetime
    document.getElementById("year").textContent = new Date().getFullYear();
    updateDateTime();
    setInterval(updateDateTime, 1000);
});

// Toast Notification System
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${type === 'success' ? '✅' : type === 'error' ? '❌' : '⚠️'}</div>
        <div>${message}</div>
    `;
    
    toastContainer.appendChild(toast);
    
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// News Management Functions
function toggleNewsFields() {
    const type = document.getElementById('newsType').value;
    document.getElementById('imageField').style.display = type === 'image' ? 'block' : 'none';
    document.getElementById('videoField').style.display = type === 'video' ? 'block' : 'none';
    document.getElementById('linkField').style.display = type === 'video_link' ? 'block' : 'none';
}

async function loadNews(category = 'all') {
    try {
        const response = await fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `ajax_request=1&action=get_news&category=${category}`
        });
        
        const news = await response.json();
        renderNewsGrid(news);
    } catch (error) {
        console.error('Error loading news:', error);
        showToast('Error loading news', 'error');
    }
}

function renderNewsGrid(news) {
    const newsGrid = document.getElementById('newsGrid');
    
    if (news.length === 0) {
        newsGrid.innerHTML = `
            <div style="text-align: center; padding: 30px; color: #666; grid-column: 1 / -1;">
                <div style="font-size: 24px; margin-bottom: 8px;">📰</div>
                <h3 style="font-size: 16px; margin-bottom: 8px;">No News Available</h3>
                <p style="font-size: 13px;">Click the "Add News" button to create your first announcement.</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    news.forEach(item => {
        html += `
            <div class="news-card">
                <div class="news-category">${item.category}</div>
                <div class="news-title">${item.title}</div>
                
                ${item.media_type === 'image' && item.image ? `
                    <div class="news-media">
                        <img src="${item.image}" alt="${item.title}">
                    </div>
                ` : ''}
                
                ${item.media_type === 'video' && item.video ? `
                    <div class="news-media">
                        <video controls>
                            <source src="${item.video}" type="video/mp4">
                        </video>
                    </div>
                ` : ''}
                
                ${item.media_type === 'video_link' && item.video_link ? `
                    <div class="news-media">
                        <a href="${item.video_link}" target="_blank" style="color: #005baa; text-decoration: none; font-size: 11px;">
                            📹 Watch Video
                        </a>
                    </div>
                ` : ''}
                
                <div class="news-content">${item.content}</div>
                <div class="news-date">${item.created_at}</div>
                <div class="news-actions">
                    <button class="btn btn-view" onclick="viewNews(${item.id})">View</button>
                    <button class="btn btn-delete" onclick="deleteNews(${item.id})">Delete</button>
                </div>
            </div>
        `;
    });
    
    newsGrid.innerHTML = html;
}

function filterNews(category) {
    currentNewsCategory = category;
    document.querySelectorAll('.category-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    loadNews(category);
}

async function deleteNews(id) {
    if (!confirm('Are you sure you want to delete this news item?')) return;
    
    try {
        const response = await fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `ajax_request=1&action=delete_news&delete_id=${id}`
        });
        
        const result = await response.json();
        if (result.success) {
            showToast('News deleted successfully', 'success');
            loadNews(currentNewsCategory);
        } else {
            showToast('Error deleting news: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Error deleting news:', error);
        showToast('Error deleting news', 'error');
    }
}

function viewNews(id) {
    // For now, just show a message. You can expand this to show full news in a modal
    showToast('Viewing news item ID: ' + id, 'info');
}

// Preview News Function
function previewNews() {
    const title = document.getElementById('newsTitle').value.trim();
    const content = document.getElementById('newsContent').value.trim();
    const category = document.getElementById('newsCategory').value;
    const mediaType = document.getElementById('newsType').value;
    
    if (!title || !content) {
        showToast('Please fill in title and content first', 'warning');
        return;
    }
    
    let previewHTML = `
        <div class="preview-content">
            <div class="preview-category">${category}</div>
            <div class="preview-title">${title}</div>
            <div class="preview-text">${content.replace(/\n/g, '<br>')}</div>
    `;
    
    // Handle image preview
    const imageInput = document.getElementById('newsImage');
    if (mediaType === 'image' && imageInput.files.length > 0) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewHTML += `
                <div class="preview-media">
                    <img src="${e.target.result}" alt="Preview Image">
                </div>
            `;
            previewHTML += '</div>';
            document.getElementById('previewContent').innerHTML = previewHTML;
            openPreviewModal();
        };
        reader.readAsDataURL(imageInput.files[0]);
        return;
    }
    
    // Handle video preview
    const videoInput = document.getElementById('newsVideo');
    if (mediaType === 'video' && videoInput.files.length > 0) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewHTML += `
                <div class="preview-media">
                    <video controls>
                        <source src="${e.target.result}" type="video/mp4">
                    </video>
                </div>
            `;
            previewHTML += '</div>';
            document.getElementById('previewContent').innerHTML = previewHTML;
            openPreviewModal();
        };
        reader.readAsDataURL(videoInput.files[0]);
        return;
    }
    
    // Handle video link
    const videoLink = document.getElementById('newsVideoLink').value;
    if (mediaType === 'video_link' && videoLink) {
        previewHTML += `
            <div class="preview-media">
                <a href="${videoLink}" target="_blank" style="color: #005baa; text-decoration: none;">
                    📹 Watch Video: ${videoLink}
                </a>
            </div>
        `;
    }
    
    previewHTML += '</div>';
    document.getElementById('previewContent').innerHTML = previewHTML;
    openPreviewModal();
}

// UI Helpers
function toggleMenu() {
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('main');
    const isOpen = sidebar.style.left === '0px';
    
    sidebar.style.left = isOpen ? '-220px' : '0px';
    main.classList.toggle('content-shift', !isOpen);
}

function openNewsModal() {
    document.getElementById('newsModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('newsModal').style.display = 'none';
    document.getElementById('newsForm').reset();
    toggleNewsFields(); // Reset to default state
}

function openPreviewModal() {
    document.getElementById('previewModal').style.display = 'flex';
}

function closePreview() {
    document.getElementById('previewModal').style.display = 'none';
}

function updateDateTime() {
    const now = new Date();
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric', 
        hour: '2-digit', 
        minute: '2-digit'
    };
    document.getElementById("datetime").textContent = now.toLocaleString('en-US', options);
}

// Close modals when clicking outside
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
}

// AJAX Form Submission for News
document.getElementById('newsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submitNewsBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="loading"></span> Saving...';
    submitBtn.disabled = true;
    
    try {
        const formData = new FormData(this);
        formData.append('ajax_request', '1');
        formData.append('action', 'add_news');
        
        const response = await fetch('', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast(result.message, 'success');
            closeModal();
            loadNews(currentNewsCategory);
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        console.error('Error submitting news:', error);
        showToast('Error saving news', 'error');
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
});

// Initialize news fields on page load
toggleNewsFields();
</script>
<!-- Footer Section -->
<footer style="
    background: linear-gradient(135deg, #003366 0%, #005baa 100%);
    color: white;
    padding: 30px 20px;
    margin-top: 50px;
    border-top: 4px solid #ffcc00;
">
    <div style="
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 20px;
        text-align: center;
    ">
        <!-- Logo and Bank Name -->
        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
            <img src="logo awash.png" alt="Awash Bank Logo" style="
                width: 50px;
                height: 50px;
                object-fit: contain;
                filter: brightness(0) invert(1);
            ">
            <div>
                <h3 style="margin: 0; font-weight: 700; color: white;">Awash Bank</h3>
                <p style="margin: 5px 0 0 0; font-size: 14px; opacity: 0.9;">
                    School Fee Management System
                </p>
            </div>
        </div>

        <!-- Contact Information -->
        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 30px; margin: 15px 0;">
            <div style="font-size: 14px;">
                <strong>📞 Customer Service</strong><br>
                <span style="opacity: 0.9;">+251 11 5 57 57 57</span>
            </div>
            <div style="font-size: 14px;">
                <strong>📧 Email</strong><br>
                <span style="opacity: 0.9;">info@awashbank.com</span>
            </div>
            <div style="font-size: 14px;">
                <strong>🌐 Website</strong><br>
                <span style="opacity: 0.9;">www.awashbank.com</span>
            </div>
        </div>

        <!-- Copyright -->
        <div style="
            border-top: 1px solid rgba(255,255,255,0.2);
            padding-top: 20px;
            width: 100%;
            font-size: 13px;
            opacity: 0.8;
        ">
            <p style="margin: 0;">
                &copy; <?php echo date('Y'); ?> Awash International Bank S.C. All rights reserved. 
                | School Fee Management System v2.0
            </p>
            <p style="margin: 8px 0 0 0; font-size: 12px;">
                This system is designed for educational fee management and administrative purposes.
            </p>
        </div>
    </div>
</footer>
</body>
</html>
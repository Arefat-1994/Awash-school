<?php
session_start();
ob_start();
include('config.php');

// Redirect if not logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}
$admin_name = $_SESSION['admin'];

// Create upload directories if they don't exist
$imageDir = 'uploads/images/';
$videoDir = 'uploads/videos/';
if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);
if (!is_dir($videoDir)) mkdir($videoDir, 0777, true);

$message = '';
$error = '';

// News categories
$news_categories = ['General', 'Announcement', 'Update', 'Event', 'Promotion'];

// Handle AJAX requests
if (isset($_POST['ajax_request'])) {
    // Clear any previous output
    ob_clean();
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'add_news') {
        $title = trim($_POST['newsTitle'] ?? '');
        $content = trim($_POST['newsContent'] ?? '');
        $category = trim($_POST['newsCategory'] ?? 'General');
        $videoLink = trim($_POST['newsVideoLink'] ?? '');
        
        $response = ['success' => false, 'message' => ''];
        
        if (empty($title) || empty($content)) {
            $response['message'] = "Title and content are required!";
            echo json_encode($response);
            exit();
        }
        
        $image_path = "";
        $video_path = "";
        $media_type = "text";

        // Upload image
        if (!empty($_FILES['newsImage']['name']) && $_FILES['newsImage']['error'] === UPLOAD_ERR_OK) {
            $allowedImageTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $imageType = mime_content_type($_FILES['newsImage']['tmp_name']);
            
            if (in_array($imageType, $allowedImageTypes)) {
                $image_path = $imageDir . time() . '_' . basename($_FILES['newsImage']['name']);
                if (move_uploaded_file($_FILES['newsImage']['tmp_name'], $image_path)) {
                    $media_type = "image";
                } else {
                    $response['message'] = "Failed to upload image.";
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response['message'] = "Invalid image format. Only JPG, PNG, GIF are allowed.";
                echo json_encode($response);
                exit();
            }
        }

        // Upload video
        if (!empty($_FILES['newsVideo']['name']) && $_FILES['newsVideo']['error'] === UPLOAD_ERR_OK) {
            $allowedVideoTypes = ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo'];
            $videoType = mime_content_type($_FILES['newsVideo']['tmp_name']);
            
            if (in_array($videoType, $allowedVideoTypes)) {
                $video_path = $videoDir . time() . '_' . basename($_FILES['newsVideo']['name']);
                if (move_uploaded_file($_FILES['newsVideo']['tmp_name'], $video_path)) {
                    $media_type = "video";
                } else {
                    $response['message'] = "Failed to upload video.";
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response['message'] = "Invalid video format. Only MP4, MPEG, MOV, AVI are allowed.";
                echo json_encode($response);
                exit();
            }
        }

        // Handle video link
        if (!empty($videoLink)) {
            if (filter_var($videoLink, FILTER_VALIDATE_URL)) {
                $media_type = "video_link";
            } else {
                $response['message'] = "Please provide a valid video URL.";
                echo json_encode($response);
                exit();
            }
        }

        // Insert into database
        $stmt = $conn->prepare("INSERT INTO news (title, content, category, media_type, image_path, video_path, video_link, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())");
        $stmt->bind_param("ssssssss", $title, $content, $category, $media_type, $image_path, $video_path, $videoLink, $admin_name);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = "News saved successfully!";
        } else {
            $response['message'] = "Failed to save news: " . $stmt->error;
        }
        $stmt->close();
        
        echo json_encode($response);
        exit();
    }
    
    if ($_POST['action'] === 'delete_news') {
        $delete_id = intval($_POST['delete_id']);
        $response = ['success' => false, 'message' => ''];
        
        // Get file paths before deleting
        $stmt = $conn->prepare("SELECT image_path, video_path FROM news WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        if ($row) {
            // Delete associated files
            if (!empty($row['image_path']) && file_exists($row['image_path'])) {
                unlink($row['image_path']);
            }
            if (!empty($row['video_path']) && file_exists($row['video_path'])) {
                unlink($row['video_path']);
            }
        }
        $stmt->close();
        
        // Delete from database
        $del_stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
        $del_stmt->bind_param("i", $delete_id);
        if ($del_stmt->execute()) {
            $response['success'] = true;
            $response['message'] = "News deleted successfully!";
        } else {
            $response['message'] = "Failed to delete news: " . $del_stmt->error;
        }
        $del_stmt->close();
        
        echo json_encode($response);
        exit();
    }
    
    if ($_POST['action'] === 'get_news') {
        $category = $_POST['category'] ?? 'all';
        $query = "SELECT * FROM news WHERE status = 'active'";
        if ($category !== 'all') {
            $query .= " AND category = ?";
        }
        $query .= " ORDER BY created_at DESC, id DESC";
        
        $stmt = $conn->prepare($query);
        if ($category !== 'all') {
            $stmt->bind_param("s", $category);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $news = [];
        while($row = $result->fetch_assoc()) {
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
        $stmt->close();
        
        echo json_encode($news);
        exit();
    }
}

// Fetch all news for initial page load
$newsResult = $conn->query("SELECT * FROM news WHERE status = 'active' ORDER BY created_at DESC, id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manager Dashboard - News Management</title>
    <style>
        :root {
            --primary-color: #005baa;
            --secondary-color: #003f7f;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --light-bg: #f7f9fb;
            --white: #ffffff;
            --gray: #666;
            --light-gray: #e9ecef;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body { 
            font-family: Arial, sans-serif; 
            background: var(--light-bg); 
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .topbar { 
            background: var(--primary-color); 
            color: var(--white); 
            padding: 12px 20px; 
            text-align: right; 
            position: fixed; 
            top: 0; 
            left: 0; 
            right: 0; 
            z-index: 1000; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .menu-btn { 
            font-size: 20px; 
            cursor: pointer; 
            float: left; 
            margin-right: 15px;
        }
        
        .sidebar { 
            width: 220px; 
            background: #222; 
            color: var(--white); 
            position: fixed; 
            top: 0; 
            bottom: 0; 
            left: -220px; 
            transition: left 0.3s; 
            padding-top: 60px; 
            z-index: 999; 
        }
        
        .sidebar a { 
            display: block; 
            padding: 12px 20px; 
            color: var(--white); 
            text-decoration: none; 
            border-bottom: 1px solid #333; 
            font-size: 14px;
        }
        
        .sidebar a:hover, .sidebar a.active { 
            background: var(--primary-color); 
        }
        
        #main { 
            flex: 1; 
            margin-top: 60px; 
            transition: margin-left 0.3s; 
            padding: 20px;
        }
        
        #main.content-shift {
            margin-left: 220px;
        }
        
        .footer { 
            background: var(--primary-color); 
            color: var(--white); 
            text-align: center; 
            padding: 12px; 
            font-size: 12px; 
            position: relative;
            margin-top: auto;
        }
        
        /* News Management Styles */
        .news-management {
            background: var(--white);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .news-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .news-categories {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .category-btn {
            padding: 6px 12px;
            background: var(--light-gray);
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        
        .category-btn.active,
        .category-btn:hover {
            background: var(--primary-color);
            color: var(--white);
        }
        
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 16px;
        }
        
        .news-card {
            background: var(--white);
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            padding: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .news-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .news-category {
            background: var(--primary-color);
            color: var(--white);
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            display: inline-block;
            margin-bottom: 8px;
        }
        
        .news-title {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 8px;
            color: var(--primary-color);
        }
        
        .news-media {
            margin: 8px 0;
        }
        
        .news-media img,
        .news-media video {
            width: 100%;
            border-radius: 6px;
        }
        
        .news-content {
            font-size: 12px;
            color: var(--gray);
            line-height: 1.4;
            margin-bottom: 8px;
            max-height: 60px;
            overflow: hidden;
        }
        
        .news-date {
            font-size: 10px;
            color: var(--gray);
            margin-bottom: 12px;
        }
        
        .news-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 11px;
            transition: background 0.3s;
        }
        
        .btn-view {
            background: var(--primary-color);
            color: var(--white);
        }
        
        .btn-delete {
            background: var(--danger-color);
            color: var(--white);
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }
        
        .modal-content {
            background: var(--white);
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        
        .form-group {
            margin-bottom: 12px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .modal-buttons {
            display: flex;
            gap: 8px;
            margin-top: 16px;
        }
        
        .modal-buttons button {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
        }
        
        .btn-preview {
            background: var(--warning-color);
            color: #000;
        }
        
        .btn-save {
            background: var(--success-color);
            color: var(--white);
        }
        
        .btn-cancel {
            background: var(--gray);
            color: var(--white);
        }
        
        /* Toast Notifications */
        #toastContainer {
            position: fixed;
            top: 70px;
            right: 20px;
            z-index: 3000;
        }
        
        .toast {
            background: var(--white);
            padding: 12px 16px;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            transform: translateX(100%);
            transition: transform 0.3s;
            min-width: 250px;
        }
        
        .toast.show {
            transform: translateX(0);
        }
        
        .toast.success {
            border-left: 4px solid var(--success-color);
        }
        
        .toast.error {
            border-left: 4px solid var(--danger-color);
        }
        
        .toast.warning {
            border-left: 4px solid var(--warning-color);
        }
        
        .toast.info {
            border-left: 4px solid var(--primary-color);
        }
        
        .toast-icon {
            font-size: 16px;
        }
        
        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Preview Styles */
        .preview-content {
            font-size: 13px;
        }
        
        .preview-category {
            background: var(--primary-color);
            color: var(--white);
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            display: inline-block;
            margin-bottom: 8px;
        }
        
        .preview-title {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 8px;
            color: var(--primary-color);
        }
        
        .preview-text {
            line-height: 1.4;
            margin-bottom: 12px;
        }
        
        .preview-media {
            margin: 12px 0;
        }
        
        .preview-media img,
        .preview-media video {
            max-width: 100%;
            border-radius: 6px;
        }
        
        /* View News Modal Styles */
        .view-modal-content {
            background: var(--white);
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .view-news-content {
            margin: 15px 0;
        }
        
        .view-news-title {
            font-size: 18px;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .view-news-text {
            line-height: 1.6;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .view-news-media {
            margin: 15px 0;
            text-align: center;
        }
        
        .view-news-media img,
        .view-news-media video {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
<div class="topbar">
    <span class="menu-btn" onclick="toggleMenu()">☰</span>
    <span style="float:right; margin-right:20px; font-size: 14px;">
        Welcome, Manager <?= htmlspecialchars($admin_name) ?> |
        <a href="shared_logout.php" style="color:white; text-decoration:none;">Logout</a>
    </span>
</div>

<div class="sidebar" id="sidebar">
    <a href="manager_dashboard.php">🏠 Home</a>
    <a href="view.php">📖 View Info</a>
    <a href="manager_verify_payment.php">💰 Verify Payments</a>
    <a href="report.php">📊 Reports</a>
    <a href="update.php">🏫 Update School</a>
    <a href="reset.php">🔐 Reset Password</a>
    <a href="news.php" class="active">📰 Manage News</a>
</div>

<div id="main">
    <!-- Toast Container -->
    <div id="toastContainer"></div>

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

<div class="footer">
    <img src="logo awash.png" alt="Awash Bank Logo" style="width: 16px; margin-bottom: 6px;">
    <div>© <span id="year"></span> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia</div>
    <div id="datetime" style="font-size: 11px; margin-top: 4px;"></div>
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
            <button type="button" class="btn-save" onclick="acceptAndSave()" style="flex: 1; background: var(--success-color);">Accept & Save</button>
        </div>
    </div>
</div>

<!-- View News Modal -->
<div class="modal" id="viewModal">
    <div class="view-modal-content">
        <h3 style="text-align:center; color:#005baa; margin-bottom:15px; font-size: 16px;">News Details</h3>
        <div id="viewContent"></div>
        <div class="modal-buttons">
            <button type="button" class="btn-cancel" onclick="closeViewModal()" style="flex: 1;">Close</button>
        </div>
    </div>
</div>

<script>
// Global variables
let currentNewsCategory = 'all';
let currentPreviewData = null;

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
        <div class="toast-icon">${type === 'success' ? '✅' : type === 'error' ? '❌' : type === 'warning' ? '⚠️' : 'ℹ️'}</div>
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

async function viewNews(id) {
    try {
        const response = await fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `ajax_request=1&action=get_news&category=all`
        });
        
        const news = await response.json();
        const newsItem = news.find(item => item.id === id);
        
        if (newsItem) {
            let viewHTML = `
                <div class="view-news-content">
                    <div class="preview-category">${newsItem.category}</div>
                    <div class="view-news-title">${newsItem.title}</div>
                    <div class="view-news-text">${newsItem.content.replace(/\n/g, '<br>')}</div>
            `;
            
            if (newsItem.media_type === 'image' && newsItem.image) {
                viewHTML += `
                    <div class="view-news-media">
                        <img src="${newsItem.image}" alt="${newsItem.title}">
                    </div>
                `;
            } else if (newsItem.media_type === 'video' && newsItem.video) {
                viewHTML += `
                    <div class="view-news-media">
                        <video controls>
                            <source src="${newsItem.video}" type="video/mp4">
                        </video>
                    </div>
                `;
            } else if (newsItem.media_type === 'video_link' && newsItem.video_link) {
                viewHTML += `
                    <div class="view-news-media">
                        <a href="${newsItem.video_link}" target="_blank" style="color: #005baa; text-decoration: none; font-size: 14px;">
                            📹 Watch Video: ${newsItem.video_link}
                        </a>
                    </div>
                `;
            }
            
            viewHTML += `
                <div style="margin-top: 15px; font-size: 12px; color: #666;">
                    Published: ${newsItem.created_at}
                </div>
            </div>`;
            
            document.getElementById('viewContent').innerHTML = viewHTML;
            openViewModal();
        }
    } catch (error) {
        console.error('Error loading news details:', error);
        showToast('Error loading news details', 'error');
    }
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
    
    // Store current form data for saving later
    currentPreviewData = {
        title: title,
        content: content,
        category: category,
        mediaType: mediaType,
        imageFile: document.getElementById('newsImage').files[0],
        videoFile: document.getElementById('newsVideo').files[0],
        videoLink: document.getElementById('newsVideoLink').value
    };
    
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

// Accept and save from preview
function acceptAndSave() {
    if (!currentPreviewData) {
        showToast('No preview data available', 'error');
        return;
    }
    
    // Submit the form directly
    document.getElementById('submitNewsBtn').click();
    closePreview();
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
    currentPreviewData = null;
}

function openPreviewModal() {
    document.getElementById('previewModal').style.display = 'flex';
}

function closePreview() {
    document.getElementById('previewModal').style.display = 'none';
}

function openViewModal() {
    document.getElementById('viewModal').style.display = 'flex';
}

function closeViewModal() {
    document.getElementById('viewModal').style.display = 'none';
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
</body>
</html>
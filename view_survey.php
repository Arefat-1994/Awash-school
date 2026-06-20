<?php
session_start();
include('config.php');

// Enhanced session check for shared login system
if (!isset($_SESSION['role'])) {
    header("Location: shared_login.php?error=not_logged_in");
    exit();
}

// Check if user has admin role
if ($_SESSION['role'] !== 'admin') {
    header("Location: shared_login.php?error=access_denied&required_role=admin");
    exit();
}

// Check if user is actually logged in
if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
    header("Location: shared_login.php?error=invalid_session");
    exit();
}

$admin_name = $_SESSION['username'];
$admin_role = $_SESSION['role'];

// Get display limit from request or set default
$display_limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$valid_limits = [2, 3, 4, 5, 10, 25, 50, 100];
if (!in_array($display_limit, $valid_limits)) {
    $display_limit = 10;
}

// Fetch all feedback/surveys from the database with limit
$feedback_query = "
    SELECT f.*, 
           COALESCE(s.full_name, br.full_name) as full_name,
           COALESCE(s.email, br.email) as student_email,
           COALESCE(s.account_number, br.account_number) as account_number
    FROM feedback f 
    LEFT JOIN students s ON f.student_id = s.id AND f.student_id IS NOT NULL
    LEFT JOIN branch_register br ON f.student_id = br.id AND f.student_id IS NOT NULL
    ORDER BY f.created_at DESC
    LIMIT ?
";
$stmt = $conn->prepare($feedback_query);
$stmt->bind_param("i", $display_limit);
$stmt->execute();
$feedback_result = $stmt->get_result();

// Handle feedback status update
if (isset($_POST['update_status'])) {
    $feedback_id = $_POST['feedback_id'];
    $status = $_POST['status'];
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    // Store admin name in reviewed_by (now VARCHAR in database)
    $update_stmt = $conn->prepare("UPDATE feedback SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
    $update_stmt->bind_param("sssi", $status, $admin_notes, $admin_name, $feedback_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_message'] = "Feedback status updated successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating feedback status: " . $conn->error;
    }
    
    header("Location: view_survey.php?limit=" . $display_limit);
    exit();
}

// Handle delete feedback
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $delete_stmt = $conn->prepare("DELETE FROM feedback WHERE id = ?");
    $delete_stmt->bind_param("i", $delete_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_message'] = "Feedback deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting feedback.";
    }
    
    header("Location: view_survey.php?limit=" . $display_limit);
    exit();
}

// Get statistics
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
    FROM feedback
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Student Feedback - Admin Dashboard</title>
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
        
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .topbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 12px 20px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 15px rgba(0, 91, 170, 0.3);
        }
        
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .dashboard-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .dashboard-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
            text-decoration: none;
            color: white;
        }
        
        .main-content {
            margin-top: 70px;
            padding: 20px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .page-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 30px;
            padding: 25px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        
        .page-title {
            color: var(--primary-color);
            font-size: 28px;
            font-weight: 700;
        }
        
        .page-description {
            color: #666;
            margin-top: 8px;
            font-size: 16px;
        }
        
        /* Display Control */
        .display-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .display-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-right: 10px;
        }
        
        .limit-select {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .limit-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
        }
        
        .limit-select:hover {
            border-color: var(--primary-color);
        }
        
        .items-count {
            font-size: 14px;
            color: #666;
            font-weight: 500;
        }
        
        .items-count strong {
            color: var(--primary-color);
        }
        
        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-top: 4px solid var(--primary-color);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.pending { border-top-color: var(--warning-color); }
        .stat-card.reviewed { border-top-color: var(--info-color); }
        .stat-card.resolved { border-top-color: var(--secondary-color); }
        
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        /* Feedback Table */
        .feedback-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }
        
        .feedback-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        
        .feedback-table th {
            background: var(--primary-color);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
        }
        
        .feedback-table td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            vertical-align: top;
        }
        
        .feedback-table tr:hover {
            background: #f8f9fa;
        }
        
        .feedback-table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-reviewed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-resolved {
            background: #d4edda;
            color: #155724;
        }
        
        .feedback-message {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .feedback-message.expanded {
            white-space: normal;
            max-width: none;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .btn-view {
            background: var(--info-color);
            color: white;
        }
        
        .btn-edit {
            background: var(--warning-color);
            color: #212529;
        }
        
        .btn-delete {
            background: var(--danger-color);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1100;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 0;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        
        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--primary-color);
            color: white;
            border-radius: 12px 12px 0 0;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 600;
        }
        
        .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .feedback-detail {
            margin-bottom: 20px;
        }
        
        .detail-row {
            display: flex;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .detail-label {
            font-weight: 600;
            min-width: 120px;
            color: #666;
        }
        
        .detail-value {
            flex: 1;
            color: #333;
        }
        
        .feedback-text {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            line-height: 1.6;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        
        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1050;
            max-width: 350px;
        }
        
        .toast {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            border-left: 4px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 12px;
            transform: translateX(400px);
            transition: transform 0.3s ease;
        }
        
        .toast.show {
            transform: translateX(0);
        }
        
        .toast.success { border-left-color: var(--secondary-color); }
        .toast.error { border-left-color: var(--danger-color); }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
                margin-top: 60px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .display-controls {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .modal-content {
                width: 95%;
                margin: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .topbar-right {
                flex-direction: column;
                gap: 10px;
            }
            
            .feedback-table th,
            .feedback-table td {
                padding: 10px 8px;
                font-size: 12px;
            }
            
            .display-controls {
                padding: 12px 15px;
            }
        }
    </style>
</head>
<body>
<div class="topbar">
    <div class="topbar-left">
        <img src="logo awash.png" alt="Awash Bank Logo" style="width:35px; height:35px; object-fit:contain; filter: brightness(0) invert(1);">
        <span style="font-weight: 600;">Awash Bank Admin Portal</span>
    </div>
    <div class="topbar-right">
        <a href="admin_dashboard.php" class="dashboard-btn">
            ← Back to Dashboard
        </a>
        <span style="color: white; margin-right: 15px;">
            Welcome, <?= htmlspecialchars($admin_name) ?>
            <span style="background: var(--danger-color); color: white; padding: 2px 8px; border-radius: 10px; font-size: 11px; margin-left: 5px;">
                ADMIN
            </span>
        </span>
        <a href="shared_logout.php" style="color:white; text-decoration:none; padding: 6px 12px; background: rgba(255,255,255,0.2); border-radius: 6px; font-size: 13px; transition: all 0.3s ease;">Logout</a>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer">
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="toast success show">
            <div class="toast-icon">✅</div>
            <div><?= $_SESSION['success_message'] ?></div>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="toast error show">
            <div class="toast-icon">❌</div>
            <div><?= $_SESSION['error_message'] ?></div>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
</div>

<div class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Student Feedback & Surveys</h1>
            <p class="page-description">Manage and review student feedback, suggestions, and survey responses</p>
        </div>
    </div>

    <!-- Display Controls -->
    <div class="display-controls">
        <div style="display: flex; align-items: center; gap: 10px;">
            <span class="display-label">Show:</span>
            <select class="limit-select" onchange="changeDisplayLimit(this.value)">
                <option value="2" <?= $display_limit == 2 ? 'selected' : '' ?>>2 items</option>
                <option value="3" <?= $display_limit == 3 ? 'selected' : '' ?>>3 items</option>
                <option value="4" <?= $display_limit == 4 ? 'selected' : '' ?>>4 items</option>
                <option value="5" <?= $display_limit == 5 ? 'selected' : '' ?>>5 items</option>
                <option value="10" <?= $display_limit == 10 ? 'selected' : '' ?>>10 items</option>
                <option value="25" <?= $display_limit == 25 ? 'selected' : '' ?>>25 items</option>
                <option value="50" <?= $display_limit == 50 ? 'selected' : '' ?>>50 items</option>
                <option value="100" <?= $display_limit == 100 ? 'selected' : '' ?>>100 items</option>
            </select>
        </div>
        <div class="items-count">
            Displaying <strong><?= min($display_limit, $feedback_result->num_rows) ?></strong> of <strong><?= $stats['total'] ?></strong> total feedback items
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $stats['total'] ?></div>
            <div class="stat-label">Total Feedback</div>
        </div>
        <div class="stat-card pending">
            <div class="stat-number"><?= $stats['pending'] ?></div>
            <div class="stat-label">Pending Review</div>
        </div>
        <div class="stat-card reviewed">
            <div class="stat-number"><?= $stats['reviewed'] ?></div>
            <div class="stat-label">Under Review</div>
        </div>
        <div class="stat-card resolved">
            <div class="stat-number"><?= $stats['resolved'] ?></div>
            <div class="stat-label">Resolved</div>
        </div>
    </div>

    <!-- Feedback Table -->
    <div class="feedback-section">
        <div class="section-header">
            <div class="section-title">All Student Feedback</div>
        </div>
        
        <?php if ($feedback_result && $feedback_result->num_rows > 0): ?>
            <div class="table-container">
                <table class="feedback-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Feedback</th>
                            <th>Email</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($feedback = $feedback_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($feedback['full_name']) ?></strong><br>
                                    <small style="color: #666;"><?= htmlspecialchars($feedback['account_number']) ?></small>
                                </td>
                                <td>
                                    <div class="feedback-message" id="message-<?= $feedback['id'] ?>">
                                        <?= htmlspecialchars(substr($feedback['feedback'], 0, 100)) ?>
                                        <?= strlen($feedback['feedback']) > 100 ? '...' : '' ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($feedback['email']) ?></td>
                                <td><?= date('M j, Y g:i A', strtotime($feedback['created_at'])) ?></td>
                                <td>
                                    <span class="status-badge status-<?= $feedback['status'] ?>">
                                        <?= ucfirst($feedback['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-view" onclick="viewFeedback(<?= $feedback['id'] ?>)">
                                            👁️ View
                                        </button>
                                        <button class="btn btn-edit" onclick="editFeedback(<?= $feedback['id'] ?>)">
                                            ✏️ Edit
                                        </button>
                                        <button class="btn btn-delete" onclick="deleteFeedback(<?= $feedback['id'] ?>)">
                                            🗑️ Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">💬</div>
                <h3>No Feedback Yet</h3>
                <p>Student feedback will appear here once they submit their responses.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- View Feedback Modal -->
<div class="modal" id="viewModal">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">Feedback Details</div>
            <button class="close-btn" onclick="closeModal('viewModal')">&times;</button>
        </div>
        <div class="modal-body" id="viewModalBody">
            <!-- Content will be loaded via JavaScript -->
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeModal('viewModal')">Close</button>
        </div>
    </div>
</div>

<!-- Edit Feedback Modal -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">Update Feedback Status</div>
            <button class="close-btn" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <div class="modal-body" id="editModalBody">
                <!-- Content will be loaded via JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-primary" name="update_status">Update Status</button>
            </div>
        </form>
    </div>
</div>

<script>
// Change display limit
function changeDisplayLimit(limit) {
    window.location.href = `view_survey.php?limit=${limit}`;
}

// Toast Notification System
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${type === 'success' ? '✅' : '❌'}</div>
        <div>${message}</div>
    `;
    
    toastContainer.appendChild(toast);
    
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

// Modal Functions
function openModal(modalId) {
    document.getElementById(modalId).classList.add('show');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}

// View Feedback Details
function viewFeedback(feedbackId) {
    fetch(`get_feedback_details.php?id=${feedbackId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const feedback = data.feedback;
                const modalBody = document.getElementById('viewModalBody');
                
                modalBody.innerHTML = `
                    <div class="feedback-detail">
                        <div class="detail-row">
                            <div class="detail-label">Student Name:</div>
                            <div class="detail-value">${feedback.full_name || 'N/A'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Account Number:</div>
                            <div class="detail-value">${feedback.account_number || 'N/A'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Email:</div>
                            <div class="detail-value">${feedback.email || 'N/A'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Submitted:</div>
                            <div class="detail-value">${new Date(feedback.created_at).toLocaleString()}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Status:</div>
                            <div class="detail-value">
                                <span class="status-badge status-${feedback.status}">
                                    ${feedback.status.charAt(0).toUpperCase() + feedback.status.slice(1)}
                                </span>
                            </div>
                        </div>
                        ${feedback.reviewed_by ? `
                        <div class="detail-row">
                            <div class="detail-label">Reviewed By:</div>
                            <div class="detail-value">${feedback.reviewed_by}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Reviewed At:</div>
                            <div class="detail-value">${feedback.reviewed_at ? new Date(feedback.reviewed_at).toLocaleString() : 'Not reviewed'}</div>
                        </div>
                        ` : ''}
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Feedback Message:</label>
                        <div class="feedback-text">${feedback.feedback}</div>
                    </div>
                    
                    ${feedback.admin_notes ? `
                    <div class="form-group">
                        <label class="form-label">Admin Notes:</label>
                        <div class="feedback-text" style="background: #e7f3ff;">${feedback.admin_notes}</div>
                    </div>
                    ` : ''}
                `;
                
                openModal('viewModal');
            } else {
                showToast('Error loading feedback details', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Error loading feedback details', 'error');
        });
}

// Edit Feedback Status
function editFeedback(feedbackId) {
    fetch(`get_feedback_details.php?id=${feedbackId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const feedback = data.feedback;
                const modalBody = document.getElementById('editModalBody');
                
                modalBody.innerHTML = `
                    <input type="hidden" name="feedback_id" value="${feedback.id}">
                    
                    <div class="feedback-detail">
                        <div class="detail-row">
                            <div class="detail-label">Student:</div>
                            <div class="detail-value">${feedback.full_name || 'N/A'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Feedback:</div>
                            <div class="detail-value" style="max-height: 100px; overflow-y: auto; padding: 10px; background: #f8f9fa; border-radius: 4px;">${feedback.feedback}</div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Status:</label>
                        <select class="form-control" name="status" required>
                            <option value="pending" ${feedback.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="reviewed" ${feedback.status === 'reviewed' ? 'selected' : ''}>Under Review</option>
                            <option value="resolved" ${feedback.status === 'resolved' ? 'selected' : ''}>Resolved</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Admin Notes:</label>
                        <textarea class="form-control" name="admin_notes" placeholder="Add notes or comments about this feedback...">${feedback.admin_notes || ''}</textarea>
                    </div>
                `;
                
                openModal('editModal');
            } else {
                showToast('Error loading feedback details', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Error loading feedback details', 'error');
        });
}

// Delete Feedback Confirmation
function deleteFeedback(feedbackId) {
    if (confirm('Are you sure you want to delete this feedback? This action cannot be undone.')) {
        window.location.href = `view_survey.php?delete_id=${feedbackId}&limit=<?= $display_limit ?>`;
    }
}

// Close modals when clicking outside
window.onclick = function(event) {
    const modals = document.getElementsByClassName('modal');
    for (let modal of modals) {
        if (event.target === modal) {
            modal.classList.remove('show');
        }
    }
}

// Auto-remove toasts after 5 seconds
setTimeout(() => {
    const toasts = document.querySelectorAll('.toast.show');
    toasts.forEach(toast => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    });
}, 5000);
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
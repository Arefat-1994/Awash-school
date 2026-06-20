<?php
session_start();
include('config.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: shared_login.php");
    exit();
}

$admin_name = $_SESSION['username'];

// Handle status updates
if (isset($_POST['update_status'])) {
    $problem_id = $_POST['problem_id'];
    $status = $_POST['status'];
    $admin_response = $_POST['admin_response'];
    $admin_id = $_SESSION['user_id'];
    
    $resolved_at = $status === 'resolved' ? ', resolved_at = NOW()' : '';
    
    $stmt = $conn->prepare("UPDATE problems SET status = ?, admin_response = ?, admin_id = ? $resolved_at WHERE id = ?");
    $stmt->bind_param("ssii", $status, $admin_response, $admin_id, $problem_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Problem status updated successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating problem: " . $conn->error;
    }
    
    header("Location: admin_problems.php");
    exit();
}

// Get all problems - USING USERS TABLE
$problems_query = "SELECT p.*, u.username as admin_name 
                   FROM problems p 
                   LEFT JOIN users u ON p.admin_id = u.id 
                   ORDER BY 
                     CASE priority 
                       WHEN 'urgent' THEN 1 
                       WHEN 'high' THEN 2 
                       WHEN 'medium' THEN 3 
                       WHEN 'low' THEN 4 
                     END,
                     created_at DESC";
$problems_result = $conn->query($problems_query);
// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent
    FROM problems";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Problem Management - Admin</title>
    <style>
        /* Add these styles to your existing admin CSS */
        .priority-urgent { border-left: 5px solid #dc3545; background: #fff5f5; }
        .priority-high { border-left: 5px solid #fd7e14; background: #fff9f0; }
        .priority-medium { border-left: 5px solid #ffc107; background: #fffef0; }
        .priority-low { border-left: 5px solid #28a745; background: #f8fff8; }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-in_progress { background: #cce7ff; color: #004085; }
        .status-resolved { background: #d4edda; color: #155724; }
        
        .problem-card {
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }
        .problem-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
<!-- Your existing admin header and navigation -->

<div class="main-content">
    <div class="page-header">
        <h1>Problem Management</h1>
        <p>Manage and respond to staff-reported technical issues</p>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $stats['total'] ?></div>
            <div class="stat-label">Total Problems</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['pending'] ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['in_progress'] ?></div>
            <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['urgent'] ?></div>
            <div class="stat-label">Urgent</div>
        </div>
    </div>

    <!-- Problems List -->
    <div class="feedback-section">
        <div class="section-header">
            <h3>All Reported Problems</h3>
        </div>
        
        <?php if ($problems_result->num_rows > 0): ?>
            <?php while($problem = $problems_result->fetch_assoc()): ?>
                <div class="problem-card priority-<?= $problem['priority'] ?>" style="padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 15px;">
                        <div style="flex: 1;">
                            <h4 style="margin: 0 0 5px 0; color: #005baa;">#<?= $problem['id'] ?>: <?= htmlspecialchars($problem['title']) ?></h4>
                            <div style="display: flex; gap: 15px; flex-wrap: wrap; font-size: 14px;">
                                <span><strong>Staff:</strong> <?= htmlspecialchars($problem['staff_name']) ?></span>
                                <span><strong>Branch:</strong> <?= htmlspecialchars($problem['branch_name']) ?></span>
                                <span><strong>Type:</strong> <?= ucfirst($problem['problem_type']) ?></span>
                                <span><strong>Priority:</strong> 
                                    <span style="color: 
                                        <?= $problem['priority'] == 'urgent' ? '#dc3545' : 
                                           ($problem['priority'] == 'high' ? '#fd7e14' : 
                                           ($problem['priority'] == 'medium' ? '#ffc107' : '#28a745')) ?>">
                                        <?= ucfirst($problem['priority']) ?>
                                    </span>
                                </span>
                                <span><strong>Reported:</strong> <?= date('M j, Y g:i A', strtotime($problem['created_at'])) ?></span>
                            </div>
                        </div>
                        <span class="status-badge status-<?= $problem['status'] ?>">
                            <?= str_replace('_', ' ', ucfirst($problem['status'])) ?>
                        </span>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong>Description:</strong>
                        <p style="margin: 8px 0; padding: 12px; background: #f8f9fa; border-radius: 6px;">
                            <?= nl2br(htmlspecialchars($problem['description'])) ?>
                        </p>
                    </div>
                    
                    <?php if ($problem['admin_response']): ?>
                        <div style="margin-bottom: 15px; padding: 12px; background: #e7f3ff; border-radius: 6px;">
                            <strong>Admin Response (by <?= htmlspecialchars($problem['admin_name']) ?>):</strong>
                            <p style="margin: 8px 0 0 0;"><?= nl2br(htmlspecialchars($problem['admin_response'])) ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Response Form -->
                    <form method="POST" style="border-top: 1px solid #e0e0e0; padding-top: 15px;">
                        <input type="hidden" name="problem_id" value="<?= $problem['id'] ?>">
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Update Status</label>
                                <select name="status" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                    <option value="pending" <?= $problem['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="in_progress" <?= $problem['status'] == 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                    <option value="resolved" <?= $problem['status'] == 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                </select>
                            </div>
                            
                            <div style="grid-column: span 2;">
                                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Your Response</label>
                                <textarea name="admin_response" class="form-control" placeholder="Provide solution, ask for more info, or update on progress..." 
                                          style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; min-height: 80px;"><?= htmlspecialchars($problem['admin_response'] ?? '') ?></textarea>
                            </div>
                        </div>
                        
                        <button type="submit" name="update_status" class="btn-primary" style="padding: 8px 16px; background: #005baa; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Update Problem
                        </button>
                    </form>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <i class="fas fa-check-circle" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
                <h3>No Problems Reported</h3>
                <p>All issues are currently resolved. New staff reports will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<a href="admin_dashboard.php">Dashboard</a>
</body>
</html>
<?php
session_start();
include('config.php');
include 'header.php';

// Check if student is logged in (optional - remove if not needed)
if (!isset($_SESSION['student'])) {
    // Optional: redirect to login if you want to restrict access
    // header("Location: student_login.php");
    // exit();
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? 'all';
$media_type = $_GET['media_type'] ?? 'all';

// Build query with filters
$query = "SELECT * FROM news WHERE status = 'active'";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if ($category !== 'all') {
    $query .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

if ($media_type !== 'all') {
    $query .= " AND media_type = ?";
    $params[] = $media_type;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC, id DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$newsResult = $stmt->get_result();

// Get unique categories and media types for filters
$categoriesResult = $conn->query("SELECT DISTINCT category FROM news WHERE status = 'active' ORDER BY category");
$mediaTypesResult = $conn->query("SELECT DISTINCT media_type FROM news WHERE status = 'active' ORDER BY media_type");

// News categories with colors (matching admin panel)
$news_categories = [
    'General' => '#005baa',
    'Announcement' => '#28a745', 
    'Event' => '#ff6b35',
    'Payment' => '#6f42c1',
    'Academic' => '#20c997',
    'Holiday' => '#fd7e14'
];

// Media type icons
$media_type_icons = [
    'text' => '📝',
    'image' => '🖼️',
    'video' => '🎥',
    'video_link' => '🔗'
];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Bank News & Announcements - Awash Bank School</title>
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
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            color: #333; 
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .header { 
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white; 
            padding: 25px 20px; 
            text-align: center; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="white" opacity="0.1"/></svg>');
            background-size: 50px 50px;
        }
        
        .header h1 { 
            margin-bottom: 10px; 
            font-size: 2.2em;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .header p {
            font-size: 1.1em;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
            padding: 25px 20px; 
        }
        
        /* Search and Filter Section */
        .filters-section {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.8);
        }
        
        .search-box {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .search-input {
            flex: 1;
            min-width: 250px;
            padding: 12px 16px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 91, 170, 0.1);
        }
        
        .search-btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0, 91, 170, 0.3);
        }
        
        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 91, 170, 0.4);
        }
        
        .filter-options {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 150px;
        }
        
        .filter-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--dark-color);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-select {
            padding: 10px 12px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            font-size: 13px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .reset-btn {
            padding: 10px 20px;
            background: transparent;
            color: var(--danger-color);
            border: 1px solid var(--danger-color);
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            align-self: flex-end;
            margin-top: 25px;
        }
        
        .reset-btn:hover {
            background: var(--danger-color);
            color: white;
            transform: translateY(-1px);
        }
        
        /* Enhanced News Grid */
        .news-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); 
            gap: 25px; 
            margin-top: 30px; 
        }
        
        .news-card { 
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px; 
            padding: 20px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.8);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 280px;
        }
        
        .news-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .news-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }
        
        .news-card:hover::before {
            transform: scaleX(1);
        }
        
        .news-card.expanded {
            height: auto;
            min-height: 280px;
        }
        
        .news-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        
        .news-category {
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .media-type {
            font-size: 16px;
            opacity: 0.7;
        }
        
        .news-title { 
            color: var(--dark-color); 
            margin-bottom: 10px; 
            font-size: 16px;
            font-weight: 600;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .news-date { 
            color: #666; 
            font-size: 11px; 
            margin-bottom: 12px; 
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .news-date::before {
            content: '🕒';
            font-size: 10px;
        }
        
        .news-content { 
            margin-bottom: 15px; 
            font-size: 13px;
            line-height: 1.5;
            color: #555;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex-grow: 1;
        }
        
        .news-content.expanded {
            display: block;
            -webkit-line-clamp: unset;
            line-clamp: unset;
        }
        
        .news-media {
            margin: 12px 0;
            border-radius: 8px;
            overflow: hidden;
            max-height: 0;
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .news-media.expanded {
            max-height: 200px;
            opacity: 1;
        }
        
        .news-media img, .news-media video {
            width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 6px;
        }
        
        .news-actions {
            display: flex;
            gap: 10px;
            margin-top: auto;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-view {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            flex: 2;
            box-shadow: 0 2px 5px rgba(0, 91, 170, 0.3);
        }
        
        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 91, 170, 0.4);
        }
        
        .btn-close {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
            flex: 1;
            display: none;
        }
        
        .btn-close:hover {
            transform: translateY(-2px);
        }
        
        .empty-state { 
            text-align: center; 
            padding: 60px 20px; 
            color: #666; 
            grid-column: 1 / -1;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .empty-state i { 
            font-size: 64px; 
            margin-bottom: 20px; 
            display: block; 
            opacity: 0.5;
        }
        
        .footer { 
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white; 
            text-align: center; 
            padding: 25px 20px; 
            margin-top: 50px;
            box-shadow: 0 -4px 15px rgba(0,0,0,0.1);
        }
        
        .back-btn { 
            display: inline-block; 
            margin-top: 20px; 
            padding: 12px 24px; 
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white; 
            text-decoration: none; 
            border-radius: 8px; 
            transition: all 0.3s ease; 
            font-weight: 600;
            box-shadow: 0 3px 10px rgba(0, 91, 170, 0.3);
        }
        
        .back-btn:hover { 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 91, 170, 0.4);
        }
        
        iframe { 
            border-radius: 8px; 
            width: 100%;
            height: 200px;
        }
        
        .results-info {
            background: rgba(0, 91, 170, 0.1);
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            color: var(--primary-color);
            border-left: 4px solid var(--primary-color);
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .news-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .header {
                padding: 20px 15px;
            }
            
            .header h1 {
                font-size: 1.8em;
            }
            
            .news-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .search-input {
                min-width: 100%;
            }
            
            .filter-options {
                flex-direction: column;
                gap: 10px;
            }
            
            .filter-group {
                min-width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            .header h1 {
                font-size: 1.5em;
            }
            
            .header p {
                font-size: 1em;
            }
            
            .news-card {
                padding: 15px;
                height: 260px;
            }
            
            .filters-section {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="logo awash.png" alt="Awash Bank Logo" style="width:80px; height:80px; object-fit:contain; vertical-align:middle; margin-bottom: 15px;">
        <h1>📰 Awash Bank News & Announcements</h1>
        <p>Stay updated with the latest news and important announcements from your school</p>
    </div>

    <div class="container">
        <!-- Search and Filter Section -->
        <div class="filters-section">
            <form method="GET" action="">
                <div class="search-box">
                    <input type="text" name="search" class="search-input" placeholder="Search news by title or content..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="search-btn">🔍 Search</button>
                </div>
                
                <div class="filter-options">
                    <div class="filter-group">
                        <label class="filter-label">Category</label>
                        <select name="category" class="filter-select" onchange="this.form.submit()">
                            <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>All Categories</option>
                            <?php while($cat = $categoriesResult->fetch_assoc()): ?>
                                <option value="<?= $cat['category'] ?>" <?= $category === $cat['category'] ? 'selected' : '' ?>>
                                    <?= $cat['category'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Media Type</label>
                        <select name="media_type" class="filter-select" onchange="this.form.submit()">
                            <option value="all" <?= $media_type === 'all' ? 'selected' : '' ?>>All Types</option>
                            <?php while($media = $mediaTypesResult->fetch_assoc()): ?>
                                <option value="<?= $media['media_type'] ?>" <?= $media_type === $media['media_type'] ? 'selected' : '' ?>>
                                    <?= $media_type_icons[$media['media_type']] ?? '📄' ?> <?= ucfirst($media['media_type']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <button type="button" class="reset-btn" onclick="window.location.href='student_news.php'">🔄 Reset Filters</button>
                </div>
            </form>
        </div>

        <?php if (!empty($search) || $category !== 'all' || $media_type !== 'all'): ?>
            <div class="results-info">
                <strong>Filter Results:</strong> 
                <?= !empty($search) ? "Search: \"$search\" • " : "" ?>
                <?= $category !== 'all' ? "Category: $category • " : "" ?>
                <?= $media_type !== 'all' ? "Type: $media_type • " : "" ?>
                Found <?= $newsResult->num_rows ?> news item(s)
            </div>
        <?php endif; ?>

        <div class="news-grid">
            <?php if ($newsResult && $newsResult->num_rows > 0): ?>
                <?php while($row = $newsResult->fetch_assoc()): ?>
                    <?php 
                    $categoryColor = $news_categories[$row['category']] ?? '#005baa';
                    $mediaIcon = $media_type_icons[$row['media_type']] ?? '📄';
                    ?>
                    <div class="news-card" id="news-<?= $row['id'] ?>">
                        <div class="news-header">
                            <div class="news-category" style="background: <?= $categoryColor ?>;">
                                <?= $row['category'] ?>
                            </div>
                            <div class="media-type" title="<?= ucfirst($row['media_type']) ?>">
                                <?= $mediaIcon ?>
                            </div>
                        </div>
                        
                        <h3 class="news-title"><?= htmlspecialchars($row['title']) ?></h3>
                        
                        <div class="news-date">
                            <?= date('M j, Y g:i A', strtotime($row['created_at'])) ?>
                        </div>
                        
                        <div class="news-content" id="content-<?= $row['id'] ?>">
                            <?= nl2br(htmlspecialchars($row['content'])) ?>
                        </div>
                        
                        <div class="news-media" id="media-<?= $row['id'] ?>">
                            <?php if ($row['media_type'] === 'image' && !empty($row['image_path'])): ?>
                                <img src="<?= htmlspecialchars($row['image_path']) ?>" 
                                     alt="<?= htmlspecialchars($row['title']) ?>">
                            <?php elseif ($row['media_type'] === 'video' && !empty($row['video_path'])): ?>
                                <video controls>
                                    <source src="<?= htmlspecialchars($row['video_path']) ?>" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                            <?php elseif ($row['media_type'] === 'video_link' && !empty($row['video_link'])): 
                                $vid = $row['video_link'];
                                if (strpos($vid, "youtube.com") !== false || strpos($vid, "youtu.be") !== false) {
                                    preg_match("/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]+)/", $vid, $matches);
                                    $id = $matches[1] ?? '';
                                    echo '<iframe src="https://www.youtube.com/embed/' . htmlspecialchars($id) . '" frameborder="0" allowfullscreen></iframe>';
                                } else {
                                    echo '<video controls><source src="' . htmlspecialchars($vid) . '">Your browser does not support the video tag.</video>';
                                }
                            endif; ?>
                        </div>
                        
                        <div class="news-actions">
                            <button class="btn btn-view" onclick="toggleNews(<?= $row['id'] ?>)">👁️ View Full</button>
                            <button class="btn btn-close" onclick="toggleNews(<?= $row['id'] ?>)">✕ Close</button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div style="font-size: 64px; margin-bottom: 20px;">📰</div>
                    <h3 style="margin-bottom: 15px; color: var(--primary-color);">No News Available</h3>
                    <p style="margin-bottom: 20px; font-size: 16px;">
                        <?php if (!empty($search) || $category !== 'all' || $media_type !== 'all'): ?>
                            No news found matching your search criteria. Try adjusting your filters.
                        <?php else: ?>
                            There are no news announcements at the moment. Please check back later.
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($search) || $category !== 'all' || $media_type !== 'all'): ?>
                        <a href="student_news.php" class="back-btn">Show All News</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div style="text-align: center; margin-top: 40px;">
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>

    <div class="footer">
        <img src="logo awash.png" alt="Awash Bank Logo" style="width:30px; height:30px; object-fit:contain; vertical-align:middle; margin-bottom: 10px;">
        <div>© <?= date('Y') ?> Awash Bank S.C. | Addis Ababa, Ethiopia</div>
        <br>
        <span id="datetime"></span>
    </div>

    <script>
        // Toggle news expansion
        function toggleNews(newsId) {
            const newsCard = document.getElementById(`news-${newsId}`);
            const content = document.getElementById(`content-${newsId}`);
            const media = document.getElementById(`media-${newsId}`);
            const viewBtn = newsCard.querySelector('.btn-view');
            const closeBtn = newsCard.querySelector('.btn-close');
            
            if (newsCard.classList.contains('expanded')) {
                // Collapse
                newsCard.classList.remove('expanded');
                content.classList.remove('expanded');
                media.classList.remove('expanded');
                viewBtn.style.display = 'block';
                closeBtn.style.display = 'none';
            } else {
                // Expand
                newsCard.classList.add('expanded');
                content.classList.add('expanded');
                media.classList.add('expanded');
                viewBtn.style.display = 'none';
                closeBtn.style.display = 'block';
            }
        }
        
        // Update date and time in footer
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric', 
                hour: '2-digit', 
                minute: '2-digit'
            };
            document.getElementById("datetime").textContent = now.toLocaleString('en-US', options);
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            updateDateTime();
            setInterval(updateDateTime, 60000); // Update every minute
            
            // Add smooth scrolling for better UX
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });
        });
    </script>
</body>
</html>
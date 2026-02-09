<?php session_start(); 
include('db.php');

// Fetch feedback with client full name and worker name components
$feedback_sql = "
    SELECT r.id, c.full_name AS client_name, 
            w.first_name AS worker_first_name,
            w.middle_initial AS worker_middle_initial,
            w.last_name AS worker_last_name,
            r.rating, r.comment, r.created_at
    FROM ratings r
    JOIN clients c ON r.client_id = c.id
    JOIN workers w ON r.worker_id = w.id
    ORDER BY r.created_at DESC
";
$feedback_result = $conn->query($feedback_sql);

// Helper function to build worker name from components
function buildWorkerName($feedback) {
    $name_parts = [];
    if (!empty($feedback['worker_first_name'])) $name_parts[] = $feedback['worker_first_name'];
    if (!empty($feedback['worker_middle_initial'])) $name_parts[] = $feedback['worker_middle_initial'] . '.';
    if (!empty($feedback['worker_last_name'])) $name_parts[] = $feedback['worker_last_name'];
    return !empty($name_parts) ? implode(' ', $name_parts) : 'N/A';
}

// Star rating display logic
function displayStars($rating) {
    if (!is_numeric($rating)) return "☆☆☆☆☆";
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
    $emptyStars = 5 - ($fullStars + $halfStar);
    return str_repeat("★", $fullStars) . ($halfStar ? "★" : "") . str_repeat("☆", $emptyStars);
}

// Calculate average rating
function calculateAverageRating($result) {
    if ($result->num_rows === 0) return 0;
    $total = 0;
    $count = 0;
    $result->data_seek(0);
    while ($row = $result->fetch_assoc()) {
        $total += $row['rating'];
        $count++;
    }
    $result->data_seek(0);
    return $count > 0 ? round($total / $count, 1) : 0;
}

// Get rating distribution
function getRatingDistribution($result) {
    $distribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $total = 0;
    $result->data_seek(0);
    while ($row = $result->fetch_assoc()) {
        $rating = floor($row['rating']);
        if (isset($distribution[$rating])) {
            $distribution[$rating]++;
            $total++;
        }
    }
    $percentages = [];
    foreach ($distribution as $rating => $count) {
        $percentages[$rating] = $total > 0 ? round(($count / $total) * 100) : 0;
    }
    $result->data_seek(0);
    return ['counts' => $distribution, 'percentages' => $percentages, 'total' => $total];
}

$averageRating = calculateAverageRating($feedback_result);
$ratingDistribution = getRatingDistribution($feedback_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Management</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/feedback.css">
    <style>
        :root {
            --primary: #2c5aa0;
            --primary-dark: #1e3a5f;
            --danger: #dc3545;
            --gray: #ccc;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            background: #f5f5f5; 
            margin-left: 260px; 
            transition: margin-left 0.3s; 
        }
        
        /* Sidebar Container */
        .sidebar {
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #2c5aa0 0%, #1e3a5f 100%);
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        /* Sidebar Logo */
        .sidebar-logo {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px;
        }

        .sidebar-logo img {
            width: 120px;
            height: 120px;
            object-fit: contain;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            padding: 10px;
        }

        .logo-placeholder {
            width: 120px;
            height: 120px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo-placeholder i {
            font-size: 60px;
            color: rgba(255, 255, 255, 0.8);
        }

        /* Sidebar Header */
        .sidebar-header {
            background-color: rgba(0, 0, 0, 0.2);
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-brand {
            color: #ffffff;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
            text-align: center;
        }

        .sidebar-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
            text-align: center;
        }

        /* Sidebar Menu */
        .sidebar-menu {
            list-style: none;
            padding: 10px 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin: 0;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 15px;
            font-weight: 500;
            border-left: 3px solid transparent;
        }

        .sidebar-menu li a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-left-color: #ffffff;
        }

        .sidebar-menu li a.active {
            background-color: rgba(255, 255, 255, 0.15);
            color: #ffffff;
            border-left-color: #ffffff;
        }

        .sidebar-menu li a i {
            margin-right: 12px;
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        .sidebar-menu li a span {
            flex: 1;
        }

        /* Sidebar Divider */
        .sidebar-divider {
            height: 1px;
            background-color: rgba(255, 255, 255, 0.1);
            margin: 15px 20px;
        }

        /* Sidebar Footer */
        .sidebar-footer {
            padding: 20px;
            margin-top: auto;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            background-color: #dc3545;
            color: #ffffff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .logout-btn:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .logout-btn i {
            margin-right: 8px;
            font-size: 16px;
        }

        /* Scrollbar Styling */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }

        /* Mobile Sidebar Toggle Button */
        .mobile-sidebar-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background: #2c5aa0;
            color: white;
            border: none;
            padding: 12px 16px;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .mobile-sidebar-toggle:hover {
            background: #1e3a5f;
            transform: scale(1.05);
        }

        .mobile-sidebar-toggle i {
            font-size: 20px;
        }

        /* Sidebar Overlay for Mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            opacity: 1;
        }
        
        /* Main Content */
        .main-content { padding: 30px; }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .page-title {
            font-size: 28px;
            color: #333;
        }
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 24px;
            margin-bottom: 15px;
        }
        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        .rating-stars {
            color: #ffa500;
            font-size: 20px;
            margin-bottom: 10px;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        /* Rating Distribution */
        .rating-distribution { width: 100%; }
        .rating-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .rating-label {
            min-width: 40px;
            font-size: 14px;
        }
        .bar-container {
            flex: 1;
            height: 20px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
        }
        .bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #ffa500, #ff8c00);
            transition: width 0.3s;
        }
        .rating-percentage {
            min-width: 40px;
            text-align: right;
            font-size: 14px;
            font-weight: 600;
        }
        
        /* Card */
        .card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .card-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-title {
            font-size: 20px;
            color: #333;
        }
        .card-body { padding: 20px; }
        
        /* Feedback List */
        .feedback-list {
            display: grid;
            gap: 20px;
        }
        .feedback-card {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #eee;
        }
        .feedback-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            gap: 15px;
        }
        .user-info {
            display: flex;
            gap: 15px;
            flex: 1;
        }
        .user-avatar {
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .user-details {
            flex: 1;
            min-width: 0;
        }
        .user-name {
            font-weight: 600;
            font-size: 16px;
            margin-right: 10px;
        }
        .client-label {
            background: #e3f2fd;
            color: var(--primary);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
        }
        .feedback-rating {
            color: #ffa500;
            font-size: 18px;
            text-align: right;
        }
        .feedback-date {
            color: #666;
            font-size: 12px;
            text-align: right;
            margin-top: 5px;
        }
        .feedback-comment {
            color: #555;
            line-height: 1.6;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            body { 
                margin-left: 0;
                padding-top: 70px;
            }
            
            .mobile-sidebar-toggle {
                display: block;
            }
            
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }

            .sidebar-overlay {
                display: block;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }

            .main-content {
                padding: 15px;
            }

            .feedback-header {
                flex-direction: column;
            }

            .feedback-rating,
            .feedback-date {
                text-align: left;
            }

            .sidebar-logo img,
            .logo-placeholder {
                width: 100px;
                height: 100px;
            }

            #searchInput {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 280px;
            }

            .main-content {
                padding: 10px;
            }

            .page-title {
                font-size: 22px;
            }

            .stat-value {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Sidebar Toggle Button -->
    <button class="mobile-sidebar-toggle" id="mobileSidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <!-- Logo Container -->
            <div class="sidebar-logo">
                <img src="uploads/peso-1.png" alt="PESO Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <!-- Fallback if image not found -->
                <div class="logo-placeholder" style="display: none;">
                    <i class="fas fa-briefcase"></i>
                </div>
            </div>
            <div class="sidebar-brand">Admin Panel</div>
            <div class="sidebar-subtitle">Management System</div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="admin_dashboard.php"><i class="fas fa-chart-line"></i> <span>Dashboard</span></a></li>
            <li><a href="manage_users.php"><i class="fas fa-users"></i> <span>Manage Users</span></a></li>
            <li><a href="admin_review.php"><i class="fas fa-users"></i> <span>Worker & Client Enrollment</span></a></li>
            <li><a href="manage_jobs.php"><i class="fas fa-briefcase"></i> <span>Manage Jobs</span></a></li>
            <li><a href="feedback.php" class="active"><i class="fas fa-comment"></i> <span>View Feedback</span></a></li>
            <li><a href="admin_recommendations.php"><i class="fas fa-hard-hat"></i> <span>Recommend Jobs</span></a></li>
            <li><a href="verify_workers.php"><i class="fas fa-id-card"></i> <span>Verify Workers</span></a></li>
            <li><a href="admin_points_dashboard.php"><i class="fas fa-coins"></i> <span>User Points</span></a></li>
            <li><a href="admin_points_requests.php"><i class="fas fa-credit-card"></i> <span>Points Requests</span></a></li>
            <li><a href="admin_user_management.php"><i class="fas fa-user-shield"></i> <span>User Management</span></a></li>
            <li><a href="admin_wordcloud.php"><i class="fas fa-graduation-cap"></i> <span>Requested Training Skills</span></a></li>
            <div class="sidebar-divider"></div>
            <li><a href="admin_training_reports.php" class="active"><i class="fas fa-file-alt"></i> <span>Training Reports</span></a></li>

            <li><a href="admin_worker_reports.php"><i class="fas fa-hard-hat"></i> <span>Feedback Report Employers</span></a></li>
            <li><a href="admin_client_reports.php"><i class="fas fa-user-tie"></i> <span>Feedback Report Workers</span></a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> <span>Logout</span></a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Feedback Management</h1>
            <div class="header-actions">
                <input type="text" id="searchInput" placeholder="Search feedback..." 
                       style="padding: 8px 12px; border: 1px solid var(--gray); border-radius: 4px;">
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-star"></i></div>
                <div class="stat-value"><?php echo number_format($averageRating, 1); ?></div>
                <div class="rating-stars"><?php echo displayStars($averageRating); ?></div>
                <div class="stat-label">Average Rating</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-comments"></i></div>
                <div class="stat-value"><?php echo $ratingDistribution['total']; ?></div>
                <div class="stat-label">Total Reviews</div>
            </div>
            
            <div class="stat-card" style="align-items: flex-start;">
                <h3 style="margin-bottom: 15px; align-self: center;">Rating Distribution</h3>
                <div class="rating-distribution">
                    <?php for($i = 5; $i >= 1; $i--): ?>
                        <div class="rating-bar">
                            <div class="rating-label"><?php echo $i; ?> ★</div>
                            <div class="bar-container">
                                <div class="bar-fill" style="width: <?php echo $ratingDistribution['percentages'][$i]; ?>%;"></div>
                            </div>
                            <div class="rating-percentage"><?php echo $ratingDistribution['percentages'][$i]; ?>%</div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
        
        <!-- Feedback List -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Feedback</h2>
            </div>
            <div class="card-body">
                <?php if ($feedback_result->num_rows > 0): ?>
                    <div class="feedback-list">
                        <?php while ($feedback = $feedback_result->fetch_assoc()): 
                            $worker_name = buildWorkerName($feedback);
                        ?>
                            <div class="feedback-card">
                                <div class="feedback-header">
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <?php echo substr($feedback['client_name'], 0, 1); ?>
                                        </div>
                                        <div class="user-details">
                                            <div>
                                                <span class="user-name"><?php echo htmlspecialchars($feedback['client_name']); ?></span>
                                                <span class="client-label">Client</span>
                                            </div>
                                            <div>
                                                <small>For: <strong><?php echo htmlspecialchars($worker_name); ?></strong></small>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="feedback-rating"><?php echo displayStars($feedback['rating']); ?></div>
                                        <div class="feedback-date"><?php echo date("F d, Y", strtotime($feedback['created_at'])); ?></div>
                                    </div>
                                </div>
                                <div class="feedback-comment">
                                    <?php echo htmlspecialchars($feedback['comment']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-star"></i>
                        <h3>No Feedback Yet</h3>
                        <p>There are currently no ratings or reviews in the system.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // ================================================
        // MOBILE SIDEBAR FUNCTIONALITY
        // ================================================
        
        const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        // Toggle sidebar on mobile
        if (mobileSidebarToggle) {
            mobileSidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                sidebarOverlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : 'auto';
            });
        }
        
        // Close sidebar when clicking overlay
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = 'auto';
            });
        }
        
        // Close sidebar when clicking a link (mobile only)
        const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                    document.body.style.overflow = 'auto';
                }
            });
        });
        
        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });

        // ================================================
        // SEARCH FUNCTIONALITY
        // ================================================
        
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            let input = this.value.toLowerCase();
            let feedbackCards = document.querySelectorAll('.feedback-card');
            
            feedbackCards.forEach(card => {
                let text = card.textContent.toLowerCase();
                card.style.display = text.includes(input) ? '' : 'none';
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
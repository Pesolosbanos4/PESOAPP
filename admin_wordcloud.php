<?php
session_start();
include('db.php');

if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Please log in as admin first.'); window.location='login_admin.php';</script>";
    exit();
}

// Fetch all pending training requests and related worker info - UPDATED to use first_name, middle_initial, last_name
$sql = "SELECT tr.skill_to_train, tr.motivation, 
        CONCAT(w.first_name, ' ', IFNULL(CONCAT(w.middle_initial, '. '), ''), w.last_name) as full_name,
        w.contact_num, w.begy
        FROM training_requests tr
        JOIN workers w ON tr.worker_username = w.username
        WHERE tr.status = 'pending'";
$result = mysqli_query($conn, $sql);

$word_counts = [];
$skill_requests = [];

while ($row = mysqli_fetch_assoc($result)) {
    $skills = explode(',', $row['skill_to_train']);
    foreach ($skills as $skill) {
        $skill = strtolower(trim($skill)); // Normalize for consistency
        if ($skill !== '') {
            $word_counts[$skill] = isset($word_counts[$skill]) ? $word_counts[$skill] + 1 : 1;
            $skill_requests[$skill][] = [
                'full_name' => $row['full_name'],
                'contact_num' => $row['contact_num'],
                'begy' => $row['begy'],
                'motivation' => $row['motivation']
            ];
        }
    }
}

// Sort by count for more prominence to popular skills
arsort($word_counts);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Training Requests Analytics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin_wordcloud.css">
    <style>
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

        /* Adjust body for sidebar */
        body {
            margin-left: 260px;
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

            .sidebar-logo img,
            .logo-placeholder {
                width: 100px;
                height: 100px;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 280px;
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
            <li><a href="feedback.php"><i class="fas fa-comment"></i> <span>View Feedback</span></a></li>
            <li><a href="admin_recommendations.php"><i class="fas fa-hard-hat"></i> <span>Recommend Jobs</span></a></li>
            <li><a href="verify_workers.php"><i class="fas fa-id-card"></i> <span>Verify Workers</span></a></li>
            <li><a href="admin_points_dashboard.php"><i class="fas fa-coins"></i> <span>User Points</span></a></li>
            <li><a href="admin_points_requests.php"><i class="fas fa-credit-card"></i> <span>Points Requests</span></a></li>
            <li><a href="admin_user_management.php"><i class="fas fa-user-shield"></i> <span>User Management</span></a></li>
            <li><a href="admin_wordcloud.php" class="active"><i class="fas fa-graduation-cap"></i> <span>Requested Training Skills</span></a></li>
            
            <div class="sidebar-divider"></div>
            <li><a href="admin_training_reports.php" class="active"><i class="fas fa-file-alt"></i> <span>Training Reports</span></a></li>

            <li><a href="admin_worker_reports.php"><i class="fas fa-hard-hat"></i> <span>Feedback Report Employers</span></a></li>
            <li><a href="admin_client_reports.php"><i class="fas fa-user-tie"></i> <span>Feedback Report Workers</span></a></li>
        </ul>
        
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> <span>Logout</span></a>
        </div>
    </div>

    <div class="dashboard-header">
        <div class="container">
            <div class="header-content">
                <div>
                    <h1 class="page-title">Training Requests Analytics</h1>
                    <div class="breadcrumb">Admin Dashboard > Training Analytics</div>
                </div>
                <div class="nav-links">
                    <a href="admin_recommendations.php" class="nav-link">
                        <i class="fas fa-chalkboard-teacher"></i> Post Training
                    </a>
                    <a href="admin_dashboard.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="dashboard-card">
            <div class="card-header">
                <h2 class="card-title">Most Requested Training Skills</h2>
            </div>
            <p class="card-description">
                The size of each skill represents how frequently it has been requested. Click on any skill to view detailed information about the requesters and their motivations.
            </p>
            
            <div class="word-cloud-container">
                <?php if (count($word_counts) > 0): ?>
                    <div class="word-cloud">
                        <?php foreach ($word_counts as $word => $count): 
                            // Calculate font size based on count, with min and max limits
                            // Dramatically increase the max size to make popular items stand out more
                            $minSize = 14;
                            $maxSize = 42; // Increased from 28 to 42 for more dramatic effect
                            
                            // Apply exponential scaling to make differences more pronounced
                            // Using power of 1.5 to make popular items grow much larger
                            $fontSize = $minSize + pow($count, 1.5) * 3;
                            
                            // Cap the maximum size
                            $fontSize = min($fontSize, $maxSize);
                            
                            // Set different background colors based on popularity with more vibrant colors
                            if ($count >= 5) {
                                $bgColor = '#e74c3c'; // More popular - reddish
                                $fontWeight = 700; // Bold
                                // Add a subtle glow effect to the most popular items
                                $textShadow = '0 0 5px rgba(255,255,255,0.3)';
                            } elseif ($count >= 3) {
                                $bgColor = '#f39c12'; // Medium popular - orange
                                $fontWeight = 600; // Semi-bold
                                $textShadow = 'none';
                            } else {
                                $bgColor = '#3498db'; // Less popular - blue
                                $fontWeight = 500; // Regular
                                $textShadow = 'none';
                            }
                        ?>
                            <span class="word" 
                                  data-skill="<?php echo htmlspecialchars($word); ?>" 
                                  style="font-size: <?php echo $fontSize; ?>px; background-color: <?php echo $bgColor; ?>">
                                <?php echo htmlspecialchars(ucfirst($word)); ?> 
                                <span style="margin-left: 5px; font-size: 12px; background: rgba(0,0,0,0.1); padding: 2px 6px; border-radius: 10px;">
                                    <?php echo $count; ?>
                                </span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <p>No training requests found. Check back later when workers submit new requests.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="details-container" id="details-container">
            <div class="dashboard-card">
                <div class="details-header">
                    <h3 class="skill-title">
                        <i class="fas fa-users"></i> 
                        Training Requests for: <span id="selected-skill"></span>
                    </h3>
                    <div class="details-count" id="request-count"></div>
                </div>
                <div class="details-grid" id="details-boxes"></div>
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
        // WORD CLOUD FUNCTIONALITY
        // ================================================
        
        // Store skill data from PHP
        const skillData = <?php echo json_encode($skill_requests); ?>;
        const wordElements = document.querySelectorAll('.word');
        const detailsContainer = document.getElementById('details-container');
        const detailsBoxes = document.getElementById('details-boxes');
        const selectedSkillText = document.getElementById('selected-skill');
        const requestCountElement = document.getElementById('request-count');
        
        // Track active word element
        let activeWord = null;

        wordElements.forEach(word => {
            word.addEventListener('click', () => {
                // Remove active class from previous element
                if (activeWord) {
                    activeWord.classList.remove('active');
                }
                
                // Add active class to current element
                word.classList.add('active');
                activeWord = word;
                
                const skill = word.getAttribute('data-skill');
                selectedSkillText.textContent = skill.charAt(0).toUpperCase() + skill.slice(1);
                detailsBoxes.innerHTML = '';

                if (skillData[skill]) {
                    // Update request count
                    requestCountElement.textContent = `${skillData[skill].length} Request${skillData[skill].length > 1 ? 's' : ''}`;
                    
                    // Create details boxes for each request
                    skillData[skill].forEach(entry => {
                        const box = document.createElement('div');
                        box.className = 'details-box';
                        box.innerHTML = `
                            <div class="details-header">
                                <h3 class="details-name">
                                    <i class="fas fa-user"></i>
                                    ${entry.full_name}
                                </h3>
                            </div>
                            <div class="details-content">
                                <div class="details-info">
                                    <div class="info-item">
                                        <span class="info-label">Contact</span>
                                        <span class="info-value">
                                            <i class="fas fa-phone-alt" style="margin-right:5px; color:#666;"></i>
                                            ${entry.contact_num}
                                        </span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Barangay</span>
                                        <span class="info-value">
                                            <i class="fas fa-map-marker-alt" style="margin-right:5px; color:#666;"></i>
                                            ${entry.begy}
                                        </span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Motivation</span>
                                </div>
                                <div class="motivation-text">
                                    "${entry.motivation}"
                                </div>
                            </div>
                        `;
                        detailsBoxes.appendChild(box);
                    });
                    
                    // Show details container with animation
                    detailsContainer.style.display = 'block';
                    
                    // Scroll to details section
                    setTimeout(() => {
                        detailsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }, 100);
                }
            });
        });
    </script>
</body>
</html>
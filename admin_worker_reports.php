<?php 
session_start(); 
include('db.php'); 

// Check if admin is logged in 
if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Fetch all worker reports - UPDATED to use first_name, middle_initial, last_name for workers
$sql = "SELECT wr.id, 
        CONCAT(w.first_name, ' ', IFNULL(CONCAT(w.middle_initial, '. '), ''), w.last_name) AS worker_name,
        wr.client_username, wr.reason, wr.created_at
        FROM worker_reports wr
        JOIN workers w ON wr.worker_id = w.id
        ORDER BY wr.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Reports</title>
    <link rel="stylesheet" href="assets/css/admin_worker_reports.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            <li><a href="admin_wordcloud.php"><i class="fas fa-graduation-cap"></i> <span>Requested Training Skills</span></a></li>
            
            <div class="sidebar-divider"></div>
            <li><a href="admin_training_reports.php" class="active"><i class="fas fa-file-alt"></i> <span>Training Reports</span></a></li>

            <li><a href="admin_worker_reports.php" class="active"><i class="fas fa-hard-hat"></i> <span>Feedback Report Employers</span></a></li>
            <li><a href="admin_client_reports.php"><i class="fas fa-user-tie"></i> <span>Feedback Report Workers</span></a></li>
        </ul>
        
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> <span>Logout</span></a>
        </div>
    </div>

    <div class="container">
        <h1>Worker Reports Management</h1>
        
        <?php
        $reportCount = $result->num_rows;
        echo "<div class='report-count'>Showing $reportCount report" . ($reportCount != 1 ? "s" : "") . "</div>";
        ?>
        
        <?php if ($result->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Worker Name</th>
                            <th>Reported By</th>
                            <th>Reason</th>
                            <th>Reported On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($report = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="worker-name"><?php echo htmlspecialchars($report['worker_name']); ?></td>
                                <td class="client-name"><?php echo htmlspecialchars($report['client_username']); ?></td>
                                <td class="reason-text"><?php echo htmlspecialchars($report['reason']); ?></td>
                                <td class="date-column">
                                    <?php 
                                        $date = new DateTime($report['created_at']);
                                        echo $date->format('M d, Y - g:i A');
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-table">No reports found.</div>
        <?php endif; ?>
        
        <a href="admin_dashboard.php" class="back-link">Back to Dashboard</a>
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
    </script>
</body>
</html>

<?php $conn->close(); ?>
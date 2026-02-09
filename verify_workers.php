<?php 
session_start(); 
include('db.php');  

// Fetch workers who need verification
$query = "SELECT id, first_name, middle_initial, last_name, gov_id, work_history 
          FROM workers 
          WHERE verified = 0 
          AND gov_id IS NOT NULL 
          AND gov_id != '' 
          AND work_history IS NOT NULL 
          AND work_history != ''";
$result = $conn->query($query); 

// Helper function to build worker name from components
function buildWorkerName($worker) {
    $name_parts = [];
    if (!empty($worker['first_name'])) {
        $name_parts[] = $worker['first_name'];
    }
    if (!empty($worker['middle_initial'])) {
        $name_parts[] = $worker['middle_initial'] . '.';
    }
    if (!empty($worker['last_name'])) {
        $name_parts[] = $worker['last_name'];
    }
    return !empty($name_parts) ? implode(' ', $name_parts) : 'N/A';
}
?>  

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Verification Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c5aa0;
            --primary-dark: #1e3a5f;
            --danger: #dc3545;
            --success: #4caf50;
            --warning: #ffa000;
            --gray: #ccc;
            --light-gray: #f7f9fc;
            --medium-gray: #eaeef5;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-gray);
            color: #333;
            line-height: 1.6;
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
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--medium-gray);
            flex-wrap: wrap;
            gap: 15px;
        }

        .dashboard-title {
            color: #333;
            font-size: 28px;
            font-weight: 600;
        }

        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(82, 113, 255, 0.15);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .card-header {
            background-color: var(--primary);
            color: white;
            padding: 20px 25px;
            font-weight: 500;
            font-size: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .card-body {
            padding: 25px;
        }

        .verification-table {
            width: 100%;
            border-collapse: collapse;
        }

        .verification-table th {
            text-align: left;
            padding: 15px;
            background-color: #e0e6ff;
            color: var(--primary);
            font-weight: 500;
            font-size: 15px;
        }

        .verification-table td {
            padding: 15px;
            border-bottom: 1px solid var(--medium-gray);
            font-size: 14px;
        }

        .verification-table tr:last-child td {
            border-bottom: none;
        }

        .verification-table tr:hover {
            background-color: var(--light-gray);
        }

        .worker-name {
            font-weight: 500;
            color: #333;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: #3f5bda;
            box-shadow: 0 2px 8px rgba(82, 113, 255, 0.3);
            transform: translateY(-2px);
        }

        .btn-approve {
            background-color: var(--success);
            color: white;
        }

        .btn-approve:hover {
            background-color: #3d8b40;
            box-shadow: 0 2px 8px rgba(76, 175, 80, 0.3);
            transform: translateY(-2px);
        }

        .btn-reject {
            background-color: var(--danger);
            color: white;
        }

        .btn-reject:hover {
            background-color: #e53935;
            box-shadow: 0 2px 8px rgba(255, 82, 82, 0.3);
            transform: translateY(-2px);
        }

        .view-link {
            color: var(--primary);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-weight: 500;
            transition: all 0.3s;
        }

        .view-link:hover {
            text-decoration: underline;
            color: var(--primary-dark);
        }

        .view-link svg {
            margin-right: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state svg {
            margin-bottom: 20px;
            color: #ccc;
        }

        .empty-state p {
            font-size: 16px;
        }

        .truncate-text {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            background-color: #fff8e1;
            color: var(--warning);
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

            .container {
                padding: 15px;
            }

            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .dashboard-title {
                font-size: 22px;
            }

            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .verification-table {
                display: block;
                overflow-x: auto;
            }

            .verification-table thead {
                display: none;
            }

            .verification-table tr {
                display: block;
                margin-bottom: 20px;
                border: 1px solid var(--medium-gray);
                border-radius: 8px;
                padding: 15px;
                background: #fff;
            }

            .verification-table td {
                display: block;
                padding: 10px 0;
                border: none;
                text-align: left;
            }

            .verification-table td:before {
                content: attr(data-label);
                font-weight: 600;
                display: block;
                margin-bottom: 5px;
                color: var(--primary);
            }

            .action-buttons {
                flex-direction: column;
                width: 100%;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .truncate-text {
                max-width: 100%;
                white-space: normal;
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

            .dashboard-title {
                font-size: 20px;
            }

            .card-body {
                padding: 15px;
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
            <li><a href="verify_workers.php" class="active"><i class="fas fa-id-card"></i> <span>Verify Workers</span></a></li>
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
    <div class="container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Worker Verification Dashboard</h1>
            <a href="admin_dashboard.php" class="btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                Back to Dashboard
            </a>
        </div>
        
        <div class="card">
            <div class="card-header">
                <span>Pending Verification Requests</span>
                <span class="status-badge">
                    <?php echo $result->num_rows; ?> Pending
                </span>
            </div>
            <div class="card-body">
                <?php if ($result->num_rows > 0) { ?>
                    <table class="verification-table">
                        <thead>
                            <tr>
                                <th>Worker Full Name</th>
                                <th>Government ID</th>
                                <th>Work History</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()) { 
                                $worker_name = buildWorkerName($row);
                            ?>
                            <tr>
                                <td data-label="Worker Name" class="worker-name"><?php echo htmlspecialchars($worker_name); ?></td>
                                <td data-label="Government ID">
                                    <a href="<?php echo htmlspecialchars($row['gov_id']); ?>" target="_blank" class="view-link">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        View ID Document
                                    </a>
                                </td>
                                <td data-label="Work History">
                                    <div class="truncate-text" title="<?php echo htmlspecialchars($row['work_history']); ?>">
                                        <?php echo htmlspecialchars($row['work_history']); ?>
                                    </div>
                                </td>
                                <td data-label="Actions">
                                    <div class="action-buttons">
                                        <a href="approve_worker.php?id=<?php echo $row['id']; ?>" class="btn btn-approve">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 3px;">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                            Approve
                                        </a>
                                        <a href="reject_worker.php?id=<?php echo $row['id']; ?>" class="btn btn-reject">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 3px;">
                                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                                <line x1="6" y1="6" x2="18" y2="18"></line>
                                            </svg>
                                            Reject
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                <?php } else { ?>
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                            <line x1="9" y1="9" x2="9.01" y2="9"></line>
                            <line x1="15" y1="9" x2="15.01" y2="9"></line>
                        </svg>
                        <p>No pending verification requests at this time.</p>
                    </div>
                <?php } ?>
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
    </script>
</body>
</html>
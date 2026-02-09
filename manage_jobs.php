<?php 
session_start(); 
include('db.php');

// Delete Job Offer
if (isset($_GET['delete'])) {
    $job_id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM job_offers WHERE id = ?");
    $stmt->bind_param("i", $job_id);
    $stmt->execute();
    echo "<script>alert('Job offer deleted successfully.'); window.location='manage_jobs.php';</script>";
}

// Fetch job offers
$job_sql = "SELECT j.id, c.full_name AS client_name, j.job_title, j.job_description,
            j.schedule_date, j.schedule_time, w.first_name AS worker_name
            FROM job_offers j
            JOIN clients c ON j.client_id = c.id
            LEFT JOIN workers w ON j.accepted_by = w.id";
$job_result = $conn->query($job_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Job Offers</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --primary: #1e3a8a;
            --primary-light: #3b82f6;
            --secondary: #2563eb;
            --danger: #dc2626;
            --success: #2563eb;
            --gray-light: #f8f9fa;
            --gray: #e9ecef;
            --dark: #1e293b;
            --text: #212529;
            --accent-red: #ef4444;
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--gray-light);
            color: var(--text);
            margin-left: 260px;
            transition: margin-left 0.3s ease;
        }
        
        /* Sidebar */
        .sidebar {
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #2c5aa0 0%, #1e3a5f 100%);
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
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
        
        .sidebar-header {
            background: rgba(0,0,0,0.2);
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-brand {
            color: #fff;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
            text-align: center;
        }
        
        .sidebar-subtitle {
            color: rgba(255,255,255,0.8);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-align: center;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 10px 0;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: rgba(255,255,255,0.1);
            color: #fff;
            border-left-color: #fff;
        }
        
        .sidebar-menu li a i {
            margin-right: 12px;
            width: 24px;
            text-align: center;
        }
        
        .sidebar-divider {
            height: 1px;
            background: rgba(255,255,255,0.1);
            margin: 15px 20px;
        }
        
        .sidebar-footer {
            padding: 20px;
        }
        
        .logout-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            background: var(--danger);
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .logout-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }
        
        .logout-btn i {
            margin-right: 8px;
        }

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
        .main-content {
            padding: 30px;
        }
        
        .page-header {
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-light);
        }
        
        .page-title {
            font-size: 24px;
            color: var(--primary);
            font-weight: 700;
        }
        
        .card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
            border-top: 3px solid var(--primary-light);
        }
        
        .card-header {
            padding: 15px 20px;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-bottom: 1px solid var(--gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .card-title {
            font-size: 18px;
            color: var(--primary);
            font-weight: 600;
        }
        
        #searchInput {
            padding: 8px 12px;
            border: 1px solid var(--gray);
            border-radius: 4px;
            font-size: 14px;
        }
        
        /* Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: #fff;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
        }
        
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--gray);
        }
        
        .data-table tr:hover {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        }
        
        .truncate {
            max-width: 250px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-pending {
            background: #fee2e2;
            color: var(--danger);
            border: 1px solid var(--accent-red);
        }
        
        .status-accepted {
            background: #dbeafe;
            color: var(--secondary);
            border: 1px solid var(--primary-light);
        }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            color: #fff;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-right: 5px;
            transition: all 0.3s;
        }
        
        .edit-btn { 
            background: linear-gradient(135deg, var(--secondary) 0%, var(--primary-light) 100%);
        }
        
        .delete-btn { 
            background: linear-gradient(135deg, var(--danger) 0%, var(--accent-red) 100%);
        }
        
        .action-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            margin: 30px auto;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 6px rgba(30,58,138,0.3);
            border: 2px solid transparent;
        }
        
        .back-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(30,58,138,0.4);
            border-color: var(--accent-red);
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--secondary) 100%);
        }
        
        .back-button i {
            transition: transform 0.3s;
        }
        
        .back-button:hover i {
            transform: translateX(-3px);
        }
        
        .empty-state {
            padding: 40px;
            text-align: center;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
            color: var(--primary-light);
        }
        
        /* Mobile Cards */
        .mobile-cards { display: none; }
        
        .job-card {
            background: #fff;
            border: 1px solid var(--gray);
            border-left: 4px solid var(--primary-light);
            border-radius: 8px;
            margin-bottom: 15px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .job-card:hover {
            box-shadow: 0 4px 8px rgba(30,58,138,0.2);
            transform: translateY(-2px);
        }
        
        .job-card-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .job-card-title {
            font-weight: 600;
            color: var(--primary);
            font-size: 16px;
        }
        
        .job-card-field {
            margin-bottom: 8px;
            display: flex;
            gap: 5px;
        }
        
        .job-card-label {
            font-weight: 500;
            color: var(--primary);
            min-width: 80px;
        }
        
        .job-card-actions {
            display: flex;
            gap: 8px;
            padding-top: 10px;
            border-top: 1px solid var(--gray);
            flex-wrap: wrap;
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
            
            .main-content {
                padding: 15px;
            }
            
            .data-table { display: none; }
            .mobile-cards { display: block; }
            
            .action-btn {
                flex: 1;
                justify-content: center;
                margin-right: 0;
            }
            
            .job-card-field {
                flex-direction: column;
                gap: 2px;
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

            .main-content { 
                padding: 10px; 
            }
            
            .job-card { 
                padding: 12px; 
            }
            
            .action-btn { 
                font-size: 11px; 
                padding: 6px 8px; 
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
            <li><a href="manage_jobs.php" class="active"><i class="fas fa-briefcase"></i> <span>Manage Jobs</span></a></li>
            <li><a href="feedback.php"><i class="fas fa-comment"></i> <span>View Feedback</span></a></li>
            <li><a href="admin_recommendations.php"><i class="fas fa-hard-hat"></i> <span>Recommend Jobs</span></a></li>
            <li><a href="verify_workers.php"><i class="fas fa-id-card"></i> <span>Verify Workers</span></a></li>
            <li><a href="admin_points_dashboard.php"><i class="fas fa-coins"></i> <span>User Points</span></a></li>
            <li><a href="admin_points_requests.php"><i class="fas fa-credit-card"></i> <span>Points Requests</span></a></li>
            <li><a href="admin_user_management.php"><i class="fas fa-user-shield"></i> <span>User Management</span></a></li>
            <li><a href="admin_wordcloud.php"><i class="fas fa-graduation-cap"></i> <span>Requested Training Skills</span></a></li>
            
            <div class="sidebar-divider"></div>
            
            <li><a href="admin_worker_reports.php"><i class="fas fa-hard-hat"></i> <span>Feedback Report Employers</span></a></li>
            <li><a href="admin_client_reports.php"><i class="fas fa-user-tie"></i> <span>Feedback Report Workers</span></a></li>
        </ul>
        
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Manage Job Offers</h1>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Job Offers</h2>
                <input type="text" id="searchInput" placeholder="Search jobs...">
            </div>
            <div class="card-body">
                <?php if ($job_result->num_rows > 0): ?>
                    <!-- Desktop Table -->
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Job Title</th>
                                <th>Description</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($job = $job_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($job['client_name']) ?></td>
                                    <td><?= htmlspecialchars($job['job_title']) ?></td>
                                    <td><span class="truncate"><?= htmlspecialchars($job['job_description']) ?></span></td>
                                    <td><?= htmlspecialchars($job['schedule_date']) ?></td>
                                    <td><?= htmlspecialchars($job['schedule_time']) ?></td>
                                    <td>
                                        <?php if (!empty($job['worker_name'])): ?>
                                            <span class="status-badge status-accepted">
                                                <i class="fas fa-check-circle"></i> Accepted by <?= htmlspecialchars($job['worker_name']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-pending">
                                                <i class="fas fa-clock"></i> Pending Acceptance
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="edit_job.php?id=<?= $job['id'] ?>" class="action-btn edit-btn">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="?delete=1&id=<?= $job['id'] ?>" class="action-btn delete-btn" 
                                           onclick="return confirm('Are you sure you want to delete this job offer?')">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <!-- Mobile Cards -->
                    <div class="mobile-cards">
                        <?php 
                        $job_result->data_seek(0);
                        while ($job = $job_result->fetch_assoc()): ?>
                            <div class="job-card">
                                <div class="job-card-header">
                                    <div class="job-card-title"><?= htmlspecialchars($job['job_title']) ?></div>
                                    <?php if (!empty($job['worker_name'])): ?>
                                        <span class="status-badge status-accepted">
                                            <i class="fas fa-check-circle"></i> Accepted
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">
                                            <i class="fas fa-clock"></i> Pending
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="job-card-body">
                                    <div class="job-card-field">
                                        <span class="job-card-label">Client:</span>
                                        <span><?= htmlspecialchars($job['client_name']) ?></span>
                                    </div>
                                    <div class="job-card-field">
                                        <span class="job-card-label">Description:</span>
                                        <span><?= htmlspecialchars($job['job_description']) ?></span>
                                    </div>
                                    <div class="job-card-field">
                                        <span class="job-card-label">Date:</span>
                                        <span><?= htmlspecialchars($job['schedule_date']) ?></span>
                                    </div>
                                    <div class="job-card-field">
                                        <span class="job-card-label">Time:</span>
                                        <span><?= htmlspecialchars($job['schedule_time']) ?></span>
                                    </div>
                                    <?php if (!empty($job['worker_name'])): ?>
                                        <div class="job-card-field">
                                            <span class="job-card-label">Worker:</span>
                                            <span><?= htmlspecialchars($job['worker_name']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="job-card-actions">
                                    <a href="edit_job.php?id=<?= $job['id'] ?>" class="action-btn edit-btn">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?delete=1&id=<?= $job['id'] ?>" class="action-btn delete-btn" 
                                       onclick="return confirm('Are you sure you want to delete this job offer?')">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-briefcase"></i>
                        <h3>No Job Offers Found</h3>
                        <p>There are currently no job offers available in the system.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="text-align: center;">
            <a href="admin_dashboard.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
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
            
            document.querySelectorAll('.data-table tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(input) ? '' : 'none';
            });
            
            document.querySelectorAll('.job-card').forEach(card => {
                card.style.display = card.textContent.toLowerCase().includes(input) ? '' : 'none';
            });
        });
    </script>
</body>
</html>
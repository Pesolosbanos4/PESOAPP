<?php
session_start();
include('db.php'); // Include your database connection

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    header("Location: login_admin.php");
    exit();
}

// Retrieve the admin's username
$admin_username = htmlspecialchars($_SESSION['admin_username']);

// Process client points update if submitted
if (isset($_POST['update_client_points'])) {
    $client_id = intval($_POST['client_id']);
    $new_points = intval($_POST['points']);
    
    // Update points in the database
    $update_sql = "UPDATE clients SET points = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ii", $new_points, $client_id);
    
    if ($update_stmt->execute()) {
        // Add to log for audit purposes
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'POINTS_UPDATE', ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Updated client points from previous value to $new_points. " . 
                  (isset($_POST['notes']) ? "Notes: " . htmlspecialchars($_POST['notes']) : "");
        $log_stmt->bind_param("sis", $admin_username, $client_id, $details);
        $log_stmt->execute();
        
        $success_message = "Points updated successfully for client ID: $client_id";
    } else {
        $error_message = "Failed to update points. Please try again.";
    }
}

// Process worker points update if submitted
if (isset($_POST['update_worker_points'])) {
    $worker_id = intval($_POST['worker_id']);
    $new_points = intval($_POST['points']);
    
    // Update points in the database
    $update_sql = "UPDATE workers SET points = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ii", $new_points, $worker_id);
    
    if ($update_stmt->execute()) {
        // Add to log for audit purposes using client_id for worker_id and noting this in details
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'WORKER_POINTS_UPDATE', ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Worker ID: $worker_id - Updated worker points to $new_points. " . 
                  (isset($_POST['notes']) ? "Notes: " . htmlspecialchars($_POST['notes']) : "");
        $log_stmt->bind_param("sis", $admin_username, $worker_id, $details);
        $log_stmt->execute();
        
        $success_message = "Points updated successfully for worker ID: $worker_id";
    } else {
        $error_message = "Failed to update worker points. Please try again.";
    }
}

// Process bulk client reset if requested
if (isset($_POST['reset_all_client_points'])) {
    $default_points = 100; // Default points to reset to
    
    // Update all clients' points
    $reset_sql = "UPDATE clients SET points = ?, last_reset = NOW()";
    $reset_stmt = $conn->prepare($reset_sql);
    $reset_stmt->bind_param("i", $default_points);
    
    if ($reset_stmt->execute()) {
        // Log the bulk action
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, details, action_date) 
                    VALUES (?, 'BULK_POINTS_RESET', ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Reset all client points to $default_points";
        $log_stmt->bind_param("ss", $admin_username, $details);
        $log_stmt->execute();
        
        $success_message = "All clients' points have been reset to $default_points";
    } else {
        $error_message = "Failed to reset client points. Please try again.";
    }
}

// Process bulk worker reset if requested
if (isset($_POST['reset_all_worker_points'])) {
    $default_points = 100; // Default points to reset to
    
    // Update all workers' points
    $reset_sql = "UPDATE workers SET points = ?, last_point_reset = NOW()";
    $reset_stmt = $conn->prepare($reset_sql);
    $reset_stmt->bind_param("i", $default_points);
    
    if ($reset_stmt->execute()) {
        // Log the bulk action
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, details, action_date) 
                    VALUES (?, 'BULK_WORKER_POINTS_RESET', ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Reset all worker points to $default_points";
        $log_stmt->bind_param("ss", $admin_username, $details);
        $log_stmt->execute();
        
        $success_message = "All workers' points have been reset to $default_points";
    } else {
        $error_message = "Failed to reset worker points. Please try again.";
    }
}

// Fetch all clients with their points information
$clients_sql = "
    SELECT 
        c.id, 
        c.username,
        c.full_name,
        c.points,
        c.last_reset,
        COUNT(h.id) as total_hires,
        COUNT(CASE WHEN h.status = 'Completed' THEN 1 END) as completed_hires
    FROM 
        clients c
    LEFT JOIN 
        hires h ON c.id = h.client_id
    GROUP BY 
        c.id
    ORDER BY 
        c.points DESC
";
$clients_result = $conn->query($clients_sql);

// Fetch all workers with their points information
$workers_sql = "
    SELECT 
        w.id, 
        w.username,
        w.full_name,
        w.points,
        w.last_point_reset,
        COUNT(h.id) as total_jobs,
        COUNT(CASE WHEN h.status = 'Completed' THEN 1 END) as completed_jobs
    FROM 
        workers w
    LEFT JOIN 
        hires h ON w.id = h.worker_id
    GROUP BY 
        w.id
    ORDER BY 
        w.points DESC
";
$workers_result = $conn->query($workers_sql);

// Get client statistics for the dashboard summary
$client_stats_sql = "
    SELECT 
        COUNT(*) as total_clients,
        AVG(points) as avg_points,
        MAX(points) as max_points,
        MIN(points) as min_points,
        SUM(points) as total_points
    FROM 
        clients
";
$client_stats_result = $conn->query($client_stats_sql);
$client_stats = $client_stats_result->fetch_assoc();

// Get worker statistics for the dashboard summary
$worker_stats_sql = "
    SELECT 
        COUNT(*) as total_workers,
        AVG(points) as avg_points,
        MAX(points) as max_points,
        MIN(points) as min_points,
        SUM(points) as total_points
    FROM 
        workers
";
$worker_stats_result = $conn->query($worker_stats_sql);
$worker_stats = $worker_stats_result->fetch_assoc();

// Get recent admin actions for activity log - FIXED to remove worker_id
$activity_sql = "
    SELECT 
        id,
        admin_username,
        action_type,
        client_id,
        details,
        action_date
    FROM 
        admin_actions
    WHERE 
        action_type IN ('POINTS_UPDATE', 'WORKER_POINTS_UPDATE', 'BULK_POINTS_RESET', 'BULK_WORKER_POINTS_RESET')
    ORDER BY 
        action_date DESC
    LIMIT 10
";
$activity_result = $conn->query($activity_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Points Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c5aa0;
            --primary-dark: #1e3a5f;
            --danger: #dc3545;
            --success: #28a745;
            --warning: #ffc107;
            --info: #17a2b8;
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
            font-family: 'Inter', sans-serif;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }

        h1 {
            font-size: 32px;
            margin-bottom: 30px;
            color: #333;
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--medium-gray);
        }

        .tab {
            padding: 12px 24px;
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .tab:hover {
            color: var(--primary);
        }

        /* Tab Content */
        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            gap: 25px;
            margin-bottom: 30px;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .card.full-width {
            grid-column: 1 / -1;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--medium-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
        }

        .card-body {
            padding: 25px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-item h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: 6px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 90, 160, 0.1);
        }

        .form-control-plaintext {
            width: 100%;
            padding: 10px 15px;
            background-color: var(--light-gray);
            border: 1px solid var(--medium-gray);
            border-radius: 6px;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(44, 90, 160, 0.3);
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 14px;
        }

        /* Table */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            text-align: left;
            padding: 12px;
            background-color: var(--light-gray);
            color: #333;
            font-weight: 600;
            border-bottom: 2px solid var(--medium-gray);
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid var(--medium-gray);
        }

        .table-striped tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        .table tbody tr:hover {
            background-color: var(--light-gray);
        }

        .text-center {
            text-align: center;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            overflow-y: auto;
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--medium-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 25px;
        }

        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close:hover {
            color: #000;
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

            h1 {
                font-size: 24px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .tabs {
                overflow-x: auto;
                flex-wrap: nowrap;
            }

            .tab {
                white-space: nowrap;
                padding: 10px 20px;
            }

            .card-header {
                flex-direction: column;
                align-items: stretch;
            }

            .table {
                font-size: 14px;
            }

            .table th,
            .table td {
                padding: 8px;
            }

            .modal-content {
                width: 95%;
                margin: 10% auto;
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

            .stat-value {
                font-size: 24px;
            }

            .btn {
                width: 100%;
                justify-content: center;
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
            <li><a href="admin_points_dashboard.php" class="active"><i class="fas fa-coins"></i> <span>User Points</span></a></li>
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

    <main class="container">
        <h1>Points Management Dashboard</h1>
        
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="tabs">
            <div class="tab active" onclick="switchTab('clients')">Clients</div>
            <div class="tab" onclick="switchTab('workers')">Workers</div>
        </div>
        
        <!-- CLIENTS TAB -->
        <div id="clients-tab" class="tab-content active">
            <div class="dashboard-grid">
                <!-- Clients Summary Cards -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Client Points Overview</h2>
                    </div>
                    <div class="card-body">
                        <div class="stats-grid">
                            <div class="stat-item">
                                <h3>Total Clients</h3>
                                <p class="stat-value"><?php echo $client_stats['total_clients']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Maximum Points</h3>
                                <p class="stat-value"><?php echo $client_stats['max_points']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Minimum Points</h3>
                                <p class="stat-value"><?php echo $client_stats['min_points']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Total Points</h3>
                                <p class="stat-value"><?php echo $client_stats['total_points']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Clients Bulk Actions Card -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Client Bulk Actions</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="admin_points_dashboard.php" onsubmit="return confirm('Are you sure you want to reset ALL client points to 100? This action cannot be undone.');">
                            <div class="form-group">
                                <button type="submit" name="reset_all_client_points" class="btn btn-danger">Reset All Client Points to 100</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Client Points Table -->
                <div class="card full-width">
                    <div class="card-header">
                        <h2 class="card-title">Client Points Management</h2>
                        <div class="card-tools">
                            <input type="text" id="clientSearch" class="form-control" placeholder="Search clients...">
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Name</th>
                                        <th>Current Points</th>
                                        <th>Last Reset</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($clients_result && $clients_result->num_rows > 0): ?>
                                        <?php while ($client = $clients_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $client['id']; ?></td>
                                                <td><?php echo htmlspecialchars($client['username']); ?></td>
                                                <td><?php echo htmlspecialchars($client['full_name']); ?></td>
                                                <td><?php echo $client['points']; ?></td>
                                                <td><?php echo $client['last_reset']; ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" 
                                                            onclick="openEditClientModal(<?php echo $client['id']; ?>, 
                                                                                '<?php echo htmlspecialchars($client['username']); ?>', 
                                                                                <?php echo $client['points']; ?>)">
                                                        Edit Points
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No clients found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- WORKERS TAB -->
        <div id="workers-tab" class="tab-content">
            <div class="dashboard-grid">
                <!-- Workers Summary Cards -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Worker Points Overview</h2>
                    </div>
                    <div class="card-body">
                        <div class="stats-grid">
                            <div class="stat-item">
                                <h3>Total Workers</h3>
                                <p class="stat-value"><?php echo $worker_stats['total_workers']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Average Points</h3>
                                <p class="stat-value"><?php echo round($worker_stats['avg_points'], 1); ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Maximum Points</h3>
                                <p class="stat-value"><?php echo $worker_stats['max_points']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Minimum Points</h3>
                                <p class="stat-value"><?php echo $worker_stats['min_points']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Total Points</h3>
                                <p class="stat-value"><?php echo $worker_stats['total_points']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Workers Bulk Actions Card -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Worker Bulk Actions</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="admin_points_dashboard.php" onsubmit="return confirm('Are you sure you want to reset ALL worker points to 100? This action cannot be undone.');">
                            <div class="form-group">
                                <button type="submit" name="reset_all_worker_points" class="btn btn-danger">Reset All Worker Points to 100</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Worker Points Table -->
                <div class="card full-width">
                    <div class="card-header">
                        <h2 class="card-title">Worker Points Management</h2>
                        <div class="card-tools">
                            <input type="text" id="workerSearch" class="form-control" placeholder="Search workers...">
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Name</th>
                                        <th>Current Points</th>
                                        <th>Last Reset</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($workers_result && $workers_result->num_rows > 0): ?>
                                        <?php while ($worker = $workers_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $worker['id']; ?></td>
                                                <td><?php echo htmlspecialchars($worker['username']); ?></td>
                                                <td><?php echo htmlspecialchars($worker['full_name']); ?></td>
                                                <td><?php echo $worker['points']; ?></td>
                                                <td><?php echo $worker['last_point_reset']; ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" 
                                                            onclick="openEditWorkerModal(<?php echo $worker['id']; ?>, 
                                                                                '<?php echo htmlspecialchars($worker['username']); ?>', 
                                                                                <?php echo $worker['points']; ?>)">
                                                        Edit Points
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                        <td colspan="6" class="text-center">No workers found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Activity Log Section -->
        <div class="card full-width">
            <div class="card-header">
                <h2 class="card-title">Recent Points Activity</h2>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Admin</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($activity_result && $activity_result->num_rows > 0): ?>
                                <?php while ($activity = $activity_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $activity['action_date']; ?></td>
                                        <td><?php echo htmlspecialchars($activity['admin_username']); ?></td>
                                        <td>
                                            <?php
                                            $action_type = $activity['action_type'];
                                            switch ($action_type) {
                                                case 'POINTS_UPDATE':
                                                    echo 'Client Points Update';
                                                    break;
                                                case 'WORKER_POINTS_UPDATE':
                                                    echo 'Worker Points Update';
                                                    break;
                                                case 'BULK_POINTS_RESET':
                                                    echo 'Bulk Client Reset';
                                                    break;
                                                case 'BULK_WORKER_POINTS_RESET':
                                                    echo 'Bulk Worker Reset';
                                                    break;
                                                default:
                                                    echo htmlspecialchars($action_type);
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center">No recent activity</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Client Edit Points Modal -->
    <div id="editClientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="card-title">Edit Client Points</h2>
                <span class="close" onclick="closeModal('editClientModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="admin_points_dashboard.php">
                    <input type="hidden" id="client_id" name="client_id">
                    
                    <div class="form-group">
                        <label for="client_username">Username:</label>
                        <input type="text" id="client_username" class="form-control-plaintext" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="client_points">Points:</label>
                        <input type="number" id="client_points" name="points" class="form-control" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="client_notes">Admin Notes (optional):</label>
                        <textarea id="client_notes" name="notes" class="form-control" rows="3" placeholder="Reason for points update"></textarea>
                    </div>
                    
                    <button type="submit" name="update_client_points" class="btn btn-primary">Update Points</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Worker Edit Points Modal -->
    <div id="editWorkerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="card-title">Edit Worker Points</h2>
                <span class="close" onclick="closeModal('editWorkerModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="admin_points_dashboard.php">
                    <input type="hidden" id="worker_id" name="worker_id">
                    
                    <div class="form-group">
                        <label for="worker_username">Username:</label>
                        <input type="text" id="worker_username" class="form-control-plaintext" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="worker_points">Points:</label>
                        <input type="number" id="worker_points" name="points" class="form-control" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="worker_notes">Admin Notes (optional):</label>
                        <textarea id="worker_notes" name="notes" class="form-control" rows="3" placeholder="Reason for points update"></textarea>
                    </div>
                    
                    <button type="submit" name="update_worker_points" class="btn btn-primary">Update Points</button>
                </form>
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
        // TAB SWITCHING FUNCTIONALITY
        // ================================================
        
        function switchTab(tabName) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => {
                content.classList.remove('active');
            });
            
            // Deactivate all tabs
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Activate selected tab and content
            document.getElementById(tabName + '-tab').classList.add('active');
            document.querySelector(`.tab[onclick="switchTab('${tabName}')"]`).classList.add('active');
        }
        
        // ================================================
        // MODAL FUNCTIONS
        // ================================================
        
        // Client modal functions
        function openEditClientModal(id, username, points) {
            document.getElementById('client_id').value = id;
            document.getElementById('client_username').value = username;
            document.getElementById('client_points').value = points;
            document.getElementById('editClientModal').style.display = 'block';
        }
        
        // Worker modal functions
        function openEditWorkerModal(id, username, points) {
            document.getElementById('worker_id').value = id;
            document.getElementById('worker_username').value = username;
            document.getElementById('worker_points').value = points;
            document.getElementById('editWorkerModal').style.display = 'block';
        }
        
        // Close modal function
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // ================================================
        // SEARCH FUNCTIONALITY
        // ================================================
        
        // Search functionality for clients
        document.getElementById('clientSearch').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const clientsTable = document.querySelector('#clients-tab table tbody');
            const rows = clientsTable.querySelectorAll('tr');
            
            rows.forEach(row => {
                const username = row.cells[1].textContent.toLowerCase();
                const fullName = row.cells[2].textContent.toLowerCase();
                
                if (username.includes(searchValue) || fullName.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Search functionality for workers
        document.getElementById('workerSearch').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const workersTable = document.querySelector('#workers-tab table tbody');
            const rows = workersTable.querySelectorAll('tr');
            
            rows.forEach(row => {
                const username = row.cells[1].textContent.toLowerCase();
                const fullName = row.cells[2].textContent.toLowerCase();
                
                if (username.includes(searchValue) || fullName.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
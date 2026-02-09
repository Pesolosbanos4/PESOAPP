<?php 
session_start(); 
include('db.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Ensure admin_id is set
if (!isset($_SESSION['admin_id'])) {
    $username = $_SESSION['admin_username'] ?? null;
    if ($username) {
        $sql = "SELECT id FROM admins WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $_SESSION['admin_id'] = $row['id'];
        } else {
            echo "<script>alert('Admin not found! Please log in again.'); window.location='login_admin.php';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Session expired! Please log in again.'); window.location='login_admin.php';</script>";
        exit();
    }
}

$admin_id = $_SESSION['admin_id'];

// Handle Export to CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rec_id = isset($_GET['rec_id']) ? intval($_GET['rec_id']) : 0;
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="training_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Headers
    fputcsv($output, ['Training Title', 'Worker Name', 'Age', 'Skills', 'Work History Count', 'Registration Date']);
    
    if ($rec_id > 0) {
        $sql = "SELECT r.title, w.first_name, w.middle_initial, w.last_name, w.age, w.skills, w.other_skills,
                ur.registered_at,
                (SELECT COUNT(*) FROM worker_history wh WHERE wh.worker_id = w.id) as history_count
                FROM user_registrations ur
                INNER JOIN workers w ON ur.user_id = w.id
                INNER JOIN recommendations r ON ur.recommendation_id = r.id
                WHERE ur.recommendation_id = ?
                ORDER BY ur.registered_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $rec_id);
    } else {
        $sql = "SELECT r.title, w.first_name, w.middle_initial, w.last_name, w.age, w.skills, w.other_skills,
                ur.registered_at,
                (SELECT COUNT(*) FROM worker_history wh WHERE wh.worker_id = w.id) as history_count
                FROM user_registrations ur
                INNER JOIN workers w ON ur.user_id = w.id
                INNER JOIN recommendations r ON ur.recommendation_id = r.id
                WHERE r.admin_id = ?
                ORDER BY ur.registered_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $admin_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $fullName = $row['first_name'] . ' ' . ($row['middle_initial'] ? $row['middle_initial'] . '.' : '') . ' ' . $row['last_name'];
        $skills = $row['skills'] . ($row['other_skills'] ? ', ' . $row['other_skills'] : '');
        
        fputcsv($output, [
            $row['title'],
            $fullName,
            $row['age'],
            $skills,
            $row['history_count'],
            date('M d, Y g:i A', strtotime($row['registered_at']))
        ]);
    }
    
    fclose($output);
    exit();
}

// Get filter parameters
$filter_training = isset($_GET['training']) ? intval($_GET['training']) : 0;
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Fetch all recommendations for filter dropdown
$rec_sql = "SELECT id, title FROM recommendations WHERE admin_id = ? ORDER BY created_at DESC";
$rec_stmt = $conn->prepare($rec_sql);
$rec_stmt->bind_param("i", $admin_id);
$rec_stmt->execute();
$all_recommendations = $rec_stmt->get_result();

// Build query with filters
$sql = "SELECT r.id as rec_id, r.title, r.location, r.created_at as training_date,
        w.id as worker_id, w.first_name, w.middle_initial, w.last_name, w.age, w.skills, w.other_skills,
        ur.registered_at,
        (SELECT COUNT(*) FROM worker_history wh WHERE wh.worker_id = w.id) as history_count
        FROM user_registrations ur
        INNER JOIN workers w ON ur.user_id = w.id
        INNER JOIN recommendations r ON ur.recommendation_id = r.id
        WHERE r.admin_id = ?";

$params = [$admin_id];
$types = "i";

if ($filter_training > 0) {
    $sql .= " AND r.id = ?";
    $params[] = $filter_training;
    $types .= "i";
}

if ($filter_date_from) {
    $sql .= " AND DATE(ur.registered_at) >= ?";
    $params[] = $filter_date_from;
    $types .= "s";
}

if ($filter_date_to) {
    $sql .= " AND DATE(ur.registered_at) <= ?";
    $params[] = $filter_date_to;
    $types .= "s";
}

$sql .= " ORDER BY ur.registered_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$report_data = $stmt->get_result();

// Get statistics
$stats_sql = "SELECT 
    COUNT(DISTINCT ur.recommendation_id) as total_trainings,
    COUNT(DISTINCT ur.user_id) as total_workers,
    COUNT(*) as total_registrations
    FROM user_registrations ur
    INNER JOIN recommendations r ON ur.recommendation_id = r.id
    WHERE r.admin_id = ?";

$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("i", $admin_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Training Reports</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2c5aa0;
            --primary-dark: #1e3a5f;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: Arial, sans-serif; 
            background: #f5f5f5; 
            margin-left: 260px; 
            transition: margin-left 0.3s; 
        }
        
        /* Sidebar styles (same as admin_recommendations.php) */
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
            text-align: center;
        }

        .sidebar-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 12px;
            text-transform: uppercase;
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
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 15px;
            font-weight: 500;
            border-left: 3px solid transparent;
        }

        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-left-color: #ffffff;
        }

        .sidebar-menu li a i {
            margin-right: 12px;
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        .sidebar-divider {
            height: 1px;
            background-color: rgba(255, 255, 255, 0.1);
            margin: 15px 20px;
        }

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
        }

        .logout-btn:hover {
            background-color: #c82333;
        }

        .logout-btn i {
            margin-right: 8px;
        }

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
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }
        
        /* Main Content */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }

        .header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .header h2 {
            font-size: 28px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header p {
            font-size: 16px;
            opacity: 0.9;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin-bottom: 15px;
            transition: all 0.3s;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Statistics Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
        }

        .stat-icon.blue { background: linear-gradient(135deg, var(--info), #0c8599); }
        .stat-icon.green { background: linear-gradient(135deg, var(--success), #1f8838); }
        .stat-icon.orange { background: linear-gradient(135deg, var(--warning), #e0a800); }

        .stat-details h3 {
            font-size: 32px;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-details p {
            color: #666;
            font-size: 14px;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .filter-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }

        .form-control {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 90, 160, 0.1);
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(44, 90, 160, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #1f8838);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        /* Report Table */
        .report-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 25px;
            overflow-x: auto;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .report-title {
            font-size: 20px;
            font-weight: 700;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .report-table thead {
            background: #f8f9fa;
        }

        .report-table th {
            padding: 15px;
            text-align: left;
            font-weight: 700;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
            font-size: 14px;
        }

        .report-table td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            font-size: 14px;
            color: #495057;
        }

        .report-table tbody tr:hover {
            background: #f8f9fa;
        }

        .skill-badge {
            display: inline-block;
            background: #e3f2fd;
            color: #1976d2;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin: 2px;
        }

        .training-badge {
            display: inline-block;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 13px;
            font-weight: 600;
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-data i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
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

            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .report-section {
                padding: 15px;
            }

            .report-table {
                font-size: 12px;
            }

            .report-table th,
            .report-table td {
                padding: 10px 8px;
            }
        }
    </style>
</head>
<body>
    <button class="mobile-sidebar-toggle" id="mobileSidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <img src="uploads/peso-1.png" alt="PESO Logo">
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
            <li><a href="admin_worker_reports.php"><i class="fas fa-hard-hat"></i> <span>Feedback Report Employers</span></a></li>
            <li><a href="admin_client_reports.php"><i class="fas fa-user-tie"></i> <span>Feedback Report Workers</span></a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> <span>Logout</span></a>
        </div>
    </div>

    <div class="container">
        <div class="header">
            <a href="admin_dashboard.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <h2><i class="fas fa-file-chart-line"></i> Job Training Reports</h2>
            <p>Comprehensive reports on training registrations and participant details</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $stats['total_trainings']; ?></h3>
                    <p>Total Trainings Posted</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $stats['total_workers']; ?></h3>
                    <p>Unique Workers Registered</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $stats['total_registrations']; ?></h3>
                    <p>Total Registrations</p>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-filter"></i>
                Filter Reports
            </div>
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label>Training</label>
                    <select name="training" class="form-control">
                        <option value="0">All Trainings</option>
                        <?php while ($rec = $all_recommendations->fetch_assoc()): ?>
                            <option value="<?php echo $rec['id']; ?>" <?php echo ($filter_training == $rec['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($rec['title']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>From Date</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($filter_date_from); ?>">
                </div>

                <div class="form-group">
                    <label>To Date</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($filter_date_to); ?>">
                </div>

                <div class="form-group">
                    <label>&nbsp;</label>
                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filter
                        </button>
                        <a href="admin_training_reports.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Report Table -->
        <div class="report-section">
            <div class="report-header">
                <div class="report-title">
                    <i class="fas fa-table"></i>
                    Training Registration Report
                </div>
                <a href="?export=csv<?php echo $filter_training ? '&rec_id=' . $filter_training : ''; ?><?php echo $filter_date_from ? '&date_from=' . $filter_date_from : ''; ?><?php echo $filter_date_to ? '&date_to=' . $filter_date_to : ''; ?>" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Export to CSV
                </a>
            </div>

            <?php if ($report_data->num_rows > 0): ?>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Training Title</th>
                            <th>Worker Name</th>
                            <th>Age</th>
                            <th>Skills</th>
                            <th>Work History</th>
                            <th>Location</th>
                            <th>Registration Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1;
                        while ($row = $report_data->fetch_assoc()): 
                            $fullName = $row['first_name'] . ' ' . ($row['middle_initial'] ? $row['middle_initial'] . '.' : '') . ' ' . $row['last_name'];
                            $skills = array_filter(array_merge(
                                explode(',', $row['skills'] ?? ''),
                                explode(',', $row['other_skills'] ?? '')
                            ));
                        ?>
                            <tr>
                                <td><?php echo $counter++; ?></td>
                                <td>
                                    <span class="training-badge">
                                        <?php echo htmlspecialchars($row['title']); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo htmlspecialchars($fullName); ?></strong></td>
                                <td><?php echo $row['age']; ?> yrs</td>
                                <td>
                                    <?php foreach ($skills as $skill): 
                                        $skill = trim($skill);
                                        if (!empty($skill)):
                                    ?>
                                        <span class="skill-badge"><?php echo htmlspecialchars($skill); ?></span>
                                    <?php 
                                        endif;
                                    endforeach; ?>
                                </td>
                                <td>
                                    <?php if ($row['history_count'] > 0): ?>
                                        <span class="skill-badge" style="background: #d4edda; color: #155724;">
                                            <i class="fas fa-check"></i> <?php echo $row['history_count']; ?> entries
                                        </span>
                                    <?php else: ?>
                                        <span class="skill-badge" style="background: #f8d7da; color: #721c24;">
                                            <i class="fas fa-times"></i> No history
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['location']); ?></td>
                                <td><?php echo date('M d, Y g:i A', strtotime($row['registered_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-inbox"></i>
                    <p>No registration data found for the selected filters.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Mobile Sidebar Toggle
        const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        if (mobileSidebarToggle) {
            mobileSidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                sidebarOverlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : 'auto';
            });
        }
        
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = 'auto';
            });
        }
        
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
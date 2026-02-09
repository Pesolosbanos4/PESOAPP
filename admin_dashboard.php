<?php
session_start();
include('db.php');

if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Get current year
$current_year = date('Y');

// Get available years from database for filtering
$years_sql = "SELECT DISTINCT YEAR(created_at) as year FROM job_offers ORDER BY year DESC";
$years_result = $conn->query($years_sql);

$available_years = [];
while ($year_row = $years_result->fetch_assoc()) {
    $available_years[] = $year_row['year'];
}

// Add previous years if not already in database
// Let's add 5 years back if they don't exist
for ($i = $current_year; $i >= $current_year - 5; $i--) {
    if (!in_array($i, $available_years)) {
        $available_years[] = $i;
    }
}

// Sort years in descending order
rsort($available_years);

// Default to current year if no year selected
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// For comparison functionality
$compare_enabled = isset($_GET['compare']) && $_GET['compare'] == '1';
$compare_year = isset($_GET['compare_year']) ? $_GET['compare_year'] : $selected_year - 1;

// For advanced filtering
$view_mode = isset($_GET['view_mode']) ? $_GET['view_mode'] : 'monthly'; // monthly, quarterly, yearly
$date_range = isset($_GET['date_range']) ? $_GET['date_range'] : 'all'; // all, custom
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : "$selected_year-01-01";
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : "$selected_year-12-31";

// Create date condition based on filters
if ($date_range == 'custom' && !empty($start_date) && !empty($end_date)) {
    $date_condition = "created_at BETWEEN '$start_date' AND '$end_date'";
} else {
    $date_condition = "YEAR(created_at) = '$selected_year'";
}

// Prepare grouping and labels based on view mode
$group_by = "";
$order_by = "";
$date_format = "";

switch ($view_mode) {
    case 'quarterly':
        $date_format = "CONCAT('Q', QUARTER(created_at))";
        $group_by = "QUARTER(created_at)";
        $order_by = "QUARTER(created_at)";
        break;
    case 'yearly':
        $date_format = "YEAR(created_at)";
        $group_by = "YEAR(created_at)";
        $order_by = "YEAR(created_at)";
        break;
    case 'monthly':
    default:
        $date_format = "DATE_FORMAT(created_at, '%M')";
        $group_by = "MONTH(created_at)";
        $order_by = "MONTH(created_at)";
        break;
}

// Initialize data arrays based on view mode
if ($view_mode == 'monthly') {
    $all_periods = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
    $period_count = 12;
} elseif ($view_mode == 'quarterly') {
    $all_periods = array('Q1', 'Q2', 'Q3', 'Q4');
    $period_count = 4;
} else {
    // For yearly, we'll dynamically create this based on available years
    $all_periods = $available_years;
    $period_count = count($all_periods);
}

// Total Workers
$total_workers_sql = "SELECT COUNT(*) AS total_workers FROM workers";
$total_workers_result = $conn->query($total_workers_sql);
$total_workers = $total_workers_result->fetch_assoc()['total_workers'];

// Total Clients
$total_clients_sql = "SELECT COUNT(*) AS total_clients FROM clients";
$total_clients_result = $conn->query($total_clients_sql);
$total_clients = $total_clients_result->fetch_assoc()['total_clients'];

// Overall Total (Workers + Clients)
$total_users = $total_workers + $total_clients;

// Check if the selected year is the current year (2025)
$is_current_year = ($selected_year == $current_year);

// If not the current year, set all data to zero
if (!$is_current_year) {
    // Set all worker data to zero
    $worker_data = array_fill(0, $period_count, 0);
    $worker_labels = $all_periods;
    
    // Set all client data to zero
    $client_data = array_fill(0, $period_count, 0);
    $client_labels = $all_periods;
    
    // Set all job posts data to zero
    $job_posts = array_fill(0, $period_count, 0);
    $job_labels = $all_periods;
    
    // Current month and year totals
    $current_month_total = 0;
    $current_year_total = 0;
    
    // Set job details to empty
    $job_details_result = $conn->query("SELECT * FROM job_offers WHERE 1=0");
} else {
    // For current year, fetch real data
    
    // Fetch data for Workers
    $worker_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                   FROM workers 
                   WHERE $date_condition
                   GROUP BY $group_by 
                   ORDER BY $order_by";
    $worker_result = $conn->query($worker_sql);

    $worker_data = array_fill(0, $period_count, 0);
    $worker_labels = $all_periods;

    // Fill in actual data where it exists
    while ($row = $worker_result->fetch_assoc()) {
        if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
            $period_index = array_search($row['period'], $all_periods);
            if ($period_index !== false) {
                $worker_data[$period_index] = (int)$row['total'];
            }
        } else {
            // For yearly view
            $year_index = array_search($row['period'], $all_periods);
            if ($year_index !== false) {
                $worker_data[$year_index] = (int)$row['total'];
            }
        }
    }

    // Fetch data for Clients
    $client_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                   FROM hires 
                   WHERE $date_condition
                   GROUP BY $group_by 
                   ORDER BY $order_by";
    $client_result = $conn->query($client_sql);

    $client_data = array_fill(0, $period_count, 0);
    $client_labels = $all_periods;

    while ($row = $client_result->fetch_assoc()) {
        if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
            $period_index = array_search($row['period'], $all_periods);
            if ($period_index !== false) {
                $client_data[$period_index] = (int)$row['total'];
            }
        } else {
            $year_index = array_search($row['period'], $all_periods);
            if ($year_index !== false) {
                $client_data[$year_index] = (int)$row['total'];
            }
        }
    }

    // Fetch Job Post Data (Monthly Total)
    $job_post_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                     FROM job_offers 
                     WHERE $date_condition
                     GROUP BY $group_by 
                     ORDER BY $order_by";
    $job_post_result = $conn->query($job_post_sql);

    $job_posts = array_fill(0, $period_count, 0);
    $job_labels = $all_periods;

    while ($row = $job_post_result->fetch_assoc()) {
        if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
            $period_index = array_search($row['period'], $all_periods);
            if ($period_index !== false) {
                $job_posts[$period_index] = (int)$row['total'];
            }
        } else {
            $year_index = array_search($row['period'], $all_periods);
            if ($year_index !== false) {
                $job_posts[$year_index] = (int)$row['total'];
            }
        }
    }

    // Total Job Posts for Current Month
    $current_month_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())";
    $current_month_result = $conn->query($current_month_sql);
    $current_month_total = $current_month_result->fetch_assoc()['total'];

    // Total Job Posts for Current Year
    $current_year_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE YEAR(created_at) = YEAR(CURRENT_DATE())";
    $current_year_result = $conn->query($current_year_sql);
    $current_year_total = $current_year_result->fetch_assoc()['total'];

    // Fetch Detailed Job List - CHANGED: Using first_name instead of full_name for workers
    $job_details_sql = "SELECT j.job_title, j.status, c.full_name AS client_name, w.first_name AS worker_name 
                        FROM job_offers j
                        LEFT JOIN clients c ON j.client_id = c.id
                        LEFT JOIN workers w ON j.accepted_by = w.id
                        WHERE YEAR(j.created_at) = '$selected_year'
                        ORDER BY j.created_at DESC";
    $job_details_result = $conn->query($job_details_sql);
}

// Summary statistics - show real data only for current year
$total_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE $date_condition";
$total_result = $conn->query($total_sql);
$total_jobs = $is_current_year ? $total_result->fetch_assoc()['total'] : 0;

// Calculate current month or period total
if ($is_current_year) {
    if ($view_mode == 'monthly') {
        $current_month = date('m');
        $current_period_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE YEAR(created_at) = '$selected_year' AND MONTH(created_at) = '$current_month'";
    } elseif ($view_mode == 'quarterly') {
        $current_quarter = ceil(date('m') / 3);
        $current_period_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE YEAR(created_at) = '$selected_year' AND QUARTER(created_at) = '$current_quarter'";
    } else {
        $current_period_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE YEAR(created_at) = YEAR(CURRENT_DATE())";
    }
    $current_period_result = $conn->query($current_period_sql);
    $current_period_total = $current_period_result->fetch_assoc()['total'];
} else {
    $current_period_total = 0;
}

// ================================================
// Fetch data for print report functionality
// ================================================

// Initialize empty arrays for report data
$recommendations_data = [];
$training_word_counts = [];
$training_skill_requests = [];

// Fetch recommendations if table exists
$check_recommendations = $conn->query("SHOW TABLES LIKE 'recommendations'");
if ($check_recommendations && $check_recommendations->num_rows > 0) {
    $recommendations_sql = "SELECT * FROM recommendations ORDER BY created_at DESC LIMIT 10";
    $recommendations_result = $conn->query($recommendations_sql);
    if ($recommendations_result) {
        while ($row = $recommendations_result->fetch_assoc()) {
            $recommendations_data[] = $row;
        }
    }
}

// Fetch training skills if table exists
$check_training = $conn->query("SHOW TABLES LIKE 'training_requests'");
if ($check_training && $check_training->num_rows > 0) {
    // First, check what columns exist in the table
    $columns_check = $conn->query("SHOW COLUMNS FROM training_requests");
    $available_columns = [];
    if ($columns_check) {
        while ($col = $columns_check->fetch_assoc()) {
            $available_columns[] = $col['Field'];
        }
    }
    
    // Determine which column to use for skill names
    $skill_column = null;
    $possible_names = ['skill_name', 'skill', 'training_skill', 'name', 'training_name', 'requested_skill'];
    
    foreach ($possible_names as $possible_name) {
        if (in_array($possible_name, $available_columns)) {
            $skill_column = $possible_name;
            break;
        }
    }
    
    // If we found a matching column, fetch the data
    if ($skill_column !== null) {
        $training_sql = "SELECT $skill_column as skill_name, COUNT(*) as count 
                        FROM training_requests 
                        GROUP BY $skill_column 
                        ORDER BY count DESC 
                        LIMIT 15";
        $training_result = $conn->query($training_sql);
        if ($training_result) {
            while ($row = $training_result->fetch_assoc()) {
                $training_word_counts[$row['skill_name']] = (int)$row['count'];
            }
        }
    }
}

$training_skill_requests = $training_word_counts;

// ================================================
// Fetch client and worker reports for print functionality
// ================================================

// Fetch client reports for print report
$client_reports_sql = "SELECT cr.id, 
        c.full_name AS client_name,
        cr.worker_username, 
        cr.reason, 
        cr.created_at
        FROM client_reports cr
        JOIN clients c ON cr.client_id = c.id
        ORDER BY cr.created_at DESC
        LIMIT 20";
$client_reports_result = $conn->query($client_reports_sql);
$client_reports_data = [];
if ($client_reports_result) {
    while ($row = $client_reports_result->fetch_assoc()) {
        $client_reports_data[] = $row;
    }
}

// Fetch worker reports for print report
$worker_reports_sql = "SELECT wr.id, 
        w.first_name,
        w.middle_initial,
        w.last_name,
        CONCAT(w.first_name, ' ', IFNULL(CONCAT(w.middle_initial, '. '), ''), w.last_name) AS worker_name,
        wr.client_username, 
        wr.reason, 
        wr.created_at
        FROM worker_reports wr
        JOIN workers w ON wr.worker_id = w.id
        ORDER BY wr.created_at DESC
        LIMIT 20";
$worker_reports_result = $conn->query($worker_reports_sql);
$worker_reports_data = [];
if ($worker_reports_result) {
    while ($row = $worker_reports_result->fetch_assoc()) {
        $worker_reports_data[] = $row;
    }
}

// Get report statistics
$client_report_count = count($client_reports_data);
$worker_report_count = count($worker_reports_data);
$total_reports = $client_report_count + $worker_report_count;

// If comparison is enabled - handle comparison data
if ($compare_enabled) {
    $compare_condition = "YEAR(created_at) = '$compare_year'";
    $is_compare_current_year = ($compare_year == $current_year);
    
    if (!$is_compare_current_year) {
        // For non-current year comparison, set all to zero
        $worker_compare_data = array_fill(0, $period_count, 0);
        $client_compare_data = array_fill(0, $period_count, 0);
        $job_compare_data = array_fill(0, $period_count, 0);
    } else {
        // Workers comparison
        $worker_compare_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                               FROM workers 
                               WHERE $compare_condition
                               GROUP BY $group_by 
                               ORDER BY $order_by";
        $worker_compare_result = $conn->query($worker_compare_sql);
        
        $worker_compare_data = array_fill(0, $period_count, 0);
        
        while ($row = $worker_compare_result->fetch_assoc()) {
            if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
                $period_index = array_search($row['period'], $all_periods);
                if ($period_index !== false) {
                    $worker_compare_data[$period_index] = (int)$row['total'];
                }
            } else {
                $year_index = array_search($row['period'], $all_periods);
                if ($year_index !== false) {
                    $worker_compare_data[$year_index] = (int)$row['total'];
                }
            }
        }
        
        // Clients comparison
        $client_compare_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                               FROM hires 
                               WHERE $compare_condition
                               GROUP BY $group_by 
                               ORDER BY $order_by";
        $client_compare_result = $conn->query($client_compare_sql);
        
        $client_compare_data = array_fill(0, $period_count, 0);
        
        while ($row = $client_compare_result->fetch_assoc()) {
            if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
                $period_index = array_search($row['period'], $all_periods);
                if ($period_index !== false) {
                    $client_compare_data[$period_index] = (int)$row['total'];
                }
            } else {
                $year_index = array_search($row['period'], $all_periods);
                if ($year_index !== false) {
                    $client_compare_data[$year_index] = (int)$row['total'];
                }
            }
        }
        
        // Job Posts comparison
        $job_compare_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                            FROM job_offers 
                            WHERE $compare_condition
                            GROUP BY $group_by 
                            ORDER BY $order_by";
        $job_compare_result = $conn->query($job_compare_sql);
        
        $job_compare_data = array_fill(0, $period_count, 0);
        
        while ($row = $job_compare_result->fetch_assoc()) {
            if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
                $period_index = array_search($row['period'], $all_periods);
                if ($period_index !== false) {
                    $job_compare_data[$period_index] = (int)$row['total'];
                }
            } else {
                $year_index = array_search($row['period'], $all_periods);
                if ($year_index !== false) {
                    $job_compare_data[$year_index] = (int)$row['total'];
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="assets/css/admin_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        <li><a href="#" class="active"><i class="fas fa-chart-line"></i> <span>Dashboard</span></a></li>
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
        <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> Logout</a>
    </div>
</div>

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
    transition: margin-left 0.3s ease;
}

/* Responsive Styles */
@media (max-width: 768px) {
    body {
        margin-left: 0;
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
        padding-top: 70px;
    }
}

@media (max-width: 480px) {
    .sidebar {
        width: 280px;
    }
    
    .sidebar-logo img,
    .logo-placeholder {
        width: 100px;
        height: 100px;
    }
}
</style>

<!-- Main Content -->
<div class="main-content">
    <div class="page-header">
        <div>
            <h1 class="greeting">Welcome, Admin!</h1>
            <p class="date-display"><?php echo date('l, F j, Y'); ?></p>
        </div>
        <div>
            <button class="print-report-btn" onclick="openReportModal()">
                <i class="fas fa-print"></i>
                Print Report
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card stat-bg-info">
            <div class="stat-icon stat-icon-info">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="stat-detail">
                <div class="stat-title">Total Clients</div>
                <div class="stat-value"><?php echo $total_clients; ?></div>
            </div>
        </div>
        
        <div class="stat-card stat-bg-success">
            <div class="stat-icon stat-icon-success">
                <i class="fas fa-hard-hat"></i>
            </div>
            <div class="stat-detail">
                <div class="stat-title">Total Workers</div>
                <div class="stat-value"><?php echo $total_workers; ?></div>
            </div>
        </div>
        
        <div class="stat-card stat-bg-warning">
            <div class="stat-icon stat-icon-warning">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-detail">
                <div class="stat-title">Total Users</div>
                <div class="stat-value"><?php echo $total_users; ?></div>
            </div>
        </div>
    </div>

    <!-- Year Filtering Section -->
    <div class="filter-section">
        <div class="filter-container">
            <form id="yearFilterForm" method="GET" action="">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="year">Select Year:</label>
                        <div class="year-nav-container">
                            <button type="button" class="year-nav-btn" onclick="navigateYear(1)">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <select id="year" name="year" class="filter-select" onchange="this.form.submit()">
                                <?php foreach ($available_years as $year): ?>
                                    <option value="<?php echo $year; ?>" <?php echo ($year == $selected_year) ? 'selected' : ''; ?>>
                                        <?php echo $year; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="year-nav-btn" onclick="navigateYear(-1)">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <button type="button" id="toggleAdvancedFilters" class="toggle-btn">
                        <span id="toggleText">Show Advanced</span>
                        <i class="fas fa-angle-down"></i>
                    </button>
                </div>
                
                <div id="advancedFilters" style="display: none;">
                    <div class="filter-row adv-filters">
                        <div class="filter-group">
                            <label for="view_mode">View Mode:</label>
                            <select id="view_mode" name="view_mode" class="filter-select" onchange="this.form.submit()">
                                <option value="monthly" <?php echo $view_mode == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                <option value="quarterly" <?php echo $view_mode == 'quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                                <option value="yearly" <?php echo $view_mode == 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                            </select>
                        </div>
                        
                        <div class="filter-group date-range-group">
                            <div class="date-range-option">
                                <label>
                                    <input type="radio" name="date_range" value="all" <?php echo $date_range == 'all' ? 'checked' : ''; ?> onchange="this.form.submit()">
                                    All
                                </label>
                            </div>
                            <div class="date-range-option">
                                <label>
                                    <input type="radio" name="date_range" value="custom" <?php echo $date_range == 'custom' ? 'checked' : ''; ?> onchange="this.form.submit()">
                                    Custom Date Range
                                </label>
                            </div>
                        </div>
                        
                        <div id="dateRangeInputs" class="date-inputs" style="<?php echo $date_range == 'custom' ? 'display: flex;' : 'display: none;'; ?>">
                            <div class="filter-group date-input">
                                <label for="start_date">Start Date:</label>
                                <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" onchange="this.form.submit()">
                            </div>
                            <div class="filter-group date-input">
                                <label for="end_date">End Date:</label>
                                <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" onchange="this.form.submit()">
                            </div>
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="button" onclick="resetFilters()" class="reset-btn">
                            <i class="fas fa-undo"></i> Reset Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-section">
        <div class="chart-row">
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">Workers Registration Trend</div>
                    <div class="chart-period">
                        <?php 
                        if ($view_mode == 'monthly') echo 'Monthly';
                        elseif ($view_mode == 'quarterly') echo 'Quarterly';
                        else echo 'Yearly';
                        ?> 
                        Data for <?php echo $selected_year; ?>
                    </div>
                    <?php if ($selected_year < $current_year): ?>
                    <div class="year-notice">Note: No data available for years before <?php echo $current_year; ?></div>
                    <?php endif; ?>
                </div>
                <div class="chart-container">
                    <canvas id="workerChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">Client Hiring Activity</div>
                    <div class="chart-period">
                        <?php 
                        if ($view_mode == 'monthly') echo 'Monthly';
                        elseif ($view_mode == 'quarterly') echo 'Quarterly';
                        else echo 'Yearly';
                        ?> 
                        Data for <?php echo $selected_year; ?>
                    </div>
                    <?php if ($selected_year < $current_year): ?>
                    <div class="year-notice">Note: No data available for years before <?php echo $current_year; ?></div>
                    <?php endif; ?>
                </div>
                <div class="chart-container">
                    <canvas id="clientChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="chart-card">
            <div class="chart-header">
                <div class="chart-title">Job Posts Analysis</div>
                <div class="chart-period">
                    <?php 
                    if ($view_mode == 'monthly') echo 'Monthly';
                    elseif ($view_mode == 'quarterly') echo 'Quarterly';
                    else echo 'Yearly';
                    ?> 
                    Data for <?php echo $selected_year; ?>
                </div>
                <?php if ($selected_year < $current_year): ?>
                <div class="year-notice">Note: No data available for years before <?php echo $current_year; ?></div>
                <?php endif; ?>
            </div>
            <div class="chart-container">
                <canvas id="jobPostChart"></canvas>
            </div>
            
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="summary-title">Posts This Month</div>
                    <div class="summary-value"><?php echo $current_month_total; ?></div>
                </div>
                <div class="summary-card">
                    <div class="summary-title">Posts This Year</div>
                    <div class="summary-value"><?php echo $current_year_total; ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Job Details Table -->
    <div class="job-details">
        <div class="table-header">
            <div class="table-title">Recent Job Activities</div>
            <?php if ($selected_year < $current_year): ?>
            <div class="year-notice">Note: No job activities available for years before <?php echo $current_year; ?></div>
            <?php endif; ?>
        </div>
        
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Client</th>
                        <th>Worker</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($is_current_year && $job_details_result && $job_details_result->num_rows > 0): ?>
                        <?php while ($job = $job_details_result->fetch_assoc()): 
                            $status_class = strtolower($job['status']);
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($job['job_title']); ?></td>
                                <td><?php echo htmlspecialchars($job['client_name'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($job['worker_name'] ?: 'Not Assigned'); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo htmlspecialchars($job['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">
                                <?php if ($selected_year < $current_year): ?>
                                    No data available for <?php echo $selected_year; ?>
                                <?php else: ?>
                                    No job details available
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Print Report Modal -->
<div id="reportModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-file-alt"></i> Los Baños Peso Report</h2>
            <span class="close" onclick="closeReportModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="report-section">
                <div class="report-section-title">
                    <i class="fas fa-filter"></i>
                    Peso Los Baños Report
                </div>
                <div class="filter-row" style="margin-bottom: 20px;">
                    <div class="filter-group">
                        <label>Period:</label>
                        <div>
                            <label style="margin-right: 15px; display: inline-flex; align-items: center; cursor: pointer;">
                                <input type="radio" name="report_period" value="monthly" checked onchange="updateReportPreview()" style="margin-right: 5px;">
                                Monthly
                            </label>
                            <label style="display: inline-flex; align-items: center; cursor: pointer;">
                                <input type="radio" name="report_period" value="yearly" onchange="updateReportPreview()" style="margin-right: 5px;">
                                Yearly
                            </label>
                        </div>
                    </div>
                    <div class="filter-group">
                        <label for="report_year">Year:</label>
                        <select id="report_year" class="filter-select" onchange="updateReportPreview()">
                            <?php foreach ($available_years as $year): ?>
                                <option value="<?php echo $year; ?>" <?php echo ($year == $current_year) ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group" id="monthDropdown">
                        <label for="report_month">Month:</label>
                        <select id="report_month" class="filter-select" onchange="updateReportPreview()">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?php echo $m; ?>" <?php echo ($m == date('n')) ? 'selected' : ''; ?>>
                                    <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div id="dynamicReportContent"></div>
        </div>
        <div class="modal-footer">
            <button class="modal-btn btn-cancel" onclick="closeReportModal()">
                <i class="fas fa-times"></i> Cancel
            </button>
            <button class="modal-btn btn-print" onclick="printReport()">
                <i class="fas fa-print"></i> Print Report
            </button>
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
    
    // ================================================
    // CHARTS
    // ================================================
    
    // Worker Chart
    const workerCtx = document.getElementById('workerChart').getContext('2d');
    new Chart(workerCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($worker_labels); ?>,
            datasets: [{
                label: 'Workers Registered',
                data: <?php echo json_encode($worker_data); ?>,
                backgroundColor: 'rgba(30, 124, 69, 0.2)',
                borderColor: '#1e7c45',
                borderWidth: 2,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#1e7c45',
                pointRadius: 4,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });

    // Client Chart
    const clientCtx = document.getElementById('clientChart').getContext('2d');
    new Chart(clientCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($client_labels); ?>,
            datasets: [{
                label: 'Clients Who Hired',
                data: <?php echo json_encode($client_data); ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                borderColor: '#36a2eb',
                borderWidth: 2,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#36a2eb',
                pointRadius: 4,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });

    // Job Post Chart
    const jobPostCtx = document.getElementById('jobPostChart').getContext('2d');
    new Chart(jobPostCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($job_labels); ?>,
            datasets: [{
                label: 'Job Posts',
                data: <?php echo json_encode($job_posts); ?>,
                backgroundColor: 'rgba(255, 159, 64, 0.2)',
                borderColor: '#ff9f40',
                borderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });

    // Toggle advanced filters
    document.getElementById('toggleAdvancedFilters').addEventListener('click', function() {
        const advancedFilters = document.getElementById('advancedFilters');
        const toggleText = document.getElementById('toggleText');
        const icon = this.querySelector('i');
        
        if (advancedFilters.style.display === 'none') {
            advancedFilters.style.display = 'block';
            toggleText.innerText = 'Hide Advanced';
            icon.classList.remove('fa-angle-down');
            icon.classList.add('fa-angle-up');
        } else {
            advancedFilters.style.display = 'none';
            toggleText.innerText = 'Show Advanced';
            icon.classList.remove('fa-angle-up');
            icon.classList.add('fa-angle-down');
        }
    });

    // Show/hide date range inputs based on selection
    document.querySelectorAll('input[name="date_range"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            const dateRangeInputs = document.getElementById('dateRangeInputs');
            if (this.value === 'custom') {
                dateRangeInputs.style.display = 'flex';
            } else {
                dateRangeInputs.style.display = 'none';
            }
        });
    });

    // Year navigation function
    function navigateYear(direction) {
        const yearSelect = document.getElementById('year');
        const currentIndex = yearSelect.selectedIndex;
        const newIndex = currentIndex + direction;
        
        if (newIndex >= 0 && newIndex < yearSelect.options.length) {
            yearSelect.selectedIndex = newIndex;
            document.getElementById('yearFilterForm').submit();
        }
    }

    // Reset filters
    function resetFilters() {
        document.getElementById('year').value = '<?php echo date('Y'); ?>';
        document.getElementById('view_mode').value = 'monthly';
        document.getElementById('date_range').value = 'all';
        document.getElementById('yearFilterForm').submit();
    }

    // ================================================
    // PRINT REPORT FUNCTIONALITY
    // ================================================
    
    // Store PHP data in JavaScript
    const phpData = {
        recommendations: <?php echo json_encode($recommendations_data); ?>,
        trainingSkills: <?php echo json_encode($training_word_counts); ?>,
        trainingRequests: <?php echo json_encode($training_skill_requests); ?>,
        workerData: <?php echo json_encode($worker_data); ?>,
        clientData: <?php echo json_encode($client_data); ?>,
        jobPosts: <?php echo json_encode($job_posts); ?>,
        labels: <?php echo json_encode($all_periods); ?>,
        totalWorkers: <?php echo $total_workers; ?>,
        totalClients: <?php echo $total_clients; ?>,
        totalUsers: <?php echo $total_users; ?>,
        currentYear: <?php echo $current_year; ?>,
        currentMonthTotal: <?php echo $current_month_total; ?>,
        currentYearTotal: <?php echo $current_year_total; ?>
    };

    function openReportModal() {
        document.getElementById('reportModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
        updateReportPreview();
    }

    function closeReportModal() {
        document.getElementById('reportModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    function updateReportPreview() {
        const period = document.querySelector('input[name="report_period"]:checked').value;
        const year = document.getElementById('report_year').value;
        const monthDropdown = document.getElementById('monthDropdown');
        const month = document.getElementById('report_month').value;
        
        // Show/hide month dropdown
        monthDropdown.style.display = period === 'monthly' ? 'block' : 'none';
        
        let content = '';
        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        const periodLabel = period === 'monthly' ? `${monthNames[month - 1]} ${year}` : `Year ${year}`;
        
        // Filter Info
        content += `
            <div class="report-section">
                <div class="report-filter-info">
                    <strong>Report Period:</strong> ${periodLabel}<br>
                    <strong>Generated:</strong> ${new Date().toLocaleString()}<br>
                    <strong>Generated By:</strong>  Los Baños Laguna Peso Admin
                </div>
            </div>
        `;
        
        // Introduction Message
        content += `
            <div class="report-section">
                <div class="report-section-title">
                    <i class="fas fa-info-circle"></i>
                    Los Baños PESO ${period === 'monthly' ? 'Monthly' : 'Yearly'} Report
                </div>
                <div style="line-height: 1.8; text-align: justify; padding: 10px 0;">
                    <p style="margin-bottom: 15px;">
                        The Los Baños PESO Report is an official document prepared by the administrator of PESO Los Baños, Laguna to summarize system activities, user engagement, and employment updates within a specific reporting period. This report provides an overview of client and worker participation, job postings, and recommendations that support workforce development in the municipality.
                    </p>
                    <p style="margin-bottom: 15px;">
                        For the reporting period of ${periodLabel}, the report highlights the system's operational activities and progress within the employment network. It serves as a record of ongoing efforts to promote job opportunities, monitor user activity, and maintain the integrity of employment services offered through the platform.
                    </p>
                    <p style="margin-bottom: 15px;">
                        This period also features new recommended job opportunities for workers, aimed at matching individual skills with suitable positions and promoting equal access to local employment openings. These recommendations are part of PESO Los Baños' continuous initiative to connect qualified workers with potential employers in various industries.
                    </p>
                    <p style="margin-bottom: 0;">
                        The purpose of this document is to maintain transparency, evaluate system performance, and ensure that PESO Los Baños continues to connect skills with opportunities effectively. By compiling ${period === 'monthly' ? 'monthly' : 'yearly'} data, the administration can strengthen its employment programs, support career readiness, and promote a more dynamic and inclusive labor environment within the community.
                    </p>
                </div>
            </div>
        `;
        
        // Dashboard Statistics
        content += `
            <div class="report-section">
                <div class="report-section-title">
                    <i class="fas fa-chart-bar"></i>
                    Dashboard Statistics
                </div>
                <div class="report-grid">
                    <div class="report-stat-card">
                        <div class="report-stat-label">Total Workers</div>
                        <div class="report-stat-value">${phpData.totalWorkers}</div>
                    </div>
                    <div class="report-stat-card">
                        <div class="report-stat-label">Total Clients</div>
                        <div class="report-stat-value">${phpData.totalClients}</div>
                    </div>
                    <div class="report-stat-card">
                        <div class="report-stat-label">Total Users</div>
                        <div class="report-stat-value">${phpData.totalUsers}</div>
                    </div>
                    <div class="report-stat-card">
                        <div class="report-stat-label">Job Posts (${periodLabel})</div>
                        <div class="report-stat-value">${calculatePeriodTotal(phpData.jobPosts, period, month)}</div>
                    </div>
                </div>
            </div>
        `;
        
        // Worker and Client Activity
        content += `
            <div class="report-section">
                <div class="report-section-title">
                    <i class="fas fa-users"></i>
                    User Activity Summary
                </div>
                <div class="report-grid">
                    <div class="report-stat-card">
                        <div class="report-stat-label">Worker Registrations (${periodLabel})</div>
                        <div class="report-stat-value">${calculatePeriodTotal(phpData.workerData, period, month)}</div>
                    </div>
                    <div class="report-stat-card">
                        <div class="report-stat-label">Client Hires (${periodLabel})</div>
                        <div class="report-stat-value">${calculatePeriodTotal(phpData.clientData, period, month)}</div>
                    </div>
                    <div class="report-stat-card">
                        <div class="report-stat-label">Job Posts This Month</div>
                        <div class="report-stat-value">${phpData.currentMonthTotal}</div>
                    </div>
                    <div class="report-stat-card">
                        <div class="report-stat-label">Job Posts This Year</div>
                        <div class="report-stat-value">${phpData.currentYearTotal}</div>
                    </div>
                </div>
            </div>
        `;
        
        // Training Requests
        if (Object.keys(phpData.trainingSkills).length > 0) {
            content += `
                <div class="report-section">
                    <div class="report-section-title">
                        <i class="fas fa-graduation-cap"></i>
                        Most Requested Training Skills
                    </div>
                    <div class="training-skills-list">
            `;
            
            const topSkills = Object.entries(phpData.trainingSkills).slice(0, 10);
            topSkills.forEach(([skill, count]) => {
                content += `
                    <div class="training-skill-tag">
                        ${skill.charAt(0).toUpperCase() + skill.slice(1)}
                        <span class="training-skill-count">${count}</span>
                    </div>
                `;
            });
            
            content += `
                    </div>
                </div>
            `;
        }
        
        // Recommendations
        if (phpData.recommendations.length > 0) {
            content += `
                <div class="report-section">
                    <div class="report-section-title">
                        <i class="fas fa-bullhorn"></i>
                        Posted Job & Training Recommendations
                    </div>
                    <div class="recommendations-list-report">
            `;
            
            phpData.recommendations.forEach(rec => {
                const recDate = new Date(rec.created_at);
                content += `
                    <div class="recommendation-item">
                        <h4>${rec.title}</h4>
                        <p>${rec.description.replace(/\n/g, '<br>')}</p>
                        <div class="recommendation-meta-report">
                            <span><i class="fas fa-map-marker-alt"></i>${rec.location}</span>
                            ${rec.time ? `<span><i class="fas fa-clock"></i>${rec.time}</span>` : ''}
                            <span><i class="fas fa-calendar"></i>${recDate.toLocaleDateString()}</span>
                        </div>
                    </div>
                `;
            });
            
            content += `
                    </div>
                </div>
            `;
        }
        
        document.getElementById('dynamicReportContent').innerHTML = content;
    }

    function calculatePeriodTotal(data, period, month) {
        if (period === 'monthly') {
            return data[month - 1] || 0;
        } else {
            return data.reduce((sum, val) => sum + val, 0);
        }
    }

    function printReport() {
        window.print();
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('reportModal');
        if (event.target == modal) {
            closeReportModal();
        }
    }
</script>
</body>
</html>

<style>
    /* Reports Table Styling for Print Modal */
    .reports-table {
        margin-top: 15px;
        overflow-x: auto;
    }

    .reports-table table {
        page-break-inside: auto;
    }

    .reports-table tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }

    .reports-table th {
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .reports-table td {
        font-size: 13px;
        line-height: 1.5;
    }

    /* Print-specific styles */
    @media print {
        .reports-table {
            margin-top: 10px;
        }
        
        .reports-table table {
            width: 100%;
            font-size: 11px;
        }
        
        .reports-table th,
        .reports-table td {
            padding: 8px !important;
            border: 1px solid #333 !important;
        }
        
        .reports-table thead {
            background: #333 !important;
            color: white !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .report-section {
            page-break-inside: avoid;
            margin-bottom: 20px;
        }
        
        .report-section-title {
            background: #2c3e50 !important;
            color: white !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            padding: 10px 15px;
            margin-bottom: 10px;
            border-radius: 4px;
        }
    }
    .modal-header {
    background: linear-gradient(135deg, #000da7cf 0%, #1809ff 100%);
    color: white;
    padding: 25px 30px;
    border-radius: 12px 12px 0 0;
    display: flex
;
    justify-content: space-between;
    align-items: center;
}
.btn-print {
    background: linear-gradient(135deg, #ff0000 0%, #ff0005 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}
/* ===================================== */
/* CSS VARIABLES                        */
/* ===================================== */
:root {
    --primary: #3b4863;
    --secondary: #506690;
    --accent: #85334e;
    --light: #f8f9fa;
    --dark: #344054;
    --success: #1e7c45;
    --info: #0284c7;
    --warning: #f59e0b;
    --danger: #dc2626;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;
    --gray-400: #9ca3af;
    --gray-500: #6b7280;
    --gray-600: #4b5563;
    --gray-700: #374151;
    --gray-800: #1f2937;
    --pending: #f97316;
    --completed: #10b981;
    --cancelled: #ef4444;
    --border-radius: 6px;
    --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.14);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --transition: all 0.3s ease;
    --sidebar-width: 260px;
    --sidebar-collapsed: 70px;
}

/* ===================================== */
/* GLOBAL RESET                         */
/* ===================================== */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', 'Roboto', sans-serif;
}

html {
    scroll-behavior: smooth;
    overflow-x: hidden;
}

body {
    background-color: #f5f7fb;
    min-height: 100vh;
    color: var(--dark);
    font-size: 16px;
    line-height: 1.6;
    margin: 0;
    padding: 0;
    overflow-x: hidden;
    position: relative;
}

/* ===================================== */
/* SIDEBAR STYLES                       */
/* ===================================== */
.sidebar {
    width: var(--sidebar-width);
    background: linear-gradient(180deg, #2c5aa0 0%, #1e3a5f 100%);
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    height: 100vh;
    padding: 0;
    box-shadow: var(--shadow-lg);
    z-index: 1000;
    transition: width 0.3s ease, transform 0.3s ease;
    overflow-x: hidden;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}

.sidebar.collapsed {
    width: var(--sidebar-collapsed);
}

.sidebar-header {
    background-color: rgba(0, 0, 0, 0.2);
    padding: 25px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    flex-shrink: 0;
}

.sidebar-brand {
    color: #ffffff;
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 5px;
    letter-spacing: 0.5px;
}

.sidebar-subtitle {
    color: rgba(255, 255, 255, 0.8);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 500;
}

.sidebar-menu {
    list-style: none;
    padding: 10px 0;
    margin: 0;
    flex: 1;
    overflow-y: auto;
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

.sidebar-divider {
    height: 1px;
    background-color: rgba(255, 255, 255, 0.1);
    margin: 15px 20px;
}

.sidebar-footer {
    padding: 20px;
    margin-top: auto;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    background: transparent;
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

/* Scrollbar Styling for Sidebar */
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

/* Sidebar Toggle Button */
.sidebar-toggle {
    position: fixed;
    left: calc(var(--sidebar-width) - 15px);
    top: 20px;
    background: var(--primary);
    color: white;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 1001;
    transition: left 0.3s ease;
    box-shadow: var(--shadow-md);
    border: none;
}

.sidebar-toggle.collapsed {
    left: calc(var(--sidebar-collapsed) - 15px);
}

.sidebar-toggle i {
    transition: transform 0.3s ease;
}

.sidebar-toggle.collapsed i {
    transform: rotate(180deg);
}

/* Hide text in collapsed sidebar */
.sidebar.collapsed .sidebar-brand,
.sidebar.collapsed .sidebar-subtitle,
.sidebar.collapsed .sidebar-menu a span {
    display: none;
}

.sidebar.collapsed .sidebar-menu a {
    justify-content: center;
    padding: 15px 0;
}

.sidebar.collapsed .sidebar-menu a i {
    margin: 0;
    font-size: 20px;
}

/* ===================================== */
/* MAIN CONTENT                         */
/* ===================================== */
.main-content {
    margin-left: var(--sidebar-width);
    padding: 25px;
    transition: margin-left 0.3s ease;
    width: calc(100% - var(--sidebar-width));
    min-height: 100vh;
    position: relative;
}

.main-content.expanded {
    margin-left: var(--sidebar-collapsed);
    width: calc(100% - var(--sidebar-collapsed));
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--gray-200);
    flex-wrap: wrap;
    gap: 15px;
}

.greeting {
    font-size: clamp(20px, 4vw, 24px);
    font-weight: 700;
    color: var(--dark);
}

.date-display {
    font-size: clamp(12px, 2vw, 14px);
    color: var(--gray-500);
}

/* ===================================== */
/* STATS CARDS                          */
/* ===================================== */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background-color: white;
    border-radius: var(--border-radius);
    padding: 20px;
    box-shadow: var(--shadow-sm);
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
    transition: var(--transition);
    min-height: 100px;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-md);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin-right: 15px;
    color: white;
    flex-shrink: 0;
}

.stat-detail {
    flex: 1;
    min-width: 0;
}

.stat-title {
    font-size: clamp(12px, 2vw, 14px);
    color: var(--gray-600);
    margin-bottom: 8px;
    font-weight: 600;
}

.stat-value {
    font-size: clamp(20px, 4vw, 24px);
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 3px;
}

.stat-bg-info { 
    background-color: rgba(2, 132, 199, 0.15); 
}

.stat-bg-success { 
    background-color: rgba(30, 124, 69, 0.15); 
}

.stat-bg-warning { 
    background-color: rgba(245, 158, 11, 0.15); 
}

.stat-icon-info { 
    background-color: var(--info); 
}

.stat-icon-success { 
    background-color: var(--success); 
}

.stat-icon-warning { 
    background-color: var(--warning); 
}

/* ===================================== */
/* CHARTS SECTION                       */
/* ===================================== */
.charts-section {
    margin-bottom: 30px;
}

.chart-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 400px), 1fr));
    gap: 25px;
    margin-bottom: 25px;
}

.chart-card {
    background-color: white;
    border-radius: var(--border-radius);
    padding: 20px;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
}

.chart-card:hover {
    box-shadow: var(--shadow-md);
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--gray-200);
    flex-wrap: wrap;
    gap: 10px;
}

.chart-title {
    font-size: clamp(14px, 2.5vw, 16px);
    font-weight: 600;
    color: var(--dark);
}

.chart-period {
    font-size: clamp(11px, 2vw, 13px);
    color: var(--gray-500);
    background-color: var(--gray-100);
    padding: 5px 10px;
    border-radius: 20px;
    white-space: nowrap;
}

.chart-container {
    height: 300px;
    position: relative;
    width: 100%;
}

.year-notice {
    font-size: clamp(10px, 1.8vw, 12px);
    color: var(--warning);
    background-color: rgba(245, 158, 11, 0.1);
    padding: 5px 10px;
    border-radius: 4px;
    margin-top: 5px;
}

/* ===================================== */
/* JOB DETAILS TABLE                    */
/* ===================================== */
.job-details {
    background-color: white;
    border-radius: var(--border-radius);
    padding: 20px;
    box-shadow: var(--shadow-sm);
    margin-bottom: 30px;
    overflow: hidden;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--gray-200);
    flex-wrap: wrap;
    gap: 10px;
}

.table-title {
    font-size: clamp(16px, 3vw, 18px);
    font-weight: 600;
    color: var(--dark);
}

.table-wrapper {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 500px;
}

th, td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid var(--gray-200);
    font-size: clamp(12px, 2vw, 14px);
}

th {
    background-color: var(--gray-100);
    color: var(--gray-700);
    font-weight: 600;
    position: sticky;
    top: 0;
    z-index: 10;
}

td {
    color: var(--gray-700);
}

tr:hover {
    background-color: var(--gray-100);
}

tr:last-child td {
    border-bottom: none;
}

.status-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: clamp(10px, 1.8vw, 12px);
    font-weight: 500;
    color: white;
    white-space: nowrap;
}

.pending { 
    background-color: var(--pending); 
}

.accepted { 
    background-color: var(--info); 
}

.completed { 
    background-color: var(--completed); 
}

.cancelled { 
    background-color: var(--cancelled); 
}

.processing { 
    background-color: var(--warning); 
}

/* ===================================== */
/* SUMMARY CARDS                        */
/* ===================================== */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.summary-card {
    background-color: var(--gray-100);
    border-radius: var(--border-radius);
    padding: 15px;
}

.summary-title {
    font-size: clamp(12px, 2vw, 14px);
    font-weight: 600;
    color: var(--gray-700);
    margin-bottom: 10px;
}

.summary-value {
    font-size: clamp(18px, 3.5vw, 22px);
    font-weight: 700;
    color: var(--dark);
}

/* ===================================== */
/* FILTER SECTION                       */
/* ===================================== */
.filter-section {
    background-color: #f9f9f9;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 25px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.filter-container {
    width: 100%;
}

.filter-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.filter-group {
    display: flex;
    flex-direction: column;
    min-width: 150px;
    flex: 1 1 auto;
}

.filter-group label {
    font-weight: 600;
    margin-bottom: 5px;
    font-size: clamp(12px, 2vw, 14px);
    color: #444;
}

.filter-select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background-color: white;
    font-size: clamp(13px, 2vw, 15px);
    width: 100%;
}

.year-nav-container {
    display: flex;
    align-items: center;
    gap: 5px;
}

.year-nav-btn {
    background-color: #f3f3f3;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 8px 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background-color 0.2s;
    flex-shrink: 0;
}

.year-nav-btn:hover {
    background-color: #e9e9e9;
}

.year-nav-btn i {
    font-size: 0.8rem;
}

.toggle-btn {
    padding: 8px 12px;
    background-color: #f3f3f3;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: background-color 0.2s;
    margin-left: auto;
    font-size: clamp(12px, 2vw, 14px);
    white-space: nowrap;
}

.toggle-btn:hover {
    background-color: #e9e9e9;
}

.toggle-btn i {
    font-size: 0.8rem;
    transition: transform 0.3s;
}

.toggle-btn.active i {
    transform: rotate(180deg);
}

.adv-filters {
    padding-top: 15px;
    border-top: 1px solid #eee;
}

.date-range-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.date-range-option {
    display: flex;
    align-items: center;
}

.date-range-option label {
    margin-bottom: 0;
    margin-left: 5px;
    display: flex;
    align-items: center;
    cursor: pointer;
    font-size: clamp(12px, 2vw, 14px);
}

.date-inputs {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.date-input {
    min-width: 150px;
    flex: 1 1 auto;
}

.date-input input {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    width: 100%;
    font-size: clamp(12px, 2vw, 14px);
}

.filter-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 15px;
}

.reset-btn {
    padding: 8px 15px;
    background-color: #f3f3f3;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: background-color 0.2s;
    font-size: clamp(12px, 2vw, 14px);
}

.reset-btn:hover {
    background-color: #e9e9e9;
}

/* ===================================== */
/* PRINT REPORT STYLES                  */
/* ===================================== */
.print-report-btn {
    background: red;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: clamp(13px, 2.5vw, 16px);
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
    white-space: nowrap;
}

.print-report-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(220, 38, 38, 0.6);
}

.print-report-btn i {
    font-size: 18px;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7);
    animation: fadeIn 0.3s ease;
    overflow-y: auto;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: white;
    margin: 2% auto;
    padding: 0;
    border-radius: 12px;
    width: 90%;
    max-width: 1200px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 25px 30px;
    border-radius: 12px 12px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.modal-header h2 {
    font-size: clamp(18px, 4vw, 24px);
    font-weight: 600;
    margin: 0;
}

.close {
    color: white;
    font-size: 32px;
    font-weight: bold;
    cursor: pointer;
    transition: transform 0.2s;
    line-height: 1;
}

.close:hover {
    transform: scale(1.2);
}

.modal-body {
    padding: 30px;
}

.report-section {
    margin-bottom: 35px;
    padding-bottom: 25px;
    border-bottom: 2px solid #e9ecef;
}

.report-section:last-child {
    border-bottom: none;
}

.report-section-title {
    font-size: clamp(16px, 3vw, 20px);
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.report-section-title i {
    color: #667eea;
}

.report-filter-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: clamp(12px, 2vw, 14px);
}

.report-filter-info strong {
    color: var(--primary);
}

.modal-footer {
    padding: 20px 30px;
    background: #f8f9fa;
    border-radius: 0 0 12px 12px;
    display: flex;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
}

.modal-btn {
    padding: 12px 30px;
    border: none;
    border-radius: 8px;
    font-size: clamp(13px, 2.5vw, 16px);
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    flex: 1 1 auto;
    justify-content: center;
}

.btn-cancel {
    background: #6c757d;
    color: white;
}

.btn-cancel:hover {
    background: #5a6268;
}

.btn-print {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.btn-print:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
}

.report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.report-stat-card {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #667eea;
}

.report-stat-label {
    font-size: clamp(12px, 2vw, 14px);
    color: #6c757d;
    margin-bottom: 5px;
}

.report-stat-value {
    font-size: clamp(20px, 4vw, 24px);
    font-weight: 700;
    color: var(--primary);
}

.training-skills-list {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 15px;
}

.training-skill-tag {
    background: #667eea;
    color: white;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: clamp(11px, 2vw, 14px);
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.training-skill-count {
    background: rgba(255, 255, 255, 0.3);
    padding: 2px 8px;
    border-radius: 10px;
    font-weight: 600;
}

.recommendations-list-report {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.recommendation-item {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #667eea;
}

.recommendation-item h4 {
    color: var(--primary);
    margin-bottom: 10px;
    font-size: clamp(14px, 2.5vw, 16px);
}

.recommendation-meta-report {
    display: flex;
    gap: 15px;
    margin-top: 10px;
    font-size: clamp(11px, 2vw, 14px);
    color: #6c757d;
    flex-wrap: wrap;
}

.recommendation-meta-report i {
    color: #667eea;
    margin-right: 5px;
}

/* Reports Table Styling */
.reports-table {
    margin-top: 15px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.reports-table table {
    page-break-inside: auto;
    min-width: 600px;
}

.reports-table tr {
    page-break-inside: avoid;
    page-break-after: auto;
}

.reports-table th {
    font-size: clamp(11px, 2vw, 13px);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.reports-table td {
    font-size: clamp(11px, 2vw, 13px);
    line-height: 1.5;
}

/* ===================================== */
/* RESPONSIVE BREAKPOINTS               */
/* ===================================== */

/* Tablet Portrait & Mobile (767px and below) */
@media (max-width: 767px) {
    /* Mobile sidebar - hidden by default */
    .sidebar {
        transform: translateX(-100%);
        width: 260px;
    }
    
    .sidebar.mobile-open {
        transform: translateX(0);
    }
    
    /* Adjust main content for mobile */
    .main-content {
        margin-left: 0;
        padding: 15px;
        width: 100%;
    }
    
    .main-content.expanded {
        margin-left: 0;
        width: 100%;
    }
    
    /* Mobile toggle button */
    .sidebar-toggle {
        left: 10px;
        top: 10px;
        width: 40px;
        height: 40px;
        background: var(--primary);
        z-index: 1001;
    }
    
    .sidebar-toggle.collapsed {
        left: 10px;
    }
    
    /* Overlay for mobile sidebar */
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 99;
    }
    
    .sidebar-overlay.active {
        display: block;
    }
    
    /* Page header adjustments */
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
        padding-top: 50px;
    }
    
    /* Stats grid */
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr));
        gap: 15px;
    }
    
    .stat-card {
        padding: 15px;
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        font-size: 20px;
        margin-right: 12px;
    }
    
    /* Chart adjustments */
    .chart-card {
        padding: 15px;
    }
    
    .chart-container {
        height: 250px;
    }
    
    /* Filter section responsive */
    .filter-row {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        width: 100%;
        min-width: unset;
    }
    
    .toggle-btn {
        margin-left: 0;
        width: 100%;
        justify-content: center;
    }
    
    .year-nav-container {
        width: 100%;
    }
    
    .year-nav-container select {
        flex: 1;
    }
    
    /* Table responsive */
    .table-wrapper {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    table {
        min-width: 600px;
    }
    
    th, td {
        padding: 10px 8px;
        font-size: 13px;
    }
    
    /* Modal adjustments */
    .modal-content {
        width: 95%;
        margin: 5% auto;
        max-height: 85vh;
    }
    
    .modal-header {
        padding: 20px 15px;
    }
    
    .modal-body {
        padding: 20px 15px;
    }
    
    .modal-footer {
        padding: 15px;
        flex-direction: column;
    }
    
    .modal-btn {
        width: 100%;
    }
    
    .print-report-btn {
        padding: 10px 20px;
        font-size: 14px;
    }
    
    .report-grid {
        grid-template-columns: 1fr;
    }
    
    .summary-grid {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    }
}

/* Mobile Portrait (599px and below) */
@media (max-width: 599px) {
    body {
        font-size: 14px;
    }
    
    .main-content {
        padding: 12px;
    }
    
    .page-header {
        padding-top: 60px;
        margin-bottom: 20px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    
    .stat-card {
        padding: 12px;
    }
    
    .stat-icon {
        width: 45px;
        height: 45px;
        font-size: 18px;
        margin-right: 10px;
    }
    
    .chart-card,
    .job-details {
        padding: 12px;
    }
    
    .chart-container {
        height: 220px;
    }
    
    .filter-section {
        padding: 12px;
    }
    
    .date-inputs {
        flex-direction: column;
    }
    
    .date-input {
        width: 100%;
        min-width: unset;
    }
    
    table {
        min-width: 500px;
    }
    
    th, td {
        padding: 8px 6px;
        font-size: 12px;
    }
    
    .status-badge {
        padding: 3px 8px;
        font-size: 10px;
    }
    
    .summary-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
}

/* Extra Small Mobile (479px and below) */
@media (max-width: 479px) {
    body {
        font-size: 13px;
    }
    
    .main-content {
        padding: 10px;
    }
    
    .page-header {
        padding-top: 55px;
        margin-bottom: 15px;
        padding-bottom: 10px;
    }
    
    .greeting {
        font-size: 18px;
    }
    
    .date-display {
        font-size: 11px;
    }
    
    .stats-grid {
        gap: 10px;
    }
    
    .stat-card {
        padding: 10px;
        flex-direction: column;
        text-align: center;
        min-height: auto;
    }
    
    .stat-icon {
        margin-right: 0;
        margin-bottom: 8px;
        width: 40px;
        height: 40px;
        font-size: 16px;
    }
    
    .stat-value {
        font-size: 20px;
    }
    
    .stat-title {
        font-size: 11px;
    }
    
    .chart-card,
    .job-details {
        padding: 10px;
        border-radius: 4px;
    }
    
    .chart-container {
        height: 200px;
    }
    
    .chart-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .chart-title {
        font-size: 14px;
    }
    
    .chart-period {
        padding: 4px 8px;
        font-size: 10px;
    }
    
    .filter-section {
        padding: 10px;
    }
    
    .filter-select,
    .date-input input {
        padding: 6px 10px;
        font-size: 13px;
    }
    
    .year-nav-btn {
        padding: 6px 10px;
    }
    
    .toggle-btn,
    .reset-btn {
        padding: 6px 10px;
        font-size: 12px;
    }
    
    table {
        min-width: 450px;
    }
    
    th, td {
        padding: 6px 4px;
        font-size: 11px;
    }
    
    .table-title {
        font-size: 15px;
    }
    
    .print-report-btn {
        padding: 8px 16px;
        font-size: 13px;
        width: 100%;
        justify-content: center;
    }
    
    .print-report-btn i {
        font-size: 14px;
    }
    
    .modal-content {
        width: 98%;
        margin: 2% auto;
        border-radius: 8px;
    }
    
    .modal-header {
        padding: 15px 10px;
        border-radius: 8px 8px 0 0;
    }
    
    .modal-header h2 {
        font-size: 16px;
    }
    
    .close {
        font-size: 28px;
    }
    
    .modal-body {
        padding: 15px 10px;
    }
    
    .report-section {
        margin-bottom: 20px;
        padding-bottom: 15px;
    }
    
    .report-section-title {
        font-size: 14px;
        margin-bottom: 12px;
    }
    
    .report-filter-info {
        padding: 10px;
        font-size: 11px;
    }
    
    .report-stat-card {
        padding: 10px;
    }
    
    .report-stat-label {
        font-size: 11px;
    }
    
    .report-stat-value {
        font-size: 18px;
    }
    
    .training-skill-tag {
        padding: 6px 12px;
        font-size: 11px;
    }
    
    .recommendation-item {
        padding: 10px;
    }
    
    .recommendation-item h4 {
        font-size: 13px;
        margin-bottom: 8px;
    }
    
    .recommendation-item p {
        font-size: 12px;
    }
    
    .recommendation-meta-report {
        font-size: 10px;
        gap: 8px;
    }
    
    .reports-table table {
        min-width: 400px;
    }
    
    .reports-table th,
    .reports-table td {
        padding: 6px 4px;
        font-size: 10px;
    }
}

/* ===================================== */
/* LANDSCAPE ORIENTATION                */
/* ===================================== */
@media (max-height: 600px) and (orientation: landscape) {
    .sidebar {
        overflow-y: auto;
    }
    
    .chart-container {
        height: 220px;
    }
    
    .modal-content {
        margin: 1% auto;
        max-height: 95vh;
    }
}

@media (max-width: 768px) and (orientation: landscape) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .chart-row {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .chart-container {
        height: 200px;
    }
}

/* ===================================== */
/* TOUCH DEVICE OPTIMIZATIONS           */
/* ===================================== */
@media (hover: none) and (pointer: coarse) {
    /* Larger touch targets */
    .sidebar-menu a {
        padding: 15px 20px;
        min-height: 48px;
    }
    
    button,
    .modal-btn,
    .filter-select,
    .year-nav-btn,
    .toggle-btn,
    .reset-btn {
        min-height: 44px;
        min-width: 44px;
    }
    
    /* Remove hover effects on touch */
    .stat-card:hover {
        transform: none;
    }
    
    .chart-card:hover {
        box-shadow: var(--shadow-sm);
    }
    
    /* Improve scrolling */
    .table-wrapper,
    .modal-content,
    .sidebar {
        -webkit-overflow-scrolling: touch;
    }
}

/* ===================================== */
/* PRINT STYLES                         */
/* ===================================== */
@media print {
    body * {
        visibility: hidden;
    }
    
    .modal-content,
    .modal-content * {
        visibility: visible;
    }
    
    .modal-content {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        max-width: 100%;
        margin: 0;
        box-shadow: none;
        border-radius: 0;
    }
    
    .modal-header {
        background: #667eea !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        page-break-after: avoid;
    }
    
    .modal-footer,
    .close,
    .sidebar,
    .sidebar-toggle,
    .print-report-btn {
        display: none !important;
    }
    
    .main-content {
        margin-left: 0 !important;
    }
    
    .report-section {
        page-break-inside: avoid;
        margin-bottom: 20px;
    }
    
    .report-section-title {
        background: #2c3e50 !important;
        color: white !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        page-break-after: avoid;
    }
    
    .reports-table table {
        page-break-inside: auto;
    }
    
    .reports-table tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }
    
    .reports-table th,
    .reports-table td {
        padding: 8px !important;
        border: 1px solid #333 !important;
    }
    
    .reports-table thead {
        background: #333 !important;
        color: white !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .training-skill-tag {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .report-stat-card {
        border-left: 4px solid #667eea !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

/* ===================================== */
/* ACCESSIBILITY IMPROVEMENTS           */
/* ===================================== */
@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
        scroll-behavior: auto !important;
    }
}

/* Focus styles for keyboard navigation */
a:focus,
button:focus,
input:focus,
select:focus,
textarea:focus {
    outline: 2px solid var(--info);
    outline-offset: 2px;
}

a:focus:not(:focus-visible),
button:focus:not(:focus-visible) {
    outline: none;
}

/* High contrast mode support */
@media (prefers-contrast: high) {
    .sidebar {
        border-right: 2px solid white;
    }
    
    .stat-card,
    .chart-card,
    .job-details {
        border: 2px solid var(--gray-300);
    }
    
    .status-badge {
        border: 1px solid currentColor;
    }
}

/* ===================================== */
/* UTILITY CLASSES                      */
/* ===================================== */
.text-center {
    text-align: center;
}

.text-right {
    text-align: right;
}

.mt-10 {
    margin-top: 10px;
}

.mt-20 {
    margin-top: 20px;
}

.mb-10 {
    margin-bottom: 10px;
}

.mb-20 {
    margin-bottom: 20px;
}

.hidden {
    display: none !important;
}

.visible {
    display: block !important;
}

.no-scroll {
    overflow: hidden;
}

/* ===================================== */
/* LOADING SPINNER                      */
/* ===================================== */
.loading-spinner {
    border: 4px solid var(--gray-200);
    border-top: 4px solid var(--primary);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    animation: spin 1s linear infinite;
    margin: 20px auto;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* ===================================== */
/* SCROLLBAR STYLING                    */
/* ===================================== */
/* Webkit browsers */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: var(--gray-100);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: var(--gray-400);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: var(--gray-500);
}

/* Firefox */
* {
    scrollbar-width: thin;
    scrollbar-color: var(--gray-400) var(--gray-100);
}
</style>
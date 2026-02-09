<?php
session_start();
include('db.php'); // Include your database connection

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    header("Location: login_admin.php");
    exit();
}

// Process point request approval/rejection
if (isset($_POST['approve_request'])) {
    $request_id = intval($_POST['request_id']);
    $user_id = intval($_POST['user_id']);
    $user_type = $_POST['user_type'];
    $points = intval($_POST['points']);
    $admin_notes = htmlspecialchars($_POST['admin_notes']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update the request status to approved
        $update_request_sql = "UPDATE point_requests SET status = 'approved', admin_notes = ?, processed_date = NOW() WHERE id = ?";
        $update_request_stmt = $conn->prepare($update_request_sql);
        $update_request_stmt->bind_param("si", $admin_notes, $request_id);
        $update_request_stmt->execute();
        
        // Get current user points
        if ($user_type == 'client') {
            $user_points_sql = "SELECT points FROM clients WHERE id = ?";
        } else {
            $user_points_sql = "SELECT points FROM workers WHERE id = ?";
        }
        
        $user_points_stmt = $conn->prepare($user_points_sql);
        $user_points_stmt->bind_param("i", $user_id);
        $user_points_stmt->execute();
        $user_points_result = $user_points_stmt->get_result();
        $user_points_data = $user_points_result->fetch_assoc();
        $current_points = $user_points_data['points'];
        
        // Update user points
        $new_points = $current_points + $points;
        
        if ($user_type == 'client') {
            $update_points_sql = "UPDATE clients SET points = ? WHERE id = ?";
        } else {
            $update_points_sql = "UPDATE workers SET points = ? WHERE id = ?";
        }
        
        $update_points_stmt = $conn->prepare($update_points_sql);
        $update_points_stmt->bind_param("ii", $new_points, $user_id);
        $update_points_stmt->execute();
        
        // Create notification for the user
        $message = "Your points purchase request has been approved. $points points have been added to your account.";
        
        if ($user_type == 'client') {
            $notify_sql = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
        } else {
            $notify_sql = "INSERT INTO notification_worker (worker_id, message, created_at) VALUES (?, ?, NOW())";
        }
        
        $notify_stmt = $conn->prepare($notify_sql);
        $notify_stmt->bind_param("is", $user_id, $message);
        $notify_stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        $_SESSION['success_message'] = "Request approved successfully. $points points have been added to the user's account.";
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $_SESSION['error_message'] = "Error processing request: " . $e->getMessage();
    }
    
    header("Location: admin_points_requests.php");
    exit();
}

if (isset($_POST['reject_request'])) {
    $request_id = intval($_POST['request_id']);
    $user_id = intval($_POST['user_id']);
    $user_type = $_POST['user_type'];
    $admin_notes = htmlspecialchars($_POST['admin_notes']);
    
    // Update the request status to rejected
    $update_request_sql = "UPDATE point_requests SET status = 'rejected', admin_notes = ?, processed_date = NOW() WHERE id = ?";
    $update_request_stmt = $conn->prepare($update_request_sql);
    $update_request_stmt->bind_param("si", $admin_notes, $request_id);
    
    if ($update_request_stmt->execute()) {
        // Create notification for the user
        $message = "Your points purchase request has been rejected. Please check admin notes for details.";
        
        if ($user_type == 'client') {
            $notify_sql = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
        } else {
            $notify_sql = "INSERT INTO notification_worker (worker_id, message, created_at) VALUES (?, ?, NOW())";
        }
        
        $notify_stmt = $conn->prepare($notify_sql);
        $notify_stmt->bind_param("is", $user_id, $message);
        $notify_stmt->execute();
        
        $_SESSION['success_message'] = "Request rejected successfully.";
    } else {
        $_SESSION['error_message'] = "Error rejecting request.";
    }
    
    header("Location: admin_points_requests.php");
    exit();
}

// Fetch pending requests - UPDATED to use first_name, middle_initial, last_name
$pending_sql = "SELECT pr.id, pr.user_id, pr.user_type, 
                CASE 
                    WHEN pr.user_type = 'client' THEN c.username 
                    WHEN pr.user_type = 'worker' THEN CONCAT(w.first_name, ' ', IFNULL(CONCAT(w.middle_initial, '. '), ''), w.last_name)
                END as username,
                pr.package_name, pr.points_requested, pr.amount_paid, pr.payment_proof, pr.request_date 
                FROM point_requests pr
                LEFT JOIN clients c ON pr.user_id = c.id AND pr.user_type = 'client'
                LEFT JOIN workers w ON pr.user_id = w.id AND pr.user_type = 'worker'
                WHERE pr.status = 'pending'
                ORDER BY pr.request_date ASC";
$pending_result = $conn->query($pending_sql);

// Fetch processed requests (approved or rejected) - UPDATED to use first_name, middle_initial, last_name
$processed_sql = "SELECT pr.id, pr.user_id, pr.user_type, 
                 CASE 
                     WHEN pr.user_type = 'client' THEN c.username 
                     WHEN pr.user_type = 'worker' THEN CONCAT(w.first_name, ' ', IFNULL(CONCAT(w.middle_initial, '. '), ''), w.last_name)
                 END as username,
                 pr.package_name, pr.points_requested, pr.amount_paid, pr.payment_proof, pr.status, 
                 pr.admin_notes, pr.request_date, pr.processed_date 
                 FROM point_requests pr
                 LEFT JOIN clients c ON pr.user_id = c.id AND pr.user_type = 'client'
                 LEFT JOIN workers w ON pr.user_id = w.id AND pr.user_type = 'worker'
                 WHERE pr.status != 'pending'
                 ORDER BY pr.processed_date DESC
                 LIMIT 20";
$processed_result = $conn->query($processed_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Points Requests</title>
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
            --secondary: #6c757d;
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

        /* Cards */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--medium-gray);
            background-color: var(--primary);
            color: white;
        }

        .card-title {
            font-size: 20px;
            font-weight: 600;
            margin: 0;
        }

        .card-body {
            padding: 25px;
        }

        /* Table Responsive - FIXED FOR MOBILE SWIPE */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch; /* Smooth scrolling on iOS */
            width: 100%;
            position: relative;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px; /* Ensures table is wider than container on mobile */
        }

        .table th {
            text-align: left;
            padding: 12px;
            background-color: var(--light-gray);
            color: #333;
            font-weight: 600;
            border-bottom: 2px solid var(--medium-gray);
            white-space: nowrap;
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid var(--medium-gray);
            white-space: nowrap;
        }

        .table tbody tr:hover {
            background-color: var(--light-gray);
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-primary {
            background-color: var(--primary);
            color: white;
        }

        .badge-info {
            background-color: var(--info);
            color: white;
        }

        .badge-success {
            background-color: var(--success);
            color: white;
        }

        .badge-danger {
            background-color: var(--danger);
            color: white;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
        }

        .btn-success {
            background-color: var(--success);
            color: white;
        }

        .btn-success:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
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

        .btn-secondary {
            background-color: var(--secondary);
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        /* Links */
        .view-proof {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .view-proof:hover {
            color: var(--primary-dark);
            text-decoration: underline;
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
            padding: 25px;
        }

        .modal-content h2 {
            margin-bottom: 20px;
            color: #333;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close:hover {
            color: #000;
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
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 90, 160, 0.1);
        }

        .mt-4 {
            margin-top: 2rem;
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

            .card-body {
                padding: 15px;
            }

            /* IMPORTANT: Make table scrollable on mobile */
            .table-responsive {
                margin: 0 -15px; /* Extend to card edges */
                padding: 0 15px;
            }

            .table {
                font-size: 13px;
                min-width: 1000px; /* Force horizontal scroll */
            }

            .table th,
            .table td {
                padding: 8px 10px;
            }

            .btn-sm {
                padding: 5px 10px;
                font-size: 12px;
            }

            .modal-content {
                width: 95%;
                margin: 10% auto;
                padding: 20px;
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

            .table {
                min-width: 1100px; /* Even wider on very small screens */
                font-size: 12px;
            }

            .btn {
                margin-bottom: 5px;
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
            <li><a href="admin_points_requests.php" class="active"><i class="fas fa-credit-card"></i> <span>Points Requests</span></a></li>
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
        <h1>Points Purchase Requests</h1>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php 
                    echo $_SESSION['success_message']; 
                    unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error_message']; 
                    unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Pending Point Purchase Requests</h2>
            </div>
            <div class="card-body">
                <?php if ($pending_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>User</th>
                                    <th>Type</th>
                                    <th>Package</th>
                                    <th>Points</th>
                                    <th>Amount</th>
                                    <th>Date Requested</th>
                                    <th>Payment Proof</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($request = $pending_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $request['id']; ?></td>
                                        <td><?php echo $request['username']; ?></td>
                                        <td><span class="badge badge-<?php echo ($request['user_type'] == 'client') ? 'primary' : 'info'; ?>"><?php echo ucfirst($request['user_type']); ?></span></td>
                                        <td><?php echo $request['package_name']; ?></td>
                                        <td><?php echo $request['points_requested']; ?></td>
                                        <td>₱<?php echo number_format($request['amount_paid'], 2); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                                        <td>
                                            <a href="#" class="view-proof" data-img="uploads/payment_proofs/<?php echo $request['payment_proof']; ?>">
                                                View Proof
                                            </a>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-success" 
                                                    onclick="showApprovalForm(<?php echo $request['id']; ?>, <?php echo $request['user_id']; ?>, '<?php echo $request['user_type']; ?>', <?php echo $request['points_requested']; ?>)">
                                                Approve
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" 
                                                    onclick="showRejectionForm(<?php echo $request['id']; ?>, <?php echo $request['user_id']; ?>, '<?php echo $request['user_type']; ?>')">
                                                Reject
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 40px; color: #666;">No pending requests.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h2 class="card-title">Processed Requests</h2>
            </div>
            <div class="card-body">
                <?php if ($processed_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>User</th>
                                    <th>Type</th>
                                    <th>Package</th>
                                    <th>Points</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date Requested</th>
                                    <th>Date Processed</th>
                                    <th>Payment Proof</th>
                                    <th>Admin Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($request = $processed_result->fetch_assoc()): 
                                    $status_class = ($request['status'] == 'approved') ? 'success' : 'danger';
                                ?>
                                    <tr>
                                        <td><?php echo $request['id']; ?></td>
                                        <td><?php echo $request['username']; ?></td>
                                        <td><span class="badge badge-<?php echo ($request['user_type'] == 'client') ? 'primary' : 'info'; ?>"><?php echo ucfirst($request['user_type']); ?></span></td>
                                        <td><?php echo $request['package_name']; ?></td>
                                        <td><?php echo $request['points_requested']; ?></td>
                                        <td>₱<?php echo number_format($request['amount_paid'], 2); ?></td>
                                        <td><span class="badge badge-<?php echo $status_class; ?>"><?php echo ucfirst($request['status']); ?></span></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($request['processed_date'])); ?></td>
                                        <td>
                                            <a href="#" class="view-proof" data-img="uploads/payment_proofs/<?php echo $request['payment_proof']; ?>">
                                                View Proof
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars($request['admin_notes']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 40px; color: #666;">No processed requests.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <!-- Modal for viewing payment proof -->
    <div id="proofModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Payment Proof</h2>
            <img id="proofImage" src="" alt="Payment Proof" style="width: 100%; max-width: 600px; border-radius: 8px; margin-top: 15px;">
        </div>
    </div>
    
    <!-- Modal for approval form -->
    <div id="approvalModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeApprovalModal()">&times;</span>
            <h2>Approve Point Request</h2>
            <form id="approvalForm" method="POST" action="admin_points_requests.php">
                <input type="hidden" name="request_id" id="approve_request_id">
                <input type="hidden" name="user_id" id="approve_user_id">
                <input type="hidden" name="user_type" id="approve_user_type">
                <input type="hidden" name="points" id="approve_points">
                
                <div class="form-group">
                    <label for="admin_notes">Admin Notes (optional):</label>
                    <textarea name="admin_notes" id="admin_notes" rows="3" class="form-control" placeholder="Add any notes about this approval..."></textarea>
                </div>
                
                <div class="form-group" style="display: flex; gap: 10px;">
                    <button type="submit" name="approve_request" class="btn btn-success">Confirm Approval</button>
                    <button type="button" onclick="closeApprovalModal()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal for rejection form -->
    <div id="rejectionModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeRejectionModal()">&times;</span>
            <h2>Reject Point Request</h2>
            <form id="rejectionForm" method="POST" action="admin_points_requests.php">
                <input type="hidden" name="request_id" id="reject_request_id">
                <input type="hidden" name="user_id" id="reject_user_id">
                <input type="hidden" name="user_type" id="reject_user_type">
                
                <div class="form-group">
                    <label for="reject_admin_notes">Reason for Rejection (will be visible to user):</label>
                    <textarea name="admin_notes" id="reject_admin_notes" rows="3" class="form-control" placeholder="Provide a clear reason for rejection..." required></textarea>
                </div>
                
                <div class="form-group" style="display: flex; gap: 10px;">
                    <button type="submit" name="reject_request" class="btn btn-danger">Confirm Rejection</button>
                    <button type="button" onclick="closeRejectionModal()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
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
        // MODAL FUNCTIONALITY
        // ================================================
        
        // View payment proof
        const proofModal = document.getElementById('proofModal');
        const proofImage = document.getElementById('proofImage');
        const viewProofLinks = document.querySelectorAll('.view-proof');
        const closeButtons = document.querySelectorAll('.close');
        
        viewProofLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const imgPath = this.getAttribute('data-img');
                proofImage.src = imgPath;
                proofModal.style.display = 'block';
            });
        });
        
        closeButtons.forEach(button => {
            button.addEventListener('click', function() {
                proofModal.style.display = 'none';
                approvalModal.style.display = 'none';
                rejectionModal.style.display = 'none';
            });
        });
        
        window.addEventListener('click', function(e) {
            if (e.target == proofModal) {
                proofModal.style.display = 'none';
            }
            if (e.target == approvalModal) {
                approvalModal.style.display = 'none';
            }
            if (e.target == rejectionModal) {
                rejectionModal.style.display = 'none';
            }
        });
        
        // Approval form
        const approvalModal = document.getElementById('approvalModal');
        const approveRequestId = document.getElementById('approve_request_id');
        const approveUserId = document.getElementById('approve_user_id');
        const approveUserType = document.getElementById('approve_user_type');
        const approvePoints = document.getElementById('approve_points');
        
        function showApprovalForm(requestId, userId, userType, points) {
            approveRequestId.value = requestId;
            approveUserId.value = userId;
            approveUserType.value = userType;
            approvePoints.value = points;
            approvalModal.style.display = 'block';
        }
        
        function closeApprovalModal() {
            approvalModal.style.display = 'none';
        }
        
        // Rejection form
        const rejectionModal = document.getElementById('rejectionModal');
        const rejectRequestId = document.getElementById('reject_request_id');
        const rejectUserId = document.getElementById('reject_user_id');
        const rejectUserType = document.getElementById('reject_user_type');
        
        function showRejectionForm(requestId, userId, userType) {
            rejectRequestId.value = requestId;
            rejectUserId.value = userId;
            rejectUserType.value = userType;
            rejectionModal.style.display = 'block';
        }
        
        function closeRejectionModal() {
            rejectionModal.style.display = 'none';
        }
    </script>
</body>
</html>
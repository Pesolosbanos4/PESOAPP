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

// Handle AJAX request for registered users
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_registered' && isset($_GET['rec_id'])) {
    header('Content-Type: application/json');
    $rec_id = intval($_GET['rec_id']);
    
    $sql = "SELECT w.id, w.first_name, w.middle_initial, w.last_name, w.age, w.skills, w.other_skills,
            ur.registered_at
            FROM user_registrations ur
            INNER JOIN workers w ON ur.user_id = w.id
            WHERE ur.recommendation_id = ?
            ORDER BY ur.registered_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $rec_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $registered_users = [];
    while ($row = $result->fetch_assoc()) {
        // Get work history
        $history_sql = "SELECT job_title, skills_used, description FROM worker_history WHERE worker_id = ? ORDER BY created_at DESC LIMIT 5";
        $history_stmt = $conn->prepare($history_sql);
        $history_stmt->bind_param("i", $row['id']);
        $history_stmt->execute();
        $history_result = $history_stmt->get_result();
        
        $work_history = [];
        while ($history = $history_result->fetch_assoc()) {
            $work_history[] = $history;
        }
        
        $row['work_history'] = $work_history;
        $registered_users[] = $row;
    }
    
    echo json_encode($registered_users);
    exit();
}

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $admin_id = $_SESSION['admin_id'];
    $sql = "DELETE FROM recommendations WHERE id = ? AND admin_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $delete_id, $admin_id);
    if ($stmt->execute()) {
        echo "<script>alert('Recommendation deleted successfully!'); window.location='admin_recommendations.php';</script>";
    } else {
        echo "<script>alert('Error deleting recommendation!'); window.location='admin_recommendations.php';</script>";
    }
    exit();
}

// Process the form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $time = trim($_POST['time']);
    $admin_id = $_SESSION['admin_id'];

    $sql_check = "CREATE TABLE IF NOT EXISTS recommendations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        location VARCHAR(255) NOT NULL,
        time TIME,
        admin_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
    )";
    $conn->query($sql_check);

    $sql = "INSERT INTO recommendations (title, description, location, time, admin_id, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $title, $description, $location, $time, $admin_id);

    if ($stmt->execute()) {
        echo "<script>alert('Recommendation posted successfully!'); window.location='admin_recommendations.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error posting recommendation: " . $stmt->error . "'); window.location='admin_recommendations.php';</script>";
        exit();
    }
}

// Fetch recommendations with registration count
$admin_id = $_SESSION['admin_id'];
$sql = "SELECT r.*, 
        (SELECT COUNT(*) FROM user_registrations ur WHERE ur.recommendation_id = r.id) as registration_count
        FROM recommendations r 
        WHERE r.admin_id = ? 
        ORDER BY r.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$recommendations = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Recommendation</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2c5aa0;
            --primary-dark: #1e3a5f;
            --danger: #dc3545;
            --success: #28a745;
            --info: #17a2b8;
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
        .container {
            max-width: 1200px;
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
        }

        .header p {
            font-size: 16px;
            opacity: 0.9;
        }

        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 90, 160, 0.1);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
            font-family: Arial, sans-serif;
        }

        .btn-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .back-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .back-link:hover {
            color: var(--primary-dark);
            gap: 12px;
        }

        /* Recommendations Section */
        .recommendations-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
        }

        .recommendations-header {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }

        .recommendations-header h2 {
            color: #333;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }

        .recommendations-header h2 i {
            color: var(--primary);
        }

        .recommendations-list {
            display: grid;
            gap: 20px;
        }

        .recommendation-card {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #eee;
            transition: all 0.3s;
        }

        .recommendation-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .recommendation-title {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            gap: 15px;
        }

        .recommendation-title span {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            flex: 1;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .delete-btn {
            background: var(--danger);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .delete-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .view-registered-btn {
            background: var(--info);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            position: relative;
        }

        .view-registered-btn:hover {
            background: #138496;
            transform: translateY(-2px);
        }

        .registration-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            border: 2px solid white;
        }

        .recommendation-description {
            color: #555;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .recommendation-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 14px;
        }

        .meta-item i {
            color: var(--primary);
        }

        .no-recommendations {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-recommendations i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .no-recommendations p {
            font-size: 16px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal.show {
            display: block;
        }

        .modal-content {
            background-color: #fefefe;
            margin: 3% auto;
            padding: 0;
            border-radius: 12px;
            width: 90%;
            max-width: 900px;
            max-height: 85vh;
            overflow: hidden;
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
            background: linear-gradient(135deg, var(--info), #138496);
            color: white;
            padding: 25px 30px;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .close {
            color: white;
            font-size: 32px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .close:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 30px;
            max-height: calc(85vh - 150px);
            overflow-y: auto;
        }

        .loading-spinner {
            text-align: center;
            padding: 40px;
            color: var(--info);
        }

        .loading-spinner i {
            font-size: 48px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .registered-list {
            display: grid;
            gap: 20px;
        }

        .registered-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid var(--info);
            transition: all 0.3s;
        }

        .registered-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateX(5px);
        }

        .worker-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }

        .worker-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .worker-age {
            color: #6c757d;
            font-size: 14px;
            font-weight: 500;
            margin-left: 34px;
        }

        .worker-details {
            display: grid;
            gap: 15px;
            margin-top: 15px;
        }

        .detail-section {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .detail-label {
            font-weight: 700;
            color: #495057;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .detail-label i {
            color: var(--info);
        }

        .skill-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }

        .skill-tag {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            color: #1976d2;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid #90caf9;
        }

        .work-history-item {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            margin-top: 8px;
            border-left: 3px solid var(--success);
        }

        .work-history-item:first-child {
            margin-top: 8px;
        }

        .work-history-title {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .work-history-skills {
            color: #6c757d;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .work-history-desc {
            color: #495057;
            font-size: 14px;
            line-height: 1.5;
        }

        .registered-date {
            color: #6c757d;
            font-size: 13px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .no-registered {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .no-registered i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        .no-registered p {
            font-size: 16px;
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

            .header {
                padding: 20px;
            }

            .header h2 {
                font-size: 22px;
            }

            .header p {
                font-size: 14px;
            }

            .form-container {
                padding: 20px;
            }

            .btn-container {
                flex-direction: column;
                align-items: stretch;
            }

            .btn,
            .back-link {
                width: 100%;
                text-align: center;
                justify-content: center;
            }

            .recommendations-section {
                padding: 20px;
            }

            .recommendations-header h2 {
                font-size: 20px;
            }

            .recommendations-header > div {
                flex-direction: column;
                align-items: stretch !important;
            }

            .recommendations-header .btn {
                width: 100%;
                justify-content: center;
            }

            .recommendation-title {
                flex-direction: column;
                align-items: stretch;
            }

            .action-buttons {
                flex-direction: column;
            }

            .delete-btn,
            .view-registered-btn {
                width: 100%;
                justify-content: center;
            }

            .recommendation-meta {
                flex-direction: column;
                gap: 10px;
            }

            .sidebar-logo img,
            .logo-placeholder {
                width: 100px;
                height: 100px;
            }

            .modal-content {
                width: 95%;
                margin: 5% auto;
            }

            .modal-body {
                padding: 20px;
            }

            .worker-header {
                flex-direction: column;
                gap: 10px;
            }

            .worker-age {
                margin-left: 34px;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 280px;
            }

            .header h2 {
                font-size: 20px;
            }

            .recommendation-title span {
                font-size: 16px;
            }

            .form-control {
                font-size: 14px;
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
            <li><a href="admin_recommendations.php" class="active"><i class="fas fa-hard-hat"></i> <span>Recommend Jobs</span></a></li>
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
    <div class="container">
        <div class="header">
            <h2>Post a Job or Training Recommendation</h2>
            <p>Share opportunities that might benefit your clients and workers</p>
        </div>
        
        <div class="form-container">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="Enter a descriptive title" required>
                </div>

                <div class="form-group">
                    <label for="description">Description and Specific date</label>
                    <textarea id="description" name="description" class="form-control" placeholder="Provide details about this opportunity..." required></textarea>
                </div>

                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" class="form-control" placeholder="City, region, or remote" required>
                </div>

                <div class="form-group">
                    <label for="time">Time</label>
                    <input type="time" id="time" name="time" class="form-control" required>
                </div>

                <div class="btn-container">
                    <a href="admin_dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                    <button type="submit" class="btn">Post Recommendation</button>
                </div>
            </form>
        </div>

        <!-- Posted Recommendations Section -->
        <div class="recommendations-section">
            <div class="recommendations-header">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <h2><i class="fas fa-list-check"></i> Posted Recommendations</h2>
                    <a href="admin_training_reports.php" class="btn" style="margin: 0; display: inline-flex; align-items: center; gap: 8px; font-size: 14px; padding: 10px 20px;">
                        <i class="fas fa-file-chart-line"></i> View Training Reports
                    </a>
                </div>
            </div>
            
            <div class="recommendations-list">
                <?php if ($recommendations->num_rows > 0): ?>
                    <?php while ($rec = $recommendations->fetch_assoc()): ?>
                        <div class="recommendation-card">
                            <div class="recommendation-title">
                                <span><?php echo htmlspecialchars($rec['title']); ?></span>
                                <div class="action-buttons">
                                    <button class="view-registered-btn" onclick="viewRegistered(<?php echo $rec['id']; ?>, '<?php echo htmlspecialchars($rec['title'], ENT_QUOTES); ?>')">
                                        <i class="fas fa-users"></i> See Registered
                                        <?php if ($rec['registration_count'] > 0): ?>
                                            <span class="registration-badge"><?php echo $rec['registration_count']; ?></span>
                                        <?php endif; ?>
                                    </button>
                                    <button class="delete-btn" onclick="if(confirm('Are you sure you want to delete this recommendation?')) { window.location.href='admin_recommendations.php?delete_id=<?php echo $rec['id']; ?>'; }">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                            <div class="recommendation-description">
                                <?php echo nl2br(htmlspecialchars($rec['description'])); ?>
                            </div>
                            <div class="recommendation-meta">
                                <div class="meta-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($rec['location']); ?></span>
                                </div>
                                <?php if (!empty($rec['time'])): ?>
                                <div class="meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo date('g:i A', strtotime($rec['time'])); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('M d, Y', strtotime($rec['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-recommendations">
                        <i class="fas fa-inbox"></i>
                        <p>No recommendations posted yet. Create your first one above!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal for Registered Users -->
    <div id="registeredModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-users"></i> <span id="modalTitle">Registered Workers</span></h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body" id="modalBody">
                <div class="loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Loading registered workers...</p>
                </div>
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
        // MODAL FUNCTIONALITY
        // ================================================

        function viewRegistered(recId, title) {
            const modal = document.getElementById('registeredModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalBody = document.getElementById('modalBody');
            
            // Show modal
            modal.classList.add('show');
            modalTitle.textContent = `Registered Workers - ${title}`;
            
            // Show loading spinner
            modalBody.innerHTML = `
                <div class="loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Loading registered workers...</p>
                </div>
            `;
            
            // Fetch registered users
            fetch(`admin_recommendations.php?ajax=get_registered&rec_id=${recId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length === 0) {
                        modalBody.innerHTML = `
                            <div class="no-registered">
                                <i class="fas fa-user-slash"></i>
                                <p>No workers have registered for this training yet.</p>
                            </div>
                        `;
                    } else {
                        let html = '<div class="registered-list">';
                        
                        data.forEach((worker, index) => {
                            const fullName = `${worker.first_name} ${worker.middle_initial ? worker.middle_initial + '.' : ''} ${worker.last_name}`;
                            
                            // Parse skills
                            const skills = worker.skills ? worker.skills.split(',').map(s => s.trim()).filter(s => s) : [];
                            const otherSkills = worker.other_skills ? worker.other_skills.split(',').map(s => s.trim()).filter(s => s) : [];
                            const allSkills = [...skills, ...otherSkills];
                            
                            html += `
                                <div class="registered-item">
                                    <div class="worker-header">
                                        <div>
                                            <div class="worker-name">
                                                <i class="fas fa-user-circle"></i>
                                                ${fullName}
                                            </div>
                                            <div class="worker-age">
                                                ${worker.age} years old
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="worker-details">
                            `;
                            
                            // Skills section
                            if (allSkills.length > 0) {
                                html += `
                                    <div class="detail-section">
                                        <div class="detail-label">
                                            <i class="fas fa-tools"></i>
                                            Skills
                                        </div>
                                        <div class="skill-tags">
                                            ${allSkills.map(skill => `<span class="skill-tag">${skill}</span>`).join('')}
                                        </div>
                                    </div>
                                `;
                            }
                            
                            // Work history section
                            if (worker.work_history && worker.work_history.length > 0) {
                                html += `
                                    <div class="detail-section">
                                        <div class="detail-label">
                                            <i class="fas fa-history"></i>
                                            Work History
                                        </div>
                                `;
                                
                                worker.work_history.forEach(history => {
                                    html += `
                                        <div class="work-history-item">
                                            <div class="work-history-title">${history.job_title}</div>
                                            ${history.skills_used ? `<div class="work-history-skills"><i class="fas fa-wrench"></i> ${history.skills_used}</div>` : ''}
                                            ${history.description ? `<div class="work-history-desc">${history.description}</div>` : ''}
                                        </div>
                                    `;
                                });
                                
                                html += `</div>`;
                            }
                            
                            html += `
                                    </div>
                                    
                                    <div class="registered-date">
                                        <i class="fas fa-calendar-check"></i>
                                        Registered on: ${new Date(worker.registered_at).toLocaleDateString('en-US', { 
                                            year: 'numeric', 
                                            month: 'long', 
                                            day: 'numeric',
                                            hour: '2-digit',
                                            minute: '2-digit'
                                        })}
                                    </div>
                                </div>
                            `;
                        });
                        
                        html += '</div>';
                        modalBody.innerHTML = html;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    modalBody.innerHTML = `
                        <div class="no-registered">
                            <i class="fas fa-exclamation-triangle"></i>
                            <p>Error loading registered workers. Please try again.</p>
                        </div>
                    `;
                });
        }

        function closeModal() {
            const modal = document.getElementById('registeredModal');
            modal.classList.remove('show');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('registeredModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
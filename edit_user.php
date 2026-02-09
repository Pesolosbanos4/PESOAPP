<?php
session_start();
include('db.php');

if (!isset($_SESSION['admin_username'])) {
    header("Location: login_admin.php");
    exit();
}

// Check if user ID and type are provided
if (!isset($_GET['id']) || !isset($_GET['type'])) {
    echo "<script>alert('Invalid request.'); window.location='manage_users.php';</script>";
    exit();
}

$user_id = intval($_GET['id']);
$user_type = $_GET['type']; // 'client' or 'worker'

// Fetch user details based on type
if ($user_type === 'client') {
    $sql = "SELECT * FROM clients WHERE id = ?";
} elseif ($user_type === 'worker') {
    $sql = "SELECT * FROM workers WHERE id = ?";
} else {
    echo "<script>alert('Invalid user type.'); window.location='manage_users.php';</script>";
    exit();
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('User not found.'); window.location='manage_users.php';</script>";
    exit();
}

$user = $result->fetch_assoc();

// Validate and set profile picture path
$profile_picture = 'uploads/default-avatar.png'; // Default image
if (!empty($user['picture'])) {
    // Check if the file exists
    if (file_exists($user['picture'])) {
        $profile_picture = $user['picture'];
    } elseif (file_exists('uploads/' . basename($user['picture']))) {
        $profile_picture = 'uploads/' . basename($user['picture']);
    }
}

// Update logic
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = htmlspecialchars($_POST['username']);
    $begy = htmlspecialchars($_POST['begy']);
    $contact_num = htmlspecialchars($_POST['contact_num']);
    $residential_address = htmlspecialchars($_POST['residential_address']);

    // Handle profile picture upload
    $picture = $user['picture']; // Keep existing picture by default
    if (!empty($_FILES['picture']['name'])) {
        $target_dir = "uploads/";
        
        // Create uploads directory if it doesn't exist
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        $new_filename = uniqid('profile_' . $user_id . '_') . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        // Validate file type
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $max_file_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file_extension, $allowed_types)) {
            echo "<script>alert('Invalid file type. Only JPG, JPEG, PNG, GIF, and WEBP are allowed.'); window.history.back();</script>";
            exit();
        }
        
        if ($_FILES['picture']['size'] > $max_file_size) {
            echo "<script>alert('File size too large. Maximum size is 5MB.'); window.history.back();</script>";
            exit();
        }
        
        if (move_uploaded_file($_FILES['picture']['tmp_name'], $target_file)) {
            // Delete old picture if it exists and is not the default
            if (!empty($user['picture']) && 
                file_exists($user['picture']) && 
                $user['picture'] != 'uploads/default-avatar.png' &&
                strpos($user['picture'], 'uploads/') !== false) {
                @unlink($user['picture']);
            }
            $picture = $target_file;
        } else {
            echo "<script>alert('Failed to upload profile picture.'); window.history.back();</script>";
            exit();
        }
    }

    // Client or Worker-specific updates
    if ($user_type === 'client') {
        $full_name = htmlspecialchars($_POST['full_name']);
        
        $update_sql = "UPDATE clients 
                       SET username = ?, full_name = ?, begy = ?, 
                           contact_num = ?, residential_address = ?, picture = ? 
                       WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssssi", $username, $full_name, $begy, $contact_num, 
                          $residential_address, $picture, $user_id);
    } elseif ($user_type === 'worker') {
        $first_name = htmlspecialchars($_POST['first_name']);
        $middle_initial = htmlspecialchars($_POST['middle_initial']);
        $last_name = htmlspecialchars($_POST['last_name']);
        
        $service_fee = htmlspecialchars($_POST['service_fee']);
        $skills = htmlspecialchars($_POST['skills']);
        $other_skills = htmlspecialchars($_POST['other_skills']);

        // Handle resume upload
        $resume = $user['resume'];
        if (!empty($_FILES['resume']['name'])) {
            $target_dir = "uploads/";
            
            // Create uploads directory if it doesn't exist
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
            $new_filename = uniqid('resume_' . $user_id . '_') . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            // Validate file type for resume
            $allowed_resume_types = ['pdf', 'doc', 'docx'];
            $max_resume_size = 10 * 1024 * 1024; // 10MB
            
            if (!in_array($file_extension, $allowed_resume_types)) {
                echo "<script>alert('Invalid resume file type. Only PDF, DOC, and DOCX are allowed.'); window.history.back();</script>";
                exit();
            }
            
            if ($_FILES['resume']['size'] > $max_resume_size) {
                echo "<script>alert('Resume file size too large. Maximum size is 10MB.'); window.history.back();</script>";
                exit();
            }
            
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $target_file)) {
                // Delete old resume if it exists
                if (!empty($user['resume']) && file_exists($user['resume'])) {
                    @unlink($user['resume']);
                }
                $resume = $target_file;
            } else {
                echo "<script>alert('Failed to upload resume.'); window.history.back();</script>";
                exit();
            }
        }

        $update_sql = "UPDATE workers 
                       SET username = ?, first_name = ?, middle_initial = ?, last_name = ?, 
                           begy = ?, contact_num = ?, residential_address = ?, picture = ?, 
                           service_fee = ?, resume = ?, skills = ?, other_skills = ?
                       WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssssssssssi", $username, $first_name, $middle_initial, $last_name,
                          $begy, $contact_num, $residential_address, $picture, 
                          $service_fee, $resume, $skills, $other_skills, $user_id);
    }

    if ($stmt->execute()) {
        echo "<script>alert('User updated successfully!'); window.location='manage_users.php';</script>";
    } else {
        echo "<script>alert('Failed to update user. Please try again.'); window.location='manage_users.php';</script>";
    }
}

// Display name for header
if ($user_type === 'worker') {
    $display_name = htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
} else {
    $display_name = htmlspecialchars($user['full_name']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit <?php echo ucfirst($user_type); ?> Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
            margin-left: 260px;
            transition: margin-left 0.3s ease;
            overflow-x: hidden;
        }

        /* Sidebar - EXACT COPY FROM admin_review.php */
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

        .sidebar-header {
            background-color: rgba(0, 0, 0, 0.2);
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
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
            pointer-events: none;
        }

        .sidebar-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        /* Main Content */
        .main-content {
            padding: 20px;
            height: 100vh;
            overflow-y: auto;
        }

        /* Header */
        .content-header {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            padding: 20px 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border-radius: 12px;
        }

        .content-header h1 {
            color: white;
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .breadcrumbs {
            color: rgba(255, 255, 255, 0.9);
            font-size: 13px;
        }

        .breadcrumbs a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
        }

        .breadcrumbs a:hover {
            color: white;
        }

        /* Card */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            padding: 25px;
            height: calc(100vh - 180px);
            overflow-y: auto;
        }

        /* Form Layout - 3 Columns */
        .form-grid {
            display: grid;
            grid-template-columns: 250px 1fr 1fr;
            gap: 25px;
            height: 100%;
        }

        /* Profile Section */
        .user-profile-section {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-radius: 12px;
            height: fit-content;
        }

        .profile-pic-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 15px;
        }

        .profile-pic-container img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #2563eb;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
            background-color: #f3f4f6;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-pic-container img:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
        }

        .upload-overlay {
            position: absolute;
            bottom: 5px;
            right: 5px;
            z-index: 10;
        }

        .upload-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.4);
            pointer-events: auto;
        }

        .upload-btn:hover {
            transform: scale(1.1);
        }

        .upload-overlay input[type="file"] {
            display: none;
        }

        .upload-overlay label {
            position: relative;
            z-index: 11;
        }

        .user-profile-section h3 {
            color: #1e40af;
            font-size: 18px;
            margin-bottom: 5px;
            word-break: break-word;
        }

        .user-profile-section p {
            color: #6b7280;
            font-size: 13px;
        }

        /* Form Sections - 2 Columns */
        .form-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            grid-column: span 2;
        }

        .form-section {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .form-section h3 {
            color: #1e40af;
            font-size: 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 5px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            color: #374151;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-group label i {
            color: #2563eb;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            padding: 10px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 70px;
        }

        .input-with-icon {
            position: relative;
        }

        .input-prefix {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            font-weight: 600;
        }

        .input-with-icon input {
            padding-left: 30px;
        }

        .file-upload-container {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .file-upload-container input[type="file"] {
            display: none;
        }

        .file-upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 16px;
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .file-upload-btn:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e3a8a 100%);
            transform: translateY(-2px);
        }

        .view-file-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 16px;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .view-file-btn:hover {
            background: linear-gradient(135deg, #bfdbfe 0%, #93c5fd 100%);
            transform: translateY(-2px);
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            grid-column: span 3;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e3a8a 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-2px);
        }

        /* Image loading state */
        .profile-pic-container img[src=""],
        .profile-pic-container img:not([src]) {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
        }

        /* Image Modal */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            animation: fadeIn 0.3s ease;
        }

        .image-modal.active {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.5);
            animation: zoomIn 0.3s ease;
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 40px;
            color: #ffffff;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 10000;
        }

        .close-modal:hover {
            color: #ef4444;
            transform: scale(1.2);
        }

        .modal-caption {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            color: #ffffff;
            font-size: 16px;
            text-align: center;
            background-color: rgba(0, 0, 0, 0.7);
            padding: 10px 20px;
            border-radius: 8px;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes zoomIn {
            from { transform: scale(0.5); }
            to { transform: scale(1); }
        }

        /* Responsive */
        @media (max-width: 1400px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-columns {
                grid-column: span 1;
            }
        }

        @media (max-width: 768px) {
            body {
                margin-left: 0 !important;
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

            .form-columns {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .main-content {
                padding: 15px;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 280px;
            }
        }

        /* Scrollbar */
        .card::-webkit-scrollbar,
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .card::-webkit-scrollbar-track,
        .sidebar::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.05);
        }

        .card::-webkit-scrollbar-thumb,
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(37, 99, 235, 0.3);
            border-radius: 3px;
        }

        .card::-webkit-scrollbar-thumb:hover,
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(37, 99, 235, 0.5);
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
            <li><a href="manage_users.php" class="active"><i class="fas fa-users"></i> <span>Manage Users</span></a></li>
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

    <div class="main-content">
        <div class="content-header">
            <h1>Edit <?php echo ucfirst($user_type); ?> Profile</h1>
            <div class="breadcrumbs">
                <a href="admin_dashboard.php">Dashboard</a> / 
                <a href="manage_users.php">Manage Users</a> / 
                <span>Edit <?php echo ucfirst($user_type); ?></span>
            </div>
        </div>
        
        <div class="card">
            <form method="POST" enctype="multipart/form-data" class="edit-form">
                <div class="form-grid">
                    <!-- Profile Picture Section -->
                    <div class="user-profile-section">
                        <div class="profile-pic-container">
                            <img src="<?php echo htmlspecialchars($profile_picture); ?>" 
                                 id="preview-image" 
                                 alt="User Profile"
                                 onclick="openImageModal(this.src)"
                                 title="Click to view full image"
                                 onerror="this.src='uploads/default-avatar.png';">
                            <div class="upload-overlay" onclick="event.stopPropagation();">
                                <label for="picture" class="upload-btn" title="Upload new picture">
                                    <i class="fas fa-camera"></i>
                                </label>
                                <input type="file" name="picture" id="picture" accept="image/*" onchange="previewImage(this);">
                            </div>
                        </div>
                        <h3><?php echo $display_name; ?></h3>
                        <p><?php echo ucfirst($user_type); ?> #<?php echo $user_id; ?></p>
                    </div>
                    
                    <!-- Form Columns -->
                    <div class="form-columns">
                        <!-- Left Column -->
                        <div class="form-section">
                            <h3>Basic Information</h3>
                            <div class="form-group">
                                <label for="username"><i class="fas fa-user"></i> Username</label>
                                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            </div>
                            
                            <?php if ($user_type === 'client'): ?>
                                <div class="form-group">
                                    <label for="full_name"><i class="fas fa-id-card"></i> Full Name</label>
                                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                            <?php else: ?>
                                <div class="form-group">
                                    <label for="first_name"><i class="fas fa-id-card"></i> First Name</label>
                                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="middle_initial"><i class="fas fa-id-badge"></i> Middle Initial</label>
                                    <input type="text" id="middle_initial" name="middle_initial" value="<?php echo htmlspecialchars($user['middle_initial'] ?? ''); ?>" maxlength="2">
                                </div>
                                
                                <div class="form-group">
                                    <label for="last_name"><i class="fas fa-id-card-alt"></i> Last Name</label>
                                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                </div>
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label for="contact_num"><i class="fas fa-phone"></i> Contact Number</label>
                                <input type="text" id="contact_num" name="contact_num" value="<?php echo htmlspecialchars($user['contact_num']); ?>" required>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="form-section">
                            <h3>Location Details</h3>
                            <div class="form-group">
                                <label for="begy"><i class="fas fa-map-marker-alt"></i> Barangay</label>
                                <input type="text" id="begy" name="begy" value="<?php echo htmlspecialchars($user['begy']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="residential_address"><i class="fas fa-home"></i> Residential Address</label>
                                <input type="text" id="residential_address" name="residential_address" value="<?php echo htmlspecialchars($user['residential_address']); ?>" required>
                            </div>
                            
                            <?php if ($user_type === 'worker'): ?>
                            <h3 style="margin-top: 15px;">Professional Details</h3>
                            <div class="form-group">
                                <label for="service_fee"><i class="fas fa-money-bill"></i> Service Fee</label>
                                <div class="input-with-icon">
                                    <span class="input-prefix">₱</span>
                                    <input type="text" id="service_fee" name="service_fee" value="<?php echo htmlspecialchars($user['service_fee']); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="skills"><i class="fas fa-tools"></i> Skills</label>
                                <textarea id="skills" name="skills" rows="2"><?php echo htmlspecialchars($user['skills']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="other_skills"><i class="fas fa-plus-circle"></i> Other Skills</label>
                                <textarea id="other_skills" name="other_skills" rows="2"><?php echo htmlspecialchars($user['other_skills'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-file-alt"></i> Resume</label>
                                <div class="file-upload-container">
                                    <input type="file" name="resume" id="resume" accept=".pdf,.doc,.docx">
                                    <label for="resume" class="file-upload-btn">
                                        <i class="fas fa-upload"></i> Upload New
                                    </label>
                                    <?php if(!empty($user['resume']) && file_exists($user['resume'])): ?>
                                    <a href="<?php echo htmlspecialchars($user['resume']); ?>" target="_blank" class="view-file-btn">
                                        <i class="fas fa-eye"></i> View Current
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <a href="manage_users.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" class="image-modal" onclick="closeImageModal()">
        <span class="close-modal">&times;</span>
        <img class="modal-content" id="modalImage" alt="Full Size Image">
        <div class="modal-caption" id="modalCaption"></div>
    </div>

    <script>
        // ================================================
        // MOBILE SIDEBAR FUNCTIONALITY - SAME AS admin_review.php
        // ================================================
        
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
        
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });
        
        // ================================================
        // IMAGE MODAL FUNCTIONS
        // ================================================
        
        function openImageModal(imageSrc) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            const caption = document.getElementById('modalCaption');
            
            modal.classList.add('active');
            modalImg.src = imageSrc;
            caption.textContent = '<?php echo $display_name; ?> - Profile Picture';
            document.body.style.overflow = 'hidden';
        }

        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeImageModal();
            }
        });
        
        // ================================================
        // PREVIEW UPLOADED IMAGE
        // ================================================
        
        function previewImage(input) {
            if (input.files && input.files[0]) {
                // Validate file size (5MB)
                if (input.files[0].size > 5 * 1024 * 1024) {
                    alert('File size too large. Maximum size is 5MB.');
                    input.value = '';
                    return;
                }
                
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(input.files[0].type)) {
                    alert('Invalid file type. Only JPG, JPEG, PNG, GIF, and WEBP are allowed.');
                    input.value = '';
                    return;
                }
                
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-image').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // ================================================
        // FORM VALIDATION
        // ================================================
        
        document.querySelector('.edit-form').addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#dc2626';
                } else {
                    field.style.borderColor = '#e5e7eb';
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });

        // ================================================
        // AUTO-FORMAT PHONE NUMBER
        // ================================================
        
        const contactInput = document.getElementById('contact_num');
        if (contactInput) {
            contactInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 11) {
                    value = value.substr(0, 11);
                }
                e.target.value = value;
            });
        }

        // ================================================
        // SERVICE FEE FORMATTING
        // ================================================
        
        const serviceFeeInput = document.getElementById('service_fee');
        if (serviceFeeInput) {
            serviceFeeInput.addEventListener('blur', function(e) {
                const value = parseFloat(e.target.value.replace(/,/g, ''));
                if (!isNaN(value)) {
                    e.target.value = value.toFixed(2);
                }
            });
        }
        
        // ================================================
        // RESUME FILE VALIDATION
        // ================================================
        
        const resumeInput = document.getElementById('resume');
        if (resumeInput) {
            resumeInput.addEventListener('change', function(e) {
                if (this.files && this.files[0]) {
                    // Validate file size (10MB)
                    if (this.files[0].size > 10 * 1024 * 1024) {
                        alert('Resume file size too large. Maximum size is 10MB.');
                        this.value = '';
                        return;
                    }
                    
                    // Validate file type
                    const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                    if (!allowedTypes.includes(this.files[0].type)) {
                        alert('Invalid resume file type. Only PDF, DOC, and DOCX are allowed.');
                        this.value = '';
                        return;
                    }
                }
            });
        }
    </script>
</body>
</html>
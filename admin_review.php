<?php
session_start();
include('db.php');
include('email_functions.php');

if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// ========== WORKER APPROVE ACTION WITH EMAIL ==========
if (isset($_GET['action']) && $_GET['action'] == 'approve' && isset($_GET['id'])) {
    $worker_id = intval($_GET['id']);
    
    $worker_sql = "SELECT first_name, last_name, username, contact_num, email FROM workers WHERE id = ?";
    $worker_stmt = $conn->prepare($worker_sql);
    $worker_stmt->bind_param("i", $worker_id);
    $worker_stmt->execute();
    $worker_result = $worker_stmt->get_result();
    $worker_data = $worker_result->fetch_assoc();
    
    $update_sql = "UPDATE workers SET status = 'approved' WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $worker_id);

    if ($update_stmt->execute()) {
        $email_data = [
            'name' => $worker_data['first_name'] . ' ' . $worker_data['last_name'],
            'username' => $worker_data['username']
        ];
        
        $emailBody = getEmailTemplate('worker_approved', $email_data);
        
        $send_to_email = '';
        
        if (!empty($worker_data['email']) && filter_var($worker_data['email'], FILTER_VALIDATE_EMAIL)) {
            $send_to_email = $worker_data['email'];
        } elseif (filter_var($worker_data['username'], FILTER_VALIDATE_EMAIL)) {
            $send_to_email = $worker_data['username'];
        }
        
        if (!empty($send_to_email)) {
            error_log("Attempting to send approval email to: " . $send_to_email);
            
            $emailSent = sendEmail(
                $send_to_email,
                "🎉 Congratulations! Your WorkerHub Application is Approved",
                $emailBody,
                true
            );
            
            if ($emailSent) {
                $_SESSION['message'] = "Worker application approved successfully! ✉️ Approval email sent to: " . $send_to_email;
            } else {
                $_SESSION['message'] = "Worker application approved successfully! ⚠️ Email sending failed - check logs.";
            }
        } else {
            error_log("No valid email for worker ID: " . $worker_id);
            $_SESSION['message'] = "Worker application approved successfully! ⚠️ No valid email address on file. Please notify the worker manually via phone: " . htmlspecialchars($worker_data['contact_num']);
        }
        
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error approving worker application: " . $conn->error;
        $_SESSION['message_type'] = "danger";
    }

    header("Location: admin_review.php");
    exit();
}

// ========== WORKER DELETE ACTION WITH EMAIL ==========
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $worker_id = intval($_GET['id']);

    $worker_sql = "SELECT first_name, last_name, username, contact_num, email, status, picture, resume, gov_id, nbi_clearance, voter_id, drug_test_clearance, birth_certificate FROM workers WHERE id = ?";
    $worker_stmt = $conn->prepare($worker_sql);
    $worker_stmt->bind_param("i", $worker_id);
    $worker_stmt->execute();
    $worker_result = $worker_stmt->get_result();

    if ($worker_row = $worker_result->fetch_assoc()) {
        if ($worker_row['status'] == 'pending') {
            $email_data = [
                'name' => $worker_row['first_name'] . ' ' . $worker_row['last_name'],
                'username' => $worker_row['username']
            ];
            
            $emailBody = getEmailTemplate('worker_rejected', $email_data);
            
            $send_to_email = '';
            
            if (!empty($worker_row['email']) && filter_var($worker_row['email'], FILTER_VALIDATE_EMAIL)) {
                $send_to_email = $worker_row['email'];
            } elseif (filter_var($worker_row['username'], FILTER_VALIDATE_EMAIL)) {
                $send_to_email = $worker_row['username'];
            }
            
            if (!empty($send_to_email)) {
                error_log("Attempting to send rejection email to: " . $send_to_email);
                sendEmail(
                    $send_to_email,
                    "WorkerHub Application Status Update",
                    $emailBody,
                    true
                );
            } else {
                error_log("No valid email for rejection notification. Worker ID: " . $worker_id);
            }
        }
        
        if (!empty($worker_row['picture'])) {
            $picture_path = "uploads/pictures/" . $worker_row['picture'];
            if (file_exists($picture_path)) {
                unlink($picture_path);
            }
        }

        if (!empty($worker_row['resume'])) {
            $resume_path = "uploads/resumes/" . $worker_row['resume'];
            if (file_exists($resume_path)) {
                unlink($resume_path);
            }
        }

        if (!empty($worker_row['gov_id'])) {
            $gov_id_path = "uploads/documents/" . $worker_row['gov_id'];
            if (file_exists($gov_id_path)) {
                unlink($gov_id_path);
            }
        }

        if (!empty($worker_row['nbi_clearance'])) {
            $nbi_path = "uploads/documents/" . $worker_row['nbi_clearance'];
            if (file_exists($nbi_path)) {
                unlink($nbi_path);
            }
        }

        if (!empty($worker_row['voter_id'])) {
            $voter_path = "uploads/documents/" . $worker_row['voter_id'];
            if (file_exists($voter_path)) {
                unlink($voter_path);
            }
        }

        if (!empty($worker_row['drug_test_clearance'])) {
            $drug_path = "uploads/documents/" . $worker_row['drug_test_clearance'];
            if (file_exists($drug_path)) {
                unlink($drug_path);
            }
        }

        if (!empty($worker_row['birth_certificate'])) {
            $birth_path = "uploads/documents/" . $worker_row['birth_certificate'];
            if (file_exists($birth_path)) {
                unlink($birth_path);
            }
        }
    }

    function tableExists($conn, $tableName) {
        $result = $conn->query("SHOW TABLES LIKE '$tableName'");
        return $result && $result->num_rows > 0;
    }
    
    if (tableExists($conn, 'hires')) {
        $delete_hires_sql = "DELETE FROM hires WHERE worker_id = ?";
        $delete_hires_stmt = $conn->prepare($delete_hires_sql);
        $delete_hires_stmt->bind_param("i", $worker_id);
        $delete_hires_stmt->execute();
    }
    
    if (tableExists($conn, 'ratings')) {
        $delete_ratings_sql = "DELETE FROM ratings WHERE worker_id = ?";
        $delete_ratings_stmt = $conn->prepare($delete_ratings_sql);
        $delete_ratings_stmt->bind_param("i", $worker_id);
        $delete_ratings_stmt->execute();
    }

    if (tableExists($conn, 'payments')) {
        $delete_payments_sql = "DELETE FROM payments WHERE worker_id = ?";
        $delete_payments_stmt = $conn->prepare($delete_payments_sql);
        $delete_payments_stmt->bind_param("i", $worker_id);
        $delete_payments_stmt->execute();
    }
    
    if (tableExists($conn, 'chat_messages')) {
        $delete_chat_sql = "DELETE FROM chat_messages WHERE (sender_id = ? AND sender_type = 'worker') OR (receiver_id = ? AND receiver_type = 'worker')";
        $delete_chat_stmt = $conn->prepare($delete_chat_sql);
        $delete_chat_stmt->bind_param("ii", $worker_id, $worker_id);
        $delete_chat_stmt->execute();
    }
    
    if (tableExists($conn, 'notification_worker')) {
        $delete_notifications_sql = "DELETE FROM notification_worker WHERE worker_id = ?";
        $delete_notifications_stmt = $conn->prepare($delete_notifications_sql);
        $delete_notifications_stmt->bind_param("i", $worker_id);
        $delete_notifications_stmt->execute();
    }
    
    if (tableExists($conn, 'training_requests')) {
        $delete_training_sql = "DELETE FROM training_requests WHERE worker_username IN (SELECT username FROM workers WHERE id = ?)";
        $delete_training_stmt = $conn->prepare($delete_training_sql);
        $delete_training_stmt->bind_param("i", $worker_id);
        $delete_training_stmt->execute();
    }
    
    if (tableExists($conn, 'worker_reports')) {
        $delete_worker_reports_sql = "DELETE FROM worker_reports WHERE worker_id = ?";
        $delete_worker_reports_stmt = $conn->prepare($delete_worker_reports_sql);
        $delete_worker_reports_stmt->bind_param("i", $worker_id);
        $delete_worker_reports_stmt->execute();
    }
    
    if (tableExists($conn, 'point_requests')) {
        $delete_point_requests_sql = "DELETE FROM point_requests WHERE user_id = ? AND user_type = 'worker'";
        $delete_point_requests_stmt = $conn->prepare($delete_point_requests_sql);
        $delete_point_requests_stmt->bind_param("i", $worker_id);
        $delete_point_requests_stmt->execute();
    }

    $delete_sql = "DELETE FROM workers WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $worker_id);

    if ($delete_stmt->execute()) {
        $message = "Worker application declined and removed from the system.";
        if ($worker_row && $worker_row['status'] == 'pending') {
            $message .= " ✉️ Rejection notification sent to applicant.";
        }
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting worker: " . $conn->error;
        $_SESSION['message_type'] = "danger";
    }

    header("Location: admin_review.php");
    exit();
}

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
$valid_statuses = ['pending', 'approved', 'all'];
if (!in_array($status_filter, $valid_statuses)) {
    $status_filter = 'pending';
}

$worker_id = isset($_GET['worker_id']) ? intval($_GET['worker_id']) : null;

if ($worker_id) {
    $sql = "SELECT * FROM workers WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $worker_id);
} else {
    if ($status_filter == 'all') {
        $sql = "SELECT * FROM workers ORDER BY id DESC";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT * FROM workers WHERE status = ? ORDER BY id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $status_filter);
    }
}

// ========== CLIENT APPROVE ACTION WITH EMAIL ==========
if (isset($_GET['action']) && $_GET['action'] == 'approve_client' && isset($_GET['id'])) {
    $client_id = intval($_GET['id']);
    
    $client_sql = "SELECT full_name, username, contact_num, email FROM clients WHERE id = ?";
    $client_stmt = $conn->prepare($client_sql);
    $client_stmt->bind_param("i", $client_id);
    $client_stmt->execute();
    $client_result = $client_stmt->get_result();
    $client_data = $client_result->fetch_assoc();
    
    $stmt = $conn->prepare("UPDATE clients SET status = 'approved' WHERE id = ?");
    $stmt->bind_param("i", $client_id);
    
    if ($stmt->execute()) {
        $email_data = [
            'name' => $client_data['full_name'],
            'username' => $client_data['username']
        ];
        
        $emailBody = getEmailTemplate('client_approved', $email_data);
        
        $send_to_email = '';
        
        if (!empty($client_data['email']) && filter_var($client_data['email'], FILTER_VALIDATE_EMAIL)) {
            $send_to_email = $client_data['email'];
        } elseif (filter_var($client_data['username'], FILTER_VALIDATE_EMAIL)) {
            $send_to_email = $client_data['username'];
        }
        
        if (!empty($send_to_email)) {
            error_log("Attempting to send client approval email to: " . $send_to_email);
            $emailSent = sendEmail(
                $send_to_email,
                "🎉 Welcome to WorkerHub! Your Account is Approved",
                $emailBody,
                true
            );
            
            $_SESSION['message'] = "Client approved successfully!" . ($emailSent ? " ✉️ Welcome email sent to: " . $send_to_email : " ⚠️ Email notification failed - check logs.");
        } else {
            error_log("No valid email for client ID: " . $client_id);
            $_SESSION['message'] = "Client approved successfully! ⚠️ No valid email address on file. Please notify the client manually via phone: " . htmlspecialchars($client_data['contact_num']);
        }
        
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error approving client: " . $conn->error;
        $_SESSION['message_type'] = "danger";
    }
    
    header("Location: admin_review.php");
    exit();
}

// ========== CLIENT REJECT ACTION WITH EMAIL ==========
if (isset($_GET['action']) && $_GET['action'] == 'reject_client' && isset($_GET['id'])) {
    $client_id = intval($_GET['id']);
    
    $client_sql = "SELECT full_name, username, contact_num, email FROM clients WHERE id = ?";
    $client_stmt = $conn->prepare($client_sql);
    $client_stmt->bind_param("i", $client_id);
    $client_stmt->execute();
    $client_result = $client_stmt->get_result();
    $client_data = $client_result->fetch_assoc();
    
    if ($client_data) {
        $email_data = [
            'name' => $client_data['full_name'],
            'username' => $client_data['username']
        ];
        
        $emailBody = getEmailTemplate('client_rejected', $email_data);
        
        $send_to_email = '';
        
        if (!empty($client_data['email']) && filter_var($client_data['email'], FILTER_VALIDATE_EMAIL)) {
            $send_to_email = $client_data['email'];
        } elseif (filter_var($client_data['username'], FILTER_VALIDATE_EMAIL)) {
            $send_to_email = $client_data['username'];
        }
        
        if (!empty($send_to_email)) {
            error_log("Attempting to send client rejection email to: " . $send_to_email);
            sendEmail(
                $send_to_email,
                "WorkerHub Application Status Update",
                $emailBody,
                true
            );
        } else {
            error_log("No valid email for client rejection notification. Client ID: " . $client_id);
        }
    }
    
    $stmt = $conn->prepare("UPDATE clients SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param("i", $client_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Client application declined. ✉️ Rejection notification sent to applicant.";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error rejecting client: " . $conn->error;
        $_SESSION['message_type'] = "danger";
    }
    
    header("Location: admin_review.php");
    exit();
}

$client_sql = "SELECT * FROM clients WHERE status = 'pending' ORDER BY id DESC";
$client_result = $conn->query($client_sql);
$clients = $client_result->fetch_all(MYSQLI_ASSOC);

$approved_client_sql = "SELECT * FROM clients WHERE status = 'approved' ORDER BY id DESC";
$approved_client_result = $conn->query($approved_client_sql);
$approved_clients = $approved_client_result->fetch_all(MYSQLI_ASSOC);

$stmt->execute();
$result = $stmt->get_result();
$workers = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Review - Worker & Client Applications</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin_review.css">
    <style>
    .user-info-combined {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }
    .username-display {
        font-weight: 600;
        color: var(--gray-900);
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    .email-display {
        font-size: 0.875rem;
        color: var(--gray-600);
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    .no-email {
        font-size: 0.875rem;
        color: var(--gray-400);
        font-style: italic;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    .worker-image, .profile-thumbnail, .document-thumbnail {
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .worker-image:hover, .profile-thumbnail:hover, .document-thumbnail:hover {
        transform: scale(1.05);
    }
    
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

    body {
        margin-left: 260px;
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
    
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .section-content {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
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
        
        .container {
            padding: 0 15px;
        }
        
        .table-responsive {
            margin: 0 -15px;
            padding: 0 15px;
        }
        
        table {
            min-width: 800px;
        }
        
        .clients-table {
            min-width: 1000px;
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
<button class="mobile-sidebar-toggle" id="mobileSidebarToggle">
    <i class="fas fa-bars"></i>
</button>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="uploads/peso-1.png" alt="PESO Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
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
        <li><a href="admin_review.php" class="active"><i class="fas fa-users"></i> <span>Worker & Client Enrollment</span></a></li>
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

<div class="container">
    <div class="dashboard-header">
        <h1 class="dashboard-title">
          <?php echo $worker_id ? 'Worker Details' : 'Worker & Client Applications Review'; ?>
        </h1>
        <div class="dashboard-actions">
            <a href="admin_dashboard.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <?php if (!$worker_id): ?>
            <div class="btn-group" style="position: relative; display: inline-block;">
                <button class="btn btn-outline" onclick="toggleExportMenu()">
                    <i class="fas fa-download"></i> Export
                </button>
                <div id="exportMenu" style="display: none; position: absolute; right: 0; top: 100%; background: white; box-shadow: var(--shadow); border-radius: var(--radius); z-index: 10; min-width: 150px; margin-top: 5px;">
                    <a href="export_workers.php?type=csv&status=<?php echo $status_filter; ?>" class="btn btn-outline" style="display: block; text-align: left; border-radius: 0; border: none; border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-file-csv"></i> Export All as CSV
                    </a>
                    <a href="export_workers.php?type=excel&status=<?php echo $status_filter; ?>" class="btn btn-outline" style="display: block; text-align: left; border-radius: 0; border: none; border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-file-excel"></i> Export All as Excel
                    </a>
                    <a href="#" onclick="exportSelected('csv')" class="btn btn-outline" style="display: block; text-align: left; border-radius: 0; border: none; border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-file-csv"></i> Export Selected as CSV
                    </a>
                    <a href="#" onclick="exportSelected('excel')" class="btn btn-outline" style="display: block; text-align: left; border-radius: 0; border: none;">
                        <i class="fas fa-file-excel"></i> Export Selected as Excel
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
            <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
            ?>
        </div>
    <?php endif; ?>
    
    <?php if (!$worker_id): ?>
    <div class="filter-container">
        <h2 class="filter-title">Filter Applications</h2>
        <div class="filter-options">
            <a href="?status=pending" class="filter-option <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Pending (<?php echo $conn->query("SELECT COUNT(*) FROM workers WHERE status = 'pending'")->fetch_row()[0]; ?>)
            </a>
            <a href="?status=approved" class="filter-option <?php echo $status_filter == 'approved' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i> Approved (<?php echo $conn->query("SELECT COUNT(*) FROM workers WHERE status = 'approved'")->fetch_row()[0]; ?>)
            </a>
            <a href="?status=all" class="filter-option <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> All Workers (<?php echo $conn->query("SELECT COUNT(*) FROM workers")->fetch_row()[0]; ?>)
            </a>
        </div>
        <div class="search-container" style="margin-top: 1rem;">
            <form action="" method="get" style="display: flex; gap: 0.5rem;">
                <input type="number" name="worker_id" placeholder="Enter Worker ID" class="form-control" style="width: 200px;" required>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Find Worker
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?php 
                if ($worker_id) {
                    echo 'Worker ID: ' . $worker_id;
                } else {
                    if ($status_filter == 'pending') echo 'Pending Applications';
                    elseif ($status_filter == 'approved') echo 'Approved Workers';
                    else echo 'All Workers';
                }
                ?>
            </h2>
            <?php if ($worker_id): ?>
            <a href="admin_review.php" class="btn btn-outline">
                <i class="fas fa-list"></i> Back to All Workers
            </a>
            <?php endif; ?>
        </div>
        
        <?php if (empty($workers)): ?>
            <div class="empty-state">
                <i class="fas fa-folder-open empty-icon"></i>
                <h3 class="empty-title">No Applications Found</h3>
                <p class="empty-description">
                    <?php 
                    if ($worker_id) {
                        echo "Worker with ID {$worker_id} was not found.";
                    } else {
                        if ($status_filter == 'pending') echo 'There are currently no pending worker applications to review.';
                        elseif ($status_filter == 'approved') echo 'There are no approved workers yet.';
                        else echo 'There are no worker applications in the system.';
                    }
                    ?>
                </p>
            </div>
        <?php else: ?>
            <form id="workersForm" method="post">
                <?php if (!$worker_id): ?>
                <div class="select-all-container">
                    <label class="custom-checkbox">
                        <input type="checkbox" id="select-all" onchange="toggleSelectAll()">
                        <span class="checkmark"></span>
                    </label>
                    <label for="select-all">Select All</label>
                </div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <?php if (!$worker_id): ?>
                                <th class="checkbox-cell">#</th>
                                <?php endif; ?>
                                <th>ID</th>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Age</th>
                                <th>Skills</th>
                                <th>Username / Email</th>
                                <th>Contact</th>
                                <th>Documents</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($workers as $worker): 
                                $send_to_email = '';
                                if (!empty($worker['email']) && filter_var($worker['email'], FILTER_VALIDATE_EMAIL)) {
                                    $send_to_email = $worker['email'];
                                } elseif (filter_var($worker['username'], FILTER_VALIDATE_EMAIL)) {
                                    $send_to_email = $worker['username'];
                                }
                                $worker_has_valid_email = !empty($send_to_email);
                            ?>
                                <tr>
                                    <?php if (!$worker_id): ?>
                                    <td class="checkbox-cell">
                                        <label class="custom-checkbox">
                                            <input type="checkbox" name="selected_workers[]" value="<?php echo $worker['id']; ?>" class="worker-checkbox" onchange="updateSelectedCount()">
                                            <span class="checkmark"></span>
                                        </label>
                                    </td>
                                    <?php endif; ?>
                                    <td><?php echo $worker['id']; ?></td>
                                    <td>
                                        <?php if (!empty($worker['picture'])): ?>
                                            <img src="uploads/<?php echo $worker['picture']; ?>" alt="Worker Photo" class="worker-image" onclick="openModal('uploads/<?php echo $worker['picture']; ?>', 'Worker Photo')">
                                        <?php else: ?>
                                            <i class="fas fa-user-circle fa-2x" style="color: var(--gray-400);"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $name_parts = [];
                                        if (!empty($worker['first_name'])) {
                                            $name_parts[] = htmlspecialchars($worker['first_name']);
                                        }
                                        if (!empty($worker['middle_initial'])) {
                                            $name_parts[] = htmlspecialchars($worker['middle_initial']) . '.';
                                        }
                                        if (!empty($worker['last_name'])) {
                                            $name_parts[] = htmlspecialchars($worker['last_name']);
                                        }
                                        echo !empty($name_parts) ? implode(' ', $name_parts) : 'N/A';
                                        ?>
                                    </td>
                                    <td><?php echo isset($worker['age']) ? $worker['age'] : 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($worker['skills']); ?></td>
                                    
                                    <td>
                                        <div class="user-info-combined">
                                            <div class="username-display">
                                                <i class="fas fa-user" style="color: var(--primary);"></i>
                                                <?php echo htmlspecialchars($worker['username']); ?>
                                            </div>
                                            <?php if (!empty($worker['email'])): ?>
                                            <div class="email-display">
                                                <i class="fas fa-envelope" style="color: var(--gray-500);"></i>
                                                <?php echo htmlspecialchars($worker['email']); ?>
                                            </div>
                                            <?php else: ?>
                                            <div class="no-email">
                                                <i class="fas fa-envelope"></i>
                                                <?php 
                                                if (filter_var($worker['username'], FILTER_VALIDATE_EMAIL)) {
                                                    echo "(Username is email)";
                                                } else {
                                                    echo "No email provided";
                                                }
                                                ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    
                                    <td><?php echo htmlspecialchars($worker['contact_num']); ?></td>
                                    <td class="document-status">
                                        <?php 
                                            $documents = [
                                                'barangay_clearance' => 'Barangay Clearance',
                                                'voter_id' => 'Voter ID',
                                            ];
                                            
                                            $uploaded = 0;
                                            foreach($documents as $field => $label) {
                                                if(!empty($worker[$field])) {
                                                    $uploaded++;
                                                }
                                            }
                                            
                                            echo '<span class="badge ' . ($uploaded == 2 ? 'badge-approved' : 'badge-pending') . '">';
                                            echo $uploaded . '/2 documents';
                                            echo '</span>';
                                            
                                            if($worker_id) {
                                                echo '<ul class="document-list">';
                                                foreach($documents as $field => $label) {
                                                    $icon = !empty($worker[$field]) ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-times-circle text-danger"></i>';
                                                    echo '<li>' . $icon . ' ' . $label . '</li>';
                                                }
                                                echo '</ul>';
                                            }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($worker['status'] == 'pending'): ?>
                                            <span class="badge badge-pending">Pending</span>
                                        <?php elseif ($worker['status'] == 'approved'): ?>
                                            <span class="badge badge-approved">Approved</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="view_worker_details.php?id=<?php echo $worker['id']; ?>" class="action-btn action-btn-view" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <?php if ($worker['status'] == 'pending'): ?>
                                                <a href="?action=approve&id=<?php echo $worker['id']; ?><?php echo $worker_id ? '&worker_id='.$worker_id : ''; ?>" 
                                                   class="action-btn action-btn-approve" 
                                                   title="Approve Application"
                                                   onclick="return confirm('Are you sure you want to approve this worker?')">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="?action=delete&id=<?php echo $worker['id']; ?>" 
                                               class="action-btn action-btn-delete" 
                                               title="<?php echo $worker['status'] == 'pending' ? 'Decline Application' : 'Delete Worker'; ?>"
                                               onclick="return confirm('Are you sure you want to delete this worker? This action cannot be undone.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (!$worker_id): ?>
                <div class="action-bar">
                    <div class="selection-info">
                        <span id="selected-count">0</span> worker(s) selected
                    </div>
                    <div class="bulk-actions">
                        <button type="button" class="btn btn-primary" onclick="exportSelectedWorkers()">
                            <i class="fas fa-download"></i> Export Selected
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$worker_id): ?>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">Client Management</h1>
                <p class="dashboard-subtitle">Manage all client requests and approvals</p>
            </div>
        </div>
        
        <div class="stats-container">
            <div class="stat-card">
                <span class="stat-title">Pending Clients</span>
                <span class="stat-value">
                    <?php echo !empty($clients) ? count($clients) : 0; ?>
                </span>
                <span class="stat-subtitle">
                    <i class="fas fa-clock"></i> Awaiting review
                </span>
            </div>
            <div class="stat-card">
                <span class="stat-title">Approved Clients</span>
                <span class="stat-value">
                    <?php echo !empty($approved_clients) ? count($approved_clients) : 0; ?>
                </span>
                <span class="stat-subtitle">
                    <i class="fas fa-check-circle positive"></i> Total approved
                </span>
            </div>
            <div class="stat-card">
                <span class="stat-title">Approval Rate</span>
                <span class="stat-value">
                    <?php 
                        $total = (!empty($clients) ? count($clients) : 0) + (!empty($approved_clients) ? count($approved_clients) : 0);
                        echo $total > 0 ? round(((!empty($approved_clients) ? count($approved_clients) : 0) / $total) * 100) . '%' : '0%';
                    ?>
                </span>
                <span class="stat-subtitle">
                    <i class="fas fa-chart-line positive"></i> Overall
                </span>
            </div>
        </div>
        
        <div class="tabs">
            <div class="tab active" onclick="switchTab(0)"><i class="fas fa-clock"></i> Pending Clients</div>
            <div class="tab" onclick="switchTab(1)"><i class="fas fa-check-circle"></i> Approved Clients</div>
        </div>
        
        <div class="section-card" id="pending-clients">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-user-clock"></i> Pending Clients</h2>
            </div>
            <div class="section-content">
                <?php if (!empty($clients)): ?>
                <table class="clients-table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Username / Email</th>
                            <th>Contact</th>
                            <th>Location</th>
                            <th>Documents</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($clients as $client): 
                        $client_send_to_email = '';
                        if (!empty($client['email']) && filter_var($client['email'], FILTER_VALIDATE_EMAIL)) {
                            $client_send_to_email = $client['email'];
                        } elseif (filter_var($client['username'], FILTER_VALIDATE_EMAIL)) {
                            $client_send_to_email = $client['username'];
                        }
                        $client_has_valid_email = !empty($client_send_to_email);
                    ?>
                    <tr>
                        <td>
                            <div class="client-profile">
                                <img src="uploads/<?= htmlspecialchars($client['picture']) ?>" class="profile-thumbnail" alt="Profile picture" onclick="openModal('uploads/<?= htmlspecialchars($client['picture']) ?>', 'Client Photo')">
                                <div>
                                    <div class="client-name"><?= htmlspecialchars($client['full_name']) ?></div>
                                    <div class="client-age">Age: <?= htmlspecialchars($client['age']) ?></div>
                                </div>
                            </div>
                        </td>
                        
                        <td>
                            <div class="user-info-combined">
                                <div class="username-display">
                                    <i class="fas fa-user" style="color: var(--primary);"></i>
                                    <?php echo htmlspecialchars($client['username']); ?>
                                </div>
                                <?php if (!empty($client['email'])): ?>
                                <div class="email-display">
                                    <i class="fas fa-envelope" style="color: var(--gray-500);"></i>
                                    <?php echo htmlspecialchars($client['email']); ?>
                                </div>
                                <?php else: ?>
                                <div class="no-email">
                                    <i class="fas fa-envelope"></i>
                                    <?php 
                                    if (filter_var($client['username'], FILTER_VALIDATE_EMAIL)) {
                                        echo "(Username is email)";
                                    } else {
                                        echo "No email provided";
                                    }
                                    ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </td>
                        
                        <td>
                            <div class="contact-info">
                                <i class="fas fa-phone-alt"></i>
                                <?= htmlspecialchars($client['contact_num']) ?>
                            </div>
                        </td>
                        
                        <td>
                            <div class="address-info">
                                <div>
                                    <span class="address-label">Address:</span> <?= htmlspecialchars($client['residential_address']) ?>
                                </div>
                                <div>
                                    <span class="barangay-label">Barangay:</span> <?= htmlspecialchars($client['begy']) ?>
                                </div>
                            </div>
                        </td>
                        
                        <td>
                            <div class="documents-grid">
                                <div class="document-item">
                                    <img src="uploads/<?= $client['id_picture'] ?>" class="document-thumbnail" alt="ID" onclick="openModal('uploads/<?= $client['id_picture'] ?>', 'ID Card')">
                                    <div class="document-overlay">ID Card</div>
                                    <div class="document-preview" onclick="openModal('uploads/<?= $client['id_picture'] ?>', 'ID Card')">
                                        <i class="fas fa-search"></i>
                                    </div>
                                </div>
                                
                                <div class="document-item">
                                    <img src="uploads/<?= $client['barangay_clearance'] ?>" class="document-thumbnail" alt="Clearance" onclick="openModal('uploads/<?= $client['barangay_clearance'] ?>', 'Barangay Clearance')">
                                    <div class="document-overlay">Clearance</div>
                                    <div class="document-preview" onclick="openModal('uploads/<?= $client['barangay_clearance'] ?>', 'Barangay Clearance')">
                                        <i class="fas fa-search"></i>
                                    </div>
                                </div>
                            </div>
                        </td>
                        
                        <td>
                            <div class="action-buttons">
                                <button class="btn approve-btn" onclick="if(confirm('Are you sure you want to approve this client?')) window.location.href='?action=approve_client&id=<?= $client['id'] ?>';">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button class="btn reject-btn" onclick="if(confirm('Are you sure you want to reject this client? This action cannot be undone.')) window.location.href='?action=reject_client&id=<?= $client['id'] ?>';">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No pending clients found.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="section-card" id="approved-clients" style="display: none;">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-user-check"></i> Approved Clients</h2>
            </div>
            <div class="section-content">
                <?php if (!empty($approved_clients)): ?>
                <table class="clients-table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Username / Email</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th>Documents</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approved_clients as $client): ?>
                        <tr>
                            <td>
                                <div class="client-profile">
                                    <img src="uploads/<?= htmlspecialchars($client['picture']) ?>" class="profile-thumbnail" alt="Profile picture" onclick="openModal('uploads/<?= htmlspecialchars($client['picture']) ?>', 'Client Photo')">
                                    <div>
                                        <div class="client-name"><?= htmlspecialchars($client['full_name']) ?></div>
                                        <div class="client-age">Age: <?= htmlspecialchars($client['age']) ?></div>
                                    </div>
                                </div>
                            </td>
                            
                            <td>
                                <div class="user-info-combined">
                                    <div class="username-display">
                                        <i class="fas fa-user" style="color: var(--primary);"></i>
                                        <?php echo htmlspecialchars($client['username']); ?>
                                    </div>
                                    <?php if (!empty($client['email'])): ?>
                                    <div class="email-display">
                                        <i class="fas fa-envelope" style="color: var(--gray-500);"></i>
                                        <?php echo htmlspecialchars($client['email']); ?>
                                    </div>
                                    <?php else: ?>
                                    <div class="no-email">
                                        <i class="fas fa-envelope"></i>
                                        <?php 
                                        if (filter_var($client['username'], FILTER_VALIDATE_EMAIL)) {
                                            echo "(Username is email)";
                                        } else {
                                            echo "No email provided";
                                        }
                                        ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            
                            <td>
                                <div class="contact-info">
                                    <i class="fas fa-phone-alt"></i>
                                    <?= htmlspecialchars($client['contact_num']) ?>
                                </div>
                            </td>
                            
                            <td>
                                <div class="address-info">
                                    <div>
                                        <span class="address-label">Address:</span> <?= htmlspecialchars($client['residential_address']) ?>
                                    </div>
                                    <div>
                                        <span class="barangay-label">Barangay:</span> <?= htmlspecialchars($client['begy']) ?>
                                    </div>
                                </div>
                            </td>
                            
                            <td>
                                <div class="documents-grid">
                                    <div class="document-item">
                                        <img src="uploads/<?= $client['id_picture'] ?>" class="document-thumbnail" alt="ID" onclick="openModal('uploads/<?= $client['id_picture'] ?>', 'ID Card')">
                                        <div class="document-overlay">ID Card</div>
                                        <div class="document-preview" onclick="openModal('uploads/<?= $client['id_picture'] ?>', 'ID Card')">
                                            <i class="fas fa-search"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="document-item">
                                        <img src="uploads/<?= $client['barangay_clearance'] ?>" class="document-thumbnail" alt="Clearance" onclick="openModal('uploads/<?= $client['barangay_clearance'] ?>', 'Barangay Clearance')">
                                        <div class="document-overlay">Clearance</div>
                                        <div class="document-preview" onclick="openModal('uploads/<?= $client['barangay_clearance'] ?>', 'Barangay Clearance')">
                                            <i class="fas fa-search"></i>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <p>No approved clients found.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div id="workerModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Worker Details</h2>
            <span class="modal-close">&times;</span>
        </div>
        <div class="modal-body" id="worker-details-container">
            <div style="text-align: center; padding: 2rem;">
                <i class="fas fa-spinner fa-spin fa-3x" style="color: var(--primary);"></i>
                <p style="margin-top: 1rem; color: var(--gray-500);">Loading worker details...</p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline modal-close-btn">Close</button>
        </div>
    </div>
</div>

<div id="imageModal" class="modal">
    <div class="modal-header">
        <div class="modal-title" id="modalTitle">Document Preview</div>
        <span class="close" onclick="closeModal()">&times;</span>
    </div>
    
    <div class="modal-container">
        <img class="modal-content" id="modalImg">
    </div>
    
    <div class="zoom-controls">
        <button onclick="zoomIn()"><i class="fas fa-search-plus"></i></button>
        <button onclick="resetZoom()"><i class="fas fa-sync-alt"></i></button>
        <button onclick="zoomOut()"><i class="fas fa-search-minus"></i></button>
        <button onclick="rotateImage()"><i class="fas fa-redo"></i></button>
        <button onclick="downloadImage()"><i class="fas fa-download"></i></button>
    </div>
</div>

<div id="exportModal" class="modal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h2 class="modal-title">Export Selected Workers</h2>
            <span class="modal-close" onclick="closeExportModal()">&times;</span>
        </div>
        <div class="modal-body">
            <p style="margin-bottom: 1.5rem;">Choose the export format for the selected worker(s):</p>
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                <a href="#" onclick="confirmExport('csv')" class="btn btn-outline" style="display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-file-csv" style="margin-right: 0.5rem;"></i> Export as CSV
                </a>
                <a href="#" onclick="confirmExport('excel')" class="btn btn-outline" style="display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-file-excel" style="margin-right: 0.5rem;"></i> Export as Excel
                </a>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeExportModal()">Cancel</button>
        </div>
    </div>
</div>

<script>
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

function switchTab(index) {
    const tabs = document.querySelectorAll('.tab');
    const pendingSection = document.getElementById('pending-clients');
    const approvedSection = document.getElementById('approved-clients');
    
    tabs.forEach(t => t.classList.remove('active'));
    tabs[index].classList.add('active');
    
    if (index === 0) {
        pendingSection.style.display = 'block';
        approvedSection.style.display = 'none';
    } else {
        pendingSection.style.display = 'none';
        approvedSection.style.display = 'block';
    }
}

let modalImg = document.getElementById("modalImg");
let modalTitle = document.getElementById("modalTitle");
let modal = document.getElementById("imageModal");
let zoomLevel = 1;
let rotation = 0;
let currentImageSrc = '';

function openModal(imgSrc, title) {
    modal.style.display = "block";
    modalImg.src = imgSrc;
    modalTitle.textContent = title || 'Document Preview';
    currentImageSrc = imgSrc;
    resetZoom();
    rotation = 0;
    updateImageTransform();
}

function closeModal() {
    modal.style.display = "none";
}

function zoomIn() {
    zoomLevel = Math.min(zoomLevel + 0.25, 3);
    updateImageTransform();
}

function zoomOut() {
    zoomLevel = Math.max(zoomLevel - 0.25, 0.5);
    updateImageTransform();
}

function resetZoom() {
    zoomLevel = 1;
    updateImageTransform();
}

function rotateImage() {
    rotation = (rotation + 90) % 360;
    updateImageTransform();
}

function updateImageTransform() {
    modalImg.style.transform = `scale(${zoomLevel}) rotate(${rotation}deg)`;
}

function downloadImage() {
    const a = document.createElement('a');
    a.href = currentImageSrc;
    a.download = modalTitle.textContent.replace(/\s+/g, '_').toLowerCase() + '.jpg';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

window.onclick = function(event) {
    if (event.target === modal) {
        closeModal();
    }
}

function viewWorker(workerId) {
    const modal = document.getElementById("workerModal");
    const detailsContainer = document.getElementById("worker-details-container");
    
    modal.style.display = "block";
    
    fetch(`get_worker_details.php?id=${workerId}`)
        .then(response => response.text())
        .then(data => {
            detailsContainer.innerHTML = data;
        })
        .catch(error => {
            detailsContainer.innerHTML = `<div class="alert alert-danger">Error loading worker details: ${error}</div>`;
        });
}

document.querySelectorAll(".modal-close, .modal-close-btn").forEach(el => {
    el.addEventListener("click", function() {
        document.querySelectorAll(".modal").forEach(modal => {
            modal.style.display = "none";
        });
    });
});

function toggleExportMenu() {
    const menu = document.getElementById("exportMenu");
    menu.style.display = menu.style.display === "none" ? "block" : "none";
}

function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById("select-all");
    const workerCheckboxes = document.querySelectorAll(".worker-checkbox");
    
    workerCheckboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    updateSelectedCount();
}

function updateSelectedCount() {
    const selectedCount = document.querySelectorAll(".worker-checkbox:checked").length;
    const selectedCountEl = document.getElementById("selected-count");
    if (selectedCountEl) {
        selectedCountEl.textContent = selectedCount;
    }
}

function exportSelectedWorkers() {
    const selectedWorkers = document.querySelectorAll(".worker-checkbox:checked");
    
    if (selectedWorkers.length === 0) {
        alert("Please select at least one worker to export.");
        return;
    }
    
    document.getElementById("exportModal").style.display = "block";
}

function exportSelected(type) {
    const checkboxes = document.querySelectorAll('.worker-checkbox:checked');
    if (checkboxes.length === 0) {
        alert('Please select at least one worker to export.');
        return false;
    }
    
    const ids = Array.from(checkboxes).map(cb => cb.value).join(',');
    window.location.href = `export_workers.php?type=${type}&ids=${ids}&status=<?php echo $status_filter; ?>`;
    return false;
}

function closeExportModal() {
    document.getElementById("exportModal").style.display = "none";
}

function confirmExport(format) {
    const selectedWorkers = Array.from(document.querySelectorAll(".worker-checkbox:checked")).map(cb => cb.value);
    
    if (selectedWorkers.length === 0) {
        alert("Please select at least one worker to export.");
        return;
    }
    
    const form = document.createElement("form");
    form.method = "post";
    form.action = "export_workers.php";
    
    const typeInput = document.createElement("input");
    typeInput.type = "hidden";
    typeInput.name = "type";
    typeInput.value = format;
    form.appendChild(typeInput);
    
    selectedWorkers.forEach(workerId => {
        const workerInput = document.createElement("input");
        workerInput.type = "hidden";
        workerInput.name = "worker_ids[]";
        workerInput.value = workerId;
        form.appendChild(workerInput);
    });
    
    document.body.appendChild(form);
    form.submit();
    
    closeExportModal();
}

document.addEventListener("click", function(event) {
    if (!event.target.closest('.btn-group')) {
        const exportMenu = document.getElementById('exportMenu');
        if (exportMenu) {
            exportMenu.style.display = 'none';
        }
    }
});

document.addEventListener("DOMContentLoaded", function() {
    updateSelectedCount();
    
    const pendingSection = document.getElementById('pending-clients');
    const approvedSection = document.getElementById('approved-clients');
    if (pendingSection) pendingSection.style.display = 'block';
    if (approvedSection) approvedSection.style.display = 'none';
});

let isProcessing = false;
document.querySelectorAll('.approve-btn, .reject-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        if (isProcessing) {
            e.preventDefault();
            return false;
        }
        isProcessing = true;
        setTimeout(() => { isProcessing = false; }, 3000);
    });
});
</script>
</body>
</html>
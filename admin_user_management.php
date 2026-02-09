<?php
session_start();
include('db.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    header("Location: login_admin.php");
    exit();
}

$admin_username = htmlspecialchars($_SESSION['admin_username']);

// Process Remove Client
if (isset($_POST['remove_client'])) {
    $client_id = intval($_POST['client_id']);
    $reason = htmlspecialchars($_POST['reason']);
    
    $conn->begin_transaction();
    
    try {
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'REMOVE_CLIENT', ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("sis", $admin_username, $client_id, $reason);
        $log_stmt->execute();
        
        $delete_hires = "DELETE FROM hires WHERE client_id = ?";
        $stmt = $conn->prepare($delete_hires);
        $stmt->bind_param("i", $client_id);
        $stmt->execute();
        
        $delete_client = "DELETE FROM clients WHERE id = ?";
        $stmt = $conn->prepare($delete_client);
        $stmt->bind_param("i", $client_id);
        $stmt->execute();
        
        $conn->commit();
        $success_message = "Client removed successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "Failed to remove client: " . $e->getMessage();
    }
}

// Process Remove Worker
if (isset($_POST['remove_worker'])) {
    $worker_id = intval($_POST['worker_id']);
    $reason = htmlspecialchars($_POST['reason']);
    
    $conn->begin_transaction();
    
    try {
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'REMOVE_WORKER', ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("sis", $admin_username, $worker_id, $reason);
        $log_stmt->execute();
        
        $delete_hires = "DELETE FROM hires WHERE worker_id = ?";
        $stmt = $conn->prepare($delete_hires);
        $stmt->bind_param("i", $worker_id);
        $stmt->execute();
        
        $delete_worker = "DELETE FROM workers WHERE id = ?";
        $stmt = $conn->prepare($delete_worker);
        $stmt->bind_param("i", $worker_id);
        $stmt->execute();
        
        $conn->commit();
        $success_message = "Worker removed successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "Failed to remove worker: " . $e->getMessage();
    }
}

// Process Blacklist Client
if (isset($_POST['blacklist_client'])) {
    $client_id = intval($_POST['client_id']);
    $reason = htmlspecialchars($_POST['reason']);
    
    $update_sql = "UPDATE clients SET is_blacklisted = 1, blacklist_reason = ?, blacklist_date = NOW() WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("si", $reason, $client_id);
    
    if ($stmt->execute()) {
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'BLACKLIST_CLIENT', ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Blacklisted. Reason: " . $reason;
        $log_stmt->bind_param("sis", $admin_username, $client_id, $details);
        $log_stmt->execute();
        
        $success_message = "Client blacklisted successfully!";
    } else {
        $error_message = "Failed to blacklist client.";
    }
}

// Process Blacklist Worker
if (isset($_POST['blacklist_worker'])) {
    $worker_id = intval($_POST['worker_id']);
    $reason = htmlspecialchars($_POST['reason']);
    
    $update_sql = "UPDATE workers SET is_blacklisted = 1, blacklist_reason = ?, blacklist_date = NOW() WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("si", $reason, $worker_id);
    
    if ($stmt->execute()) {
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'BLACKLIST_WORKER', ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Blacklisted. Reason: " . $reason;
        $log_stmt->bind_param("sis", $admin_username, $worker_id, $details);
        $log_stmt->execute();
        
        $success_message = "Worker blacklisted successfully!";
    } else {
        $error_message = "Failed to blacklist worker.";
    }
}

// Process Unblacklist Client
if (isset($_POST['unblacklist_client'])) {
    $client_id = intval($_POST['client_id']);
    
    $update_sql = "UPDATE clients SET is_blacklisted = 0, blacklist_reason = NULL, blacklist_date = NULL WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("i", $client_id);
    
    if ($stmt->execute()) {
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'UNBLACKLIST_CLIENT', ?, 'Removed from blacklist', NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("si", $admin_username, $client_id);
        $log_stmt->execute();
        
        $success_message = "Client removed from blacklist!";
    } else {
        $error_message = "Failed to remove client from blacklist.";
    }
}

// Process Unblacklist Worker
if (isset($_POST['unblacklist_worker'])) {
    $worker_id = intval($_POST['worker_id']);
    
    $update_sql = "UPDATE workers SET is_blacklisted = 0, blacklist_reason = NULL, blacklist_date = NULL WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("i", $worker_id);
    
    if ($stmt->execute()) {
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'UNBLACKLIST_WORKER', ?, 'Removed from blacklist', NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("si", $admin_username, $worker_id);
        $log_stmt->execute();
        
        $success_message = "Worker removed from blacklist!";
    } else {
        $error_message = "Failed to remove worker from blacklist.";
    }
}

// Fetch all clients
$clients_sql = "
    SELECT 
        c.id, 
        c.username,
        c.full_name,
        c.contact_num,
        c.is_blacklisted,
        c.blacklist_reason,
        c.blacklist_date,
        COUNT(h.id) as total_hires
    FROM 
        clients c
    LEFT JOIN 
        hires h ON c.id = h.client_id
    GROUP BY 
        c.id
    ORDER BY 
        c.id DESC
";
$clients_result = $conn->query($clients_sql);

// Fetch all workers
$workers_sql = "
    SELECT 
        w.id, 
        w.username,
        w.first_name,
        w.middle_initial,
        w.last_name,
        w.contact_num,
        w.is_blacklisted,
        w.blacklist_reason,
        w.blacklist_date,
        COUNT(h.id) as total_jobs
    FROM 
        workers w
    LEFT JOIN 
        hires h ON w.id = h.worker_id
    GROUP BY 
        w.id
    ORDER BY 
        w.id DESC
";
$workers_result = $conn->query($workers_sql);

// Get statistics
$client_stats_sql = "SELECT COUNT(*) as total, SUM(is_blacklisted) as blacklisted FROM clients";
$client_stats = $conn->query($client_stats_sql)->fetch_assoc();

$worker_stats_sql = "SELECT COUNT(*) as total, SUM(is_blacklisted) as blacklisted FROM workers";
$worker_stats = $conn->query($worker_stats_sql)->fetch_assoc();

// Get recent admin actions
$activity_sql = "
    SELECT 
        admin_username,
        action_type,
        client_id,
        details,
        action_date
    FROM 
        admin_actions
    WHERE 
        action_type IN ('REMOVE_CLIENT', 'REMOVE_WORKER', 'BLACKLIST_CLIENT', 'BLACKLIST_WORKER', 'UNBLACKLIST_CLIENT', 'UNBLACKLIST_WORKER')
    ORDER BY 
        action_date DESC
    LIMIT 15
";
$activity_result = $conn->query($activity_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Admin Dashboard</title>
    <link rel="stylesheet" href="assets/css/admin_points_dashboard.css">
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

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }

        header {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            padding: 0;
            margin-bottom: 30px;
        }

        .header-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 30px;
        }

        .brand {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
        }

        .user-nav {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .welcome-message {
            font-weight: 500;
            color: #333;
        }

        nav {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .nav-links {
            display: flex;
            gap: 5px;
            padding: 0 30px;
        }

        .nav-links a {
            padding: 15px 20px;
            text-decoration: none;
            color: #666;
            font-weight: 500;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }

        .nav-links a:hover {
            color: var(--primary);
            background-color: rgba(44, 90, 160, 0.05);
        }

        .nav-links a.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background-color: rgba(44, 90, 160, 0.05);
        }

        h1 {
            font-size: 32px;
            margin-bottom: 30px;
            color: #333;
        }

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

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .card.full-width {
            grid-column: 1 / -1;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--medium-gray);
            background-color: var(--primary);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 20px;
            font-weight: 600;
            margin: 0;
        }

        .card-tools {
            display: flex;
            gap: 10px;
        }

        .card-body {
            padding: 25px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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

        .tabs {
            display: flex;
            gap: 5px;
            margin-bottom: 30px;
            background: white;
            border-radius: 12px;
            padding: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .tab {
            flex: 1;
            padding: 15px 20px;
            text-align: center;
            cursor: pointer;
            border-radius: 8px;
            font-weight: 600;
            color: #666;
            transition: all 0.3s;
        }

        .tab:hover {
            background-color: rgba(44, 90, 160, 0.05);
            color: var(--primary);
        }

        .tab.active {
            background-color: var(--primary);
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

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
            white-space: nowrap;
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid var(--medium-gray);
        }

        .table tbody tr:hover {
            background-color: var(--light-gray);
        }

        .table-striped tbody tr:nth-child(even) {
            background-color: rgba(0, 0, 0, 0.02);
        }

        .text-center {
            text-align: center;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-blacklisted {
            background-color: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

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
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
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

        .btn-warning {
            background-color: var(--warning);
            color: #212529;
        }

        .btn-warning:hover {
            background-color: #e0a800;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 193, 7, 0.3);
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

        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }

        .blacklist-info {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }

        .btn-print {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s;
            font-size: 14px;
        }

        .btn-print:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
        }

        .btn-print svg {
            width: 18px;
            height: 18px;
        }

        /* Hide printable area by default */
        #printableArea {
            display: none !important;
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

        /* Print Styles */
        @media print {
            body * {
                visibility: hidden;
            }

            #printableArea {
                display: block !important;
                visibility: visible !important;
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 20px;
            }

            #printableArea * {
                visibility: visible !important;
            }

            .no-print {
                display: none !important;
                visibility: hidden !important;
            }

            .print-header {
                text-align: center;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 3px solid #000;
            }

            .print-header h1 {
                margin: 0;
                font-size: 24px;
                font-weight: bold;
            }

            .print-header h2 {
                margin: 5px 0;
                font-size: 18px;
            }

            .print-header p {
                margin: 3px 0;
                font-size: 12px;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            thead {
                display: table-header-group;
            }

            .print-footer {
                margin-top: 30px;
                padding-top: 15px;
                border-top: 2px solid #000;
                font-size: 10px;
            }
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

            .header-inner,
            .nav-links {
                padding: 15px;
            }

            h1 {
                font-size: 24px;
            }

            .btn-print {
                width: 100%;
                justify-content: center;
                margin-bottom: 15px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .tabs {
                flex-direction: column;
            }

            .table {
                font-size: 13px;
            }

            .table th,
            .table td {
                padding: 8px;
            }

            .btn-sm {
                padding: 4px 8px;
                font-size: 12px;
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

            .action-buttons {
                flex-direction: column;
            }

            .action-buttons .btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 280px;
            }

            .card-body {
                padding: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .nav-links {
                flex-direction: column;
                gap: 0;
            }

            .nav-links a {
                border-bottom: 1px solid var(--medium-gray);
                border-left: 3px solid transparent;
            }

            .nav-links a.active {
                border-left-color: var(--primary);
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
            <li><a href="admin_user_management.php" class="active"><i class="fas fa-user-shield"></i> <span>User Management</span></a></li>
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
    
    <header class="no-print">
        <div class="container">
            <div class="header-inner">
                <a href="admin_dashboard.php" class="brand">PESO Admin</a>
                <div class="user-nav">
                    <div class="welcome-message">Admin: <?php echo $admin_username; ?></div>
                    <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
                </div>
            </div>
        </div>
    </header>
    
    <nav class="no-print">
        <div class="container">
            <div class="nav-links">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="admin_points_dashboard.php">Points Management</a>
                <a href="admin_points_requests.php">Points Request</a>
                <a href="admin_user_management.php" class="active">User Management</a>
            </div>
        </div>
    </nav>
    
    <main class="container">
        <h1 class="no-print">User Management Dashboard</h1>
        
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success no-print"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger no-print"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="dashboard-grid no-print">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Client Statistics</h2>
                </div>
                <div class="card-body">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <h3>Total Clients</h3>
                            <p class="stat-value"><?php echo $client_stats['total']; ?></p>
                        </div>
                        <div class="stat-item">
                            <h3>Blacklisted</h3>
                            <p class="stat-value" style="color: #dc3545;"><?php echo $client_stats['blacklisted'] ?? 0; ?></p>
                        </div>
                        <div class="stat-item">
                            <h3>Active</h3>
                            <p class="stat-value" style="color: #28a745;"><?php echo $client_stats['total'] - ($client_stats['blacklisted'] ?? 0); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Worker Statistics</h2>
                </div>
                <div class="card-body">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <h3>Total Workers</h3>
                            <p class="stat-value"><?php echo $worker_stats['total']; ?></p>
                        </div>
                        <div class="stat-item">
                            <h3>Blacklisted</h3>
                            <p class="stat-value" style="color: #dc3545;"><?php echo $worker_stats['blacklisted'] ?? 0; ?></p>
                        </div>
                        <div class="stat-item">
                            <h3>Active</h3>
                            <p class="stat-value" style="color: #28a745;"><?php echo $worker_stats['total'] - ($worker_stats['blacklisted'] ?? 0); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="tabs no-print">
            <div class="tab active" onclick="switchTab('clients')">Clients</div>
            <div class="tab" onclick="switchTab('workers')">Workers</div>
            <div class="tab" onclick="switchTab('activity')">Activity Log</div>
        </div>
        
        <div style="margin: 20px 0; text-align: right;" class="no-print">
            <button class="btn-print" onclick="printReport()">
                <svg fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a2 2 0 002 2h6a2 2 0 002-2v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a2 2 0 00-2-2H7a2 2 0 00-2 2zm8 0H7v3h6V4zm0 8H7v4h6v-4z" clip-rule="evenodd"/>
                </svg>
                Print Report
            </button>
        </div>
        
        <div id="clients-tab" class="tab-content active no-print">
            <div class="card full-width">
                <div class="card-header">
                    <h2 class="card-title">Client Management</h2>
                    <div class="card-tools">
                        <input type="text" id="clientSearch" class="form-control" placeholder="Search clients..." onkeyup="filterTable('clientSearch', 'clientsTable')">
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped" id="clientsTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Full Name</th>
                                    <th>Contact</th>
                                    <th>Status</th>
                                    <th>Total Hires</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($clients_result && $clients_result->num_rows > 0): ?>
                                    <?php 
                                    mysqli_data_seek($clients_result, 0);
                                    while ($client = $clients_result->fetch_assoc()): 
                                    ?>
                                        <tr>
                                            <td><?php echo $client['id']; ?></td>
                                            <td><?php echo htmlspecialchars($client['username']); ?></td>
                                            <td><?php echo htmlspecialchars($client['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($client['contact_num']); ?></td>
                                            <td>
                                                <?php if ($client['is_blacklisted']): ?>
                                                    <span class="status-badge status-blacklisted">BLACKLISTED</span>
                                                    <div class="blacklist-info">
                                                        <?php echo htmlspecialchars($client['blacklist_reason']); ?><br>
                                                        Date: <?php echo date('M d, Y', strtotime($client['blacklist_date'])); ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="status-badge status-active">ACTIVE</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $client['total_hires']; ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <?php if ($client['is_blacklisted']): ?>
                                                        <button class="btn btn-sm btn-success" 
                                                                onclick="unblacklistClient(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['username']); ?>')">
                                                            Unblacklist
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-warning" 
                                                                onclick="blacklistClient(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['username']); ?>')">
                                                            Blacklist
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-sm btn-danger" 
                                                            onclick="removeClient(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['username']); ?>')">
                                                        Remove
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No clients found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div id="workers-tab" class="tab-content no-print">
            <div class="card full-width">
                <div class="card-header">
                    <h2 class="card-title">Worker Management</h2>
                    <div class="card-tools">
                        <input type="text" id="workerSearch" class="form-control" placeholder="Search workers..." onkeyup="filterTable('workerSearch', 'workersTable')">
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped" id="workersTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>First Name</th>
                                    <th>M.I.</th>
                                    <th>Last Name</th>
                                    <th>Contact</th>
                                    <th>Status</th>
                                    <th>Total Jobs</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($workers_result && $workers_result->num_rows > 0): ?>
                                    <?php 
                                    mysqli_data_seek($workers_result, 0);
                                    while ($worker = $workers_result->fetch_assoc()): 
                                    ?>
                                        <tr>
                                            <td><?php echo $worker['id']; ?></td>
                                            <td><?php echo htmlspecialchars($worker['username']); ?></td>
                                            <td><?php echo htmlspecialchars($worker['first_name']); ?></td>
                                            <td><?php echo htmlspecialchars($worker['middle_initial']); ?></td>
                                            <td><?php echo htmlspecialchars($worker['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($worker['contact_num']); ?></td>
                                            <td>
                                                <?php if ($worker['is_blacklisted']): ?>
                                                    <span class="status-badge status-blacklisted">BLACKLISTED</span>
                                                    <div class="blacklist-info">
                                                        <?php echo htmlspecialchars($worker['blacklist_reason']); ?><br>
                                                        Date: <?php echo date('M d, Y', strtotime($worker['blacklist_date'])); ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="status-badge status-active">ACTIVE</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $worker['total_jobs']; ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <?php if ($worker['is_blacklisted']): ?>
                                                        <button class="btn btn-sm btn-success" 
                                                                onclick="unblacklistWorker(<?php echo $worker['id']; ?>, '<?php echo htmlspecialchars($worker['username']); ?>')">
                                                            Unblacklist
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-warning" 
                                                                onclick="blacklistWorker(<?php echo $worker['id']; ?>, '<?php echo htmlspecialchars($worker['username']); ?>')">
                                                            Blacklist
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-sm btn-danger" 
                                                            onclick="removeWorker(<?php echo $worker['id']; ?>, '<?php echo htmlspecialchars($worker['username']); ?>')">
                                                        Remove
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center">No workers found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div id="activity-tab" class="tab-content no-print">
            <div class="card full-width">
                <div class="card-header">
                    <h2 class="card-title">Recent Admin Actions</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Admin</th>
                                    <th>Action</th>
                                    <th>User ID</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($activity_result && $activity_result->num_rows > 0): ?>
                                    <?php while ($activity = $activity_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y H:i', strtotime($activity['action_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($activity['admin_username']); ?></td>
                                            <td>
                                                <?php
                                                $action_type = $activity['action_type'];
                                                $action_labels = [
                                                    'REMOVE_CLIENT' => 'Removed Client',
                                                    'REMOVE_WORKER' => 'Removed Worker',
                                                    'BLACKLIST_CLIENT' => 'Blacklisted Client',
                                                    'BLACKLIST_WORKER' => 'Blacklisted Worker',
                                                    'UNBLACKLIST_CLIENT' => 'Unblacklisted Client',
                                                    'UNBLACKLIST_WORKER' => 'Unblacklisted Worker'
                                                ];
                                                echo $action_labels[$action_type] ?? htmlspecialchars($action_type);
                                                ?>
                                            </td>
                                            <td><?php echo $activity['client_id']; ?></td>
                                            <td><?php echo htmlspecialchars($activity['details']); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center">No recent activity</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <div id="actionModal" class="modal no-print">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="card-title" id="modalTitle">Confirm Action</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="admin_user_management.php" id="actionForm">
                    <input type="hidden" id="userId" name="client_id">
                    <input type="hidden" id="workerId" name="worker_id">
                    <input type="hidden" id="actionType" name="action_type">
                    
                    <p id="modalMessage"></p>
                    
                    <div class="form-group" id="reasonGroup">
                        <label for="reason">Reason (required):</label>
                        <textarea id="reason" name="reason" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="action-buttons">
                        <button type="submit" class="btn btn-primary" id="confirmBtn">Confirm</button>
                        <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PRINTABLE AREA - Hidden by default, shown only when printing -->
    <div id="printableArea">
        <div class="print-header">
            <h1>Republic of the Philippines</h1>
            <h2>DEPARTMENT OF LABOR AND EMPLOYMENT</h2>
            <h2>Public Employment Service Office (PESO)</h2>
            <p>Los Baños, Laguna</p>
            <p style="margin-top: 15px; font-weight: bold; font-size: 16px;">BLACKLIST AND REMOVAL REPORT</p>
            <p>Generated on: <?php echo date('F d, Y h:i A'); ?></p>
            <p>Prepared by: <?php echo htmlspecialchars($admin_username); ?></p>
        </div>
        
        <div style="margin-bottom: 30px; text-align: justify; line-height: 1.6; padding: 20px; border: 2px solid #000;">
            <p style="margin-bottom: 10px;">
                A <strong>blacklist and removal report</strong> is a formal document prepared by the administrator of PESO Los Baños Laguna to record the removal of users who have violated the system's rules and regulations. This report covers both clients and workers who have committed actions such as dishonesty, repeated cancellations, disrespectful conduct, or fraudulent use of the system. Once a user is blacklisted, their account is permanently disabled, and they lose all access to PESO Los Baños Laguna services.
            </p>
            <p style="margin-bottom: 10px;">
                The purpose of this report is to maintain a safe, fair, and trustworthy environment for all system users. Each case is reviewed carefully before action is taken to ensure that decisions are based on valid evidence and proper evaluation. The admin is responsible for documenting every detail, including the reason for blacklisting, date of action, and type of account involved.
            </p>
            <p style="margin-bottom: 0;">
                Through this process, PESO Los Baños Laguna continues to uphold its commitment to ethical service and community integrity. By removing users who violate policies, the system protects responsible clients and workers, ensuring that opportunities remain open to those who follow the proper standards of professionalism and respect.
            </p>
        </div>
        
        <div style="margin-bottom: 30px;">
            <h3 style="border-bottom: 2px solid #000; padding-bottom: 5px;">BLACKLISTED CLIENTS SUMMARY</h3>
            <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
                <tr>
                    <td style="padding: 5px; border: 1px solid #000; font-weight: bold;">Total Blacklisted Clients:</td>
                    <td style="padding: 5px; border: 1px solid #000;"><?php echo $client_stats['blacklisted'] ?? 0; ?></td>
                </tr>
            </table>
        </div>
        
        <div style="margin-bottom: 30px;">
            <h3 style="border-bottom: 2px solid #000; padding-bottom: 5px;">BLACKLISTED CLIENTS LIST</h3>
            <table style="width: 100%; margin-top: 10px; border-collapse: collapse; font-size: 11px;">
                <thead>
                    <tr style="background-color: #f0f0f0;">
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">ID</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Username</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Full Name</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Contact</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Blacklist Reason</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Date Blacklisted</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Total Hires</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($clients_result, 0);
                    $hasBlacklistedClients = false;
                    while ($client = $clients_result->fetch_assoc()): 
                        if ($client['is_blacklisted']):
                            $hasBlacklistedClients = true;
                    ?>
                        <tr>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo $client['id']; ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($client['username']); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($client['full_name']); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($client['contact_num']); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($client['blacklist_reason']); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo date('M d, Y', strtotime($client['blacklist_date'])); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo $client['total_hires']; ?></td>
                        </tr>
                    <?php 
                        endif;
                    endwhile; 
                    if (!$hasBlacklistedClients):
                    ?>
                        <tr>
                            <td colspan="7" style="padding: 10px; border: 1px solid #000; text-align: center;">No blacklisted clients found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-bottom: 30px; page-break-before: always;">
            <h3 style="border-bottom: 2px solid #000; padding-bottom: 5px;">BLACKLISTED WORKERS SUMMARY</h3>
            <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
                <tr>
                    <td style="padding: 5px; border: 1px solid #000; font-weight: bold;">Total Blacklisted Workers:</td>
                    <td style="padding: 5px; border: 1px solid #000;"><?php echo $worker_stats['blacklisted'] ?? 0; ?></td>
                </tr>
            </table>
        </div>
        
        <div style="margin-bottom: 30px;">
            <h3 style="border-bottom: 2px solid #000; padding-bottom: 5px;">BLACKLISTED WORKERS LIST</h3>
            <table style="width: 100%; margin-top: 10px; border-collapse: collapse; font-size: 11px;">
                <thead>
                    <tr style="background-color: #f0f0f0;">
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">ID</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Username</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Name</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Contact</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Blacklist Reason</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Date Blacklisted</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Total Jobs</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($workers_result, 0);
                    $hasBlacklistedWorkers = false;
                    while ($worker = $workers_result->fetch_assoc()): 
                        if ($worker['is_blacklisted']):
                            $hasBlacklistedWorkers = true;
                    ?>
                        <tr>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo $worker['id']; ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($worker['username']); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;">
                                <?php echo htmlspecialchars($worker['first_name'] . ' ' . $worker['middle_initial'] . ' ' . $worker['last_name']); ?>
                            </td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($worker['contact_num']); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($worker['blacklist_reason']); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo date('M d, Y', strtotime($worker['blacklist_date'])); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo $worker['total_jobs']; ?></td>
                        </tr>
                    <?php 
                        endif;
                    endwhile;
                    if (!$hasBlacklistedWorkers):
                    ?>
                        <tr>
                            <td colspan="7" style="padding: 10px; border: 1px solid #000; text-align: center;">No blacklisted workers found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-bottom: 30px; page-break-before: always;">
            <h3 style="border-bottom: 2px solid #000; padding-bottom: 5px;">RECENT REMOVAL ACTIONS</h3>
            <table style="width: 100%; margin-top: 10px; border-collapse: collapse; font-size: 11px;">
                <thead>
                    <tr style="background-color: #f0f0f0;">
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Date</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Admin</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Action Type</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">User ID</th>
                        <th style="padding: 8px; border: 1px solid #000; text-align: left;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($activity_result, 0);
                    $hasActivity = false;
                    while ($activity = $activity_result->fetch_assoc()): 
                        $hasActivity = true;
                    ?>
                        <tr>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo date('M d, Y H:i', strtotime($activity['action_date'])); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($activity['admin_username']); ?></td>
                            <td style="padding: 6px; border: 1px solid #000;">
                                <?php
                                $action_type = $activity['action_type'];
                                $action_labels = [
                                    'REMOVE_CLIENT' => 'Removed Client',
                                    'REMOVE_WORKER' => 'Removed Worker',
                                    'BLACKLIST_CLIENT' => 'Blacklisted Client',
                                    'BLACKLIST_WORKER' => 'Blacklisted Worker',
                                    'UNBLACKLIST_CLIENT' => 'Unblacklisted Client',
                                    'UNBLACKLIST_WORKER' => 'Unblacklisted Worker'
                                ];
                                echo $action_labels[$action_type] ?? htmlspecialchars($action_type);
                                ?>
                            </td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo $activity['client_id']; ?></td>
                            <td style="padding: 6px; border: 1px solid #000;"><?php echo htmlspecialchars($activity['details']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if (!$hasActivity): ?>
                        <tr>
                            <td colspan="5" style="padding: 10px; border: 1px solid #000; text-align: center;">No recent removal actions found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="print-footer">
            <p style="text-align: center; margin-top: 50px;">
                <strong>This is a computer-generated report from PESO Los Baños, Laguna</strong><br>
                Generated on <?php echo date('F d, Y \a\t h:i A'); ?><br>
                Public Employment Service Office | Los Baños, Laguna<br>
                For inquiries, please contact PESO Los Baños Office
            </p>
            <p style="text-align: center; margin-top: 20px; font-size: 10px;">
                <em>This report is confidential and intended for administrative use only.</em>
            </p>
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
        // PRINT FUNCTIONALITY
        // ================================================
        
        function printReport() {
            var printArea = document.getElementById('printableArea');
            printArea.style.display = 'block';
            
            setTimeout(function() {
                window.print();
                setTimeout(function() {
                    printArea.style.display = 'none';
                }, 100);
            }, 250);
        }
        
        // ================================================
        // TAB SWITCHING
        // ================================================
        
        function switchTab(tabName) {
            var tabContents = document.getElementsByClassName('tab-content');
            for (var i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }
            
            var tabs = document.getElementsByClassName('tab');
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove('active');
            }
            
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }
        
        // ================================================
        // TABLE FILTERING
        // ================================================
        
        function filterTable(inputId, tableId) {
            var input = document.getElementById(inputId);
            var filter = input.value.toUpperCase();
            var table = document.getElementById(tableId);
            var tr = table.getElementsByTagName('tr');
            
            for (var i = 1; i < tr.length; i++) {
                var found = false;
                var td = tr[i].getElementsByTagName('td');
                
                for (var j = 0; j < td.length; j++) {
                    if (td[j]) {
                        var txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                }
                
                tr[i].style.display = found ? '' : 'none';
            }
        }
        
        // ================================================
        // MODAL FUNCTIONS
        // ================================================
        
        function removeClient(clientId, username) {
            document.getElementById('modalTitle').textContent = 'Remove Client';
            document.getElementById('modalMessage').textContent = 'Are you sure you want to permanently remove client "' + username + '"? This action cannot be undone.';
            document.getElementById('userId').value = clientId;
            document.getElementById('workerId').value = '';
            document.getElementById('actionType').name = 'remove_client';
            document.getElementById('reasonGroup').style.display = 'block';
            document.getElementById('reason').required = true;
            document.getElementById('actionModal').style.display = 'block';
        }
        
        function removeWorker(workerId, username) {
            document.getElementById('modalTitle').textContent = 'Remove Worker';
            document.getElementById('modalMessage').textContent = 'Are you sure you want to permanently remove worker "' + username + '"? This action cannot be undone.';
            document.getElementById('userId').value = '';
            document.getElementById('workerId').value = workerId;
            document.getElementById('actionType').name = 'remove_worker';
            document.getElementById('reasonGroup').style.display = 'block';
            document.getElementById('reason').required = true;
            document.getElementById('actionModal').style.display = 'block';
        }
        
        function blacklistClient(clientId, username) {
            document.getElementById('modalTitle').textContent = 'Blacklist Client';
            document.getElementById('modalMessage').textContent = 'Are you sure you want to blacklist client "' + username + '"?';
            document.getElementById('userId').value = clientId;
            document.getElementById('workerId').value = '';
            document.getElementById('actionType').name = 'blacklist_client';
            document.getElementById('reasonGroup').style.display = 'block';
            document.getElementById('reason').required = true;
            document.getElementById('actionModal').style.display = 'block';
        }
        
        function blacklistWorker(workerId, username) {
            document.getElementById('modalTitle').textContent = 'Blacklist Worker';
            document.getElementById('modalMessage').textContent = 'Are you sure you want to blacklist worker "' + username + '"?';
            document.getElementById('userId').value = '';
            document.getElementById('workerId').value = workerId;
            document.getElementById('actionType').name = 'blacklist_worker';
            document.getElementById('reasonGroup').style.display = 'block';
            document.getElementById('reason').required = true;
            document.getElementById('actionModal').style.display = 'block';
        }
        
        function unblacklistClient(clientId, username) {
            document.getElementById('modalTitle').textContent = 'Remove from Blacklist';
            document.getElementById('modalMessage').textContent = 'Are you sure you want to remove client "' + username + '" from the blacklist?';
            document.getElementById('userId').value = clientId;
            document.getElementById('workerId').value = '';
            document.getElementById('actionType').name = 'unblacklist_client';
            document.getElementById('reasonGroup').style.display = 'none';
            document.getElementById('reason').required = false;
            document.getElementById('actionModal').style.display = 'block';
        }
        
        function unblacklistWorker(workerId, username) {
            document.getElementById('modalTitle').textContent = 'Remove from Blacklist';
            document.getElementById('modalMessage').textContent = 'Are you sure you want to remove worker "' + username + '" from the blacklist?';
            document.getElementById('userId').value = '';
            document.getElementById('workerId').value = workerId;
            document.getElementById('actionType').name = 'unblacklist_worker';
            document.getElementById('reasonGroup').style.display = 'none';
            document.getElementById('reason').required = false;
            document.getElementById('actionModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('actionModal').style.display = 'none';
            document.getElementById('reason').value = '';
        }
        
        window.onclick = function(event) {
            var modal = document.getElementById('actionModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
<?php
session_start();
include('db.php'); // Include your database connection

// Allow access if either client or worker is logged in
if (!isset($_SESSION['client_username']) && !isset($_SESSION['worker_username'])) {
    header("Location: login_client.php"); // Or a shared login page
    exit();
}

// Identify who is logged in
$user_type = '';
$user_id = 0;
$current_points = 0;

if (isset($_SESSION['client_username'])) {
    $user_type = 'client';
    $username = htmlspecialchars($_SESSION['client_username']);

    $sql = "SELECT id, points FROM clients WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $user_id = $user['id'];
    $current_points = $user['points'];
} elseif (isset($_SESSION['worker_username'])) {
    $user_type = 'worker';
    $username = htmlspecialchars($_SESSION['worker_username']);

    $sql = "SELECT id, points FROM workers WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $user_id = $user['id'];
    $current_points = $user['points'];
}

// Define available point packages
$point_packages = [
    [
        'id' => 1,
        'name' => 'Basic Package',
        'points' => 50,
        'price' => 10.00,
        'currency' => 'PHP'
    ],
    [
        'id' => 2,
        'name' => 'Standard Package',
        'points' => 100,
        'price' => 20.00,
        'currency' => 'PHP'
    ]
];

// Check if point_requests table has necessary columns (user_id, user_type)
$column_check = $conn->query("SHOW COLUMNS FROM point_requests LIKE 'user_id'");
if ($column_check->num_rows == 0) {
    // Add user_id and user_type columns
    $conn->query("ALTER TABLE point_requests ADD COLUMN user_id INT AFTER id");
    $conn->query("ALTER TABLE point_requests ADD COLUMN user_type ENUM('client', 'worker') NOT NULL AFTER user_id");
    $conn->query("UPDATE point_requests SET user_type = 'client', user_id = client_id");
    $conn->query("ALTER TABLE point_requests DROP COLUMN client_id");
}

// Process point purchase request
if (isset($_POST['request_points'])) {
    $package_id = intval($_POST['package_id']);

    // Find the selected package
    $selected_package = null;
    foreach ($point_packages as $package) {
        if ($package['id'] == $package_id) {
            $selected_package = $package;
            break;
        }
    }

    if ($selected_package) {
        // Handle file upload
        $target_dir = "uploads/payment_proofs/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES["payment_proof"]["name"], PATHINFO_EXTENSION));
        $new_filename = "payment_" . $user_type . "_" . $user_id . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;

        $check = getimagesize($_FILES["payment_proof"]["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($_FILES["payment_proof"]["tmp_name"], $target_file)) {
                // Save to DB
                $request_sql = "INSERT INTO point_requests 
                                (user_id, user_type, package_name, points_requested, amount_paid, payment_proof, status, request_date)
                                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
                $request_stmt = $conn->prepare($request_sql);
                $request_stmt->bind_param("issids", 
                    $user_id, 
                    $user_type,
                    $selected_package['name'], 
                    $selected_package['points'], 
                    $selected_package['price'],
                    $new_filename
                );

                if ($request_stmt->execute()) {
                    // Send notification
                    $message = "Your request for " . $selected_package['points'] . " points has been submitted and is awaiting admin approval.";

                    if ($user_type == 'client') {
                        $notify_sql = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
                    } else {
                        $notify_sql = "INSERT INTO notification_worker (worker_id, message, created_at) VALUES (?, ?, NOW())";
                    }

                    $notify_stmt = $conn->prepare($notify_sql);
                    $notify_stmt->bind_param("is", $user_id, $message);
                    $notify_stmt->execute();

                    $_SESSION['success_message'] = "Point request submitted successfully and is pending approval.";
                    header("Location: buy_points.php");
                    exit();
                } else {
                    $_SESSION['error_message'] = "Database error. Try again.";
                }
            } else {
                $_SESSION['error_message'] = "Failed to upload the payment proof.";
            }
        } else {
            $_SESSION['error_message'] = "Invalid image file.";
        }
    } else {
        $_SESSION['error_message'] = "Invalid package selected.";
    }
}

// Fetch point requests
$requests_sql = "SELECT id, package_name, points_requested, amount_paid, status, request_date, processed_date 
                 FROM point_requests 
                 WHERE user_id = ? AND user_type = ? 
                 ORDER BY request_date DESC";
$requests_stmt = $conn->prepare($requests_sql);
$requests_stmt->bind_param("is", $user_id, $user_type);
$requests_stmt->execute();
$requests_result = $requests_stmt->get_result();

// Fetch completed transactions
$transactions_sql = "SELECT package_name, points_requested AS points_added, amount_paid, processed_date AS transaction_date 
                     FROM point_requests 
                     WHERE user_id = ? AND user_type = ? AND status = 'approved' 
                     ORDER BY processed_date DESC 
                     LIMIT 10";
$transactions_stmt = $conn->prepare($transactions_sql);
$transactions_stmt->bind_param("is", $user_id, $user_type);
$transactions_stmt->execute();
$transactions_result = $transactions_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy Points - Marketplace</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/buy_points.css">
    <style>
        /* Reset and base styles to prevent horizontal scroll */
        * {
            box-sizing: border-box;
        }

        html {
            overflow-x: hidden;
            width: 100%;
        }

        body {
            padding-top: 180px !important;
            margin: 0 !important;
            overflow-x: hidden;
            width: 100%;
            max-width: 100vw;
        }

        @media (min-width: 768px) {
            body {
                padding-top: 220px !important;
            }
        }

        @media (min-width: 992px) {
            body {
                padding-top: 180px !important;
            }
        }

        @media (min-width: 1200px) {
            body {
                padding-top: 150px !important;
            }
        }

        /* Navigation Bar - Fixed and Following on Scroll */
        nav {
            background-color: #ffffff;
            border-bottom: 2px solid #e5e7eb;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            width: 100%;
        }

        nav .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .nav-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .nav-logo {
            flex-shrink: 0;
        }

        .nav-logo a {
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .nav-logo img {
            height: 90px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            transition: transform 0.2s ease;
        }

        .nav-logo img:hover {
            transform: scale(1.05);
        }

        .nav-links {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            flex-wrap: wrap;
            flex: 1;
        }

        .nav-links a {
            padding: 16px 24px;
            color: #6b7280;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .nav-links a:hover {
            color: #3b82f6;
            background-color: #f9fafb;
        }

        .nav-links a.active {
            color: #3b82f6;
            border-bottom-color: #3b82f6;
            background-color: transparent;
        }

        /* Fix header and main content */
        header {
            margin-left: 0;
            max-width: 100%;
            overflow-x: hidden;
        }

        header .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        main {
            margin-left: 0;
            padding-top: 20px;
            max-width: 100%;
            overflow-x: hidden;
        }

        main .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Fix dashboard grid to prevent overflow */
        .dashboard-grid {
            max-width: 100%;
            overflow-x: hidden;
        }

        .main-content,
        .sidebar-right {
            max-width: 100%;
            overflow-x: hidden;
        }

        /* Fix cards and tables */
        .card {
            max-width: 100%;
            overflow-x: hidden;
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            min-width: 600px;
        }

        /* Fix package cards */
        .packages-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            max-width: 100%;
        }

        .package-card {
            max-width: 100%;
        }

        /* Fix forms and inputs */
        .form-control,
        textarea,
        input,
        select {
            max-width: 100%;
            box-sizing: border-box;
        }

        /* Fix alerts */
        .alert {
            max-width: 100%;
            word-wrap: break-word;
        }

        /* Responsive design */
        @media (max-width: 992px) {
            .nav-logo img {
                height: 70px;
            }

            .nav-links a {
                padding: 14px 18px;
                font-size: 13px;
            }

            main .container,
            header .container {
                padding: 0 15px;
            }
        }

        @media (max-width: 768px) {
            nav .container {
                padding: 0 10px;
            }

            .nav-wrapper {
                flex-direction: column;
                gap: 10px;
                padding: 10px 0;
            }

            .nav-logo img {
                height: 100px;
            }
            
            .nav-links {
                gap: 0;
                width: 100%;
            }
            
            .nav-links a {
                padding: 12px 12px;
                font-size: 12px;
            }

            main .container,
            header .container {
                padding: 0 10px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .header-inner {
                flex-direction: column;
                gap: 10px;
            }

            .user-nav {
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
            }
        }

        @media (max-width: 576px) {
            .nav-logo img {
                height: 90px;
            }

            .nav-links {
                justify-content: space-around;
            }
            
            .nav-links a {
                padding: 10px 8px;
                font-size: 11px;
                flex: 1;
                text-align: center;
            }

            main .container,
            header .container {
                padding: 0 8px;
            }

            .packages-container {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 12px;
            }

            .welcome-message,
            .points-display {
                font-size: 12px;
            }
        }

        @media (max-width: 400px) {
            .nav-logo img {
                height: 80px;
            }

            .nav-links a {
                padding: 8px 6px;
                font-size: 10px;
            }

            main .container,
            header .container {
                padding: 0 5px;
            }
        }

        /* Additional fixes for specific elements */
        .payment-instructions {
            max-width: 100%;
            overflow-x: hidden;
        }

        .card-body {
            max-width: 100%;
            overflow-x: hidden;
        }

        footer {
            max-width: 100%;
            overflow-x: hidden;
        }

        footer .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Ensure tables are responsive */
        @media (max-width: 768px) {
            .table-responsive {
                margin: 0 -10px;
                padding: 0 10px;
            }

            table th,
            table td {
                padding: 8px 4px;
                font-size: 11px;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav>
        <div class="container">
            <div class="nav-wrapper">
                <div class="nav-logo">
                    <a href="<?php echo (isset($_SESSION['client_username'])) ? 'client_home.php' : 'worker_home.php'; ?>">
                        <img src="uploads/peso-1.png" alt="PESO Logo">
                    </a>
                </div>
                <div class="nav-links">
                    <?php if (isset($_SESSION['client_username'])): ?>
                        <!-- Client Navigation -->
                        <a href="client_home.php">Dashboard</a>
                        <a href="view_services.php">View Services</a>
                        <a href="client_profile.php">My Profile</a>
                        <a href="edit_client_profile.php">Edit Profile</a>
                        <a href="buy_points.php" class="active">Buy Points</a>
                        <a href="chat_worker.php">Messages</a>
                    <?php elseif (isset($_SESSION['worker_username'])): ?>
                        <!-- Worker Navigation -->
                        <a href="worker_home.php">Dashboard</a>
                        <a href="view_recommendations.php">Job & Training</a>
                        <a href="view_clients.php">View Clients</a>
                        <a href="worker_profile.php">My Profile</a>
                        <a href="edit_worker_profile.php">Edit Profile</a>
                        <a href="buy_points.php" class="active">Buy Points</a>
                        <a href="manage_hires.php">Manage Hires</a>
                        <a href="chat_client.php">Messages</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <header>
        <div class="container">
            <div class="header-inner">
                <div class="user-nav">
                    <a href="<?php echo (isset($_SESSION['client_username'])) ? 'client_home.php' : 'worker_home.php'; ?>" class="btn btn-sm btn-outline">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    
                    <div class="welcome-message">
                        Welcome, 
                        <?php 
                        if (isset($_SESSION['client_username'])) {
                            echo htmlspecialchars($_SESSION['client_username']);
                        } elseif (isset($_SESSION['worker_username'])) {
                            echo htmlspecialchars($_SESSION['worker_username']);
                        } else {
                            echo "Guest";
                        }
                        ?>
                    </div>
                    
                    <div class="points-display">
                        <i class="fas fa-coins"></i> Current Points: <strong><?php echo $current_points; ?></strong>
                    </div>
                    
                    <a href="logout.php" class="btn btn-sm btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </header>
    
    <main>
        <div class="container">
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php 
                        echo $_SESSION['success_message']; 
                        unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php 
                        echo $_SESSION['error_message']; 
                        unset($_SESSION['error_message']);
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="dashboard-grid">
                <div class="main-content">
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title"><i class="fas fa-shopping-cart"></i> Purchase Points</h2>
                        </div>
                        <div class="card-body">
                            <div class="payment-instructions">
                                <h3><i class="fas fa-info-circle"></i> How to Purchase Points:</h3>
                                <ol>
                                    <li>Choose a point package below</li>
                                    <li>Send the payment to: <strong>GCash: 000000000</strong></li>
                                    <li>Take a screenshot of your payment confirmation</li>
                                    <li>Upload the screenshot below and submit your request</li>
                                    <li>Wait for admin approval (usually within 24 hours)</li>
                                </ol>
                            </div>
                            
                            <div class="packages-container">
                                <?php foreach ($point_packages as $package): ?>
                                    <div class="package-card">
                                        <h3><?php echo $package['name']; ?></h3>
                                        <div class="package-points"><?php echo $package['points']; ?> Points</div>
                                        <div class="package-price">₱<?php echo number_format($package['price'], 2); ?></div>
                                        
                                        <form method="POST" action="buy_points.php" enctype="multipart/form-data">
                                            <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>">
                                            
                                            <div class="form-group">
                                                <label for="payment_proof_<?php echo $package['id']; ?>">
                                                    <i class="fas fa-upload"></i> Upload Payment Proof:
                                                </label>
                                                <input type="file" name="payment_proof" id="payment_proof_<?php echo $package['id']; ?>" required accept="image/*">
                                            </div>
                                            
                                            <button type="submit" name="request_points" class="btn btn-primary">
                                                <i class="fas fa-check-circle"></i> Submit Request
                                            </button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title"><i class="fas fa-clock"></i> Pending Requests</h2>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Package</th>
                                            <th>Points</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $has_pending = false;
                                        if ($requests_result->num_rows > 0):
                                            while ($request = $requests_result->fetch_assoc()):
                                                if ($request['status'] == 'pending'):
                                                    $has_pending = true;
                                        ?>
                                            <tr>
                                                <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                                                <td><?php echo $request['package_name']; ?></td>
                                                <td><?php echo $request['points_requested']; ?></td>
                                                <td>₱<?php echo number_format($request['amount_paid'], 2); ?></td>
                                                <td><span class="status-badge pending"><i class="fas fa-hourglass-half"></i> Pending</span></td>
                                            </tr>
                                        <?php 
                                                endif;
                                            endwhile;
                                        endif;
                                        
                                        if (!$has_pending):
                                        ?>
                                            <tr>
                                                <td colspan="5" style="text-align: center; padding: 20px;">No pending requests.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title"><i class="fas fa-history"></i> Request History</h2>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Package</th>
                                            <th>Points</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $has_history = false;
                                        if ($requests_result->num_rows > 0):
                                            $requests_result->data_seek(0);
                                            
                                            while ($request = $requests_result->fetch_assoc()):
                                                if ($request['status'] != 'pending'):
                                                    $has_history = true;
                                                    $status_class = ($request['status'] == 'approved') ? 'success' : 'danger';
                                                    $status_icon = ($request['status'] == 'approved') ? 'fas fa-check-circle' : 'fas fa-times-circle';
                                        ?>
                                            <tr>
                                                <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                                                <td><?php echo $request['package_name']; ?></td>
                                                <td><?php echo $request['points_requested']; ?></td>
                                                <td>₱<?php echo number_format($request['amount_paid'], 2); ?></td>
                                                <td>
                                                    <span class="status-badge <?php echo $status_class; ?>">
                                                        <i class="<?php echo $status_icon; ?>"></i> <?php echo ucfirst($request['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php 
                                                endif;
                                            endwhile;
                                        endif;
                                        
                                        if (!$has_history):
                                        ?>
                                            <tr>
                                                <td colspan="5" style="text-align: center; padding: 20px;">No request history available.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="sidebar-right">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-info-circle"></i> Points Information</h3>
                        </div>
                        <div class="card-body">
                            <p><strong>How Points Work:</strong></p>
                            <ul>
                                <li><strong>Clients:</strong> Posting a job offer costs 20 points</li>
                                <li><strong>Workers:</strong> Accepting a job offer costs 20 points</li>
                            </ul>
                            <p>Purchase points to continue using our platform services.</p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-wallet"></i> Your Balance</h3>
                        </div>
                        <div class="card-body">
                            <div style="text-align: center; padding: 20px;">
                                <div style="font-size: 48px; color: #3b82f6; margin-bottom: 10px;">
                                    <i class="fas fa-coins"></i>
                                </div>
                                <div style="font-size: 36px; font-weight: bold; color: #1e293b;">
                                    <?php echo $current_points; ?>
                                </div>
                                <div style="color: #64748b; margin-top: 5px;">
                                    Available Points
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Worker Marketplace. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
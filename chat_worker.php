<?php
session_start();
include('db.php');

// Ensure client is logged in 
if (!isset($_SESSION['client_username'])) {
    echo "<script>alert('Please log in first as a client.'); window.location='login_client.php';</script>";
    exit();
}

// Display workers for client to chat with - INCLUDE ID
$sql = "SELECT id, username, first_name FROM workers";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message a Worker</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/chat_worker.css">

    <style>
        /* Override body styles for navigation layout */
        body {
            padding: 0 !important;
            margin: 0 !important;
        }

        /* Navigation Bar - Centered and Responsive with Logo */
        nav {
            background-color: #ffffff;
            border-bottom: 2px solid #e5e7eb;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        nav .nav-container {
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

        /* Adjust container for navigation */
        .container {
            margin-top: 20px;
        }

        /* Responsive design */
        @media (max-width: 992px) {
            .nav-logo img {
                height: 50px;
            }

            .nav-links a {
                padding: 14px 18px;
                font-size: 13px;
            }
        }

        @media (max-width: 768px) {
            nav .nav-container {
                padding: 0 10px;
            }

            .nav-wrapper {
                flex-direction: column;
                gap: 10px;
                padding: 10px 0;
            }

            .nav-logo img {
                height: 45px;
            }
            
            .nav-links {
                width: 100%;
            }
            
            .nav-links a {
                padding: 12px 12px;
                font-size: 12px;
            }
        }

        @media (max-width: 576px) {
            .nav-logo img {
                height: 40px;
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
        }

        @media (max-width: 400px) {
            .nav-logo img {
                height: 35px;
            }

            .nav-links a {
                padding: 8px 6px;
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav>
        <div class="nav-container">
            <div class="nav-wrapper">
                <div class="nav-logo">
                    <a href="client_home.php">
                        <img src="uploads/peso-1.png" alt="WorkerConnect Logo">
                    </a>
                </div>
                <div class="nav-links">
                    <a href="client_home.php">Dashboard</a>
                    <a href="view_services.php">View Services</a>
                    <a href="client_profile.php">My Profile</a>
                    <a href="edit_client_profile.php">Edit Profile</a>
                    <a href="buy_points.php">Buy Points</a>
                    <a href="chat_worker.php" class="active">Messages</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h2><i class="fas fa-comments"></i> Message a Worker</h2>
        </div>

        <div class="user-logged-in">
            <span>Logged in as: <strong><?php echo htmlspecialchars($_SESSION['client_username']); ?></strong></span>
            <a href="logout.php" style="color: white; text-decoration: none;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="worker-list">
            <?php if ($result->num_rows > 0): ?>
                <ul>
                    <?php while ($worker = $result->fetch_assoc()): ?>
                        <li class="worker-card">
                            <!-- FIXED: Using ID instead of username -->
                            <a href="chat_box.php?receiver=<?php echo $worker['id']; ?>" class="worker-link">
                                <div class="worker-avatar">
                                    <?php echo strtoupper(substr($worker['first_name'], 0, 1)); ?>
                                </div>
                                <div class="worker-info">
                                    <div class="worker-name"><?php echo htmlspecialchars($worker['first_name']); ?></div>
                                    <div class="start-chat">Start conversation</div>
                                </div>
                                <div class="arrow-icon">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <div class="no-workers">
                    <i class="fas fa-user-slash" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                    <p>No workers found in the system.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Back to Home Button -->
        <div style="text-align: center;">
            <a href="client_home.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>

        <div class="footer">
            <p>Select a worker from the list above to start a conversation</p>
        </div>
    </div>
</body>
</html>
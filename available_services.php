<?php
session_start();
include('db.php'); 

if (!isset($_SESSION['client_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_client.php';</script>";
    exit();
}

// Search functionality
$search = "";
if (isset($_GET['search'])) {
    $search = htmlspecialchars($_GET['search']);
    $sql = "SELECT * FROM workers WHERE first_name LIKE ? OR skills LIKE ?";
    $stmt = $conn->prepare($sql);
    $search_param = "%$search%";
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $sql = "SELECT * FROM workers";
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recommended Services</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/available_services.css">
    
    <style>
        /* Override body styles for navigation layout */
        body {
            padding: 0 !important;
            margin: 0 !important;
            min-height: 100vh;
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

        /* Adjust container spacing */
        .container {
            margin-top: 2rem;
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
                gap: 0;
                width: 100%;
            }
            
            .nav-links a {
                padding: 12px 12px;
                font-size: 12px;
            }

            .container {
                margin-top: 1rem;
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
                    <a href="view_services.php" class="active">View Services</a>
                    <a href="client_profile.php">My Profile</a>
                    <a href="edit_client_profile.php">Edit Profile</a>
                    <a href="buy_points.php">Buy Points</a>
                    <a href="chat_worker.php">Messages</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Recommended Services</h1>
        </div>

        <div class="search-container">
            <div class="search-bar">
                <form method="GET" action="">
                    <input type="text" name="search" placeholder="Search by worker name or skills..." value="<?php echo $search; ?>" class="search-input">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                        Search
                    </button>
                </form>
            </div>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <h2 class="section-title">
                <?php echo !empty($search) ? "Search Results for \"<span class=\"keyword\">{$search}</span>\"" : "Top Recommended Service Providers"; ?>
            </h2>
            
            <div class="services-grid">
                <?php while ($worker = $result->fetch_assoc()): ?>
                    <div class="service-card">
                        <div class="service-header">
                            <div class="service-avatar">
                                <i class="fas fa-user-circle"></i> <!-- Placeholder icon instead of profile picture -->
                            </div>
                            <div class="service-title">
                                <h3 class="service-name"><?php echo htmlspecialchars($worker['first_name']); ?></h3>
                                <span class="service-badge"><?php echo htmlspecialchars($worker['skills']); ?></span>
                            </div>
                        </div>
                        
                        <div class="service-body">
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-briefcase"></i></span>
                                <div class="detail-content">
                                    <div class="detail-label">Primary Skills</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($worker['skills']); ?></div>
                                </div>
                            </div>
                            
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-tools"></i></span>
                                <div class="detail-content">
                                    <div class="detail-label">Other Skills</div>
                                    <div class="detail-value">
                                        <?php echo !empty($worker['other_skills']) 
                                            ? htmlspecialchars($worker['other_skills']) 
                                            : "<span class='text-muted'>No other skills listed</span>"; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-map-marker-alt"></i></span>
                                <div class="detail-content">
                                    <div class="detail-label">Location</div>
                                    <div class="detail-value">
                                        <?php echo !empty($worker['begy']) 
                                            ? htmlspecialchars($worker['begy']) 
                                            : "<span class='text-muted'>Location not specified</span>"; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-phone"></i></span>
                                <div class="detail-content">
                                    <div class="detail-label">Contact Number</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($worker['contact_num']); ?></div>
                                </div>
                            </div>
                            
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-tag"></i></span>
                                <div class="detail-content">
                                    <div class="detail-label">Service Fee</div>
                                    <div class="detail-value price-highlight">₱<?php echo number_format($worker['service_fee'], 2); ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="service-footer">
                         
                            <a href="view_worker_profile.php?worker_id=<?php echo $worker['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-user btn-icon"></i> View Profile
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

        <?php else: ?>
            <div class="no-results">
                <div class="no-results-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h3 class="no-results-title">No results found</h3>
                <p class="no-results-text">
                    We couldn't find any service providers matching 
                    "<strong><?php echo $search; ?></strong>".
                    Try different keywords or browse all available services.
                </p>
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-primary">
                    <i class="fas fa-redo btn-icon"></i> Show All Services
                </a>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 2rem; margin-bottom: 2rem;">
            <a href="client_home.php" class="back-button">
                <i class="fas fa-arrow-left back-button-icon"></i> Back to Home
            </a>
        </div>
    </div>
</body>
</html>

<?php $conn->close(); ?>
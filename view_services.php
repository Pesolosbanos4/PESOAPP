<?php
session_start();
include('db.php'); 

if (!isset($_SESSION['client_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_client.php';</script>";
    exit();
}

// Fetch distinct skills for dropdown
$skills_sql = "SELECT DISTINCT skills FROM workers";
$skills_result = $conn->query($skills_sql);

// Filter workers by selected skill (if set)
$selected_skill = isset($_GET['skill']) ? mysqli_real_escape_string($conn, $_GET['skill']) : '';

if (!empty($selected_skill)) {
    $sql = "SELECT * FROM workers WHERE skills LIKE ?";
    $stmt = $conn->prepare($sql);
    $searchSkill = "%$selected_skill%";
    $stmt->bind_param("s", $searchSkill);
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
    <title>Available Services | Find Your Service Provider</title>
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/view_services.css">

    <style>
        /* Reset body padding */
        body {
            padding-top: 180px;
        }

        @media (min-width: 768px) {
            body {
                padding-top: 220px;
            }
        }

        @media (min-width: 992px) {
            body {
                padding-top: 180px;
            }
        }

        @media (min-width: 1200px) {
            body {
                padding-top: 150px;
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

        /* Back to Home Button Styling */
        .back-button-container {
            text-align: center;
            margin: 40px 0;
            padding: 20px;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 32px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
            position: relative;
            overflow: hidden;
        }

        .back-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .back-button:hover::before {
            left: 100%;
        }

        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        }

        .back-button:active {
            transform: translateY(0);
            box-shadow: 0 2px 10px rgba(59, 130, 246, 0.3);
        }

        .back-button i {
            transition: transform 0.3s ease;
        }

        .back-button:hover i {
            transform: translateX(-3px);
        }

        /* Responsive Design */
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
            nav .container {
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
            
            .back-button {
                padding: 12px 24px;
                font-size: 14px;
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
            
            .back-button {
                padding: 10px 20px;
                font-size: 13px;
                gap: 8px;
            }
            
            .back-button-container {
                margin: 30px 0;
                padding: 15px;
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
        <div class="container">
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

    <div class="page-container">
        <header>
            <h1 class="page-title">Available Service Providers</h1>
            <p class="page-subtitle">Find skilled professionals for your needs</p>
        </header>

        <div class="filter-container">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label for="skill" class="filter-label">Filter by Skill:</label>
                    <select name="skill" id="skill" class="filter-select">
                        <option value="">All Skills</option>
                        <?php while ($skill = $skills_result->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($skill['skills']); ?>"
                            <?php echo ($selected_skill == $skill['skills']) ? 'selected' : ''; ?>
                            ><?php echo htmlspecialchars($skill['skills']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <div class="services-grid">
                <?php while ($worker = $result->fetch_assoc()): 
                    $worker_id = $worker['id'];

                    // Fetch average rating from the ratings table
                    $rating_query = "SELECT COALESCE(AVG(rating), 0) AS avg_rating FROM ratings WHERE worker_id = ?";
                    $stmt = $conn->prepare($rating_query);
                    $stmt->bind_param("i", $worker_id);
                    $stmt->execute();
                    $rating_result = $stmt->get_result();
                    $rating_data = $rating_result->fetch_assoc();
                    $average_rating = round($rating_data['avg_rating'], 1); // Round to 1 decimal place
                ?>
                    <div class="service-card">
                        <div class="service-header">
                            <i class="fas fa-user-circle fa-4x"></i> <!-- Default user icon -->
                            <div class="service-title">
                                <h3 class="service-name"><?php echo htmlspecialchars($worker['first_name']); ?></h3>
                                <div class="service-rating">
                                    <?php 
                                    $full_stars = floor($average_rating);
                                    $half_star = ($average_rating - $full_stars >= 0.5);
                                    
                                    // Print full stars
                                    for ($i = 0; $i < $full_stars; $i++) {
                                        echo '<i class="fas fa-star"></i>';
                                    }
                                    
                                    // Print half star if applicable
                                    if ($half_star) {
                                        echo '<i class="fas fa-star-half-alt"></i>';
                                    }

                                    // Print empty stars to make 5 total
                                    $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                                    for ($i = 0; $i < $empty_stars; $i++) {
                                        echo '<i class="far fa-star"></i>';
                                    }
                                    ?>
                                </div>
                                <p>(<?php echo $average_rating; ?> / 5)</p>
                            </div>
                        </div>
                        
                        <div class="service-body">
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-tools"></i></span>
                                <span class="detail-label">Skills:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($worker['skills']); ?></span>
                            </div>
                            
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-plus-circle"></i></span>
                                <span class="detail-label">Other Skills:</span>
                                <span class="detail-value">
                                    <?php echo !empty($worker['other_skills']) 
                                        ? htmlspecialchars($worker['other_skills']) 
                                        : '<span class="text-muted">None listed</span>'; ?>
                                </span>
                            </div>
                            
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-map-marker-alt"></i></span>
                                <span class="detail-label">Location:</span>
                                <span class="detail-value">
                                    <?php echo !empty($worker['begy']) 
                                        ? htmlspecialchars($worker['begy']) 
                                        : '<span class="text-muted">Not specified</span>'; ?>
                                </span>
                            </div>
                            
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-phone-alt"></i></span>
                                <span class="detail-label">Contact:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($worker['contact_num']); ?></span>
                            </div>
                            
                            <div class="service-detail">
                                <span class="detail-icon"><i class="fas fa-tag"></i></span>
                                <span class="detail-label">Service Fee:</span>
                                <span class="detail-value price-tag">₱<?php echo number_format($worker['service_fee'], 2); ?></span>
                            </div>
                        </div>
                        
                        <div class="service-footer">
                            <a href="view_worker_profile.php?worker_id=<?php echo $worker['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-user"></i> View Profile
                            </a>
                            <a href="report_worker.php?worker_id=<?php echo $worker['id']; ?>" class="btn btn-outline">
                                <i class="fas fa-flag"></i> Report
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-results">
                <div class="no-results-icon">
                    <i class="fas fa-search fa-4x"></i>
                </div>
                <h3 class="no-results-title">No Service Providers Found</h3>
                <p class="no-results-message">There are currently no service providers available for the selected skill.</p>
                <a href="view_services.php" class="btn btn-primary">
                    <i class="fas fa-redo"></i> Show All Services
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Back to Home Button -->
    <div class="back-button-container">
        <a href="client_home.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
    </div>

    <script>
        // Auto-submit form when selection changes
        document.getElementById('skill').addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
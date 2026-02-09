<?php 
session_start(); 
include('db.php');

if (!isset($_SESSION['client_username'])) {
    echo "<script>alert('Please log in first.'); window.location='view_worker_profile.php';</script>";
    exit(); 
}

if (!isset($_GET['worker_id']) || empty($_GET['worker_id'])) {
    echo "<script>alert('Invalid request.'); window.location='available_services.php';</script>";
    exit(); 
}

$worker_id = intval($_GET['worker_id']);

// Get the hired worker's skills
$sql = "SELECT skills FROM workers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $worker = $result->fetch_assoc();
    
    // Convert skills into an array
    $worker_skills = array_map('trim', explode(',', strtolower($worker['skills'])));
    
    // Remove empty values if any
    $worker_skills = array_filter($worker_skills);
} else {
    echo "<script>alert('Worker not found.'); window.location='available_services.php';</script>";
    exit(); 
}

// If no skills are found, stop execution
if (empty($worker_skills)) {
    echo "<script>alert('No skills found for this worker.'); window.location='available_services.php';</script>";
    exit(); 
}

// Construct dynamic SQL query
$conditions = [];
$params = [];
$types = "";

// Generate `LOWER(skills) LIKE ?` for each skill
foreach ($worker_skills as $skill) {
    $conditions[] = "LOWER(skills) LIKE ?";
    $params[] = "%$skill%";
    $types .= "s";
}

// Add exclusion condition for the hired worker
$conditions[] = "id != ?";
$params[] = $worker_id;
$types .= "i";

// Final SQL query - retrieving `begy`, `service_fee`, `other_skills` along with `id`, `first_name`, `skills`, and `picture`
$recommend_sql = "SELECT id, first_name, skills, picture, begy, service_fee, other_skills FROM workers WHERE " . implode(" OR ", $conditions) . " LIMIT 6";
$recommend_stmt = $conn->prepare($recommend_sql);

// Bind parameters dynamically
$recommend_stmt->bind_param($types, ...$params);
$recommend_stmt->execute();
$recommend_result = $recommend_stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Similar Professionals You Might Like</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/recommendation.css">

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

        /* Hide the back to services button at the top since we moved it to bottom */
        .container > .back-button:first-child {
            display: none;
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
        <a href="available_services.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Back to Services
        </a>
        
        <div class="page-header">
            <h2>Similar Professionals You Might Like</h2>
            <p>Based on your interests, we've found these professionals with similar skills that might be a perfect match for your needs.</p>
        </div>
        
        <?php if ($recommend_result->num_rows > 0): ?>
            <div class="recommendations">
                <?php while ($worker = $recommend_result->fetch_assoc()): 
                    // Get skills as array for displaying as tags
                    $skillsArray = array_map('trim', explode(',', $worker['skills']));
                ?>
                    <div class="worker-card">
                        <div class="worker-icon">
                            <i class="fas fa-user-circle"></i> <!-- Placeholder icon instead of profile picture -->
                        </div>
                        <div class="worker-info">
                            <h3><?php echo htmlspecialchars($worker['first_name']); ?></h3>
                            
                            <div class="skills-container">
                                <?php 
                                // Display up to 3 skills
                                $count = 0;
                                foreach ($skillsArray as $skill):
                                    if ($count < 3):
                                ?>
                                    <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                                <?php
                                    $count++;
                                    endif;
                                endforeach;
                                
                                // If there are more skills, show a +X more tag
                                if (count($skillsArray) > 3):
                                ?>
                                    <span class="skill-tag">+<?php echo (count($skillsArray) - 3); ?> more</span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Display worker's other skills -->
                            <div class="worker-other-skills">
                                <strong>Other Skills: </strong> 
                                <?php echo !empty($worker['other_skills']) ? htmlspecialchars($worker['other_skills']) : "<span class='text-muted'>No other skills listed</span>"; ?>
                            </div>

                            <!-- Display worker's service fee -->
                            <div class="worker-service-fee">
                                <strong>Service Fee: </strong> 
                                ₱<?php echo number_format($worker['service_fee'], 2); ?>
                            </div>

                            <!-- Display worker's location (begy) -->
                            <div class="worker-location">
                                <strong>Location: </strong> 
                                <?php echo !empty($worker['begy']) ? htmlspecialchars($worker['begy']) : "<span class='text-muted'>Location not specified</span>"; ?>
                            </div>

                            <a href="view_worker_profile.php?worker_id=<?php echo $worker['id']; ?>" class="view-profile">View Profile</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <p>We couldn't find any similar professionals at the moment. Try checking back later or exploring other categories.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Back Buttons -->
    <div style="text-align: center; margin-top: 2rem; margin-bottom: 2rem; display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
        <a href="available_services.php" class="back-button"><i class="fas fa-arrow-left"></i> Other Available Services</a>
        <a href="client_home.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Home</a>
    </div>

</body>
</html>
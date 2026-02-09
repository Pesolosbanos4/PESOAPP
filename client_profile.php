<?php
session_start();
include('db.php');

// Ensure the client is logged in
if (!isset($_SESSION['client_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_client.php';</script>";
    exit();
}

$client_username = $_SESSION['client_username'];

// Fetch client details
$sql = "SELECT * FROM clients WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $client_username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $client = $result->fetch_assoc();
} else {
    echo "<script>alert('Client profile not found.'); window.location='login_client.php';</script>";
    exit();
}

// Handle Google Maps URL submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $exact_map_location = htmlspecialchars($_POST['exact_map_location']);

    // Auto-fix common Google Maps URL mistakes
    if (strpos($exact_map_location, "goo.gl/maps") !== false) {
        echo "<script>alert('Invalid link! Please use the Google Maps EMBED link.'); window.location='client_profile.php';</script>";
        exit();
    }

    if (!str_contains($exact_map_location, "https://www.google.com/maps/embed?pb=")) {
        echo "<script>alert('Invalid Map link format. Please provide a valid Google Maps embed link.');</script>";
    } else {
        $update_sql = "UPDATE clients SET exact_map_location = ? WHERE username = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ss", $exact_map_location, $client_username);

        if ($update_stmt->execute()) {
            echo "<script>alert('Map location updated successfully!'); window.location='client_profile.php';</script>";
        } else {
            echo "<script>alert('Failed to update location. Please try again.');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/client_profile.css">
    <style>
        /* Override body styles for navigation layout */
        body {
            display: block !important;
            align-items: unset !important;
            justify-content: unset !important;
            padding: 0 !important;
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

        /* Adjust profile container for navigation */
        .profile-container {
            margin: 40px auto;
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

            .profile-container {
                margin: 20px auto;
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
        <div class="container">
            <div class="nav-wrapper">
                <div class="nav-logo">
                    <a href="client_home.php">
                        <img src="uploads/peso-1.png" alt="WorkerConnect Logo">
                    </a>
                </div>
                <div class="nav-links">
                    <a href="client_home.php">Dashboard</a>
                    <a href="view_services.php">View Services</a>
                    <a href="client_profile.php" class="active">My Profile</a>
                    <a href="edit_client_profile.php">Edit Profile</a>
                    <a href="buy_points.php">Buy Points</a>
                    <a href="chat_worker.php">Messages</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="profile-container">
        <div class="profile-header">
            <h2>Client Profile</h2>
            <p>Manage your personal information</p>
        </div>
        
        <div class="avatar-container">
            <img class="avatar" src="uploads/<?php echo htmlspecialchars($client['picture']); ?>" alt="Client Picture">
        </div>
        
        <div class="profile-body">
            <div class="profile-section">
                <h3 class="section-title"><i class="fas fa-user"></i> Personal Information</h3>
                <div class="profile-info">
                    <div class="info-item">
                        <div class="info-label">Username</div>
                        <div class="info-value"><?php echo htmlspecialchars($client['username']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($client['full_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Age</div>
                        <div class="info-value"><?php echo htmlspecialchars($client['age']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date of Birth</div>
                        <div class="info-value"><?php echo htmlspecialchars($client['date_of_birth'] ?? 'Not specified'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Gender</div>
                        <div class="info-value"><?php echo htmlspecialchars($client['gender'] ?? 'Not specified'); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="profile-section">
                <h3 class="section-title"><i class="fas fa-map-marker-alt"></i> Location Details</h3>
                <div class="profile-info">
                    <div class="info-item">
                        <div class="info-label">Barangay</div>
                        <div class="info-value"><?php echo htmlspecialchars($client['begy']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($client['residential_address']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Contact</div>
                        <div class="info-value"><?php echo htmlspecialchars($client['contact_num']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="profile-section">
                <h3 class="section-title"><i class="fas fa-file-alt"></i> Verification Documents</h3>
                <div class="profile-info">
                    <div class="info-item">
                        <div class="info-label">Valid ID</div>
                        <div class="info-value">
                            <?php if ($client['id_picture']): ?>
                                <a href="uploads/<?php echo htmlspecialchars($client['id_picture']); ?>" target="_blank" class="file-link">View Valid ID</a>
                            <?php else: ?>
                                Not uploaded
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Barangay Clearance</div>
                        <div class="info-value">
                            <?php if ($client['barangay_clearance']): ?>
                                <a href="uploads/<?php echo htmlspecialchars($client['barangay_clearance']); ?>" target="_blank" class="file-link">View Barangay Clearance</a>
                            <?php else: ?>
                                Not uploaded
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="button-group">
                <a href="client_home.php" class="btn btn-secondary">
                    <i class="fas fa-home"></i> Back to Home
                </a>
                <a href="edit_client_profile.php" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Profile
                </a>
            </div>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>
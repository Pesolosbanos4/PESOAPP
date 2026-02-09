<?php
session_start();
include('db.php');

if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

$worker_username = $_SESSION['worker_username'];

// Alter workers table to add new fields (run once)
$alter_sql = "ALTER TABLE workers
ADD COLUMN IF NOT EXISTS age INT,
ADD COLUMN IF NOT EXISTS gender VARCHAR(20),
ADD COLUMN IF NOT EXISTS birth_certificate VARCHAR(255),
ADD COLUMN IF NOT EXISTS nbi_clearance VARCHAR(255),
ADD COLUMN IF NOT EXISTS barangay_clearance VARCHAR(255),
ADD COLUMN IF NOT EXISTS voter_id VARCHAR(255),
ADD COLUMN IF NOT EXISTS drug_test_clearance VARCHAR(255),
ADD COLUMN IF NOT EXISTS date_of_birth DATE";

$conn->query($alter_sql);

// Fetch worker data
$sql = "SELECT * FROM workers WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$result = $stmt->get_result();
$worker = $result->fetch_assoc();

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $middle_initial = mysqli_real_escape_string($conn, $_POST['middle_initial']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    
    // Combine full name for storage
    $full_name = trim($first_name . ' ' . $middle_initial . ' ' . $last_name);
    
    $begy = mysqli_real_escape_string($conn, $_POST['begy']);
    $residential_address = mysqli_real_escape_string($conn, $_POST['residential_address']);
    $skills = mysqli_real_escape_string($conn, $_POST['skills']);
    $other_skills = mysqli_real_escape_string($conn, $_POST['other_skills']);
    $service_fee = floatval($_POST['service_fee']);
    $contact_num = mysqli_real_escape_string($conn, $_POST['contact_num']);
    $age = intval($_POST['age']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $password = $_POST['password'];

    // Handle profile picture upload
    $picture = $worker['picture'];
    if (!empty($_FILES['profile_picture']['name'])) {
        $target_dir = "uploads/";
        $picture = time() . '_' . basename($_FILES['profile_picture']['name']);
        $target_file = $target_dir . $picture;

        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['profile_picture']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    // Handle document uploads
    $docs_to_update = [
        'birth_certificate' => 'birth_certificate',
        'nbi_clearance' => 'nbi_clearance',
        'barangay_clearance' => 'barangay_clearance',
        'voter_id' => 'voter_id',
        'drug_test_clearance' => 'drug_test_clearance'
    ];

    foreach ($docs_to_update as $post_field => $db_field) {
        if (!empty($_FILES[$post_field]['name'])) {
            $target_dir = "uploads/";
            $file_name = time() . '_' . $worker_username . '_' . basename($_FILES[$post_field]['name']);
            $target_file = $target_dir . $file_name;

            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
            if (in_array($_FILES[$post_field]['type'], $allowed_types)) {
                if (move_uploaded_file($_FILES[$post_field]['tmp_name'], $target_file)) {
                    $update_doc_sql = "UPDATE workers SET $db_field = ? WHERE username = ?";
                    $doc_stmt = $conn->prepare($update_doc_sql);
                    $doc_stmt->bind_param("ss", $file_name, $worker_username);
                    $doc_stmt->execute();
                }
            } else {
                echo "<script>alert('Invalid file type for $post_field. Only JPG, JPEG, PNG, and PDF are allowed.');</script>";
            }
        }
    }

    // Update other profile information
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $update_sql = "UPDATE workers 
            SET first_name = ?, middle_initial = ?, last_name = ?, full_name = ?, begy = ?, residential_address = ?, skills = ?, 
                other_skills = ?, service_fee = ?, contact_num = ?, password = ?, picture = ?, 
                age = ?, gender = ?, date_of_birth = ? 
            WHERE username = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssssssdsssiss", $first_name, $middle_initial, $last_name, $full_name, $begy, $residential_address, $skills, 
            $other_skills, $service_fee, $contact_num, $hashed_password, $picture, 
            $age, $gender, $date_of_birth, $worker_username);
    } else {
        $update_sql = "UPDATE workers 
            SET first_name = ?, middle_initial = ?, last_name = ?, full_name = ?, begy = ?, residential_address = ?, skills = ?, 
                other_skills = ?, service_fee = ?, contact_num = ?, picture = ?, 
                age = ?, gender = ?, date_of_birth = ? 
            WHERE username = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssssssdssisss", $first_name, $middle_initial, $last_name, $full_name, $begy, $residential_address, $skills, 
            $other_skills, $service_fee, $contact_num, $picture, 
            $age, $gender, $date_of_birth, $worker_username);
    }

    if ($stmt->execute()) {
        echo "<script>alert('Profile updated successfully!'); window.location='edit_worker_profile.php';</script>";
    } else {
        echo "<script>alert('Error updating profile. Please try again.');</script>";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Worker Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/edit_worker_profile.css">
    <style>
        /* Sidebar styles */
        :root {
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 70px;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --light: #f8fafc;
            --dark: #1e293b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f4f8;
            color: #333;
            line-height: 1.6;
        }

        .page-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--dark);
            color: var(--light);
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
            z-index: 1000;
            left: 0;
            top: 0;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Logo styling */
        .sidebar-logo {
            text-align: center;
            padding: 20px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-logo img {
            max-width: 120px;
            height: auto;
            display: block;
            margin: 0 auto;
            transition: all 0.3s ease;
        }
        
        .sidebar.collapsed .sidebar-logo img {
            max-width: 50px;
        }
        
        .sidebar.collapsed .sidebar-logo {
            padding: 15px 10px;
        }

        .sidebar-toggle {
            position: fixed;
            left: var(--sidebar-width);
            top: 20px;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            width: 24px;
            height: 36px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1001;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
        }

        .sidebar-toggle:hover {
            background-color: var(--primary-dark);
        }

        .sidebar.collapsed ~ .sidebar-toggle {
            left: var(--sidebar-collapsed-width);
        }

        .sidebar-toggle i {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar.collapsed ~ .sidebar-toggle i {
            transform: rotate(180deg);
        }

        .sidebar-header {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--light);
            white-space: nowrap;
            transition: opacity 0.3s ease;
            opacity: 1;
        }

        .sidebar.collapsed .sidebar-header {
            padding: 15px 0;
            text-align: center;
        }

        .sidebar.collapsed .sidebar-header h2 {
            opacity: 0;
            font-size: 0;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .sidebar.collapsed .nav-link {
            padding: 0.75rem 0;
            justify-content: center;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: var(--light);
        }

        .nav-link.active {
            background-color: var(--primary);
            color: var(--light);
        }

        .nav-link i {
            margin-right: 0.75rem;
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
            transition: margin 0.3s ease;
        }

        .sidebar.collapsed .nav-link i {
            margin-right: 0;
            font-size: 1.25rem;
        }

        .nav-link span {
            transition: opacity 0.3s ease;
            opacity: 1;
        }

        .sidebar.collapsed .nav-link span {
            opacity: 0;
            width: 0;
            overflow: hidden;
        }

        /* Main Content Area */
        .content-wrapper {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            width: calc(100% - var(--sidebar-width));
        }

        .sidebar.collapsed ~ .content-wrapper {
            margin-left: var(--sidebar-collapsed-width);
            width: calc(100% - var(--sidebar-collapsed-width));
        }

        .page-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 25px;
        }

        .input-with-icon {
            position: relative;
        }

        .input-with-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        .input-with-icon input,
        .input-with-icon select {
            padding-left: 45px;
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 5px;
            transition: color 0.3s ease;
            z-index: 10;
        }

        .toggle-password:hover {
            color: var(--primary);
        }

        .toggle-password i {
            position: static;
            transform: none;
        }

        @media (max-width: 992px) {
            .sidebar {
                width: var(--sidebar-collapsed-width);
            }
            
            .sidebar-toggle {
                left: var(--sidebar-collapsed-width);
            }
            
            .content-wrapper {
                margin-left: var(--sidebar-collapsed-width);
                width: calc(100% - var(--sidebar-collapsed-width));
            }
        }

        @media (max-width: 576px) {
            .sidebar {
                transform: translateX(-100%);
                width: var(--sidebar-width);
            }
            
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .sidebar-toggle {
                left: 0 !important;
                border-radius: 0 4px 4px 0;
            }
            
            .sidebar.mobile-open ~ .sidebar-toggle {
                left: var(--sidebar-width) !important;
            }
            
            .content-wrapper {
                margin-left: 0;
                width: 100%;
            }

            .page-container {
                padding: 15px;
            }
            
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }
            
            .sidebar.mobile-open ~ .sidebar-overlay {
                display: block;
            }

            .sidebar-logo img {
                max-width: 100px;
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <!-- Logo Section -->
            <div class="sidebar-logo">
                <img src="uploads/peso-1.png" alt="PESO Logo">
            </div>
            
            <div class="sidebar-header">
                <h2>Worker Portal</h2>
            </div>
            <div class="sidebar-nav">
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="worker_home.php" class="nav-link">
                            <i class="fas fa-home"></i>
                            <span>Home</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="view_recommendations.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>Job & Training Recommendations</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="view_clients.php" class="nav-link">
                            <i class="fas fa-users"></i>
                            <span>View Clients</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_profile.php" class="nav-link">
                            <i class="fas fa-user"></i>
                            <span>Your Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="edit_worker_profile.php" class="nav-link active">
                            <i class="fas fa-user-edit"></i>
                            <span>Edit Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_wordcloud.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>Training Assesment Form</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="upload_verification.php" class="nav-link">
                            <i class="fas fa-id-card"></i>
                            <span>Upload Verification</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manage_hires.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>Manage Hires</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_history.php" class="nav-link">
                            <i class="fas fa-history"></i>
                            <span>History</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="chat_client.php" class="nav-link">
                            <i class="fas fa-comment-alt"></i>
                            <span>Messages</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="buy_points.php" class="nav-link">
                            <i class="fas fa-coins"></i>
                            <span>Buy Points</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Sidebar Toggle Button -->
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-chevron-left"></i>
        </button>

        <!-- Sidebar Overlay (for mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Main Content -->
        <div class="content-wrapper">
            <div class="page-container">
                <div class="page-header">
                    <h1 class="page-title">Edit Profile</h1>
                    <a href="worker_home.php" class="back-button">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
                
                <div class="profile-container">
                    <div class="profile-header">
                        <div class="profile-picture-container">
                            <img class="profile-picture" 
                                 src="uploads/<?php echo htmlspecialchars($worker['picture'] ?? 'default.jpg'); ?>" 
                                 alt="Profile Picture">
                            <label for="profile_picture" class="camera-overlay">
                                <i class="fas fa-camera"></i>
                            </label>
                        </div>
                        <div class="profile-username"><?php echo htmlspecialchars($worker_username); ?></div>
                    </div>
                    
                    <form class="profile-form" method="POST" enctype="multipart/form-data">
                        <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="file-input">
                        
                        <h3 class="section-title">Personal Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="first_name">First Name</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo htmlspecialchars($worker['first_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="middle_initial">Middle Initial</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control" id="middle_initial" name="middle_initial" 
                                           value="<?php echo htmlspecialchars($worker['middle_initial'] ?? ''); ?>" 
                                           maxlength="2" placeholder="e.g., A" style="text-transform: uppercase;">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="last_name">Last Name</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo htmlspecialchars($worker['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="contact_num">Contact Number</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-phone"></i>
                                    <input type="text" class="form-control" id="contact_num" name="contact_num" 
                                           value="<?php echo htmlspecialchars($worker['contact_num']); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="age">Age</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-birthday-cake"></i>
                                    <input type="number" class="form-control" id="age" name="age" 
                                        value="<?php echo htmlspecialchars($worker['age'] ?? ''); ?>" required min="18" max="100">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="date_of_birth">Date of Birth</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-calendar-alt"></i>
                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                           value="<?php echo htmlspecialchars($worker['date_of_birth'] ?? ''); ?>" required onchange="calculateAge()">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="gender">Gender</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-venus-mars"></i>
                                    <select class="form-control" id="gender" name="gender" required>
                                        <option value="">Select Gender</option>
                                        <option value="Male" <?php echo (isset($worker['gender']) && $worker['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo (isset($worker['gender']) && $worker['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                                        <option value="Other" <?php echo (isset($worker['gender']) && $worker['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                                        <option value="Prefer not to say" <?php echo (isset($worker['gender']) && $worker['gender'] == 'Prefer not to say') ? 'selected' : ''; ?>>Prefer not to say</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <h3 class="section-title">Location</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="begy">Barangay</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <input type="text" class="form-control" id="begy" name="begy" 
                                           value="<?php echo htmlspecialchars($worker['begy']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="residential_address">Complete Address</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-home"></i>
                                    <input type="text" class="form-control" id="residential_address" name="residential_address" 
                                           value="<?php echo htmlspecialchars($worker['residential_address'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <h3 class="section-title">Skills & Services</h3>
                        <div class="form-group">
                            <label class="form-label" for="skills">Primary Skills</label>
                            <div class="input-with-icon">
                                <i class="fas fa-tools"></i>
                                <input type="text" class="form-control" id="skills" name="skills" 
                                       value="<?php echo htmlspecialchars($worker['skills']); ?>" required>
                            </div>
                            <small style="color: var(--gray); margin-top: 5px; display: block;">
                                List your main skills separated by commas (e.g., Plumbing, Electrical, Carpentry)
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="other_skills">Additional Skills (Optional)</label>
                            <div class="input-with-icon">
                                <i class="fas fa-plus-circle"></i>
                                <input type="text" class="form-control" id="other_skills" name="other_skills" 
                                       value="<?php echo htmlspecialchars($worker['other_skills'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="service_fee">Service Fee</label>
                            <div class="input-group">
                                <div class="input-group-prepend">₱</div>
                                <input type="number" class="form-control" id="service_fee" name="service_fee" 
                                       value="<?php echo htmlspecialchars($worker['service_fee']); ?>" required>
                            </div>
                        </div>
                        
                        <h3 class="section-title">Verification Documents</h3>
                        <p class="docs-intro">Upload the following documents to verify your identity and qualifications. Accepted formats: JPG, PNG, PDF.</p>
                        
                        <div class="documents-card-grid">
                            <div class="doc-card">
                                <div class="doc-card-header">
                                    <i class="fas fa-file-alt"></i>
                                    <span>Barangay Clearance</span>
                                </div>
                                <?php if(!empty($worker['barangay_clearance'])): ?>
                                    <div class="doc-thumbnail">
                                        <img src="uploads/<?php echo htmlspecialchars($worker['barangay_clearance']); ?>" 
                                             alt="Barangay Clearance" 
                                             onclick="openImageModal(this.src)">
                                    </div>
                                <?php else: ?>
                                    <div class="doc-thumbnail-empty">
                                        <i class="fas fa-image"></i>
                                        <p>No document uploaded</p>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="barangay_clearance" id="barangay_clearance" class="doc-input" accept=".jpg,.jpeg,.png,.pdf">
                                <button type="button" class="doc-upload-btn" data-input="barangay_clearance">
                                    <i class="fas fa-upload"></i> <?php echo !empty($worker['barangay_clearance']) ? 'Change' : 'Upload'; ?>
                                </button>
                            </div>
                            
                            <div class="doc-card">
                                <div class="doc-card-header">
                                    <i class="fas fa-id-card-alt"></i>
                                    <span>Government ID</span>
                                </div>
                                <?php if(!empty($worker['voter_id'])): ?>
                                    <div class="doc-thumbnail">
                                        <img src="uploads/<?php echo htmlspecialchars($worker['voter_id']); ?>" 
                                             alt="Government ID" 
                                             onclick="openImageModal(this.src)">
                                    </div>
                                <?php else: ?>
                                    <div class="doc-thumbnail-empty">
                                        <i class="fas fa-image"></i>
                                        <p>No document uploaded</p>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="voter_id" id="voter_id" class="doc-input" accept=".jpg,.jpeg,.png,.pdf">
                                <button type="button" class="doc-upload-btn" data-input="voter_id">
                                    <i class="fas fa-upload"></i> <?php echo !empty($worker['voter_id']) ? 'Change' : 'Upload'; ?>
                                </button>
                            </div>
                            
                            <div class="doc-card">
                                <div class="doc-card-header">
                                    <i class="fas fa-file-medical"></i>
                                    <span>Medical Test Clearance</span>
                                </div>
                                <?php if(!empty($worker['drug_test_clearance'])): ?>
                                    <div class="doc-thumbnail">
                                        <img src="uploads/<?php echo htmlspecialchars($worker['drug_test_clearance']); ?>" 
                                             alt="Medical Test Clearance" 
                                             onclick="openImageModal(this.src)">
                                    </div>
                                <?php else: ?>
                                    <div class="doc-thumbnail-empty">
                                        <i class="fas fa-image"></i>
                                        <p>No document uploaded</p>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="drug_test_clearance" id="drug_test_clearance" class="doc-input" accept=".jpg,.jpeg,.png,.pdf">
                                <button type="button" class="doc-upload-btn" data-input="drug_test_clearance">
                                    <i class="fas fa-upload"></i> <?php echo !empty($worker['drug_test_clearance']) ? 'Change' : 'Upload'; ?>
                                </button>
                            </div>
                        </div>
                        
                        <h3 class="section-title">Account Security</h3>
                        <div class="form-group">
                            <label class="form-label" for="password">New Password (Leave blank to keep current password)</label>
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" class="form-control" id="password" name="password">
                                <button type="button" class="toggle-password" onclick="togglePassword()">
                                    <i class="fas fa-eye" id="toggleIcon"></i>
                                </button>
                            </div>
                        </div>
                        
                        
                        <div class="action-buttons">
                            <a href="worker_home.php" class="btn btn-cancel">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" class="image-modal" onclick="closeImageModal()">
        <span class="close-modal">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>

    <script>
    // Sidebar Toggle Functionality
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        // Load saved sidebar state
        const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (sidebarCollapsed && window.innerWidth > 576) {
            sidebar.classList.add('collapsed');
        }
        
        // Toggle sidebar
        sidebarToggle.addEventListener('click', function() {
            if (window.innerWidth <= 576) {
                // Mobile: slide in/out
                sidebar.classList.toggle('mobile-open');
            } else {
                // Desktop: collapse/expand
                sidebar.classList.toggle('collapsed');
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            }
        });
        
        // Close sidebar when clicking overlay (mobile only)
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('mobile-open');
            });
        }
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 576) {
                sidebar.classList.remove('mobile-open');
            }
        });
    });

    // Calculate age from date of birth
    function calculateAge() {
        const dobInput = document.getElementById('date_of_birth');
        const ageInput = document.getElementById('age');
        
        if (dobInput.value) {
            const dob = new Date(dobInput.value);
            const today = new Date();
            
            let age = today.getFullYear() - dob.getFullYear();
            const monthDiff = today.getMonth() - dob.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                age--;
            }
            
            ageInput.value = age;
            
            if (age < 18) {
                alert('You must be at least 18 years old.');
            }
        }
    }

    // Auto-uppercase middle initial
    document.getElementById('middle_initial').addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });

    // Handle profile picture preview
    const cameraOverlay = document.querySelector('.camera-overlay');
    if (cameraOverlay) {
        cameraOverlay.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('profile_picture').click();
        });
    }
    
    document.getElementById('profile_picture').addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.querySelector('.profile-picture').src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });
    
    // Handle document upload buttons
    document.querySelectorAll('.doc-upload-btn').forEach(button => {
        button.addEventListener('click', function() {
            const inputId = this.getAttribute('data-input');
            document.getElementById(inputId).click();
        });
    });
    
    // Update file selection display
    document.querySelectorAll('.doc-input').forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0]?.name;
            if (fileName) {
                const button = this.parentElement.querySelector('.doc-upload-btn');
                if (button) {
                    button.innerHTML = '<i class="fas fa-check-circle"></i> Selected: ' + fileName;
                    button.style.backgroundColor = '#10b981';
                }
            }
        });
    });

    // Image modal functions
    function openImageModal(src) {
        const modal = document.getElementById('imageModal');
        const modalImg = document.getElementById('modalImage');
        modal.style.display = 'block';
        modalImg.src = src;
    }

    function closeImageModal() {
        document.getElementById('imageModal').style.display = 'none';
    }
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeImageModal();
        }
    });

    // Toggle password visibility
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('toggleIcon');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
        }
    }
    </script>
</body>
</html>
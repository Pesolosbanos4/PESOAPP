<?php
session_start();
include('db.php');

if (!isset($_SESSION['client_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_client.php';</script>";
    exit();
}

$client_username = $_SESSION['client_username'];

// Fetch client data
$sql = "SELECT * FROM clients WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $client_username);
$stmt->execute();
$result = $stmt->get_result();
$client = $result->fetch_assoc();

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $begy = mysqli_real_escape_string($conn, $_POST['begy']);
    $residential_address = mysqli_real_escape_string($conn, $_POST['residential_address']);
    $contact_num = mysqli_real_escape_string($conn, $_POST['contact_num']);
    $age = mysqli_real_escape_string($conn, $_POST['age']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $password = $_POST['password'];

    // Set upload directory and allowed file types
    $target_dir = "uploads/";
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];

    // Handle profile picture upload
    $picture = $client['picture']; // Default to current picture
    if (!empty($_FILES['profile_picture']['name'])) {
        $picture = time() . '_' . basename($_FILES['profile_picture']['name']);
        $target_file = $target_dir . $picture;

        // Check file type
        if (in_array($_FILES['profile_picture']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    // Handle ID picture upload
    $id_picture = $client['id_picture']; // Default to current ID picture
    if (!empty($_FILES['id_picture']['name'])) {
        $id_picture = time() . '_id_' . basename($_FILES['id_picture']['name']);
        $target_file = $target_dir . $id_picture;

        // Check file type
        if (in_array($_FILES['id_picture']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['id_picture']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type for ID picture. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    // Handle barangay clearance upload
    $barangay_clearance = $client['barangay_clearance']; // Default to current barangay clearance
    if (!empty($_FILES['barangay_clearance']['name'])) {
        $barangay_clearance = time() . '_barangay_' . basename($_FILES['barangay_clearance']['name']);
        $target_file = $target_dir . $barangay_clearance;

        // Check file type
        if (in_array($_FILES['barangay_clearance']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['barangay_clearance']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type for Barangay Clearance. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    // Handle birth certificate upload
    $birth_certificate = $client['birth_certificate']; // Default to current birth certificate
    if (!empty($_FILES['birth_certificate']['name'])) {
        $birth_certificate = time() . '_birth_' . basename($_FILES['birth_certificate']['name']);
        $target_file = $target_dir . $birth_certificate;

        // Check file type
        if (in_array($_FILES['birth_certificate']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['birth_certificate']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type for Birth Certificate. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $update_sql = "UPDATE clients SET full_name = ?, begy = ?, residential_address = ?, contact_num = ?, age = ?, date_of_birth = ?, gender = ?, password = ?, picture = ?, id_picture = ?, barangay_clearance = ?, birth_certificate = ? WHERE username = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("sssssssssssss", $full_name, $begy, $residential_address, $contact_num, $age, $date_of_birth, $gender, $hashed_password, $picture, $id_picture, $barangay_clearance, $birth_certificate, $client_username);
    } else {
        $update_sql = "UPDATE clients SET full_name = ?, begy = ?, residential_address = ?, contact_num = ?, age = ?, date_of_birth = ?, gender = ?, picture = ?, id_picture = ?, barangay_clearance = ?, birth_certificate = ? WHERE username = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssssssssss", $full_name, $begy, $residential_address, $contact_num, $age, $date_of_birth, $gender, $picture, $id_picture, $barangay_clearance, $birth_certificate, $client_username);
    }

    if ($stmt->execute()) {
        echo "<script>alert('Profile updated successfully!'); window.location='edit_client_profile.php';</script>";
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
    <title>Edit Profile - Client</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/edit_client_profile.css">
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

        /* Remove the header back link since we have navigation */
        header {
            margin-bottom: 2rem;
        }

        header .back-link {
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
                    <a href="view_services.php">View Services</a>
                    <a href="client_profile.php">My Profile</a>
                    <a href="edit_client_profile.php" class="active">Edit Profile</a>
                    <a href="buy_points.php">Buy Points</a>
                    <a href="chat_worker.php">Messages</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <header>
            <h1>Edit Profile</h1>
            <a href="client_home.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </header>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="profile-section">
                <div class="profile-picture-container">
                    <img class="profile-picture" 
                         src="uploads/<?php echo htmlspecialchars($client['picture']); ?>" 
                         alt="Profile Picture" id="profile_pic_preview">
                    <label for="profile_picture_upload" class="camera-icon" title="Change profile picture">
                        <i class="fas fa-camera"></i>
                    </label>
                    <input type="file" name="profile_picture" id="profile_picture_upload" accept="image/*" onchange="previewImage(this);">
                </div>
                <h3 class="username"><?php echo htmlspecialchars($client['username']); ?></h3>
            </div>
            
            <div class="section-title">
                <h2>Personal Information</h2>
                <p>Update your personal details below</p>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-control" name="full_name" id="full_name" value="<?php echo htmlspecialchars($client['full_name']); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="begy">Begy</label>
                    <div class="input-with-icon">
                        <i class="fas fa-id-card"></i>
                        <input type="text" class="form-control" name="begy" id="begy" value="<?php echo htmlspecialchars($client['begy']); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="residential_address">Residential Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-home"></i>
                        <input type="text" class="form-control" name="residential_address" id="residential_address" value="<?php echo htmlspecialchars($client['residential_address'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="contact_num">Contact Number</label>
                    <div class="input-with-icon">
                        <i class="fas fa-phone"></i>
                        <input type="text" class="form-control" name="contact_num" id="contact_num" value="<?php echo htmlspecialchars($client['contact_num']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="age">Age</label>
                    <div class="input-with-icon">
                        <i class="fas fa-calendar"></i>
                        <input type="number" class="form-control" name="age" id="age" value="<?php echo htmlspecialchars($client['age']); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth</label>
                    <div class="input-with-icon">
                        <i class="fas fa-birthday-cake"></i>
                        <input type="date" class="form-control" name="date_of_birth" id="date_of_birth" value="<?php echo htmlspecialchars($client['date_of_birth'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="gender">Gender</label>
                    <div class="input-with-icon">
                        <i class="fas fa-venus-mars"></i>
                        <select class="form-control" name="gender" id="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo (isset($client['gender']) && $client['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($client['gender']) && $client['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo (isset($client['gender']) && $client['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="section-title">
                <h2>Documents</h2>
                <p>Upload or update your required documents</p>
            </div>
            
            <div class="documents-grid">
                <div class="document-card">
                    <div class="document-preview">
                        <img src="uploads/<?php echo htmlspecialchars($client['id_picture']); ?>" alt="ID Picture">
                    </div>
                    <div class="document-info">
                        <h4>ID Picture</h4>
                        <label for="id_picture_upload" class="upload-btn">
                            <i class="fas fa-upload"></i> Upload
                        </label>
                        <input type="file" name="id_picture" id="id_picture_upload" accept="image/*" style="display: none;">
                    </div>
                </div>
                
                <div class="document-card">
                    <div class="document-preview">
                        <img src="uploads/<?php echo htmlspecialchars($client['barangay_clearance']); ?>" alt="Barangay Clearance">
                    </div>
                    <div class="document-info">
                        <h4>Barangay Clearance</h4>
                        <label for="barangay_clearance_upload" class="upload-btn">
                            <i class="fas fa-upload"></i> Upload
                        </label>
                        <input type="file" name="barangay_clearance" id="barangay_clearance_upload" accept="image/*" style="display: none;">
                    </div>
                </div>
                
                <div class="document-card">
                    <div class="document-preview">
                        <img src="uploads/<?php echo htmlspecialchars($client['birth_certificate']); ?>" alt="Birth Certificate">
                    </div>
                    <div class="document-info">
                        <h4>Birth Certificate</h4>
                        <label for="birth_certificate_upload" class="upload-btn">
                            <i class="fas fa-upload"></i> Upload
                        </label>
                        <input type="file" name="birth_certificate" id="birth_certificate_upload" accept="image/*" style="display: none;">
                    </div>
                </div>
            </div>
            
            <div class="section-title">
                <h2>Security</h2>
                <p>Change your password (leave blank to keep current password)</p>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="password">New Password</label>
                    <div class="input-with-icon password-toggle">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" name="password" id="password">
                        <i class="far fa-eye-slash toggle-icon" id="togglePassword"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password_confirm">Confirm New Password</label>
                    <div class="input-with-icon password-toggle">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" id="password_confirm">
                        <i class="far fa-eye-slash toggle-icon" id="toggleConfirmPassword"></i>
                    </div>
                </div>
            </div>
            
            <div class="btn-section">
                <a href="client_home.php" class="btn btn-cancel">Cancel</a>
                <button type="submit" class="btn btn-primary" id="update_btn">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
    
    <script>
        // Preview profile picture before upload
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    document.getElementById('profile_pic_preview').src = e.target.result;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordField = document.getElementById('password');
            const type = passwordField.type === 'password' ? 'text' : 'password';
            passwordField.type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const confirmPasswordField = document.getElementById('password_confirm');
            const type = confirmPasswordField.type === 'password' ? 'text' : 'password';
            confirmPasswordField.type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>
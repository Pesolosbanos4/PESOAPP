<?php
// Set PHP upload limits (add at the very top) - INCREASED TO 50MB
ini_set('upload_max_filesize', '50M');
ini_set('post_max_size', '50M');
ini_set('max_execution_time', '600');
ini_set('memory_limit', '512M');

session_start();
include('db.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $middle_initial = mysqli_real_escape_string($conn, $_POST['middle_initial']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $add_skill = mysqli_real_escape_string($conn, $_POST['add_skill']);
    $other_skills = mysqli_real_escape_string($conn, $_POST['other_skills']);
    $service_fee = floatval($_POST['service_fee']);
    $begy = mysqli_real_escape_string($conn, $_POST['begy']);
    $contact_num = mysqli_real_escape_string($conn, $_POST['contact_num']);
    $residential_address = mysqli_real_escape_string($conn, $_POST['residential_address']);
    $age = isset($_POST['age']) ? intval($_POST['age']) : 0;
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);

    // Check if username already exists
    $check_username = "SELECT username FROM workers WHERE username = ?";
    $stmt_check = $conn->prepare($check_username);
    $stmt_check->bind_param("s", $username);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    
    if ($result->num_rows > 0) {
        echo "<script>alert('Username already exists! Please choose a different username.'); window.history.back();</script>";
        exit();
    }
    $stmt_check->close();

    // Try multiple upload directory paths
    $possible_dirs = [
        __DIR__ . "/uploads/",
        $_SERVER['DOCUMENT_ROOT'] . "/uploads/",
        dirname(__FILE__) . "/uploads/",
        "uploads/" // Relative path as fallback
    ];
    
    $target_dir = null;
    $dir_created = false;
    
    // Try each possible directory
    foreach ($possible_dirs as $dir) {
        // Normalize path
        $dir = rtrim($dir, '/') . '/';
        
        // Try to create directory if it doesn't exist
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        
        // Check if we can write to this directory
        if (is_dir($dir) && is_writable($dir)) {
            $target_dir = $dir;
            break;
        }
        
        // Try to fix permissions
        if (is_dir($dir)) {
            @chmod($dir, 0777);
            if (is_writable($dir)) {
                $target_dir = $dir;
                break;
            }
        }
    }
    
    // If no writable directory found, try to create in temp directory
    if (!$target_dir) {
        $temp_upload = sys_get_temp_dir() . '/worker_uploads/';
        if (!is_dir($temp_upload)) {
            @mkdir($temp_upload, 0777, true);
        }
        if (is_dir($temp_upload) && is_writable($temp_upload)) {
            $target_dir = $temp_upload;
        }
    }
    
    // Last resort - try current directory
    if (!$target_dir) {
        $target_dir = './uploads/';
        if (!is_dir($target_dir)) {
            @mkdir($target_dir, 0777, true);
        }
        @chmod($target_dir, 0777);
    }
    
    // Final check
    if (!$target_dir || !is_dir($target_dir) || !is_writable($target_dir)) {
        die("<script>alert('Cannot create or access uploads directory. Server permissions issue detected.\\n\\nPlease contact your hosting provider to:\\n1. Create an \\'uploads\\' folder in your website root\\n2. Set permissions to 755 or 777\\n3. Ensure PHP has write access\\n\\nTechnical Info:\\nAttempted paths: " . implode(', ', $possible_dirs) . "'); window.history.back();</script>");
    }

    function uploadFile($input_name, $allowed_types, $max_size, $required = false) {
        global $target_dir;

        if (empty($_FILES[$input_name]["name"]) && empty($_POST['camera_' . $input_name])) {
            if ($required) {
                die("<script>alert('Missing required file: $input_name'); window.history.back();</script>");
            }
            return null;
        }

        // Handle camera capture for picture
        if ($input_name === 'picture' && !empty($_POST['camera_picture'])) {
            $timestamp = time();
            $random = rand(1000, 9999);
            $filename = "picture_" . $timestamp . "_" . $random . ".jpg";
            $target_file = $target_dir . $filename;
            
            $image_data = $_POST['camera_picture'];
            $image_data = str_replace('data:image/jpeg;base64,', '', $image_data);
            $image_data = str_replace('data:image/png;base64,', '', $image_data);
            $image_data = str_replace(' ', '+', $image_data);
            $decoded_image = base64_decode($image_data);
            
            if ($decoded_image === false) {
                die("<script>alert('Failed to process camera image. Please try again or use gallery upload.'); window.history.back();</script>");
            }
            
            // Verify decoded image size
            if (strlen($decoded_image) > $max_size) {
                $max_mb = $max_size / (1024 * 1024);
                $actual_mb = round(strlen($decoded_image) / (1024 * 1024), 2);
                die("<script>alert('Camera image is too large. Maximum size: {$max_mb}MB. Your image: {$actual_mb}MB'); window.history.back();</script>");
            }
            
            if (file_put_contents($target_file, $decoded_image) === false) {
                // Additional debugging
                $error_msg = error_get_last();
                die("<script>alert('Failed to save camera image. Error: " . ($error_msg ? addslashes($error_msg['message']) : 'Unknown error') . "'); window.history.back();</script>");
            }
            
            // Verify file was created
            if (!file_exists($target_file)) {
                die("<script>alert('Image file was not created. Please check server permissions.'); window.history.back();</script>");
            }
            
            return $filename;
        }

        // Handle regular file upload
        if (empty($_FILES[$input_name]["name"])) {
            if ($required) {
                die("<script>alert('Missing required file: $input_name'); window.history.back();</script>");
            }
            return null;
        }

        // Check for upload errors
        if ($_FILES[$input_name]["error"] !== UPLOAD_ERR_OK) {
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => 'File is too large (exceeds server limit)',
                UPLOAD_ERR_FORM_SIZE => 'File is too large',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
            ];
            $error_msg = isset($error_messages[$_FILES[$input_name]["error"]]) 
                ? $error_messages[$_FILES[$input_name]["error"]] 
                : 'Unknown upload error';
            die("<script>alert('Upload error for $input_name: $error_msg'); window.history.back();</script>");
        }

        $timestamp = time();
        $random = rand(1000, 9999);
        $extension = strtolower(pathinfo($_FILES[$input_name]["name"], PATHINFO_EXTENSION));
        $filename = $input_name . "_" . $timestamp . "_" . $random . "." . $extension;
        $target_file = $target_dir . $filename;

        if (!in_array($extension, $allowed_types)) {
            die("<script>alert('Invalid file type for $input_name. Allowed types: " . implode(', ', $allowed_types) . "'); window.history.back();</script>");
        }

        if ($_FILES[$input_name]["size"] > $max_size) {
            $max_mb = $max_size / (1024 * 1024);
            $actual_mb = round($_FILES[$input_name]["size"] / (1024 * 1024), 2);
            die("<script>alert('File $input_name is too large. Maximum size: {$max_mb}MB. Your file: {$actual_mb}MB'); window.history.back();</script>");
        }

        if (!move_uploaded_file($_FILES[$input_name]["tmp_name"], $target_file)) {
            $error_msg = error_get_last();
            die("<script>alert('Failed to upload $input_name. Error: " . ($error_msg ? addslashes($error_msg['message']) : 'Unknown error') . ". Please contact administrator.'); window.history.back();</script>");
        }
        
        // Verify file was moved successfully
        if (!file_exists($target_file)) {
            die("<script>alert('File $input_name was not saved properly. Please try again.'); window.history.back();</script>");
        }

        return $filename;
    }

    // Upload files with 50MB limit for ALL files
    $picture_name = uploadFile("picture", ['jpg', 'jpeg', 'png', 'gif'], 52428800, true); // 50MB
    $resume_name = uploadFile("resume", ['pdf', 'doc', 'docx'], 52428800); // 50MB
    $birth_cert = uploadFile("birth_certificate", ['pdf', 'jpg', 'jpeg', 'png'], 52428800); // 50MB
    $nbi_clear = uploadFile("nbi_clearance", ['pdf', 'jpg', 'jpeg', 'png'], 52428800); // 50MB
    $brgy_clear = uploadFile("barangay_clearance", ['pdf', 'jpg', 'jpeg', 'png'], 52428800); // 50MB
    $voter_id = uploadFile("voter_id", ['pdf', 'jpg', 'jpeg', 'png'], 52428800); // 50MB
    $drug_test = uploadFile("drug_test_clearance", ['pdf', 'jpg', 'jpeg', 'png'], 52428800); // 50MB

    // Insert into database
    $sql = "INSERT INTO workers (
        username, password, first_name, middle_initial, last_name, skills, other_skills, service_fee, begy, contact_num,
        residential_address, age, gender, date_of_birth, picture, resume, birth_certificate, 
        nbi_clearance, barangay_clearance, voter_id, drug_test_clearance, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssdssissssssssss",
        $username, $password, $first_name, $middle_initial, $last_name, $add_skill, $other_skills, $service_fee, $begy, $contact_num,
        $residential_address, $age, $gender, $date_of_birth, $picture_name, $resume_name, $birth_cert,
        $nbi_clear, $brgy_clear, $voter_id, $drug_test
    );

    if ($stmt->execute()) {
        echo "<script>alert('Registration submitted successfully! An administrator will review your application before you can log in.'); window.location='login_worker.php';</script>";
    } else {
        echo "<script>alert('Error: " . addslashes($stmt->error) . "'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
}

// Fetch distinct skills from the database for the dropdown
$skills_sql = "SELECT DISTINCT skills FROM workers WHERE skills IS NOT NULL AND skills != ''";
$skills_result = $conn->query($skills_sql);

$existing_skills = [];
while ($row = $skills_result->fetch_assoc()) {
    $existing_skills[] = htmlspecialchars($row['skills']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skilled Worker Registration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/register_worker.css">
    <style>
        /* Camera Modal Styles */
        .camera-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
        }

        .camera-modal-content {
            position: relative;
            margin: 2% auto;
            width: 90%;
            max-width: 800px;
            text-align: center;
        }

        .camera-modal-header {
            color: white;
            padding: 20px;
            font-size: 24px;
        }

        #camera-video {
            width: 100%;
            max-width: 640px;
            border-radius: 10px;
            margin: 20px 0;
            transform: scaleX(-1);
        }

        #camera-canvas {
            display: none;
        }

        .camera-controls {
            margin: 20px 0;
        }

        .camera-btn {
            background-color: #4CAF50;
            color: white;
            padding: 12px 30px;
            margin: 0 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .camera-btn:hover {
            background-color: #45a049;
        }

        .camera-btn.capture {
            background-color: #2196F3;
        }

        .camera-btn.capture:hover {
            background-color: #0b7dda;
        }

        .camera-btn.cancel {
            background-color: #f44336;
        }

        .camera-btn.cancel:hover {
            background-color: #da190b;
        }

        .upload-options {
            display: flex;
            gap: 15px;
            margin-top: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .upload-option-btn {
            flex: 1;
            min-width: 150px;
            max-width: 200px;
            padding: 12px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .upload-option-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .upload-option-btn i {
            font-size: 18px;
        }

        /* Password toggle styles */
        .password-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-input-wrapper .form-control {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.3s ease;
            user-select: none;
        }

        .toggle-password:hover {
            color: #667eea;
        }

        .toggle-password:focus {
            outline: none;
        }

        .toggle-password svg {
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="page-container">
        <div class="page-header">
            <h1>Skilled Worker Registration</h1>
            <p>Join our community of skilled professionals and connect with clients looking for your services.</p>
        </div>

        <div class="form-container">
            <div class="form-header">
                <h2>Create Your Worker Profile</h2>
                <p>Fill in the form below to showcase your skills and start receiving job requests.</p>
                <p class="approval-notice"><i class="fas fa-info-circle"></i> Note: Your account will require administrator approval before you can log in.</p>
            </div>

            <form action="register_worker.php" method="POST" enctype="multipart/form-data" id="worker-form" onsubmit="return validateForm()">
                <div class="form-body">
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="fas fa-user"></i> Account Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="username">Email</label>
                                <input type="email" id="username" name="username" class="form-control" required>
                                <div class="form-help">Enter a valid email address</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="password">Password</label>
                                <div class="password-input-wrapper">
                                    <input type="password" id="password" name="password" class="form-control" required>
                                    <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                                        <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path id="eyePath" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle id="eyeCircle" cx="12" cy="12" r="3"></circle>
                                            <line id="eyeSlash" x1="0" y1="0" x2="0" y2="0" style="display: none;"></line>
                                        </svg>
                                    </button>
                                </div>
                                <div class="form-help">Use a strong password</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><i class="fas fa-id-card"></i> Personal Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="middle_initial">Middle Initial</label>
                                <input type="text" id="middle_initial" name="middle_initial" class="form-control" maxlength="2" placeholder="e.g., A">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="date_of_birth">Date of Birth</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" required onchange="calculateAge()">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="age">Age</label>
                                <input type="number" id="age" name="age" class="form-control" required min="18" readonly>
                                <div class="form-help">Automatically calculated from date of birth</div>
                            </div>
                        
                            <div class="form-group">
                                <label class="form-label" for="gender">Gender</label>
                                <select name="gender" id="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="contact_num">Contact Number</label>
                                <input type="text" id="contact_num" name="contact_num" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="begy">Barangay</label>
                                <input type="text" id="begy" name="begy" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="residential_address">Residential Address</label>
                                <input type="text" id="residential_address" name="residential_address" class="form-control" placeholder="e.g., Blk 10 Lot 48 Street Name" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><i class="fas fa-tools"></i> Skills & Services</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="existing_skills">Select or Add Skills</label>
                                <div class="custom-select-wrapper">
                                    <select id="existing_skills" class="form-control form-select" onchange="setSkill()">
                                        <option value="">-- Select Skill --</option>
                                        <?php foreach ($existing_skills as $skill): ?>
                                            <option value="<?php echo $skill; ?>"><?php echo $skill; ?></option>
                                        <?php endforeach; ?>
                                        <option value="custom">Add a new skill</option>
                                    </select>
                                </div>
                                <input type="text" id="add_skill" name="add_skill" class="form-control" style="margin-top: 0.75rem;" placeholder="Type your skill here" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="other_skills">Other Skills (Put N/A if none)</label>
                                <textarea id="other_skills" name="other_skills" class="form-control" rows="3" placeholder="" required></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="service_fee">Service Fee</label>
                                <div class="currency-wrapper">
                                    <input type="number" id="service_fee" name="service_fee" class="form-control currency-input" step="0.01" min="0" required>
                                </div>
                                <div class="form-help">Set your rate for the service you provide</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><i class="fas fa-file-upload"></i> Profile Documents</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="picture">2x2 Picture</label>
                                
                                <!-- Upload Options -->
                                <div class="upload-options">
                                    <button type="button" class="upload-option-btn" onclick="document.getElementById('picture').click()">
                                        <i class="fas fa-images"></i>
                                        <span>Choose from Gallery</span>
                                    </button>
                                    <button type="button" class="upload-option-btn" onclick="openCamera()">
                                        <i class="fas fa-camera"></i>
                                        <span>Take Photo</span>
                                    </button>
                                </div>
                                
                                <input type="file" id="picture" name="picture" class="file-input" accept="image/*" style="display: none;" onchange="previewImage(this, 'picture-image', 'picture-preview', 'picture-name')">
                                <input type="hidden" id="camera_picture" name="camera_picture">
                                
                                <div id="picture-preview" class="file-preview">
                                    <img id="picture-image" src="#" alt="Picture Preview">
                                    <span id="picture-name" class="file-name"></span>
                                </div>
                                <div class="form-help">Max size: 50MB. Required for your profile</div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="resume">Resume (Optional)</label>
                                <div class="file-input-container">
                                    <input type="file" id="resume" name="resume" class="file-input" accept=".pdf,.doc,.docx" onchange="previewFile(this, 'resume-preview', 'resume-name')">
                                    <label for="resume" class="file-input-label">
                                        <i class="fas fa-file-alt"></i>
                                        <span>Upload your resume (PDF, DOC)</span>
                                    </label>
                                </div>
                                <div id="resume-preview" class="file-preview">
                                    <i class="fas fa-file-pdf fa-3x" style="color: var(--primary);"></i>
                                    <span id="resume-name" class="file-name"></span>
                                </div>
                                <div class="form-help">Max size: 50MB. Highlight your experience</div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="barangay_clearance">Barangay Clearance</label>
                                <div class="file-input-container">
                                    <input type="file" id="barangay_clearance" name="barangay_clearance" class="file-input" accept=".pdf,.jpg,.jpeg,.png" required onchange="previewFileOrImage(this, 'brgy-preview', 'brgy-name', 'brgy-image')">
                                    <label for="barangay_clearance" class="file-input-label">
                                        <i class="fas fa-home"></i>
                                        <span>Upload your Barangay Clearance</span>
                                    </label>
                                </div>
                                <div id="brgy-preview" class="file-preview">
                                    <img id="brgy-image" src="#" alt="Barangay Clearance Preview" style="display: none;">
                                    <i id="brgy-icon" class="fas fa-file-pdf fa-3x" style="color: var(--primary);"></i>
                                    <span id="brgy-name" class="file-name"></span>
                                </div>
                                <div class="form-help">Max size: 50MB. Verifies your residency</div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="voter_id">Upload Any Government's ID</label>
                                <div class="file-input-container">
                                    <input type="file" id="voter_id" name="voter_id" class="file-input" accept=".pdf,.jpg,.jpeg,.png" required onchange="previewFileOrImage(this, 'voter-preview', 'voter-name', 'voter-image')">
                                    <label for="voter_id" class="file-input-label">
                                        <i class="fas fa-vote-yea"></i>
                                        <span>Upload your Voter's ID</span>
                                    </label>
                                </div>
                                <div id="voter-preview" class="file-preview">
                                    <img id="voter-image" src="#" alt="Voter ID Preview" style="display: none;">
                                    <i id="voter-icon" class="fas fa-file-pdf fa-3x" style="color: var(--primary);"></i>
                                    <span id="voter-name" class="file-name"></span>
                                </div>
                                <div class="form-help">Max size: 50MB. Used for validation</div>
                            </div>
                        </div>
                    </div>


                </div>

                <div class="form-footer">
                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        <i class="fas fa-user-plus"></i> Submit Application
                    </button>
                    <div class="login-link">
                        Already registered? <a href="login_worker.php">Log in here</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Camera Modal -->
    <div id="cameraModal" class="camera-modal">
        <div class="camera-modal-content">
            <div class="camera-modal-header">
                <h2>Take Your Photo</h2>
            </div>
            <video id="camera-video" autoplay playsinline></video>
            <canvas id="camera-canvas"></canvas>
            <div class="camera-controls">
                <button type="button" class="camera-btn capture" onclick="capturePhoto()">
                    <i class="fas fa-camera"></i> Capture Photo
                </button>
                <button type="button" class="camera-btn cancel" onclick="closeCamera()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    <script>
    let videoStream = null;

    // Password toggle function
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const eyePath = document.getElementById('eyePath');
        const eyeCircle = document.getElementById('eyeCircle');
        const eyeSlash = document.getElementById('eyeSlash');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeSlash.setAttribute('x1', '3');
            eyeSlash.setAttribute('y1', '3');
            eyeSlash.setAttribute('x2', '21');
            eyeSlash.setAttribute('y2', '21');
            eyeSlash.style.display = 'block';
        } else {
            passwordInput.type = 'password';
            eyeSlash.style.display = 'none';
        }
    }

    // Open camera with better error handling and constraints
    async function openCamera() {
        const modal = document.getElementById('cameraModal');
        const video = document.getElementById('camera-video');
        
        // Check if getUserMedia is supported
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Camera access is not supported on this browser. Please use the gallery upload option or try a different browser (Chrome, Firefox, or Safari).');
            return;
        }
        
        try {
            // Stop any existing stream first
            if (videoStream) {
                videoStream.getTracks().forEach(track => track.stop());
            }
            
            // Try with different constraints for better compatibility
            const constraints = {
                video: {
                    facingMode: 'user',
                    width: { ideal: 1280, max: 1920 },
                    height: { ideal: 720, max: 1080 }
                },
                audio: false
            };
            
            videoStream = await navigator.mediaDevices.getUserMedia(constraints);
            
            // Set video source and wait for it to load
            video.srcObject = videoStream;
            
            // Wait for video to be ready
            video.onloadedmetadata = function() {
                video.play().then(() => {
                    modal.style.display = 'block';
                }).catch(err => {
                    console.error('Video play error:', err);
                    alert('Unable to start video playback. Please try again or use gallery upload.');
                    closeCamera();
                });
            };
            
        } catch (error) {
            console.error('Camera access error:', error);
            
            let errorMessage = 'Unable to access camera. ';
            
            if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                errorMessage += 'Camera permission was denied. Please:\n\n';
                errorMessage += '1. Click the camera icon in your browser\'s address bar\n';
                errorMessage += '2. Allow camera access for this website\n';
                errorMessage += '3. Refresh the page and try again\n\n';
                errorMessage += 'Or use the "Choose from Gallery" option instead.';
            } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
                errorMessage += 'No camera found on this device. Please use the "Choose from Gallery" option instead.';
            } else if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
                errorMessage += 'Camera is already in use by another application. Please close other apps using the camera and try again.';
            } else if (error.name === 'OverconstrainedError') {
                errorMessage += 'Camera constraints could not be satisfied. Please try the "Choose from Gallery" option.';
            } else if (error.name === 'SecurityError') {
                errorMessage += 'Camera access is blocked due to security settings. Please use HTTPS or the "Choose from Gallery" option.';
            } else {
                errorMessage += 'Please ensure:\n';
                errorMessage += '- You have granted camera permissions\n';
                errorMessage += '- Your device has a working camera\n';
                errorMessage += '- No other app is using the camera\n\n';
                errorMessage += 'Or use the "Choose from Gallery" option instead.';
            }
            
            alert(errorMessage);
            closeCamera();
        }
    }

    // Close camera
    function closeCamera() {
        const modal = document.getElementById('cameraModal');
        const video = document.getElementById('camera-video');
        
        if (videoStream) {
            videoStream.getTracks().forEach(track => {
                track.stop();
            });
            videoStream = null;
        }
        
        if (video.srcObject) {
            video.srcObject = null;
        }
        
        modal.style.display = 'none';
    }

    // Capture photo from camera with compression
    function capturePhoto() {
        const video = document.getElementById('camera-video');
        const canvas = document.getElementById('camera-canvas');
        const preview = document.getElementById('picture-image');
        const previewContainer = document.getElementById('picture-preview');
        const fileNameElement = document.getElementById('picture-name');
        const cameraPictureInput = document.getElementById('camera_picture');
        const fileInput = document.getElementById('picture');
        
        // Check if video is actually playing
        if (video.readyState !== video.HAVE_ENOUGH_DATA) {
            alert('Camera is still loading. Please wait a moment and try again.');
            return;
        }
        
        // Set canvas dimensions to match video
        canvas.width = video.videoWidth || 640;
        canvas.height = video.videoHeight || 480;
        
        // Draw the video frame to canvas (mirrored)
        const context = canvas.getContext('2d');
        context.translate(canvas.width, 0);
        context.scale(-1, 1);
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        context.setTransform(1, 0, 0, 1, 0, 0);
        
        // Convert canvas to compressed JPEG
        let quality = 0.7;
        let imageData = canvas.toDataURL('image/jpeg', quality);
        
        // Compress further if needed (keep under ~7MB base64)
        while (imageData.length > 10000000 && quality > 0.1) {
            quality -= 0.1;
            imageData = canvas.toDataURL('image/jpeg', quality);
        }
        
        if (imageData.length > 15000000) {
            alert('Photo is too large even after compression. Please try using the gallery upload option instead.');
            return;
        }
        
        // Display preview
        preview.src = imageData;
        preview.style.display = 'block';
        fileNameElement.textContent = 'Camera Photo - ' + new Date().toLocaleString();
        previewContainer.style.display = 'flex';
        
        // Store base64 data in hidden input
        cameraPictureInput.value = imageData;
        
        // Clear file input
        fileInput.value = '';
        
        // Close camera
        closeCamera();
        
        alert('Photo captured successfully! You can now submit the form.');
    }

    // File size validation - INCREASED TO 50MB
    function validateFileSize(file, maxSizeMB = 50) {
        const maxSize = maxSizeMB * 1024 * 1024;
        
        if (file && file.size > maxSize) {
            alert('File size must be less than ' + maxSizeMB + 'MB. Your file is ' + (file.size / (1024 * 1024)).toFixed(2) + 'MB');
            return false;
        }
        return true;
    }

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
                alert('You must be at least 18 years old to register.');
                dobInput.value = '';
                ageInput.value = '';
            }
        }
    }

    function setSkill() {
        const selectElement = document.getElementById("existing_skills");
        const inputElement = document.getElementById("add_skill");
        
        if (selectElement.value === "custom") {
            inputElement.value = "";
            inputElement.focus();
        } else {
            inputElement.value = selectElement.value;
        }
    }

    function previewImage(input, imgId, previewContainerId, fileNameId) {
        const preview = document.getElementById(imgId);
        const previewContainer = document.getElementById(previewContainerId);
        const fileNameElement = document.getElementById(fileNameId);
        const cameraPictureInput = document.getElementById('camera_picture');
        
        if (input.files && input.files[0]) {
            const file = input.files[0];
            
            if (!validateFileSize(file, 50)) {
                input.value = '';
                return;
            }
            
            // Clear camera data when file is selected
            if (cameraPictureInput) {
                cameraPictureInput.value = '';
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                fileNameElement.textContent = file.name;
                previewContainer.style.display = 'flex';
            }
            reader.readAsDataURL(file);
        } else {
            previewContainer.style.display = 'none';
        }
    }

    function previewFile(input, previewContainerId, fileNameId) {
        const previewContainer = document.getElementById(previewContainerId);
        const fileNameElement = document.getElementById(fileNameId);
        
        if (input.files && input.files[0]) {
            if (!validateFileSize(input.files[0], 50)) {
                input.value = '';
                return;
            }
            
            fileNameElement.textContent = input.files[0].name;
            previewContainer.style.display = 'flex';
        } else {
            previewContainer.style.display = 'none';
        }
    }

    function previewFileOrImage(input, previewContainerId, fileNameId, imageId) {
        const previewContainer = document.getElementById(previewContainerId);
        const fileNameElement = document.getElementById(fileNameId);
        const imageElement = document.getElementById(imageId);
        const iconElement = document.getElementById(previewContainerId.replace('-preview', '-icon'));
        
        if (input.files && input.files[0]) {
            const file = input.files[0];
            
            if (!validateFileSize(file, 50)) {
                input.value = '';
                return;
            }
            
            fileNameElement.textContent = file.name;
            
            if (file.type.match('image.*')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imageElement.src = e.target.result;
                    imageElement.style.display = 'block';
                    if (iconElement) iconElement.style.display = 'none';
                }
                reader.readAsDataURL(file);
            } else {
                if (imageElement) imageElement.style.display = 'none';
                if (iconElement) iconElement.style.display = 'block';
            }
            
            previewContainer.style.display = 'flex';
        } else {
            previewContainer.style.display = 'none';
        }
    }

    function validateForm() {
        const form = document.getElementById('worker-form');
        
        // Validate email format
        const emailField = document.getElementById('username');
        const emailValue = emailField.value.trim();
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!emailValue || !emailPattern.test(emailValue)) {
            emailField.classList.add('invalid');
            emailField.scrollIntoView({behavior: 'smooth', block: 'center'});
            emailField.focus();
            alert('Please enter a valid email address with @ and domain (e.g., julius@gmail.com)');
            return false;
        } else {
            emailField.classList.remove('invalid');
        }

        // Check if picture is provided (either file or camera)
        const pictureFile = document.getElementById('picture');
        const cameraPicture = document.getElementById('camera_picture');
        
        if (!pictureFile.files.length && !cameraPicture.value) {
            alert('Please upload your 2x2 picture either from gallery or take a photo using camera.');
            pictureFile.closest('.form-group').scrollIntoView({behavior: 'smooth', block: 'center'});
            return false;
        }
        
        // Check all other required fields
        let isValid = true;
        let firstInvalidField = null;
        
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (field.id === 'username') return;
            if (field.id === 'picture' && (!pictureFile.files.length && cameraPicture.value)) return;
            
            const value = field.value.trim();
            
            if (!value) {
                field.classList.add('invalid');
                isValid = false;
                
                if (!firstInvalidField) {
                    firstInvalidField = field;
                }
            } else {
                field.classList.remove('invalid');
            }
        });
        
        if (!isValid && firstInvalidField) {
            firstInvalidField.scrollIntoView({behavior: 'smooth', block: 'center'});
            firstInvalidField.focus();
            
            const label = firstInvalidField.closest('.form-group')?.querySelector('.form-label');
            const fieldName = label ? label.textContent : 'This field';
            alert(`Please fill in: ${fieldName}`);
            return false;
        }
        
        // Show loading indicator
        const submitBtn = document.getElementById('submit-btn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading... Please wait (this may take a moment for large files)';
        
        return true;
    }

    const form = document.getElementById('worker-form');

    form.querySelectorAll('input, select, textarea').forEach(field => {
        field.addEventListener('input', function() {
            this.classList.remove('invalid');
        });
    });

    // Close camera modal if user clicks outside
    window.onclick = function(event) {
        const modal = document.getElementById('cameraModal');
        if (event.target == modal) {
            closeCamera();
        }
    }
    </script>
</body>
</html>
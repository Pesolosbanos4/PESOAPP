<?php
// Set PHP upload limits (add at the very top)
ini_set('upload_max_filesize', '10M');
ini_set('post_max_size', '10M');
ini_set('max_execution_time', '300');
ini_set('memory_limit', '256M');

include('db.php'); // Database connection file

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and collect form data
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $begy = mysqli_real_escape_string($conn, $_POST['begy']);
    $residential_address = mysqli_real_escape_string($conn, $_POST['residential_address']);
    $contact_num = mysqli_real_escape_string($conn, $_POST['contact_num']);
    $age = intval($_POST['age']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);

    // Check if username already exists
    $check_sql = "SELECT id FROM clients WHERE username = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        echo "<script>alert('Username already exists. Please choose a different one.'); window.history.back();</script>";
        exit();
    }
    $check_stmt->close();

    // Handle file uploads with unique names
    $target_dir = "uploads/";
    
    // Create uploads directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    // Generate unique filenames to avoid conflicts
    $timestamp = time();
    $random = rand(1000, 9999);
    
    // Handle picture upload (could be from file or camera)
    $picture_name = "";
    if (isset($_FILES["picture"]) && $_FILES["picture"]["error"] === UPLOAD_ERR_OK) {
        $picture_extension = strtolower(pathinfo($_FILES["picture"]["name"], PATHINFO_EXTENSION));
        $picture_name = "picture_" . $timestamp . "_" . $random . "." . $picture_extension;
    } elseif (isset($_POST['camera_picture']) && !empty($_POST['camera_picture'])) {
        // Handle base64 image from camera
        $picture_name = "picture_" . $timestamp . "_" . $random . ".png";
        $image_data = $_POST['camera_picture'];
        
        // Remove data:image/png;base64, prefix
        $image_data = str_replace('data:image/png;base64,', '', $image_data);
        $image_data = str_replace(' ', '+', $image_data);
        $decoded_image = base64_decode($image_data);
        
        file_put_contents($target_dir . $picture_name, $decoded_image);
    }
    
    $id_picture_extension = strtolower(pathinfo($_FILES["id_picture"]["name"], PATHINFO_EXTENSION));
    $barangay_clearance_extension = strtolower(pathinfo($_FILES["barangay_clearance"]["name"], PATHINFO_EXTENSION));
    
    $id_picture_name = "id_" . $timestamp . "_" . $random . "." . $id_picture_extension;
    $barangay_clearance_name = "clearance_" . $timestamp . "_" . $random . "." . $barangay_clearance_extension;

    // Validate picture if uploaded via file
    if (isset($_FILES["picture"]) && $_FILES["picture"]["error"] === UPLOAD_ERR_OK) {
        $check_picture = getimagesize($_FILES["picture"]["tmp_name"]);
        if ($check_picture === false) {
            echo "<script>alert('Picture is not a valid image.'); window.history.back();</script>";
            exit();
        }
        
        // Check file size
        $maxFileSize = 10 * 1024 * 1024;
        if ($_FILES["picture"]["size"] > $maxFileSize) {
            echo "<script>alert('Picture file is too large. Maximum file size is 10MB.'); window.history.back();</script>";
            exit();
        }
        
        // Allow only JPG, JPEG, PNG
        $allowed_types = ['jpg', 'jpeg', 'png'];
        if (!in_array($picture_extension, $allowed_types)) {
            echo "<script>alert('Only JPG, JPEG, and PNG files are allowed for picture.'); window.history.back();</script>";
            exit();
        }
    }

    // Check file size for other documents
    $maxFileSize = 10 * 1024 * 1024;
    if ($_FILES["id_picture"]["size"] > $maxFileSize || $_FILES["barangay_clearance"]["size"] > $maxFileSize) {
        echo "<script>alert('One of your files is too large. Maximum file size is 10MB per file.'); window.history.back();</script>";
        exit();
    }

    // Allow only JPG, JPEG, PNG for documents
    $allowed_types = ['jpg', 'jpeg', 'png'];
    if (!in_array($id_picture_extension, $allowed_types) || !in_array($barangay_clearance_extension, $allowed_types)) {
        echo "<script>alert('Only JPG, JPEG, and PNG files are allowed.'); window.history.back();</script>";
        exit();
    }

    // Verify files exist before moving
    if (!isset($_FILES["id_picture"]["tmp_name"]) || !isset($_FILES["barangay_clearance"]["tmp_name"])) {
        echo "<script>alert('Please select all required files.'); window.history.back();</script>";
        exit();
    }
    
    // Check for upload errors
    if ($_FILES["id_picture"]["error"] !== UPLOAD_ERR_OK || $_FILES["barangay_clearance"]["error"] !== UPLOAD_ERR_OK) {
        echo "<script>alert('File upload error. Please try again with smaller files.'); window.history.back();</script>";
        exit();
    }
    
    // Move uploaded files
    $picture_uploaded = true;
    if (isset($_FILES["picture"]) && $_FILES["picture"]["error"] === UPLOAD_ERR_OK) {
        $picture_uploaded = move_uploaded_file($_FILES["picture"]["tmp_name"], $target_dir . $picture_name);
    }
    
    $id_uploaded = move_uploaded_file($_FILES["id_picture"]["tmp_name"], $target_dir . $id_picture_name);
    $clearance_uploaded = move_uploaded_file($_FILES["barangay_clearance"]["tmp_name"], $target_dir . $barangay_clearance_name);
    
    if (!$picture_uploaded || !$id_uploaded || !$clearance_uploaded) {
        echo "<script>alert('Error uploading your files. Please check folder permissions and try again.'); window.history.back();</script>";
        exit();
    }

    // Insert into database with gender and date_of_birth
    $sql = "INSERT INTO clients (username, password, full_name, begy, residential_address, contact_num, picture, id_picture, barangay_clearance, age, date_of_birth, gender)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssssssss", $username, $password, $full_name, $begy, $residential_address, $contact_num, $picture_name, $id_picture_name, $barangay_clearance_name, $age, $date_of_birth, $gender);

    if ($stmt->execute()) {
        echo "<script>alert('Registration successful! Please log in.'); window.location.href='login_client.php';</script>";
    } else {
        echo "<script>alert('Error: " . addslashes($stmt->error) . "'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
    exit();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Registration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/register_client.css">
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
        }

        .upload-option-btn {
            flex: 1;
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
<div class="container">
    <div class="card">
        <div class="card-header">
            <h1>Create Your Account</h1>
            <p>Join our community and unlock exclusive benefits</p>
        </div>
        <div class="card-body">
            <form action="register_client.php" method="POST" enctype="multipart/form-data" id="registrationForm">
                <div class="form-main-container">
                    <!-- Account Information Section -->
                    <div class="form-section">
                        <h3 class="section-title">Account Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="username">Email</label>
                                <div class="input-group">
                                    <input type="text" id="username" name="username" class="form-control" required>
                                    <i class="fas fa-user input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="password">Password</label>
                                <div class="input-group password-input-wrapper">
                                    <input type="password" id="password" name="password" class="form-control" required>
                                    <i class="fas fa-lock input-icon"></i>
                                    <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                                        <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path id="eyePath" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle id="eyeCircle" cx="12" cy="12" r="3"></circle>
                                            <line id="eyeSlash" x1="0" y1="0" x2="0" y2="0" style="display: none;"></line>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Personal Information Section -->
                    <div class="form-section">
                        <h3 class="section-title">Personal Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="full_name">Full Name</label>
                                <div class="input-group">
                                    <input type="text" id="full_name" name="full_name" class="form-control" required>
                                    <i class="fas fa-id-card input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="date_of_birth">Date of Birth</label>
                                <div class="input-group">
                                    <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" required>
                                    <i class="fas fa-birthday-cake input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="age">Age</label>
                                <div class="input-group">
                                    <input type="number" id="age" name="age" class="form-control" readonly required>
                                    <i class="fas fa-calendar input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="gender">Gender</label>
                                <div class="input-group">
                                    <select id="gender" name="gender" class="form-control" required>
                                        <option value="">Select Gender</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                    <i class="fas fa-venus-mars input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="begy">Barangay</label>
                                <div class="input-group">
                                    <input type="text" id="begy" name="begy" class="form-control" required>
                                    <i class="fas fa-map-marker-alt input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="contact_num">Contact Number</label>
                                <div class="input-group">
                                    <input type="text" id="contact_num" name="contact_num" class="form-control" required>
                                    <i class="fas fa-phone input-icon"></i>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="residential_address">Residential Address</label>
                            <div class="input-group">
                                <input type="text" id="residential_address" name="residential_address" class="form-control" required>
                                <i class="fas fa-home input-icon"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="picture">Upload Your Photo</label>
                            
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
                            
                            <input type="file" id="picture" name="picture" accept="image/*" style="display: none;">
                            <input type="hidden" id="camera_picture" name="camera_picture">
                            
                            <div id="preview-container" style="display: none; margin-top: 20px;">
                                <img id="image-preview" src="#" alt="Preview" style="max-width: 300px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                            </div>
                        </div>
                    </div>

                    <!-- Required Documents Section -->
                    <div class="form-section">
                        <h3 class="section-title">Required Documents</h3>
                        <div class="documents-grid">
                            <!-- Valid ID Upload -->
                            <div class="form-group">
                                <label for="id_picture">Upload Any Government ID</label>
                                <input type="file" id="id_picture" name="id_picture" accept="image/*" required>
                                <label for="id_picture" class="document-upload-label" id="id_picture_label">
                                    <i class="fas fa-id-card"></i>
                                    <span class="upload-text">Click to upload your Valid ID</span>
                                    <p class="help-text">JPG, JPEG, or PNG (Max: 10MB)</p>
                                </label>
                                <div class="document-preview-container" id="id_picture_preview_container">
                                    <img class="document-preview" id="id_picture_preview" src="#" alt="ID Preview">
                                    <p class="file-name" id="id_picture_filename"></p>
                                </div>
                            </div>

                            <!-- Barangay Clearance Upload -->
                            <div class="form-group">
                                <label for="barangay_clearance">Upload Barangay Clearance</label>
                                <input type="file" id="barangay_clearance" name="barangay_clearance" accept="image/*" required>
                                <label for="barangay_clearance" class="document-upload-label" id="barangay_clearance_label">
                                    <i class="fas fa-file-alt"></i>
                                    <span class="upload-text">Click to upload your Barangay Clearance</span>
                                    <p class="help-text">JPG, JPEG, or PNG (Max: 10MB)</p>
                                </label>
                                <div class="document-preview-container" id="barangay_clearance_preview_container">
                                    <img class="document-preview" id="barangay_clearance_preview" src="#" alt="Barangay Clearance Preview">
                                    <p class="file-name" id="barangay_clearance_filename"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn" id="submitBtn">Create Account</button>
                
                <div class="login-link">
                    Already have an account? <a href="login_client.php">Sign in</a>
                </div>
            </form>
        </div>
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
            // Show eye with slash (password visible)
            eyeSlash.setAttribute('x1', '3');
            eyeSlash.setAttribute('y1', '3');
            eyeSlash.setAttribute('x2', '21');
            eyeSlash.setAttribute('y2', '21');
            eyeSlash.style.display = 'block';
        } else {
            passwordInput.type = 'password';
            // Hide slash (password hidden)
            eyeSlash.style.display = 'none';
        }
    }

    // Auto-calculate age from date of birth
    document.getElementById('date_of_birth').addEventListener('change', function() {
        const dob = new Date(this.value);
        const today = new Date();
        let age = today.getFullYear() - dob.getFullYear();
        const monthDiff = today.getMonth() - dob.getMonth();
        
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
            age--;
        }
        
        document.getElementById('age').value = age;
    });

    // Open camera
    async function openCamera() {
        const modal = document.getElementById('cameraModal');
        const video = document.getElementById('camera-video');
        
        try {
            videoStream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    facingMode: 'user',
                    width: { ideal: 640 },
                    height: { ideal: 480 }
                } 
            });
            video.srcObject = videoStream;
            modal.style.display = 'block';
        } catch (error) {
            alert('Unable to access camera. Please ensure you have granted camera permissions or use the gallery upload option.');
            console.error('Camera error:', error);
        }
    }

    // Close camera
    function closeCamera() {
        const modal = document.getElementById('cameraModal');
        const video = document.getElementById('camera-video');
        
        if (videoStream) {
            videoStream.getTracks().forEach(track => track.stop());
            videoStream = null;
        }
        
        video.srcObject = null;
        modal.style.display = 'none';
    }

    // Capture photo from camera
    function capturePhoto() {
        const video = document.getElementById('camera-video');
        const canvas = document.getElementById('camera-canvas');
        const preview = document.getElementById('image-preview');
        const previewContainer = document.getElementById('preview-container');
        const cameraPictureInput = document.getElementById('camera_picture');
        
        // Set canvas dimensions to match video
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        // Draw video frame to canvas (flip horizontally to mirror)
        const context = canvas.getContext('2d');
        context.translate(canvas.width, 0);
        context.scale(-1, 1);
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        context.setTransform(1, 0, 0, 1, 0, 0); // Reset transform
        
        // Convert canvas to base64 image
        const imageData = canvas.toDataURL('image/png');
        
        // Display preview
        preview.src = imageData;
        previewContainer.style.display = 'block';
        
        // Store base64 data in hidden input
        cameraPictureInput.value = imageData;
        
        // Close camera
        closeCamera();
    }

    // Client-side file size validation (10MB)
    function validateFileSize(input) {
        const maxSize = 10 * 1024 * 1024;
        const file = input.files[0];
        
        if (file && file.size > maxSize) {
            alert('File size must be less than 10MB. Your file is ' + (file.size / (1024 * 1024)).toFixed(2) + 'MB');
            input.value = '';
            return false;
        }
        return true;
    }

    // Preview uploaded image from gallery
    document.getElementById('picture').addEventListener('change', function(e) {
        if (!validateFileSize(this)) return;
        
        const preview = document.getElementById('image-preview');
        const previewContainer = document.getElementById('preview-container');
        const cameraPictureInput = document.getElementById('camera_picture');
        const file = e.target.files[0];
        
        if (file) {
            // Clear camera data if switching to file upload
            cameraPictureInput.value = '';
            
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                previewContainer.style.display = 'block';
            }
            
            reader.readAsDataURL(file);
        }
    });
    
    // Document preview functionality
    function setupFilePreview(inputId, previewContainerId, previewImageId, labelId, filenameId) {
        document.getElementById(inputId).addEventListener('change', function(e) {
            if (!validateFileSize(this)) return;
            
            const preview = document.getElementById(previewImageId);
            const previewContainer = document.getElementById(previewContainerId);
            const filenameElement = document.getElementById(filenameId);
            const label = document.getElementById(labelId);
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    previewContainer.style.display = 'block';
                    filenameElement.textContent = file.name;
                    label.classList.add('document-uploaded');
                }
                
                reader.readAsDataURL(file);
            }
        });
    }

    setupFilePreview('id_picture', 'id_picture_preview_container', 'id_picture_preview', 'id_picture_label', 'id_picture_filename');
    setupFilePreview('barangay_clearance', 'barangay_clearance_preview_container', 'barangay_clearance_preview', 'barangay_clearance_label', 'barangay_clearance_filename');

    // Form validation before submission
    document.getElementById('registrationForm').addEventListener('submit', function(e) {
        const fileInput = document.getElementById('picture');
        const cameraInput = document.getElementById('camera_picture');
        
        // Check if either file or camera photo is provided
        if (!fileInput.files.length && !cameraInput.value) {
            e.preventDefault();
            alert('Please upload your photo either from gallery or take a photo using camera.');
            return false;
        }
        
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating Account...';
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
<?php 
session_start(); 
include('db.php');  

if (!isset($_SESSION['worker_username'])) {     
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";     
    exit(); 
}  

$worker_username = $_SESSION['worker_username'];  

// Fetch worker ID and verification status based on session username
$query = "SELECT id, verified, gov_id, work_history FROM workers WHERE username = ?"; 
$stmt = $conn->prepare($query); 
$stmt->bind_param("s", $worker_username); 
$stmt->execute(); 
$result = $stmt->get_result(); 
$worker = $result->fetch_assoc(); 
$worker_id = $worker['id'];

// Check verification status
$isVerified = ($worker['verified'] == 1);
$hasSubmittedVerification = (!empty($worker['gov_id']) && trim($worker['gov_id']) != '' && $worker['gov_id'] != null && strpos($worker['gov_id'], 'uploads/') !== false);
$isPendingVerification = ($hasSubmittedVerification && !$isVerified);

// Handle form submission (only if not already verified)
if ($_SERVER["REQUEST_METHOD"] == "POST" && !$isVerified) {     
    $work_history = trim($_POST['work_history']);      
    
    if (isset($_FILES['gov_id']) && $_FILES['gov_id']['error'] == 0) {         
        $target_dir = "uploads/ids/";          
        
        // Ensure directory exists         
        if (!is_dir($target_dir)) {             
            mkdir($target_dir, 0777, true);         
        }          
        
        $file_name = basename($_FILES["gov_id"]["name"]);         
        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);         
        $new_filename = "worker_" . $worker_username . "_" . time() . "." . $file_ext;         
        $target_file = $target_dir . $new_filename;          
        
        if (move_uploaded_file($_FILES["gov_id"]["tmp_name"], $target_file)) {             
            // Update worker profile             
            $sql = "UPDATE workers SET gov_id = ?, work_history = ?, verified = 0 WHERE id = ?";             
            $stmt = $conn->prepare($sql);             
            $stmt->bind_param("ssi", $target_file, $work_history, $worker_id);              
            
            if ($stmt->execute()) {                 
                echo "<script>alert('Verification request submitted! Please wait for admin approval.'); window.location='worker_home.php';</script>";             
            } else {                 
                echo "<script>alert('Error updating profile: " . $stmt->error . "');</script>";             
            }         
        } else {             
            echo "<script>alert('Error uploading file!');</script>";         
        }     
    } else {         
        echo "<script>alert('Please upload a valid ID!');</script>";     
    } 
} 
?>  

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Verification - Worker Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/worker_home.css">
    <style>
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
        
        /* Adjust header padding */
        .sidebar-header {
            padding: 15px 20px;
        }
        
        .sidebar.collapsed .sidebar-header h2 {
            font-size: 0;
        }
        
        @media (max-width: 576px) {
            .sidebar-logo img {
                max-width: 100px;
            }
        }

        /* Additional styles specific to verification page */
        .verification-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .verification-header {
            background-color: var(--primary);
            color: white;
            padding: 1.5rem;
            border-radius: 8px 8px 0 0;
            margin-bottom: 0;
        }

        .verification-header.pending {
            background-color: blue;
        }

        .verification-header.verified {
            background-color: var(--success);
        }

        .verification-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .verification-header p {
            opacity: 0.95;
            font-size: 0.95rem;
            margin: 0;
        }

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            background-color: rgba(255, 255, 255, 0.2);
            margin-top: 0.75rem;
        }

        .info-section {
            background-color: rgba(245, 158, 11, 0.1);
            border-left: 4px solid var(--warning);
            padding: 1.25rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
        }

        .info-section h3 {
            color: var(--warning);
            margin-bottom: 0.75rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-section p {
            color: var(--secondary);
            margin: 0;
            line-height: 1.6;
        }

        .section-title {
            color: var(--primary);
            font-size: 1.1rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid rgba(37, 99, 235, 0.1);
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            font-size: 0.95rem;
            color: var(--dark);
        }

        .submitted-file {
            padding: 1rem;
            background-color: rgba(241, 245, 249, 0.5);
            border-radius: 6px;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .file-icon {
            width: 20px;
            height: 20px;
            margin-right: 0.75rem;
            color: var(--secondary);
        }

        .help-text {
            font-size: 0.8rem;
            color: var(--secondary);
            margin-top: 0.5rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 0.95rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .btn-disabled {
            background-color: #94a3b8;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .btn-disabled:hover {
            background-color: #94a3b8;
            transform: none;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background-color: rgba(241, 245, 249, 0.8);
            color: var(--dark);
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background-color: rgba(241, 245, 249, 1);
            transform: translateX(-2px);
        }

        @media (max-width: 768px) {
            .verification-header h2 {
                font-size: 1.25rem;
            }

            .verification-header p {
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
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
                        <a href="edit_worker_profile.php" class="nav-link">
                            <i class="fas fa-user-edit"></i>
                            <span>Edit Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_wordcloud.php" class="nav-link">
                            <i class="fas fa-graduation-cap"></i>
                            <span>Training Assesment Form</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="upload_verification.php" class="nav-link active">
                            <i class="fas fa-id-card"></i>
                            <span>Upload Verification</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manage_hires.php" class="nav-link">
                            <i class="fas fa-tasks"></i>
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

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="page-header">
                <h1>Upload Verification</h1>
                <div class="breadcrumb">Dashboard > Upload Verification</div>
            </div>

            <div class="verification-container">
                <div class="card">
                    <div class="verification-header <?php echo $isVerified ? 'verified' : ($isPendingVerification ? 'pending' : ''); ?>">
                        <h2>Worker Verification</h2>
                        <p>
                            <?php if ($isVerified): ?>
                                Your verification has been approved and you are now a verified worker
                            <?php elseif ($isPendingVerification): ?>
                                Your verification documents are currently under review by our admin team
                            <?php else: ?>
                                Complete your verification to access all worker features
                            <?php endif; ?>
                        </p>
                        <?php if ($isVerified): ?>
                            <div class="status-badge">✓ Verified</div>
                        <?php elseif ($isPendingVerification): ?>
                            <div class="status-badge">⏳ Pending Review</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-body">
                        <?php if ($isPendingVerification): ?>
                            <div class="info-section">
                                <h3><i class="fas fa-clock"></i> Verification Pending</h3>
                                <p>Your verification documents have been submitted and are waiting for admin approval. We'll notify you once the review is complete. You can view your submitted information below.</p>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <h3 class="section-title">Identity Verification</h3>
                            
                            <div class="form-group">
                                <label for="gov_id">Government-Issued ID</label>
                                
                                <?php if ($hasSubmittedVerification): ?>
                                    <div class="submitted-file">
                                        <div style="display: flex; align-items: center;">
                                            <svg class="file-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                            </svg>
                                            <span>ID Document Submitted</span>
                                        </div>
                                        <span style="color: <?php echo $isVerified ? 'var(--success)' : 'var(--warning)'; ?>; font-weight: 500;">
                                            <?php echo $isVerified ? '✓ Verified' : '⏳ Pending'; ?>
                                        </span>
                                    </div>
                                    <p class="help-text">Your ID has been submitted for verification</p>
                                <?php else: ?>
                                    <input type="file" name="gov_id" id="gov_id" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                                    <p class="help-text">Accepted formats: JPG, PNG, PDF (Max 5MB)</p>
                                <?php endif; ?>
                            </div>
                            
                            <h3 class="section-title">Professional Experience</h3>
                            
                            <div class="form-group">
                                <label for="work_history">Work History</label>
                                <textarea name="work_history" id="work_history" class="form-control" <?php echo $hasSubmittedVerification ? 'readonly' : ''; ?>><?php echo htmlspecialchars($worker['work_history'] ?? ''); ?></textarea>
                                <p class="help-text">Include your job title, company name, and duration of employment</p>
                            </div>
                            
                            <?php if (!$hasSubmittedVerification): ?>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-upload"></i> Submit Verification
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-disabled" disabled>
                                    <i class="fas fa-check"></i> Verification Submitted
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <div style="text-align: center; margin-top: 1.5rem;">
                    <a href="worker_home.php" class="back-button">
                        <i class="fas fa-arrow-left"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Sidebar State Management Script (same as worker_home.php)
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            // Create toggle button
            const sidebarToggle = document.createElement('button');
            sidebarToggle.className = 'sidebar-toggle';
            sidebarToggle.id = 'sidebarToggle';
            sidebarToggle.innerHTML = '<i class="fas fa-chevron-left"></i>';
            document.body.appendChild(sidebarToggle);
            
            // Function to apply sidebar state
            function applySidebarState(isCollapsed) {
                if (isCollapsed) {
                    sidebar.classList.add('collapsed');
                    sidebar.classList.remove('expanded');
                    mainContent.classList.add('expanded');
                    sidebarToggle.classList.add('collapsed');
                    sidebarToggle.classList.remove('expanded');
                } else {
                    sidebar.classList.remove('collapsed');
                    sidebar.classList.add('expanded');
                    mainContent.classList.remove('expanded');
                    sidebarToggle.classList.remove('collapsed');
                    sidebarToggle.classList.add('expanded');
                }
            }
            
            // Get saved state from localStorage
            const savedState = localStorage.getItem('sidebarCollapsed');
            const screenWidth = window.innerWidth;
            
            // Determine initial state
            let initialCollapsed;
            if (savedState !== null) {
                // Use saved state if available
                initialCollapsed = savedState === 'true';
            } else {
                // Default based on screen size
                initialCollapsed = screenWidth <= 992;
            }
            
            // Apply initial state
            applySidebarState(initialCollapsed);
            
            // Toggle sidebar on button click
            sidebarToggle.addEventListener('click', function() {
                const isCurrentlyCollapsed = sidebar.classList.contains('collapsed');
                const newState = !isCurrentlyCollapsed;
                
                applySidebarState(newState);
                
                // Save state to localStorage
                localStorage.setItem('sidebarCollapsed', newState);
            });
            
            // Mobile overlay for closing sidebar
            if (window.innerWidth <= 576) {
                const overlay = document.createElement('div');
                overlay.className = 'sidebar-overlay';
                overlay.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none;';
                document.body.appendChild(overlay);
                
                // Show overlay when sidebar is expanded on mobile
                const checkOverlay = function() {
                    if (sidebar.classList.contains('expanded') && window.innerWidth <= 576) {
                        overlay.style.display = 'block';
                    } else {
                        overlay.style.display = 'none';
                    }
                };
                
                sidebarToggle.addEventListener('click', checkOverlay);
                
                overlay.addEventListener('click', function() {
                    applySidebarState(true);
                    localStorage.setItem('sidebarCollapsed', 'true');
                    overlay.style.display = 'none';
                });
            }
            
            // Handle active nav link
            const currentLocation = location.href;
            const menuItems = document.querySelectorAll('.nav-link');
            menuItems.forEach(item => {
                if(item.href === currentLocation) {
                    item.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>
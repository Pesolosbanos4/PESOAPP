<?php
session_start();
include('db.php');

// Check if the worker is logged in
if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

$worker_username = $_SESSION['worker_username'];
// UPDATED to use first_name, middle_initial, last_name
$sql = "SELECT CONCAT(first_name, ' ', IFNULL(CONCAT(middle_initial, '. '), ''), last_name) as full_name, 
        contact_num, skills, other_skills, begy 
        FROM workers 
        WHERE username = '$worker_username'";
$result = mysqli_query($conn, $sql);
$worker_details = mysqli_fetch_assoc($result);

// Fetch all skills from workers table
$sql_worker_skills = "SELECT skills, other_skills FROM workers";
$result_worker_skills = mysqli_query($conn, $sql_worker_skills);

// Fetch skills from training requests
$sql_training_skills = "SELECT skill_to_train FROM training_requests";
$result_training_skills = mysqli_query($conn, $sql_training_skills);

$skills_set = [];

// Process worker skills
while ($row = mysqli_fetch_assoc($result_worker_skills)) {
    // Process 'skills' column
    if (!empty($row['skills'])) {
        $skills = explode(',', $row['skills']);
        foreach ($skills as $skill) {
            $skill = trim($skill);
            if ($skill !== '') {
                $skills_set[] = $skill;
            }
        }
    }
    
    // Process 'other_skills' column
    if (!empty($row['other_skills'])) {
        $other_skills = explode(',', $row['other_skills']);
        foreach ($other_skills as $skill) {
            $skill = trim($skill);
            if ($skill !== '') {
                $skills_set[] = $skill;
            }
        }
    }
}

// Process training request skills
while ($row = mysqli_fetch_assoc($result_training_skills)) {
    if (!empty($row['skill_to_train'])) {
        $skill = trim($row['skill_to_train']);
        if ($skill !== '') {
            $skills_set[] = $skill;
        }
    }
}

// Remove duplicates and sort alphabetically
$skills_set = array_unique($skills_set);
sort($skills_set);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Training - Worker Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/worker_wordcloud.css">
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

        /* Other Skill Input - Hidden by default */
        #otherSkillInput {
            display: none;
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
                        <a href="edit_worker_profile.php" class="nav-link">
                            <i class="fas fa-user-edit"></i>
                            <span>Edit Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_wordcloud.php" class="nav-link active">
                            <i class="fas fa-graduation-cap"></i>
                            <span>Training Assessment Form</span>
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
            <div class="header">
                <div class="container">
                    <div class="header-content">
                        <h1 class="page-title">Skills Training Request</h1>
                        <a href="worker_home.php" class="back-link">
                            <i class="fas fa-arrow-left"></i> Back to Home
                        </a>
                    </div>
                </div>
            </div>

            <div class="container">
                <div class="card">
                    <div class="user-info">
                        <div class="info-item">
                            <span class="info-label">Your Name</span>
                            <span class="info-value"><?php echo htmlspecialchars($worker_details['full_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Contact Number</span>
                            <span class="info-value"><?php echo htmlspecialchars($worker_details['contact_num']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Barangay</span>
                            <span class="info-value"><?php echo htmlspecialchars($worker_details['begy']); ?></span>
                        </div>
                    </div>

                    <form action="submit_training_request.php" method="post">
                        <h2 class="form-section-title">Training Details</h2>
                        
                        <div class="form-group">
                            <label for="skill_to_train" class="form-label">Select Skill to Train</label>
                            <select name="skill_to_train" id="skill_to_train" class="form-control" onchange="toggleOtherSkillBox()" required>
                                <option value="">--Choose Skill--</option>
                                
                                <?php if (count($skills_set) > 0): ?>
                                    <optgroup label="Available Skills">
                                        <?php foreach ($skills_set as $skill): ?>
                                            <option value="<?php echo htmlspecialchars($skill); ?>"><?php echo htmlspecialchars(ucfirst($skill)); ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endif; ?>
                                
                                <option value="other">Other (not listed)</option>
                            </select>
                        </div>

                        <div class="form-group" id="otherSkillInput">
                            <label for="other_skill" class="form-label">Enter New Skill</label>
                            <input type="text" name="other_skill" id="other_skill" class="form-control" placeholder="Please specify the skill you want to learn">
                        </div>

                        <div class="form-group">
                            <label for="motivation" class="form-label">Why do you want to learn this skill?</label>
                            <textarea name="motivation" id="motivation" class="form-control" placeholder="Explain how this skill will benefit you and your career goals..." required></textarea>
                        </div>

                        <div class="submit-container">
                            <button type="submit" class="btn submit-btn">
                                <i class="fas fa-paper-plane"></i> Submit Request
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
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

        // Toggle Other Skill Input
        function toggleOtherSkillBox() {
            const skillSelect = document.getElementById('skill_to_train');
            const otherSkillInput = document.getElementById('otherSkillInput');
            
            if (skillSelect.value === 'other') {
                otherSkillInput.style.display = 'block';
                document.getElementById('other_skill').setAttribute('required', 'required');
            } else {
                otherSkillInput.style.display = 'none';
                document.getElementById('other_skill').removeAttribute('required');
                document.getElementById('other_skill').value = '';
            }
        }
    </script>
</body>
</html>
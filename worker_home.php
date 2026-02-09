<?php
session_start();
include('db.php');

if (!isset($_SESSION['worker_username'])) {
    header("Location: login_worker.php");
    exit();
}

$worker_username = htmlspecialchars($_SESSION['worker_username']);

// Fetch Worker Info
$sql = "SELECT id, points, last_point_reset FROM workers WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$worker_result = $stmt->get_result();
$worker = $worker_result->fetch_assoc();
$worker_id = $worker['id'];
$points = $worker['points'];
$last_reset = $worker['last_point_reset'];

// Refresh points if 1 month has passed
$current_time = new DateTime();
$last_reset_time = new DateTime($last_reset);
$interval = $current_time->diff($last_reset_time);

if ($interval->m >= 1 || $interval->y > 0) {
    $points = min(500, 100);
    $update_points = $conn->prepare("UPDATE workers SET points = ?, last_point_reset = NOW() WHERE id = ?");
    $update_points->bind_param("ii", $points, $worker_id);
    $update_points->execute();
}

// Mark Job as Completed
if (isset($_POST['done_working'])) {
    $hire_id = intval($_POST['hire_id']);
    $update_hires_sql = "UPDATE hires SET status = 'Completed' WHERE worker_id = ? AND id = ?";
    $update_hires_stmt = $conn->prepare($update_hires_sql);
    $update_hires_stmt->bind_param("ii", $worker_id, $hire_id);
    $update_hires_stmt->execute();
    echo "<script>alert('Job marked as completed successfully!'); window.location='worker_home.php';</script>";
    exit();
}

// Fetch Scheduled Hires
$schedule_sql = "SELECT h.id AS hire_id, j.job_title, j.job_description, 
                        h.schedule_date, h.schedule_time, 
                        h.client_username, c.full_name AS client_name, 
                        c.begy, c.residential_address
                 FROM hires h
                 LEFT JOIN job_offers j ON h.job_id = j.id
                 LEFT JOIN clients c ON h.client_id = c.id
                 WHERE h.worker_id = ? AND (h.status = 'Accepted' OR h.status = 'On Duty')";
$schedule_stmt = $conn->prepare($schedule_sql);
$schedule_stmt->bind_param("i", $worker_id);
$schedule_stmt->execute();
$schedule_result = $schedule_stmt->get_result();

// Fetch Available Job Offers
$job_sql = "SELECT j.id, j.job_title, j.job_description, j.schedule_date, j.schedule_time, 
                    j.client_id, c.full_name AS client_name, c.begy
             FROM job_offers j
             JOIN clients c ON j.client_id = c.id
             WHERE j.status = 'Pending'";
$job_result = $conn->query($job_sql);

// Notifications
$notif_sql = "SELECT client_username, schedule_date, schedule_time, created_at
              FROM hires 
              WHERE worker_id = ? 
              ORDER BY created_at DESC";
$notif_stmt = $conn->prepare($notif_sql);
$notif_stmt->bind_param("i", $worker_id);
$notif_stmt->execute();
$notif_result = $notif_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Dashboard</title>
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
                        <a href="worker_home.php" class="nav-link active">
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
        
        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="page-header">
                <h1>Hello, <?php echo $worker_username; ?>!</h1>
                <div class="alert alert-info" style="margin: 20px;">
                    <strong>Your Points:</strong> <?php echo $points; ?>
                </div>
                <div class="breadcrumb">Dashboard > Home</div>
            </div>

            <!-- Scheduled Hires Section -->
            <div class="card">
                <div class="card-header">
                    <h2>My Scheduled Jobs</h2>
                </div>
                <div class="card-body">
                    <?php if ($schedule_result->num_rows > 0): ?>
                        <!-- Table view for larger screens -->
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Description</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Client</th>
                                        <th>Location</th>
                                        <th>Residential Address</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($schedule = $schedule_result->fetch_assoc()): ?>
                                        <?php 
                                            $today = date('Y-m-d');
                                            $show_map = ($today === $schedule['schedule_date']);
                                            $date_formatted = date('M d, Y', strtotime($schedule['schedule_date']));
                                            $time_formatted = date('h:i A', strtotime($schedule['schedule_time']));
                                        ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($schedule['job_title']); ?></strong></td>
                                            <td><?php echo htmlspecialchars(substr($schedule['job_description'], 0, 50)) . (strlen($schedule['job_description']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo $date_formatted; ?></td>
                                            <td><?php echo $time_formatted; ?></td>
                                            <td><?php echo htmlspecialchars($schedule['client_name']); ?></td>
                                            <td><?php echo htmlspecialchars($schedule['begy']); ?></td>
                                            <td><?php echo htmlspecialchars($schedule['residential_address']); ?></td>
                                            <td>
                                                <form method="POST">
                                                    <input type="hidden" name="hire_id" value="<?php echo $schedule['hire_id']; ?>">
                                                    <button type="submit" name="done_working" class="btn btn-success btn-sm">
                                                        <i class="fas fa-check"></i> Complete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Mobile view schedule cards -->
                        <div class="schedule-grid">
                            <?php 
                            $schedule_result->data_seek(0);
                            while ($schedule = $schedule_result->fetch_assoc()): 
                                $today = date('Y-m-d');
                                $show_map = ($today === $schedule['schedule_date']);
                                $date_formatted = date('M d, Y', strtotime($schedule['schedule_date']));
                                $time_formatted = date('h:i A', strtotime($schedule['schedule_time']));
                            ?>
                                <div class="schedule-card">
                                    <div class="schedule-card-header">
                                        <div class="schedule-card-title"><?php echo htmlspecialchars($schedule['job_title']); ?></div>
                                        <div class="badge badge-success">Scheduled</div>
                                    </div>
                                    <div class="schedule-card-body">
                                        <div>
                                            <span class="schedule-card-label">Description</span>
                                            <span class="schedule-card-value"><?php echo htmlspecialchars(substr($schedule['job_description'], 0, 100)) . (strlen($schedule['job_description']) > 100 ? '...' : ''); ?></span>
                                        </div>
                                        <div>
                                            <span class="schedule-card-label">Client</span>
                                            <span class="schedule-card-value"><?php echo htmlspecialchars($schedule['client_name']); ?></span>
                                        </div>
                                        <div>
                                            <span class="schedule-card-label">Schedule</span>
                                            <span class="schedule-card-value"><?php echo $date_formatted . ' at ' . $time_formatted; ?></span>
                                        </div>
                                        <div>
                                            <span class="schedule-card-label">Location</span>
                                            <span class="schedule-card-value"><?php echo htmlspecialchars($schedule['begy']); ?></span>
                                        </div>
                                        <div>
                                            <span class="schedule-card-label">Address</span>
                                            <span class="schedule-card-value"><?php echo htmlspecialchars($schedule['residential_address']); ?></span>
                                        </div>
                                    </div>
                                    <div class="schedule-card-footer">
                                        <form method="POST">
                                            <input type="hidden" name="hire_id" value="<?php echo $schedule['hire_id']; ?>">
                                            <button type="submit" name="done_working" class="btn btn-success btn-sm">
                                                <i class="fas fa-check"></i> Mark as Complete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state" style="text-align: center; padding: 2rem 0;">
                            <i class="fas fa-calendar-alt" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                            <h3>No Scheduled Jobs</h3>
                            <p>You don't have any scheduled jobs at the moment. Check available job offers below.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Notifications</h2>
                </div>
                <div class="card-body">
                    <?php if ($notif_result->num_rows > 0): ?>
                        <div class="notification-list">
                            <?php while ($notif = $notif_result->fetch_assoc()): ?>
                                <div class="notification-item">
                                    <div class="notification-message">
                                        <?php 
                                            if (isset($notif['message'])) {
                                                echo htmlspecialchars($notif['message']);
                                            } else {
                                                echo "Someone wants to hire you, Check manage hires to accept or cancel.";
                                            }
                                        ?>
                                    </div>
                                    <div class="notification-time">
                                        <?php 
                                            echo isset($notif['created_at']) 
                                                ? date("F j, Y, g:i A", strtotime($notif['created_at'])) 
                                                : "";
                                        ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No notifications yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Appointment Notification</h2>
                </div>
                <div class="card-body">
                    <?php
                    $notif_sql = "SELECT message, created_at FROM notification_worker WHERE worker_id = ?";
                    $notif_stmt = $conn->prepare($notif_sql);
                    $notif_stmt->bind_param("i", $worker_id);
                    $notif_stmt->execute();
                    $notif_result = $notif_stmt->get_result();
                    ?>

                    <?php if ($notif_result->num_rows > 0): ?>
                        <div class="notification-list">
                            <?php while ($notif = $notif_result->fetch_assoc()): ?>
                                <div class="notification-item">
                                    <div class="notification-message">
                                        <?php 
                                            echo isset($notif['message']) ? htmlspecialchars($notif['message']) : "You have a new notification.";
                                        ?>
                                    </div>
                                    <div class="notification-time">
                                        <?php 
                                            echo isset($notif['created_at']) && !empty($notif['created_at']) 
                                                ? date("F j, Y, g:i A", strtotime($notif['created_at'])) 
                                                : "Unknown Date";
                                        ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No notifications yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Available Jobs Section -->
            <div class="card">
                <div class="card-header">
                    <h2>Available Job Offers</h2>
                </div>
                <div class="card-body">
                    <?php if ($job_result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Description</th>
                                        <th>Schedule</th>
                                        <th>Client</th>
                                        <th>Location</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($job = $job_result->fetch_assoc()): ?>
                                        <?php 
                                            $date_formatted = date('M d, Y', strtotime($job['schedule_date']));
                                            $time_formatted = date('h:i A', strtotime($job['schedule_time']));
                                        ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($job['job_title']); ?></strong></td>
                                            <td><?php echo htmlspecialchars(substr($job['job_description'], 0, 50)) . (strlen($job['job_description']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo $date_formatted . ' at ' . $time_formatted; ?></td>
                                            <td><?php echo htmlspecialchars($job['client_name']); ?></td>
                                            <td><?php echo htmlspecialchars($job['begy']); ?></td>
                                            <td>
                                                <form method="POST" action="accept_job.php">
                                                    <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-handshake"></i> Accept
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile view job cards -->
                        <?php if ($job_result && $job_result->num_rows > 0): ?>
                            <div class="job-grid">
                                <?php 
                                $job_result->data_seek(0);
                                while ($job = $job_result->fetch_assoc()): 
                                    $date_formatted = date('M d, Y', strtotime($job['schedule_date']));
                                    $time_formatted = date('h:i A', strtotime($job['schedule_time']));
                                ?>
                                    <div class="job-card">
                                        <div class="job-card-header">
                                            <div class="job-card-title"><?php echo htmlspecialchars($job['job_title']); ?></div>
                                            <div class="badge badge-warning">Available</div>
                                        </div>
                                        <div class="job-card-body">
                                            <div>
                                                <span class="job-card-label">Description</span>
                                                <span class="job-card-value"><?php echo htmlspecialchars(substr($job['job_description'], 0, 100)) . (strlen($job['job_description']) > 100 ? '...' : ''); ?></span>
                                            </div>
                                            <div>
                                                <span class="job-card-label">Client</span>
                                                <span class="job-card-value"><?php echo htmlspecialchars($job['client_name']); ?></span>
                                            </div>
                                            <div>
                                                <span class="job-card-label">Schedule</span>
                                                <span class="job-card-value"><?php echo $date_formatted . ' at ' . $time_formatted; ?></span>
                                            </div>
                                            <div>
                                                <span class="job-card-label">Location</span>
                                                <span class="job-card-value"><?php echo htmlspecialchars($job['begy']); ?></span>
                                            </div>
                                        </div>
                                        <div class="job-card-footer">
                                            <form method="POST" action="accept_job.php">
                                                <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-handshake"></i> Accept Job
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state" style="text-align: center; padding: 2rem 0;">
                            <i class="fas fa-briefcase" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                            <h3>No Job Offers</h3>
                            <p>There are no available job offers at the moment. Please check back later.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Sidebar State Management Script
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

<?php $conn->close(); ?>
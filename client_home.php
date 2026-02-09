<?php
session_start();
include('db.php'); // Include your database connection

// Check if the client is logged in
if (!isset($_SESSION['client_username'])) {
    header("Location: login_client.php");
    exit();
}

// Retrieve the client's username
$client_username = htmlspecialchars($_SESSION['client_username']);

// Fetch client ID
$sql = "SELECT id FROM clients WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $client_username);
$stmt->execute();
$client_result = $stmt->get_result();
$client = $client_result->fetch_assoc();
$client_id = $client['id'];

// Fetch client points and last reset date
$points_sql = "SELECT points, last_reset FROM clients WHERE id = ?";
$points_stmt = $conn->prepare($points_sql);
$points_stmt->bind_param("i", $client_id);
$points_stmt->execute();
$points_result = $points_stmt->get_result();
$points_data = $points_result->fetch_assoc();
$points = $points_data['points'];
$last_reset = $points_data['last_reset'];

// Note: Automatic points reset is now handled by the cron job via automatic_reset_points.php
// This code still handles the case if a user logs in and their points need to be reset
if (strtotime($last_reset) < strtotime('-1 month') || $last_reset === null) {
    // Reset points to 100 and update last reset date
    $update_points_sql = "UPDATE clients SET points = 100, last_reset = NOW() WHERE id = ?";
    $update_points_stmt = $conn->prepare($update_points_sql);
    $update_points_stmt->bind_param("i", $client_id);
    $update_points_stmt->execute();
    $points = 100;
    
    // Create notification for the client
    $message = "Your points have been automatically reset to 100.";
    $notify_sql = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
    $notify_stmt = $conn->prepare($notify_sql);
    $notify_stmt->bind_param("is", $client_id, $message);
    $notify_stmt->execute();
}

// Auto-expire job offers that are older than 2 days and still pending
$expire_sql = "UPDATE job_offers 
               SET status = 'Expired' 
               WHERE client_id = ? 
               AND status = 'Pending' 
               AND DATEDIFF(NOW(), created_at) >= 2";
$expire_stmt = $conn->prepare($expire_sql);
$expire_stmt->bind_param("i", $client_id);
$expire_stmt->execute();

// Fetch hire schedules (now includes accepted job offers)
$schedule_sql = "
    SELECT 
        h.id AS hire_id,
        w.first_name AS worker_name,
        w.skills,
        h.schedule_date,
        h.schedule_time,
        h.status,
        NULL AS cancel_reason,
        'hires' AS source
    FROM hires h
    JOIN workers w ON h.worker_id = w.id
    WHERE h.client_id = ?
    
    UNION
    
    SELECT 
        jo.id AS hire_id,
        w.first_name AS worker_name,
        w.skills,
        jo.schedule_date,
        jo.schedule_time,
        CASE 
            WHEN jo.status = 'Accepted' THEN 'On Duty'
            ELSE jo.status
        END AS status,
        NULL AS cancel_reason,
        'job_offers' AS source
    FROM job_offers jo
    JOIN workers w ON jo.accepted_by = w.id
    WHERE jo.client_id = ? AND jo.status = 'Accepted'
    
    UNION
    
    SELECT 
        h.id AS hire_id,
        w.first_name AS worker_name,
        w.skills,
        h.schedule_date,
        h.schedule_time,
        h.status,
        cl.reason AS cancel_reason,
        'hires' AS source
    FROM hires h
    JOIN workers w ON h.worker_id = w.id
    LEFT JOIN hire_cancellation_logs cl ON cl.hire_id = h.id
    WHERE h.client_id = ? AND h.status = 'Cancelled'
    
    UNION
    
    SELECT 
        j.id AS hire_id,
        w.first_name AS worker_name,
        w.skills,
        j.schedule_date,
        j.schedule_time,
        j.status,
        cl.reason AS cancel_reason,
        'job_offers' AS source
    FROM job_offers j
    JOIN workers w ON j.accepted_by = w.id
    LEFT JOIN hire_cancellation_logs cl ON cl.hire_id = j.id
    WHERE j.client_id = ? AND j.status = 'Cancelled'
";

$schedule_stmt = $conn->prepare($schedule_sql);
$schedule_stmt->bind_param("iiii", $client_id, $client_id, $client_id, $client_id);
$schedule_stmt->execute();
$schedule_result = $schedule_stmt->get_result();

// Fetch notifications
$notif_sql = "SELECT message, created_at FROM notifications WHERE client_id = ? ORDER BY created_at DESC";
$notif_stmt = $conn->prepare($notif_sql);
$notif_stmt->bind_param("i", $client_id);
$notif_stmt->execute();
$notif_result = $notif_stmt->get_result();

// Mark job as done
if (isset($_POST['done_working'])) {
    $hire_id = intval($_POST['hire_id']);
    $source = isset($_POST['source']) ? $_POST['source'] : '';  

    if (!empty($source) && in_array($source, ['hires', 'job_offers'])) {  
        $update_sql = "UPDATE $source SET status = 'Completed' WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $hire_id);

        if ($update_stmt->execute()) {
            // Fetch worker's first name for feedback
            $worker_sql = "
                SELECT w.first_name 
                FROM $source s
                JOIN workers w ON " . 
                ($source == 'hires' ? "s.worker_id = w.id" : "s.accepted_by = w.id") . 
                " WHERE s.id = ?";
                    
            $worker_stmt = $conn->prepare($worker_sql);
            $worker_stmt->bind_param("i", $hire_id);
            $worker_stmt->execute();
            $worker_result = $worker_stmt->get_result();
            $worker = $worker_result->fetch_assoc();
            $worker_name = urlencode($worker['first_name']); 

            echo "
            <script>
                if (confirm('Job marked as completed! Do you want to leave feedback for the worker?')) {
                    window.location.href = 'feedback_form.php?worker_name=$worker_name';
                } else {
                    window.location.href = 'client_home.php';
                }
            </script>";
        } else {
            echo "<script>alert('Failed to mark job as completed. Please try again.'); window.location='client_home.php';</script>";
        }
    } else {
        echo "<script>alert('Invalid source. Unable to mark job as completed.'); window.location='client_home.php';</script>";
    }
}

// Post a job offer (check points)
if (isset($_POST['post_job'])) {
    // Deduct points and check if client has enough points
    if ($points >= 20) {
        $new_points = $points - 20;

        // Update points in the database
        $update_points_sql = "UPDATE clients SET points = ? WHERE id = ?";
        $update_points_stmt = $conn->prepare($update_points_sql);
        $update_points_stmt->bind_param("ii", $new_points, $client_id);
        $update_points_stmt->execute();

        // Proceed with posting the job offer
        $job_title = htmlspecialchars($_POST['job_title']);
        $job_description = htmlspecialchars($_POST['job_description']);
        $schedule_date = $_POST['schedule_date'];
        $schedule_time = $_POST['schedule_time'];

        $post_job_sql = "INSERT INTO job_offers (client_id, job_title, job_description, schedule_date, schedule_time, status, created_at) VALUES (?, ?, ?, ?, ?, 'Pending', NOW())";
        $post_job_stmt = $conn->prepare($post_job_sql);
        $post_job_stmt->bind_param("issss", $client_id, $job_title, $job_description, $schedule_date, $schedule_time);
        $post_job_stmt->execute();

        echo "<script>alert('Job posted successfully! Note: Posts will expire after 2 days if not accepted.'); window.location='client_home.php';</script>";
    } else {
        echo "<script>alert('Insufficient points to post a job.'); window.location='client_home.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Home</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/client_home.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-inner">
                <a href="client_home.php" class="brand">
                    <img src="uploads/peso-1.png" alt="WorkerConnect Logo" class="logo">
                </a>
                <div class="nav-links">
                    <a href="client_home.php" class="active">Dashboard</a>
                    <a href="view_services.php">View Services</a>
                    <a href="client_profile.php">My Profile</a>
                    <a href="edit_client_profile.php">Edit Profile</a>
                    <a href="buy_points.php">Buy Points</a>
                    <a href="chat_worker.php">Messages</a>
                </div>
                <div class="user-nav">
                    <div class="welcome-message">Welcome, <?php echo $client_username; ?></div>
                    <div>Points: <?php echo $points; ?></div>
                    <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
                </div>
            </div>
        </div>
    </header>
    
    <main class="container">
        <div class="dashboard-grid">
            <div class="main-content">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Post a Job Offer</h2>
                        <small style="color: #e74c3c; font-size: 12px;">Note: Job posts expire after 2 days if not accepted</small>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="client_home.php">
                            <div class="form-group">
                                <label for="job_title">Job Title:</label>
                                <input type="text" name="job_title" id="job_title" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="job_description">Job Description:</label>
                                <textarea name="job_description" id="job_description" rows="3" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                    <div>
                                        <label for="schedule_date">Date:</label>
                                        <input type="date" name="schedule_date" id="schedule_date" required>
                                    </div>
                                    <div>
                                        <label for="schedule_time">Time:</label>
                                        <input type="time" name="schedule_time" id="schedule_time" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="post_job" class="btn btn-primary">Post Job (20 Points)</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">My Scheduled Hires</h2>
                    </div>
                    <div class="card-body">
                        <?php if ($schedule_result->num_rows > 0): ?>
                            <div style="overflow-x: auto;">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Worker Name</th>
                                            <th>Skills</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($schedule = $schedule_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($schedule['worker_name']); ?></td>
                                                <td><?php echo htmlspecialchars($schedule['skills']); ?></td>
                                                <td><?php echo htmlspecialchars($schedule['schedule_date']); ?></td>
                                                <td><?php echo htmlspecialchars($schedule['schedule_time']); ?></td>
                                                <td class="<?php echo $schedule['status'] === 'Completed' ? 'status-completed' : ($schedule['status'] === 'On Duty' ? 'status-active' : 'status-pending'); ?>">
                                                    <?php echo htmlspecialchars($schedule['status']); ?>
                                                    <?php if ($schedule['status'] === 'Cancelled' && !empty($schedule['cancel_reason'])): ?>
                                                        <br><small><em>Reason: <?php echo htmlspecialchars($schedule['cancel_reason']); ?></em></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($schedule['status'] === 'On Duty' || $schedule['status'] === 'Accepted'): ?>
                                                        <form method="POST">
                                                            <input type="hidden" name="hire_id" value="<?php echo $schedule['hire_id']; ?>">
                                                            <input type="hidden" name="source" value="<?php echo htmlspecialchars($schedule['source']); ?>">
                                                            <button type="submit" name="done_working" class="btn btn-sm btn-success">Complete</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <em>N/A</em>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>No scheduled hires yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Post History</h2>
                    </div>
                    <div class="card-body">
                        <?php
                        // Fetch job history data
                        $history_sql = "
                            SELECT jo.job_title, w.first_name AS worker_name, jo.schedule_date, jo.schedule_time, jo.status, jo.created_at
                            FROM job_offers jo
                            LEFT JOIN workers w ON jo.accepted_by = w.id
                            WHERE jo.client_id = ?
                            ORDER BY jo.created_at DESC";
                            
                        $history_stmt = $conn->prepare($history_sql);
                        $history_stmt->bind_param("i", $client_id);
                        $history_stmt->execute();
                        $history_result = $history_stmt->get_result();
                        ?>
                        
                        <?php if ($history_result->num_rows > 0): ?>
                            <div style="overflow-x: auto;">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Job Title</th>
                                            <th>Worker Name</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Status</th>
                                            <th>Posted Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($history = $history_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($history['job_title']); ?></td>
                                                <td>
                                                    <?php 
                                                    echo $history['worker_name'] 
                                                        ? htmlspecialchars($history['worker_name']) 
                                                        : 'Not Accepted Yet'; 
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($history['schedule_date']); ?></td>
                                                <td><?php echo htmlspecialchars($history['schedule_time']); ?></td>
                                                <td class="<?php 
                                                    echo ($history['status'] === 'Completed') ? 'status-completed' : (
                                                        ($history['status'] === 'Cancelled') ? 'status-cancelled' : (
                                                            ($history['status'] === 'Expired') ? 'status-expired' : 'status-pending'
                                                        )
                                                    ); ?>">
                                                    <?php echo htmlspecialchars($history['status']); ?>
                                                    <?php if ($history['status'] === 'Expired'): ?>
                                                        <br><small style="color: #95a5a6;"><em>(Auto-expired after 2 days)</em></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($history['created_at'])); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>No job history available.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="sidebar">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Quick Actions</h2>
                    </div>
                    <div class="card-body">
                        <div class="quick-links">
                            <a href="view_services.php" class="btn">Services</a>
                            <a href="client_profile.php" class="btn btn-outline">Profile</a>
                            <a href="edit_client_profile.php" class="btn btn-outline">Edit Profile</a>
                            <a href="chat_worker.php" class="btn btn-outline">Messages</a>
                        </div>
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
                                        <div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div>
                                        <div class="notification-time"><?php echo htmlspecialchars($notif['created_at']); ?></div>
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
            </div>
        </div>
    </main>
    
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> WorkerConnect. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>

<?php
$conn->close();
?>

<style>
    /* Header Navigation Layout */
    .header-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.5rem 0;
    }
    
    /* Logo styles - larger size */
    .brand {
        display: flex;
        align-items: center;
        text-decoration: none;
        flex-shrink: 0;
        margin-right: 1rem;
    }
    
    .logo {
        height: 90px;
        width: auto;
        max-width: 100%;
        object-fit: contain;
        transition: transform 0.2s ease;
    }
    
    .logo:hover {
        transform: scale(1.05);
    }
    
    /* Navigation links in header */
    header .nav-links {
        display: flex;
        gap: 0.5rem;
        flex-grow: 1;
        justify-content: flex-start;
        align-items: center;
        flex-wrap: nowrap;
        overflow-x: auto;
    }
    
    header .nav-links a {
        color: #2c3e50;
        text-decoration: none;
        font-weight: 500;
        padding: 0.5rem 0.75rem;
        border-radius: 4px;
        transition: all 0.3s ease;
        white-space: nowrap;
        font-size: 0.9rem;
    }
    
    header .nav-links a:hover {
        background-color: #ecf0f1;
        color: #3498db;
    }
    
    header .nav-links a.active {
        background-color: #3498db;
        color: white;
    }
    
    /* User navigation */
    .user-nav {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-shrink: 0;
        margin-left: auto;
        font-size: 0.9rem;
    }
    
    .user-nav .welcome-message {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 200px;
    }
    
    /* Tablet responsiveness */
    @media (max-width: 1200px) {
        .logo {
            height: 60px;
        }
        
        header .nav-links {
            gap: 0.4rem;
        }
        
        header .nav-links a {
            padding: 0.4rem 0.6rem;
            font-size: 0.85rem;
        }
        
        .user-nav {
            font-size: 0.85rem;
        }
    }
    
    @media (max-width: 968px) {
        .logo {
            height: 55px;
        }
        
        header .nav-links a {
            padding: 0.35rem 0.5rem;
            font-size: 0.8rem;
        }
        
        .user-nav .welcome-message {
            max-width: 150px;
        }
    }
    
    /* Mobile responsiveness */
    @media (max-width: 768px) {
        .header-inner {
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .logo {
            height: 50px;
        }
        
        header .nav-links {
            order: 3;
            width: 100%;
            justify-content: flex-start;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        header .nav-links a {
            padding: 0.3rem 0.6rem;
            font-size: 0.85rem;
        }
        
        .user-nav {
            flex-wrap: wrap;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
    }
    
    /* Small mobile devices */
    @media (max-width: 480px) {
        .logo {
            height: 40px;
        }
        
        header .nav-links a {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }
    }
    
    /* Additional styles for expired status */
    .status-expired {
        color: #95a5a6;
        font-weight: 600;
        background-color: #ecf0f1;
        padding: 5px 10px;
        border-radius: 4px;
        display: inline-block;
    }
    
    .card-header small {
        display: block;
        margin-top: 5px;
        font-weight: 400;
    }
</style>
<style>
    :root {
    --primary: #2563eb;
    --primary-hover: #1d4ed8;
    --secondary: #0f172a;
    --success: #16a34a;
    --danger: #dc2626;
    --warning: #ea580c;
    --background: #f8fafc;
    --surface: #ffffff;
    --border: #e2e8f0;
    --text-primary: #1e293b;
    --text-secondary: #64748b;
    --text-tertiary: #94a3b8;
    --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
    --shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 1px 2px rgba(0, 0, 0, 0.06);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --radius-sm: 0.25rem;
    --radius: 0.375rem;
    --radius-md: 0.5rem;
    --radius-lg: 0.75rem;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* CRITICAL: Prevent horizontal scrolling at root level */
html {
    overflow-x: hidden;
    width: 100%;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    color: var(--text-primary);
    line-height: 1.5;
    background-color: var(--background);
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    overflow-x: hidden;
    width: 100%;
    position: relative;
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

.container {
    max-width: 1200px;
    width: 100%;
    margin: 0 auto;
    padding: 0 0.75rem;
}

@media (min-width: 768px) {
    .container {
        padding: 0 1.5rem;
    }
}

header {
    background-color: var(--surface);
    box-shadow: var(--shadow-md);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    border-bottom: 1px solid var(--border);
    width: 100%;
    overflow-x: hidden;
}

.header-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    gap: 0.5rem;
    flex-wrap: wrap;
    max-width: 100%;
}

.brand {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--secondary);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-shrink: 0;
}

@media (min-width: 768px) {
    .brand {
        font-size: 1.5rem;
    }
}

.brand-icon {
    background-color: var(--primary);
    color: white;
    width: 2rem;
    height: 2rem;
    border-radius: var(--radius);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}

.user-nav {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    font-size: 0.85rem;
    flex-shrink: 1;
    min-width: 0;
}

@media (min-width: 768px) {
    .user-nav {
        gap: 1rem;
        font-size: 0.9rem;
    }
}

@media (min-width: 992px) {
    .user-nav {
        gap: 1.5rem;
    }
}

.welcome-message {
    font-weight: 600;
    display: none;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 150px;
}

@media (min-width: 768px) {
    .welcome-message {
        display: block;
    }
}

@media (min-width: 992px) {
    .welcome-message {
        max-width: none;
    }
}

nav {
    background-color: var(--surface);
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border);
    margin-bottom: 1.5rem;
    width: 100%;
    overflow-x: hidden;
}

.nav-links {
    display: flex;
    gap: 0.5rem;
    overflow-x: auto;
    overflow-y: hidden;
    padding-bottom: 0.25rem;
    scrollbar-width: thin;
    -webkit-overflow-scrolling: touch;
}

@media (min-width: 768px) {
    .nav-links {
        gap: 0.75rem;
    }
}

@media (min-width: 992px) {
    .nav-links {
        gap: 1rem;
    }
}

.nav-links a {
    text-decoration: none;
    color: var(--text-secondary);
    font-weight: 500;
    padding: 0.5rem 0.75rem;
    border-radius: var(--radius);
    white-space: nowrap;
    transition: all 0.2s ease;
    font-size: 0.8rem;
    flex-shrink: 0;
}

@media (min-width: 768px) {
    .nav-links a {
        font-size: 0.9rem;
    }
}

@media (min-width: 992px) {
    .nav-links a {
        font-size: 1rem;
    }
}

.nav-links a:hover {
    color: var(--primary);
    background-color: rgba(37, 99, 235, 0.05);
}

.nav-links a.active {
    color: var(--primary);
    background-color: rgba(37, 99, 235, 0.1);
}

main {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
}

/* Cards */
.card {
    background-color: var(--surface);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
    margin-bottom: 1.5rem;
    overflow: hidden;
    width: 100%;
    max-width: 100%;
}

.card-header {
    padding: 1rem;
    border-bottom: 1px solid var(--border);
    background-color: rgba(248, 250, 252, 0.5);
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 0.5rem;
    max-width: 100%;
}

@media (min-width: 768px) {
    .card-header {
        padding: 1.25rem 1.5rem;
        align-items: center;
    }
}

.card-title {
    font-size: 1rem;
    font-weight: 600;
    color: var(--secondary);
    margin: 0;
    word-break: break-word;
}

@media (min-width: 768px) {
    .card-title {
        font-size: 1.125rem;
    }
}

.card-header small {
    display: block;
    margin-top: 0.25rem;
    font-weight: 400;
    color: #e74c3c;
    font-size: 0.75rem;
    width: 100%;
}

.card-body {
    padding: 1rem;
    max-width: 100%;
    overflow-x: hidden;
}

@media (min-width: 768px) {
    .card-body {
        padding: 1.5rem;
    }
}

/* Grid layout */
.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
    width: 100%;
    max-width: 100%;
}

@media (min-width: 992px) {
    .dashboard-grid {
        grid-template-columns: 2fr 1fr;
    }
}

.main-content,
.sidebar {
    min-width: 0;
    max-width: 100%;
    overflow-x: hidden;
}

/* Forms */
.form-group {
    margin-bottom: 1.25rem;
    max-width: 100%;
}

label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

input[type="text"],
input[type="date"],
input[type="time"],
input[type="email"],
input[type="password"],
textarea,
select {
    width: 100%;
    max-width: 100%;
    padding: 0.625rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background-color: var(--surface);
    color: var(--text-primary);
    font-size: 0.9rem;
    font-family: inherit;
    transition: border-color 0.15s ease;
}

@media (min-width: 768px) {
    input[type="text"],
    input[type="date"],
    input[type="time"],
    input[type="email"],
    input[type="password"],
    textarea,
    select {
        padding: 0.75rem 1rem;
        font-size: 1rem;
    }
}

input:focus,
textarea:focus,
select:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

textarea {
    resize: vertical;
    min-height: 4rem;
}

@media (min-width: 768px) {
    textarea {
        min-height: 5rem;
    }
}

/* Override inline grid styles for mobile - CRITICAL FIX FOR DATE/TIME */
.form-group div[style*="grid-template-columns"],
.form-group > div[style*="display: grid"],
.form-group > div[style*="grid"] {
    display: flex !important;
    flex-direction: column !important;
    gap: 1rem !important;
    width: 100% !important;
}

@media (min-width: 768px) {
    .form-group div[style*="grid-template-columns"],
    .form-group > div[style*="display: grid"],
    .form-group > div[style*="grid"] {
        display: grid !important;
        flex-direction: unset !important;
        grid-template-columns: 1fr 1fr !important;
    }
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.625rem 1rem;
    font-size: 0.875rem;
    font-weight: 500;
    line-height: 1.5;
    text-align: center;
    white-space: nowrap;
    vertical-align: middle;
    cursor: pointer;
    user-select: none;
    border: 1px solid transparent;
    border-radius: var(--radius);
    background-color: var(--primary);
    color: #fff;
    text-decoration: none;
    transition: all 0.15s ease;
    max-width: 100%;
}

@media (min-width: 768px) {
    .btn {
        padding: 0.625rem 1.25rem;
        font-size: 0.9375rem;
    }
}

.btn:hover {
    background-color: var(--primary-hover);
}

.btn-sm {
    padding: 0.375rem 0.625rem;
    font-size: 0.8rem;
}

@media (min-width: 768px) {
    .btn-sm {
        padding: 0.375rem 0.75rem;
        font-size: 0.875rem;
    }
}

.btn-success {
    background-color: var(--success);
}

.btn-success:hover {
    background-color: #15803d;
}

.btn-danger {
    background-color: var(--danger);
}

.btn-danger:hover {
    background-color: #b91c1c;
}

.btn-outline {
    background-color: transparent;
    border-color: var(--border);
    color: var(--text-secondary);
}

.btn-outline:hover {
    background-color: rgba(0, 0, 0, 0.05);
    color: var(--text-primary);
}

.btn-primary {
    background-color: var(--primary);
}

.btn-primary:hover {
    background-color: var(--primary-hover);
}

/* Tables - CRITICAL FIX */
.card-body > div[style*="overflow-x: auto"] {
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
    margin-left: -1rem;
    margin-right: -1rem;
    padding-left: 1rem;
    padding-right: 1rem;
    max-width: calc(100vw - 1.5rem);
}

@media (min-width: 768px) {
    .card-body > div[style*="overflow-x: auto"] {
        margin-left: -1.5rem;
        margin-right: -1.5rem;
        padding-left: 1.5rem;
        padding-right: 1.5rem;
        max-width: 100%;
    }
}

table {
    width: 100%;
    min-width: 600px;
    border-collapse: separate;
    border-spacing: 0;
    margin-top: 0.5rem;
}

th, td {
    padding: 0.625rem 0.5rem;
    text-align: left;
    white-space: nowrap;
}

@media (min-width: 768px) {
    th, td {
        padding: 0.875rem 1rem;
    }
}

th {
    font-weight: 600;
    font-size: 0.75rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    background-color: rgba(248, 250, 252, 0.8);
    border-bottom: 1px solid var(--border);
}

@media (min-width: 768px) {
    th {
        font-size: 0.875rem;
    }
}

td {
    border-bottom: 1px solid var(--border);
    font-size: 0.8rem;
}

@media (min-width: 768px) {
    td {
        font-size: 0.9375rem;
    }
}

tbody tr:last-child td {
    border-bottom: none;
}

tbody tr:hover {
    background-color: rgba(248, 250, 252, 0.8);
}

/* Status labels */
.status-pending,
.status-completed,
.status-cancelled,
.status-active,
.status-expired {
    font-weight: 600;
    display: inline-block;
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.75rem;
    white-space: nowrap;
}

@media (min-width: 768px) {
    .status-pending,
    .status-completed,
    .status-cancelled,
    .status-active,
    .status-expired {
        font-size: 0.875rem;
    }
}

.status-pending {
    color: var(--warning);
    background-color: rgba(234, 88, 12, 0.1);
}

.status-completed {
    color: var(--success);
    background-color: rgba(22, 163, 74, 0.1);
}

.status-cancelled {
    color: var(--danger);
    background-color: rgba(220, 38, 38, 0.1);
}

.status-active {
    color: var(--primary);
    background-color: rgba(37, 99, 235, 0.1);
}

.status-expired {
    color: var(--text-tertiary);
    background-color: rgba(148, 163, 184, 0.1);
}

/* Empty states */
.empty-state {
    text-align: center;
    padding: 2rem 1rem;
    color: var(--text-tertiary);
}

/* Notification items */
.notification-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    max-height: 320px;
    overflow-y: auto;
}

.notification-item {
    padding: 0.75rem;
    border-radius: var(--radius);
    background-color: rgba(248, 250, 252, 0.5);
    border: 1px solid var(--border);
}

.notification-message {
    margin-bottom: 0.25rem;
    font-size: 0.875rem;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

@media (min-width: 768px) {
    .notification-message {
        font-size: 0.9375rem;
    }
}

.notification-time {
    font-size: 0.75rem;
    color: var(--text-tertiary);
}

/* Quick links */
.quick-links {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0.75rem;
}

@media (min-width: 480px) {
    .quick-links {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (min-width: 768px) {
    .quick-links {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    }
}

.quick-links .btn {
    width: 100%;
}

footer {
    text-align: center;
    padding: 2rem 1rem;
    color: var(--text-tertiary);
    font-size: 0.875rem;
    border-top: 1px solid var(--border);
    margin-top: 2rem;
    width: 100%;
}

/* Custom scrollbar */  
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: rgba(226, 232, 240, 0.5);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb {
    background: var(--text-tertiary);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: var(--text-secondary);
}

/* Mobile form buttons full width */
@media (max-width: 767px) {
    form button[type="submit"] {
        width: 100%;
    }
}
</style>
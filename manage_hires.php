<?php
session_start();
include('db.php');

if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Unauthorized access. Please log in as a worker.'); window.location='login_worker.php';</script>";
    exit();
}

$worker_username = $_SESSION['worker_username'];

$sql = "SELECT id FROM workers WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$worker_result = $stmt->get_result();
$worker = $worker_result->fetch_assoc();

if (!$worker) {
    echo "<script>alert('Worker not found.'); window.location='worker_home.php';</script>";
    exit();
}

$worker_id = $worker['id'];

if (isset($_POST['submit_cancel'])) {
    $hire_id = intval($_POST['cancel_id']);
    $cancel_reason = trim($_POST['cancel_reason']);

    $update_sql = "UPDATE hires SET status = ? WHERE id = ? AND worker_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $status = "Cancelled";
    $update_stmt->bind_param("sii", $status, $hire_id, $worker_id);

    if ($update_stmt->execute()) {
        if (!empty($cancel_reason)) {
            $log_sql = "INSERT INTO hire_cancellation_logs (hire_id, worker_id, reason, created_at) VALUES (?, ?, ?, NOW())";
            $log_stmt = $conn->prepare($log_sql);
            $log_stmt->bind_param("iis", $hire_id, $worker_id, $cancel_reason);
            $log_stmt->execute();
        }

        echo "<script>alert('Cancelled successfully.'); window.location='manage_hires.php';</script>";
    } else {
        echo "<script>alert('Failed to cancel.'); window.location='manage_hires.php';</script>";
    }
}

if (isset($_GET['id']) && isset($_GET['status']) && $_GET['status'] !== 'Cancelled') {
    $hire_id = intval($_GET['id']);
    $status = $_GET['status'];

    $update_sql = "UPDATE hires SET status = ? WHERE id = ? AND worker_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sii", $status, $hire_id, $worker_id);

    if ($update_stmt->execute()) {
        echo "<script>alert('Status updated successfully!'); window.location='manage_hires.php';</script>";
    } else {
        echo "<script>alert('Failed to update status. Please try again.'); window.location='manage_hires.php';</script>";
    }
}

$fetch_sql = "SELECT h.id, h.client_username, h.schedule_date, h.schedule_time, h.status
              FROM hires h
              WHERE h.worker_id = ?
              ORDER BY 
                  CASE 
                      WHEN h.status = 'Pending' THEN 1
                      WHEN h.status = 'Accepted' THEN 2
                      WHEN h.status = 'On Duty' THEN 3
                      WHEN h.status = 'Completed' THEN 4
                      WHEN h.status = 'Cancelled' THEN 5
                      ELSE 6
                  END";
$fetch_stmt = $conn->prepare($fetch_sql);
$fetch_stmt->bind_param("i", $worker_id);
$fetch_stmt->execute();
$result = $fetch_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Hires - Worker Dashboard</title>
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

        /* Additional styles specific to manage hires page */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .page-header .breadcrumb {
            font-size: 0.875rem;
            color: var(--secondary);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            color: var(--primary-dark);
            transform: translateX(-2px);
        }

        .requests-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }

        .request {
            background-color: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            border-left: 4px solid;
        }

        .request:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .request.pending {
            border-left-color: var(--info);
        }

        .request.accepted {
            border-left-color: var(--warning);
        }

        .request.onduty {
            border-left-color: #f59e0b;
        }

        .request.completed {
            border-left-color: var(--success);
        }

        .request.cancelled {
            border-left-color: var(--danger);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.pending {
            background-color: var(--info);
        }

        .status-badge.accepted {
            background-color: var(--warning);
        }

        .status-badge.onduty {
            background-color: #f59e0b;
        }

        .status-badge.completed {
            background-color: var(--success);
        }

        .status-badge.cancelled {
            background-color: var(--danger);
        }

        .request p {
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
            color: var(--dark);
        }

        .request strong {
            font-weight: 600;
            color: var(--secondary);
        }

        .btn-container {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.25rem;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            color: white;
            white-space: nowrap;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn.accept {
            background-color: var(--success);
        }

        .btn.accept:hover {
            background-color: #15803d;
        }

        .btn.duty {
            background-color: #f59e0b;
        }

        .btn.duty:hover {
            background-color: #d97706;
        }

        .btn.complete {
            background-color: var(--info);
        }

        .btn.complete:hover {
            background-color: #2563eb;
        }

        .btn.cancel {
            background-color: var(--danger);
        }

        .btn.cancel:hover {
            background-color: #dc2626;
        }

        .status-text {
            margin-top: 1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        .status-text.cancelled {
            color: var(--danger);
        }

        .status-text.completed {
            color: var(--success);
        }

        .agreement-text {
            font-size: 0.8rem;
            color: #666;
            font-style: italic;
            margin-bottom: 1rem;
            padding: 0.75rem;
            background-color: rgba(245, 158, 11, 0.1);
            border-left: 3px solid var(--warning);
            border-radius: 4px;
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .agreement-text i {
            color: var(--warning);
            margin-top: 2px;
            flex-shrink: 0;
        }

        .no-requests {
            text-align: center;
            padding: 3rem 1.5rem;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px var(--shadow);
            grid-column: 1 / -1;
        }

        .no-requests i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
            display: block;
        }

        .no-requests p {
            color: var(--secondary);
            font-size: 1.1rem;
        }

        /* Cancel Modal Styles */
        #cancelModal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(3px);
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-content h3 {
            margin-bottom: 1.25rem;
            color: var(--dark);
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .modal-content h3 i {
            color: var(--warning);
        }

        .modal-content textarea {
            width: 100%;
            height: 120px;
            padding: 0.75rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            resize: vertical;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 0.95rem;
            transition: border-color 0.3s ease;
        }

        .modal-content textarea:focus {
            outline: none;
            border-color: var(--primary);
        }

        .modal-buttons {
            margin-top: 1.25rem;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }

        .modal-button {
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            border: none;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .modal-close {
            background-color: #94a3b8;
            color: white;
        }

        .modal-close:hover {
            background-color: #64748b;
        }

        .modal-submit {
            background-color: var(--primary);
            color: white;
        }

        .modal-submit:hover {
            background-color: var(--primary-dark);
        }

        @media (max-width: 768px) {
            .requests-container {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .btn-container {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .modal-buttons {
                flex-direction: column;
            }

            .modal-button {
                width: 100%;
            }
        }

        @media (max-width: 576px) {
            .request {
                padding: 1.25rem;
            }

            .page-header h1 {
                font-size: 1.5rem;
            }

            .modal-content {
                padding: 1.5rem;
                margin: 1rem;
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
                        <a href="upload_verification.php" class="nav-link">
                            <i class="fas fa-id-card"></i>
                            <span>Upload Verification</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manage_hires.php" class="nav-link active">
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
                <h1>Manage Hires</h1>
                <div class="breadcrumb">Dashboard > Manage Hires</div>
            </div>

            <a href="worker_home.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Home</span>
            </a>

            <?php if ($result->num_rows > 0): ?>
                <div class="requests-container">
                    <?php while ($hire = $result->fetch_assoc()): 
                        $statusClass = strtolower(str_replace(' ', '', $hire['status']));
                    ?>
                        <div class="request <?php echo $statusClass; ?>">
                            <div class="status-badge <?php echo $statusClass; ?>">
                                <?php 
                                    switch($hire['status']) {
                                        case 'Pending': echo '<i class="fas fa-clock"></i> '; break;
                                        case 'Accepted': echo '<i class="fas fa-thumbs-up"></i> '; break;
                                        case 'On Duty': echo '<i class="fas fa-briefcase"></i> '; break;
                                        case 'Completed': echo '<i class="fas fa-check-circle"></i> '; break;
                                        case 'Cancelled': echo '<i class="fas fa-times-circle"></i> '; break;
                                    }
                                    echo htmlspecialchars($hire['status']); 
                                ?>
                            </div>

                            <p><strong>Client Username:</strong> <?php echo htmlspecialchars($hire['client_username']); ?></p>
                            <p><strong>Schedule Date:</strong> <?php echo date('M d, Y', strtotime($hire['schedule_date'])); ?></p>
                            <p><strong>Schedule Time:</strong> <?php echo date('h:i A', strtotime($hire['schedule_time'])); ?></p>

                            <div class="btn-container">
                                <?php if ($hire['status'] === 'Accepted'): ?>
                                    <a href="javascript:void(0);" onclick="openCancelModal(<?php echo $hire['id']; ?>)" class="btn cancel">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                    <a href='manage_hires.php?id=<?php echo $hire['id']; ?>&status=On Duty' class="btn duty">
                                        <i class="fas fa-briefcase"></i> On Duty
                                    </a>
                                <?php elseif ($hire['status'] === 'Pending'): ?>
                                    <div class="agreement-text">
                                        <i class="fas fa-info-circle"></i>
                                        <span>By accepting this request, I agree to deliver the service professionally and on time as scheduled. I understand that failure to fulfill the commitment may lead to accountability actions, including a report to PESO Los Baños.</span>
                                    </div>
                                    <a href='manage_hires.php?id=<?php echo $hire['id']; ?>&status=Accepted' class="btn accept">
                                        <i class="fas fa-check"></i> Accept
                                    </a>
                                    <a href="javascript:void(0);" onclick="openCancelModal(<?php echo $hire['id']; ?>)" class="btn cancel">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php elseif ($hire['status'] === 'On Duty'): ?>
                                    <a href='manage_hires.php?id=<?php echo $hire['id']; ?>&status=Completed' class="btn complete">
                                        <i class="fas fa-check-circle"></i> Complete
                                    </a>
                                <?php elseif ($hire['status'] === 'Cancelled'): ?>
                                    <p class="status-text cancelled">
                                        <i class="fas fa-times-circle"></i> Request Cancelled
                                    </p>
                                <?php elseif ($hire['status'] === 'Completed'): ?>
                                    <p class="status-text completed">
                                        <i class="fas fa-check-circle"></i> Job Completed
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="requests-container">
                    <div class="no-requests">
                        <i class="fas fa-inbox"></i>
                        <p>No service requests found.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cancel Modal -->
    <div id="cancelModal">
        <div class="modal-content">
            <h3>
                <i class="fas fa-exclamation-triangle"></i>
                Reason for Cancellation
            </h3>
            <form method="POST" action="manage_hires.php">
                <input type="hidden" name="cancel_id" id="cancel_id">
                <textarea name="cancel_reason" placeholder="Please provide a reason for cancellation (optional)..."></textarea>
                <div class="modal-buttons">
                    <button type="button" onclick="closeModal()" class="modal-button modal-close">
                        <i class="fas fa-times"></i> Close
                    </button>
                    <button type="submit" name="submit_cancel" class="modal-button modal-submit">
                        <i class="fas fa-check"></i> Submit
                    </button>
                </div>
            </form>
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

            // Button loading state
            const links = document.querySelectorAll('a[href*="manage_hires.php"]');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    if (this.classList.contains('btn') && !this.onclick) {
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                        this.style.pointerEvents = 'none';
                    }
                });
            });
        });

        // Cancel Modal Functions
        function openCancelModal(hireId) {
            document.getElementById('cancel_id').value = hireId;
            document.getElementById('cancelModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('cancelModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('cancelModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
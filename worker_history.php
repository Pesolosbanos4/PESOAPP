<?php 
session_start(); 
include('db.php'); // Database connection  

// Check if the worker is logged in
if (!isset($_SESSION['worker_username'])) {     
    header("Location: login_worker.php");     
    exit(); 
}  

// Retrieve worker's username 
$worker_username = htmlspecialchars($_SESSION['worker_username']);  

// Fetch worker ID 
$sql = "SELECT id FROM workers WHERE username = ?"; 
$stmt = $conn->prepare($sql); 
$stmt->bind_param("s", $worker_username); 
$stmt->execute(); 
$worker_result = $stmt->get_result(); 
$worker = $worker_result->fetch_assoc(); 
$worker_id = $worker['id'];  

// Fetch completed job history with ratings and feedback 
$sql = "SELECT c.full_name AS client_name, h.schedule_date, h.schedule_time, h.status,                 
        r.rating, r.feedback         
        FROM hires h         
        JOIN clients c ON h.client_id = c.id         
        LEFT JOIN ratings r ON h.id = r.worker_id         
        WHERE h.worker_id = ? AND h.status = 'Completed'";  

$history_stmt = $conn->prepare($sql); 
$history_stmt->bind_param("i", $worker_id); 
$history_stmt->execute(); 
$history_result = $history_stmt->get_result(); 
?>  

<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">     
    <title>Work History - Worker Dashboard</title>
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

        /* Additional styles specific to history page */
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

        /* Table styles */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        table th, 
        table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        table th {
            font-weight: 600;
            background-color: rgba(241, 245, 249, 0.5);
            color: var(--secondary);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        table th i {
            margin-right: 0.5rem;
            color: var(--primary);
        }

        table tr:last-child td {
            border-bottom: none;
        }

        table tr:hover td {
            background-color: rgba(241, 245, 249, 0.5);
        }

        .badge {
            display: inline-block;
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            background-color: rgba(34, 197, 94, 0.1);
            color: var(--success);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .rating {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .stars {
            display: flex;
            gap: 0.125rem;
        }

        .stars i {
            color: #fbbf24;
            font-size: 0.875rem;
        }

        .stars .far {
            color: #cbd5e1;
        }

        .feedback-cell {
            max-width: 300px;
            word-wrap: break-word;
            line-height: 1.5;
        }

        .feedback-cell em {
            color: var(--secondary);
            font-size: 0.875rem;
        }

        .empty-message {
            text-align: center;
            padding: 3rem 1.5rem;
        }

        .empty-message i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
            display: block;
        }

        .empty-message p {
            color: var(--secondary);
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .empty-message p:last-child {
            font-size: 0.875rem;
        }

        /* Mobile cards for smaller screens */
        .history-cards {
            display: none;
        }

        .history-card {
            background-color: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px var(--shadow);
            margin-bottom: 1rem;
            border-left: 4px solid var(--success);
            transition: all 0.3s ease;
        }

        .history-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .history-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border);
        }

        .history-card-client {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--dark);
        }

        .history-card-body {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .history-card-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .history-card-label {
            font-size: 0.8rem;
            color: var(--secondary);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .history-card-label i {
            color: var(--primary);
        }

        .history-card-value {
            font-weight: 500;
            color: var(--dark);
            text-align: right;
        }

        .history-card-feedback {
            margin-top: 0.5rem;
            padding-top: 0.75rem;
            border-top: 1px solid var(--border);
        }

        .history-card-feedback-label {
            font-size: 0.8rem;
            color: var(--secondary);
            font-weight: 500;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .history-card-feedback-label i {
            color: var(--primary);
        }

        .history-card-feedback-text {
            color: var(--dark);
            line-height: 1.5;
            font-size: 0.95rem;
        }

        @media (max-width: 992px) {
            table th,
            table td {
                padding: 0.75rem;
                font-size: 0.875rem;
            }
        }

        @media (max-width: 768px) {
            .table-responsive {
                display: none;
            }

            .history-cards {
                display: block;
            }

            .page-header h1 {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .history-card {
                padding: 1.25rem;
            }

            .history-card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .page-header h1 {
                font-size: 1.25rem;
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
                        <a href="manage_hires.php" class="nav-link">
                            <i class="fas fa-tasks"></i>
                            <span>Manage Hires</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_history.php" class="nav-link active">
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
                <h1>Work History</h1>
                <div class="breadcrumb">Dashboard > Work History</div>
            </div>

            <a href="worker_home.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-check-circle"></i> Completed Jobs
                    </h2>
                </div>
                
                <div class="card-body">
                    <?php if ($history_result->num_rows > 0): ?>
                        <!-- Desktop Table View -->
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th><i class="fas fa-user"></i> Client</th>
                                        <th><i class="fas fa-calendar"></i> Date</th>
                                        <th><i class="fas fa-clock"></i> Time</th>
                                        <th><i class="fas fa-info-circle"></i> Status</th>
                                        <th><i class="fas fa-star"></i> Rating</th>
                                        <th><i class="fas fa-comment"></i> Feedback</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $history_result->data_seek(0);
                                    while ($history = $history_result->fetch_assoc()): 
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($history['client_name']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($history['schedule_date'])); ?></td>
                                            <td><?php echo date('h:i A', strtotime($history['schedule_time'])); ?></td>
                                            <td>
                                                <span class="badge">
                                                    <i class="fas fa-check-circle"></i>
                                                    <?php echo htmlspecialchars($history['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($history['rating']): ?>
                                                    <div class="rating">
                                                        <strong><?php echo htmlspecialchars($history['rating']); ?>/5</strong>
                                                        <div class="stars">
                                                            <?php 
                                                            $rating = intval($history['rating']);
                                                            for ($i = 1; $i <= 5; $i++) {
                                                                if ($i <= $rating) {
                                                                    echo '<i class="fas fa-star"></i>';
                                                                } else {
                                                                    echo '<i class="far fa-star"></i>';
                                                                }
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="color: var(--secondary);">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="feedback-cell">
                                                <?php echo $history['feedback'] ? htmlspecialchars($history['feedback']) : '<em>No feedback provided</em>'; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile Card View -->
                        <div class="history-cards">
                            <?php 
                            $history_result->data_seek(0);
                            while ($history = $history_result->fetch_assoc()): 
                            ?>
                                <div class="history-card">
                                    <div class="history-card-header">
                                        <div class="history-card-client">
                                            <i class="fas fa-user"></i>
                                            <?php echo htmlspecialchars($history['client_name']); ?>
                                        </div>
                                        <span class="badge">
                                            <i class="fas fa-check-circle"></i>
                                            <?php echo htmlspecialchars($history['status']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="history-card-body">
                                        <div class="history-card-row">
                                            <span class="history-card-label">
                                                <i class="fas fa-calendar"></i> Date
                                            </span>
                                            <span class="history-card-value">
                                                <?php echo date('M d, Y', strtotime($history['schedule_date'])); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="history-card-row">
                                            <span class="history-card-label">
                                                <i class="fas fa-clock"></i> Time
                                            </span>
                                            <span class="history-card-value">
                                                <?php echo date('h:i A', strtotime($history['schedule_time'])); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="history-card-row">
                                            <span class="history-card-label">
                                                <i class="fas fa-star"></i> Rating
                                            </span>
                                            <span class="history-card-value">
                                                <?php if ($history['rating']): ?>
                                                    <div class="rating">
                                                        <strong><?php echo htmlspecialchars($history['rating']); ?>/5</strong>
                                                        <div class="stars">
                                                            <?php 
                                                            $rating = intval($history['rating']);
                                                            for ($i = 1; $i <= 5; $i++) {
                                                                if ($i <= $rating) {
                                                                    echo '<i class="fas fa-star"></i>';
                                                                } else {
                                                                    echo '<i class="far fa-star"></i>';
                                                                }
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="color: var(--secondary);">N/A</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        
                                        <?php if ($history['feedback']): ?>
                                            <div class="history-card-feedback">
                                                <div class="history-card-feedback-label">
                                                    <i class="fas fa-comment"></i> Client Feedback
                                                </div>
                                                <div class="history-card-feedback-text">
                                                    <?php echo htmlspecialchars($history['feedback']); ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-message">
                            <i class="fas fa-clipboard-list"></i>
                            <p>You don't have any completed jobs yet.</p>
                            <p>Completed jobs and client feedback will appear here.</p>
                        </div>
                    <?php endif; ?>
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

<?php $conn->close(); ?>
<?php
session_start();
include('db.php'); 

// Ensure worker is logged in
if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first as a worker.'); window.location='login_worker.php';</script>";
    exit();
}

// Display clients for worker to chat with - INCLUDE ID
$sql = "SELECT id, username, full_name FROM clients";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Worker Dashboard</title>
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

        /* Additional styles specific to messages page */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-header h1 i {
            color: var(--primary);
        }

        .page-header .breadcrumb {
            font-size: 0.875rem;
            color: var(--secondary);
        }

        .user-info-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.25rem;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px var(--shadow);
            margin-bottom: 1.5rem;
        }

        .user-info-badge span {
            color: var(--secondary);
            font-size: 0.95rem;
        }

        .user-info-badge strong {
            color: var(--dark);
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

        .client-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1rem;
        }

        .client-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px var(--shadow);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .client-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .client-link {
            display: flex;
            align-items: center;
            padding: 1.25rem;
            text-decoration: none;
            color: inherit;
            gap: 1rem;
        }

        .client-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            font-weight: 600;
            flex-shrink: 0;
        }

        .client-info {
            flex: 1;
            min-width: 0;
        }

        .client-name {
            font-weight: 600;
            font-size: 1rem;
            color: var(--dark);
            margin-bottom: 0.25rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .start-chat {
            font-size: 0.875rem;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .start-chat i {
            font-size: 0.75rem;
        }

        .arrow-icon {
            color: var(--secondary);
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .client-card:hover .arrow-icon {
            color: var(--primary);
            transform: translateX(4px);
        }

        .no-clients {
            text-align: center;
            padding: 3rem 1.5rem;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px var(--shadow);
            grid-column: 1 / -1;
        }

        .no-clients i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
            display: block;
        }

        .no-clients p {
            color: var(--secondary);
            font-size: 1rem;
        }

        .info-footer {
            margin-top: 2rem;
            padding: 1rem;
            background-color: rgba(37, 99, 235, 0.05);
            border-left: 3px solid var(--primary);
            border-radius: 6px;
            color: var(--secondary);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .info-footer i {
            color: var(--primary);
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        /* Mobile view adjustments */
        @media (max-width: 768px) {
            .client-list {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .page-header h1 {
                font-size: 1.5rem;
            }

            .client-link {
                padding: 1rem;
            }

            .client-avatar {
                width: 40px;
                height: 40px;
                font-size: 1.1rem;
            }

            .user-info-badge {
                width: 100%;
                justify-content: space-between;
            }
        }

        @media (max-width: 576px) {
            .page-header h1 {
                font-size: 1.25rem;
            }

            .client-name {
                font-size: 0.95rem;
            }

            .start-chat {
                font-size: 0.8rem;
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
                        <a href="worker_history.php" class="nav-link">
                            <i class="fas fa-history"></i>
                            <span>History</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="chat_client.php" class="nav-link active">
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
                <h1>
                    <i class="fas fa-comments"></i>
                    Messages
                </h1>
                <div class="breadcrumb">Dashboard > Messages</div>
            </div>

            <div class="user-info-badge">
                <span>Logged in as: <strong><?php echo htmlspecialchars($_SESSION['worker_username']); ?></strong></span>
            </div>

            <a href="worker_home.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-users"></i> Available Clients
                    </h2>
                </div>
                
                <div class="card-body">
                    <?php if ($result->num_rows > 0): ?>
                        <div class="client-list">
                            <?php while ($client = $result->fetch_assoc()): ?>
                                <div class="client-card">
                                    <!-- FIXED: Using ID instead of username -->
                                    <a href="chat_box.php?receiver=<?php echo $client['id']; ?>" class="client-link">
                                        <div class="client-avatar">
                                            <?php echo strtoupper(substr($client['full_name'], 0, 1)); ?>
                                        </div>
                                        <div class="client-info">
                                            <div class="client-name"><?php echo htmlspecialchars($client['full_name']); ?></div>
                                            <div class="start-chat">
                                                <i class="fas fa-comment-dots"></i>
                                                Start conversation
                                            </div>
                                        </div>
                                        <div class="arrow-icon">
                                            <i class="fas fa-chevron-right"></i>
                                        </div>
                                    </a>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-clients">
                            <i class="fas fa-user-slash"></i>
                            <p>No clients found in the system.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="info-footer">
                <i class="fas fa-info-circle"></i>
                <p>Select a client from the list above to start or continue a conversation</p>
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
                initialCollapsed = savedState === 'true';
            } else {
                initialCollapsed = screenWidth <= 992;
            }
            
            // Apply initial state
            applySidebarState(initialCollapsed);
            
            // Toggle sidebar on button click
            sidebarToggle.addEventListener('click', function() {
                const isCurrentlyCollapsed = sidebar.classList.contains('collapsed');
                const newState = !isCurrentlyCollapsed;
                
                applySidebarState(newState);
                localStorage.setItem('sidebarCollapsed', newState);
            });
            
            // Mobile overlay for closing sidebar
            if (window.innerWidth <= 576) {
                const overlay = document.createElement('div');
                overlay.className = 'sidebar-overlay';
                overlay.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none;';
                document.body.appendChild(overlay);
                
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
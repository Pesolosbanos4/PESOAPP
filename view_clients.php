<?php
session_start();
include('db.php'); 

if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

// Fetch all registered clients from the database
$sql = "SELECT * FROM clients";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Clients</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Sidebar styles */
        :root {
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 70px;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --light: #f8fafc;
            --dark: #1e293b;
            --success: #10b981;
            --success-dark: #059669;
            --danger: #ef4444;
            --danger-dark: #dc2626;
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
            padding: 1.5rem 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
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
            width: 30px;
            height: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1001;
            box-shadow: 2px 2px 5px rgba(0, 0, 0, 0.2);
        }

        .sidebar-toggle:hover {
            background-color: var(--primary-dark);
        }

        .sidebar.collapsed + .sidebar-toggle {
            left: var(--sidebar-collapsed-width);
        }

        .sidebar-toggle i {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar.collapsed + .sidebar-toggle i {
            transform: rotate(180deg);
        }

        .sidebar-header {
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1.5rem;
            transition: padding 0.3s ease;
        }

        .sidebar.collapsed .sidebar-header {
            padding: 0 0.5rem 1.5rem;
            text-align: center;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--light);
            white-space: nowrap;
            overflow: hidden;
            transition: opacity 0.3s ease;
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
            overflow: hidden;
        }

        .sidebar.collapsed .nav-link {
            padding: 0.75rem;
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
            min-width: 20px;
            margin-right: 0.75rem;
            font-size: 1.2rem;
            text-align: center;
            transition: margin 0.3s ease;
        }

        .sidebar.collapsed .nav-link i {
            margin-right: 0;
        }

        .nav-link span {
            transition: opacity 0.3s ease;
        }

        .sidebar.collapsed .nav-link span {
            opacity: 0;
            width: 0;
            overflow: hidden;
        }

        /* Main Content Area */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
            padding: 25px;
        }

        .sidebar.collapsed ~ .main-content {
            margin-left: var(--sidebar-collapsed-width);
        }

        .header-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-section h1 {
            font-size: 2rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-section h1 i {
            color: var(--primary);
        }

        .search-container {
            display: flex;
            gap: 10px;
            flex: 1;
            max-width: 400px;
        }

        .search-input {
            flex: 1;
            padding: 10px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        .btn-success {
            background-color: var(--success);
            color: white;
        }

        .btn-success:hover {
            background-color: var(--success-dark);
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background-color: var(--danger-dark);
        }

        /* Client Grid */
        .client-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .client-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .client-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .client-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .client-header i {
            color: var(--primary);
        }

        .client-name h3 {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .client-username {
            color: #64748b;
            font-size: 0.9rem;
        }

        .client-details {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .client-detail {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #475569;
        }

        .client-detail i {
            color: var(--primary);
            width: 20px;
        }

        .client-actions {
            display: flex;
            gap: 10px;
            margin-top: auto;
        }

        .client-actions .btn {
            flex: 1;
            justify-content: center;
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .no-results i {
            color: #cbd5e1;
            margin-bottom: 20px;
        }

        .no-results h3 {
            color: var(--dark);
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .no-results p {
            color: #64748b;
        }

        .back-home-btn {
            margin-top: 30px;
            display: inline-block;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .sidebar-overlay.show {
            display: block;
        }

        /* Responsive Design */
        @media (max-width: 992px) and (min-width: 577px) {
            .sidebar {
                width: var(--sidebar-collapsed-width);
            }
            
            .sidebar-toggle {
                left: var(--sidebar-collapsed-width);
            }
            
            .main-content {
                margin-left: var(--sidebar-collapsed-width);
            }

            .header-section {
                flex-direction: column;
                align-items: stretch;
            }

            .search-container {
                max-width: 100%;
            }
        }

        @media (max-width: 768px) {
            .client-grid {
                grid-template-columns: 1fr;
            }

            .header-section h1 {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .sidebar {
                transform: translateX(-100%);
                width: 80%;
                max-width: var(--sidebar-width);
            }
            
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .sidebar-toggle {
                left: 10px !important;
                border-radius: 4px;
                position: fixed;
                top: 10px;
            }
            
            .sidebar.mobile-open + .sidebar-toggle {
                left: calc(80% - 20px) !important;
            }
            
            .main-content {
                margin-left: 0;
                padding: 60px 15px 15px 15px;
            }

            .client-actions {
                flex-direction: column;
            }

            .sidebar-logo img {
                max-width: 100px;
            }
            
            .header-section {
                padding: 15px;
                margin-top: 10px;
            }
            
            .header-section h1 {
                font-size: 1.3rem;
            }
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
                        <a href="view_clients.php" class="nav-link active">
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
                            <i class="fas fa-clipboard-check"></i>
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

        <!-- Sidebar Overlay for Mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="header-section">
                <h1>
                    <i class="fas fa-users"></i>
                    Available Clients
                </h1>
                <div class="search-container">
                    <input type="text" id="searchInput" class="search-input" placeholder="Search by name or location...">
                    <button class="btn btn-primary" id="searchBtn">
                        <i class="fas fa-search"></i>
                        Search
                    </button>
                </div>
            </div>

            <?php if ($result->num_rows > 0): ?>
                <div class="client-grid">
                    <?php while ($client = $result->fetch_assoc()): ?>
                        <div class="client-card">
                            <div class="client-header">
                                <i class="fas fa-user-circle fa-4x"></i>
                                <div class="client-name">
                                    <h3><?php echo htmlspecialchars($client['full_name']); ?></h3>
                                    <div class="client-username">@<?php echo htmlspecialchars($client['username']); ?></div>
                                </div>
                            </div>
                            <div class="client-details">
                                <div class="client-detail">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span>Brgy. <?php echo htmlspecialchars($client['begy']); ?></span>
                                </div>
                                <div class="client-detail">
                                    <i class="fas fa-phone"></i>
                                    <span><?php echo htmlspecialchars($client['contact_num']); ?></span>
                                </div>
                            </div>
                            <div class="client-actions">
                                <a href="chat_box.php?receiver=<?php echo urlencode($client['username']); ?>" class="btn btn-success">
                                    <i class="fas fa-comment"></i> Chat
                                </a>
                                <a href="report_client.php?client_id=<?php echo $client['id']; ?>" class="btn btn-danger">
                                    <i class="fas fa-flag"></i> Report
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
                <a href="worker_home.php" class="btn btn-primary back-home-btn">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-user-slash fa-4x"></i>
                    <h3>No clients found</h3>
                    <p>There are currently no registered clients in the system.</p>
                    <a href="worker_home.php" class="btn btn-primary back-home-btn">
                        <i class="fas fa-arrow-left"></i> Back to Home
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Sidebar State Management
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const isMobile = window.innerWidth <= 576;
            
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
            if (initialCollapsed && !isMobile) {
                sidebar.classList.add('collapsed');
            }
            
            // Toggle sidebar on button click
            sidebarToggle.addEventListener('click', function() {
                if (window.innerWidth <= 576) {
                    // Mobile behavior
                    sidebar.classList.toggle('mobile-open');
                    sidebarOverlay.classList.toggle('show');
                } else {
                    // Desktop behavior
                    const isCollapsed = sidebar.classList.toggle('collapsed');
                    localStorage.setItem('sidebarCollapsed', isCollapsed);
                }
            });
            
            // Close sidebar when clicking overlay on mobile
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('mobile-open');
                sidebarOverlay.classList.remove('show');
            });
            
            // Handle active nav link
            const currentLocation = location.href;
            const menuItems = document.querySelectorAll('.nav-link');
            menuItems.forEach(item => {
                if(item.href === currentLocation) {
                    item.classList.add('active');
                }
            });
        });

        // Search functionality
        document.getElementById('searchBtn').addEventListener('click', performSearch);
        document.getElementById('searchInput').addEventListener('keyup', function(event) {
            if (event.key === 'Enter') {
                performSearch();
            }
        });

        function performSearch() {
            const input = document.getElementById('searchInput').value.toLowerCase();
            const clientCards = document.querySelectorAll('.client-card');
            let hasResults = false;
            
            clientCards.forEach(card => {
                const clientName = card.querySelector('.client-name h3').textContent.toLowerCase();
                const clientLocation = card.querySelector('.client-detail span').textContent.toLowerCase();
                
                if (clientName.includes(input) || clientLocation.includes(input)) {
                    card.style.display = 'flex';
                    hasResults = true;
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Real-time search as user types
        document.getElementById('searchInput').addEventListener('input', performSearch);
    </script>
</body>
</html>

<?php
$conn->close();
?>

<style>
    /* Additional styles for view_clients.php - Fully Responsive & Centered */

/* Main Content Centering */
.main-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 2rem;
    width: 100%;
    margin-left: 250px; /* Account for sidebar width */
    transition: margin-left 0.3s ease;
}

.main-content.expanded {
    margin-left: 80px; /* Collapsed sidebar width */
}

.page-header {
    width: 100%;
    max-width: 1400px;
    margin-bottom: 2rem;
}

/* Content Wrappers for Centering */
.card {
    width: 100%;
    max-width: 1400px;
    margin: 0 auto 1.5rem auto;
}

.client-grid {
    width: 100%;
    max-width: 1400px;
    margin: 0 auto;
}

/* Search Container */
.search-container {
    display: flex;
    gap: 1rem;
    align-items: center;
    flex-wrap: wrap;
}

.search-input {
    flex: 1;
    min-width: 250px;
    padding: 0.75rem 1rem;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 0.875rem;
    transition: all 0.3s ease;
}

.search-input:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

/* Client Grid - Responsive Grid Layout */
.client-grid {
    width: 100%;
    max-width: 1400px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.5rem;
    justify-content: center;
}

/* Client Card */
.client-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    padding: 1.5rem;
    transition: all 0.3s ease;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.client-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

/* Client Header */
.client-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.25rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e2e8f0;
}

.client-header i {
    color: #64748b;
    flex-shrink: 0;
}

.client-name {
    flex: 1;
    min-width: 0;
}

.client-name h3 {
    font-size: 1.125rem;
    font-weight: 600;
    color: #1e293b;
    margin: 0 0 0.25rem 0;
    word-wrap: break-word;
}

.client-username {
    font-size: 0.875rem;
    color: #64748b;
    font-weight: 400;
}

/* Client Details */
.client-details {
    flex: 1;
    margin-bottom: 1.25rem;
}

.client-detail {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem 0;
    color: #475569;
    font-size: 0.875rem;
}

.client-detail i {
    color: #2563eb;
    width: 20px;
    text-align: center;
    flex-shrink: 0;
}

.client-detail span {
    word-wrap: break-word;
    overflow-wrap: break-word;
}

/* Client Actions */
.client-actions {
    display: flex;
    gap: 0.75rem;
    padding-top: 1rem;
    border-top: 1px solid #e2e8f0;
}

.client-actions .btn {
    flex: 1;
    text-align: center;
    padding: 0.625rem 1rem;
    font-size: 0.875rem;
    white-space: nowrap;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    cursor: pointer;
}

.client-actions .btn i {
    margin-right: 0.375rem;
}

/* Button Styles */
.btn-success {
    background-color: #10b981;
    color: white;
}

.btn-success:hover {
    background-color: #059669;
}

.btn-danger {
    background-color: #ef4444;
    color: white;
}

.btn-danger:hover {
    background-color: #dc2626;
}

/* No Results */
.no-results {
    text-align: center;
    padding: 3rem 1rem;
}

.no-results i {
    color: #cbd5e1;
    margin-bottom: 1rem;
}

.no-results h3 {
    font-size: 1.5rem;
    font-weight: 600;
    color: #1e293b;
    margin: 1rem 0 0.5rem 0;
}

.no-results p {
    color: #64748b;
    font-size: 1rem;
}

/* Responsive Breakpoints */

/* Extra Large Desktops (1600px and up) */
@media (min-width: 1600px) {
    .card,
    .client-grid,
    .page-header {
        max-width: 1600px;
    }
    
    .client-grid {
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 2rem;
    }
}

/* Large Desktops (1200px - 1599px) */
@media (min-width: 1200px) and (max-width: 1599px) {
    .card,
    .client-grid,
    .page-header {
        max-width: 1400px;
    }
    
    .client-grid {
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 1.5rem;
    }
}

/* Laptop (992px - 1199px) */
@media (min-width: 992px) and (max-width: 1199px) {
    .main-content {
        padding: 2rem 1rem;
    }
    
    .client-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.25rem;
    }
}

/* Tablet (768px - 991px) */
@media (max-width: 991px) {
    .main-content {
        padding: 1.5rem 1rem;
        margin-left: 80px; /* Collapsed sidebar on tablet */
    }
    
    .client-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1rem;
    }
    
    .search-container {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-input {
        min-width: 100%;
    }
    
    .search-container .btn {
        width: 100%;
    }
}

/* Mobile Landscape (576px - 767px) */
@media (max-width: 767px) {
    .main-content {
        padding: 1rem 0.75rem;
        margin-left: 0; /* Full width on mobile */
    }
    
    .client-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .client-card {
        padding: 1.25rem;
    }
    
    .client-header {
        flex-direction: row;
        text-align: left;
        align-items: center;
    }
    
    .client-name h3 {
        font-size: 1rem;
    }
    
    .client-actions {
        flex-direction: row;
    }
}

/* Mobile Portrait (320px - 575px) */
@media (max-width: 575px) {
    .main-content {
        padding: 1rem 0.5rem;
        margin-left: 0; /* Full width on mobile */
    }
    
    .page-header h1 {
        font-size: 1.25rem;
    }
    
    .client-grid {
        gap: 0.75rem;
    }
    
    .client-card {
        padding: 1rem;
    }
    
    .client-header i {
        font-size: 3rem;
    }
    
    .client-name h3 {
        font-size: 0.95rem;
    }
    
    .client-username {
        font-size: 0.8rem;
    }
    
    .client-detail {
        font-size: 0.8rem;
    }
    
    .client-actions {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .client-actions .btn {
        width: 100%;
        padding: 0.5rem 0.75rem;
        font-size: 0.8rem;
    }
    
    .no-results {
        padding: 2rem 1rem;
    }
    
    .no-results i {
        font-size: 2.5rem;
    }
    
    .no-results h3 {
        font-size: 1.125rem;
    }
    
    .no-results p {
        font-size: 0.875rem;
    }
}

/* Extra Small Mobile (320px and below) */
@media (max-width: 320px) {
    .client-card {
        padding: 0.75rem;
    }
    
    .client-header {
        gap: 0.5rem;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
    }
    
    .client-header i {
        font-size: 2.5rem;
    }
    
    .client-name h3 {
        font-size: 0.875rem;
    }
    
    .client-actions {
        gap: 0.5rem;
    }
    
    .client-actions .btn {
        padding: 0.4rem 0.5rem;
        font-size: 0.75rem;
    }
}

/* High DPI Screens */
@media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
    .client-card {
        box-shadow: 0 1px 5px rgba(0, 0, 0, 0.05);
    }
    
    .client-card:hover {
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
}

/* Print Styles */
@media print {
    .search-container,
    .client-actions,
    .sidebar,
    .sidebar-toggle {
        display: none;
    }
    
    .client-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .main-content {
        margin-left: 0;
        width: 100%;
    }
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.client-card {
    animation: fadeInUp 0.4s ease-out;
}

.client-card:nth-child(1) { animation-delay: 0s; }
.client-card:nth-child(2) { animation-delay: 0.05s; }
.client-card:nth-child(3) { animation-delay: 0.1s; }
.client-card:nth-child(4) { animation-delay: 0.15s; }
.client-card:nth-child(5) { animation-delay: 0.2s; }
.client-card:nth-child(6) { animation-delay: 0.25s; }

/* Loading State */
.client-card.loading {
    opacity: 0.6;
    pointer-events: none;
}

/* Focus States for Accessibility */
.search-input:focus,
.btn:focus {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
}

/* Smooth Scrolling */
html {
    scroll-behavior: smooth;
}

/* Prevent layout shift during loading */
.client-grid {
    min-height: 200px;
}
</style>
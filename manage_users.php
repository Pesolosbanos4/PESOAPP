<?php
session_start();
include('db.php');

// Delete User
if (isset($_GET['delete'])) {
    $user_type = $_GET['type'];
    $user_id = intval($_GET['id']);
    $table = ($user_type === 'client') ? 'clients' : 'workers';
    $delete_sql = "DELETE FROM $table WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    echo "<script>alert('User deleted successfully.'); window.location='manage_users.php';</script>";
}

// Fetch clients and workers
$client_result = $conn->query("SELECT * FROM clients");
$worker_result = $conn->query("SELECT * FROM workers");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/manage_users.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin-left: 260px; transition: margin-left 0.3s; }

        /* Sidebar Toggle */
        .sidebar-toggle { position: fixed; top: 20px; left: 20px; z-index: 1001; background: linear-gradient(135deg, #2c5aa0, #1e3a5f); 
            color: white; border: none; width: 45px; height: 45px; border-radius: 8px; cursor: pointer; display: none; align-items: center; 
            justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.3); transition: all 0.3s; }
        .sidebar-toggle:hover { background: linear-gradient(135deg, #1e3a5f, #2c5aa0); transform: translateY(-2px); }
        .sidebar-toggle i { font-size: 20px; transition: transform 0.3s; }

        /* Sidebar */
        .sidebar { width: 260px; height: 100vh; background: linear-gradient(180deg, #2c5aa0, #1e3a5f); position: fixed; left: 0; top: 0; 
            overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); z-index: 1000; transition: transform 0.3s; }
        
        /* Sidebar Logo */
        .sidebar-logo { display: flex; justify-content: center; align-items: center; margin-bottom: 15px; padding: 10px; }
        .sidebar-logo img { width: 120px; height: 120px; object-fit: contain; border-radius: 10px; 
            background: rgba(255, 255, 255, 0.1); padding: 10px; }
        .logo-placeholder { width: 120px; height: 120px; background: rgba(255, 255, 255, 0.1); border-radius: 10px; 
            display: flex; align-items: center; justify-content: center; }
        .logo-placeholder i { font-size: 60px; color: rgba(255, 255, 255, 0.8); }
        
        .sidebar-header { background: rgba(0,0,0,0.2); padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand { color: white; font-size: 24px; font-weight: 700; margin-bottom: 5px; text-align: center; }
        .sidebar-subtitle { color: rgba(255,255,255,0.8); font-size: 12px; text-transform: uppercase; letter-spacing: 1px; text-align: center; }
        .sidebar-menu { list-style: none; padding: 10px 0; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 14px 20px; color: rgba(255,255,255,0.85); text-decoration: none; 
            transition: all 0.3s; font-size: 15px; font-weight: 500; border-left: 3px solid transparent; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; border-left-color: white; }
        .sidebar-menu li a i { margin-right: 12px; font-size: 18px; width: 24px; text-align: center; }
        .sidebar-divider { height: 1px; background: rgba(255,255,255,0.1); margin: 15px 20px; }
        .sidebar-footer { padding: 20px; }
        .logout-btn { display: flex; align-items: center; justify-content: center; padding: 12px 20px; background: #dc3545; color: white; 
            text-decoration: none; border-radius: 6px; font-size: 15px; font-weight: 600; transition: all 0.3s; }
        .logout-btn:hover { background: #c82333; transform: translateY(-2px); }
        .logout-btn i { margin-right: 8px; }

        /* Overlay */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); 
            z-index: 999; opacity: 0; transition: opacity 0.3s; }
        .sidebar-overlay.active { display: block; opacity: 1; }

        /* Header */
        .dashboard-header { background: linear-gradient(135deg, #2563eb, #1e40af); padding: 30px 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            margin-bottom: 30px; }
        .dashboard-title { color: white; font-size: 28px; font-weight: 700; }

        /* Container */
        .container { max-width: 1400px; margin: 0 auto; padding: 0 30px 30px; }

        /* Tabs */
        .tabs { display: flex; gap: 10px; margin-bottom: 25px; border-bottom: 2px solid #e5e7eb; }
        .tab { padding: 15px 30px; background: white; border: none; border-radius: 8px 8px 0 0; cursor: pointer; font-size: 16px; 
            font-weight: 600; color: #6b7280; transition: all 0.3s; display: flex; align-items: center; gap: 10px; }
        .tab:hover { background: #f3f4f6; color: #2563eb; }
        .tab.active { background: linear-gradient(135deg, #2563eb, #1e40af); color: white; box-shadow: 0 4px 10px rgba(37,99,235,0.3); }

        /* Tab Content */
        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeIn 0.3s; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* Card */
        .card { background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); overflow: hidden; }
        .card-header { padding: 25px 30px; background: linear-gradient(135deg, #eff6ff, #dbeafe); border-bottom: 2px solid #bfdbfe; 
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
        .card-title { color: #1e40af; font-size: 22px; font-weight: 700; display: flex; align-items: center; gap: 12px; }

        /* Search */
        .search-bar { position: relative; min-width: 300px; }
        .search-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #6b7280; }
        .search-input { width: 100%; padding: 12px 15px 12px 45px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 15px; }
        .search-input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }

        /* Table */
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead tr { background: linear-gradient(135deg, #1e40af, #1e3a8a); }
        th { padding: 16px 20px; text-align: left; font-weight: 600; font-size: 14px; color: white; text-transform: uppercase; }
        tbody tr { border-bottom: 1px solid #e5e7eb; transition: all 0.3s; }
        tbody tr:hover { background: #f9fafb; }
        td { padding: 16px 20px; color: #374151; font-size: 14px; }

        /* User Info */
        .user-info { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 3px solid #2563eb; }
        .user-name { font-weight: 600; color: #1f2937; }
        .user-username { color: #6b7280; font-size: 13px; }

        /* Badge */
        .badge { display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 600; }
        .badge-primary { background: linear-gradient(135deg, #dbeafe, #bfdbfe); color: #1e40af; }
        .badge-secondary { background: linear-gradient(135deg, #e0e7ff, #c7d2fe); color: #4338ca; }

        /* Links & Buttons */
        .document-link, .file-link { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; 
            background: linear-gradient(135deg, #dbeafe, #bfdbfe); color: #1e40af; text-decoration: none; border-radius: 6px; 
            font-size: 13px; font-weight: 600; transition: all 0.3s; }
        .document-link:hover, .file-link:hover { background: linear-gradient(135deg, #2563eb, #1e40af); color: white; 
            transform: translateY(-2px); }
        .document-missing { color: #dc2626; font-size: 13px; }
        .fee { color: #059669; font-weight: 700; font-size: 15px; }

        /* Action Buttons */
        .action-cell { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 6px; text-decoration: none; 
            font-size: 13px; font-weight: 600; transition: all 0.3s; border: none; cursor: pointer; }
        .btn-edit { background: linear-gradient(135deg, #2563eb, #1e40af); color: white; }
        .btn-edit:hover { background: linear-gradient(135deg, #1d4ed8, #1e3a8a); transform: translateY(-2px); }
        .btn-delete { background: linear-gradient(135deg, #dc2626, #b91c1c); color: white; }
        .btn-delete:hover { background: linear-gradient(135deg, #b91c1c, #991b1b); transform: translateY(-2px); }

        /* Empty State */
        .empty-state { text-align: center; padding: 60px 20px; color: #6b7280; }
        .empty-icon { font-size: 64px; color: #2563eb; margin-bottom: 20px; opacity: 0.5; }

        /* Back Button */
        .back-button { display: inline-flex; align-items: center; gap: 10px; padding: 14px 28px; 
            background: linear-gradient(135deg, #2563eb, #1e40af); color: white; text-decoration: none; border-radius: 8px; 
            font-size: 16px; font-weight: 600; margin: 30px 0; transition: all 0.3s; }
        .back-button:hover { background: linear-gradient(135deg, #1d4ed8, #1e3a8a); transform: translateY(-2px); }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar-toggle { display: flex; }
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            body { margin-left: 0; padding-top: 70px; }
            .card-header { flex-direction: column; align-items: flex-start; }
            .search-bar { width: 100%; min-width: auto; }
            .action-cell { flex-direction: column; }
            .btn { width: 100%; justify-content: center; }
            .dashboard-header { padding: 20px; margin-bottom: 20px; }
            .dashboard-title { font-size: 22px; }
            .sidebar-logo img, .logo-placeholder { width: 100px; height: 100px; }
        }

        @media (max-width: 480px) {
            .sidebar { width: 280px; }
            .container { padding: 0 15px 15px; }
        }
    </style>
</head>
<body>
    <!-- Sidebar Toggle -->
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <!-- Logo Container -->
            <div class="sidebar-logo">
                <img src="uploads/peso-1.png" alt="PESO Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <!-- Fallback if image not found -->
                <div class="logo-placeholder" style="display: none;">
                    <i class="fas fa-briefcase"></i>
                </div>
            </div>
            <div class="sidebar-brand">Admin Panel</div>
            <div class="sidebar-subtitle">Management System</div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="admin_dashboard.php"><i class="fas fa-chart-line"></i> <span>Dashboard</span></a></li>
            <li><a href="manage_users.php" class="active"><i class="fas fa-users"></i> <span>Manage Users</span></a></li>
            <li><a href="admin_review.php"><i class="fas fa-user-check"></i> <span>Worker & Client Enrollment</span></a></li>
            <li><a href="manage_jobs.php"><i class="fas fa-briefcase"></i> <span>Manage Jobs</span></a></li>
            <li><a href="feedback.php"><i class="fas fa-comment"></i> <span>View Feedback</span></a></li>
            <li><a href="admin_recommendations.php"><i class="fas fa-hard-hat"></i> <span>Recommend Jobs</span></a></li>
            <li><a href="verify_workers.php"><i class="fas fa-id-card"></i> <span>Verify Workers</span></a></li>
            <li><a href="admin_points_dashboard.php"><i class="fas fa-coins"></i> <span>User Points</span></a></li>
            <li><a href="admin_points_requests.php"><i class="fas fa-credit-card"></i> <span>Points Requests</span></a></li>
            <li><a href="admin_user_management.php"><i class="fas fa-user-shield"></i> <span>User Management</span></a></li>
            <li><a href="admin_wordcloud.php"><i class="fas fa-graduation-cap"></i> <span>Requested Training Skills</span></a></li>
            <div class="sidebar-divider"></div>
            <li><a href="admin_training_reports.php" class="active"><i class="fas fa-file-alt"></i> <span>Training Reports</span></a></li>

            <li><a href="admin_worker_reports.php"><i class="fas fa-hard-hat"></i> <span>Feedback Report Employers</span></a></li>
            <li><a href="admin_client_reports.php"><i class="fas fa-user-tie"></i> <span>Feedback Report Workers</span></a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> Logout</a>
        </div>
    </div>

    <header class="dashboard-header">
        <h1 class="dashboard-title">User Management Dashboard</h1>
    </header>
    
    <div class="container">
        <div class="tabs">
            <div class="tab active" data-tab="clients"><i class="fas fa-user"></i> Clients</div>
            <div class="tab" data-tab="workers"><i class="fas fa-hard-hat"></i> Workers</div>
        </div>
        
        <!-- Clients Tab -->
        <div class="tab-content active" id="clients-tab">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-users"></i> Client Directory</h2>
                    <div class="search-bar">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" placeholder="Search clients..." id="client-search">
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Client</th><th>Barangay</th><th>Contact</th>
                                <th>Valid ID</th><th>Barangay Clearance</th><th>Age</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="client-table-body">
                            <?php if ($client_result->num_rows > 0): ?>
                                <?php while ($client = $client_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?= $client['id'] ?></td>
                                        <td>
                                            <div class="user-info">
                                                <img src="uploads/<?= htmlspecialchars($client['picture']) ?>" alt="" class="user-avatar">
                                                <div>
                                                    <div class="user-name"><?= htmlspecialchars($client['full_name']) ?></div>
                                                    <div class="user-username">@<?= htmlspecialchars($client['username']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($client['begy']) ?></span></td>
                                        <td><?= htmlspecialchars($client['contact_num']) ?></td>
                                        <td>
                                            <?php if ($client['id_picture']): ?>
                                                <a href="uploads/<?= htmlspecialchars($client['id_picture']) ?>" target="_blank" class="document-link">
                                                    <i class="fas fa-id-card"></i> View ID
                                                </a>
                                            <?php else: ?>
                                                <span class="document-missing"><i class="fas fa-times-circle"></i> Not uploaded</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($client['barangay_clearance']): ?>
                                                <a href="uploads/<?= htmlspecialchars($client['barangay_clearance']) ?>" target="_blank" class="document-link">
                                                    <i class="fas fa-file-alt"></i> View Clearance
                                                </a>
                                            <?php else: ?>
                                                <span class="document-missing"><i class="fas fa-times-circle"></i> Not uploaded</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($client['age']) ?></td>
                                        <td class="action-cell">
                                            <a href="edit_user.php?type=client&id=<?= $client['id'] ?>" class="btn btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="?delete=1&type=client&id=<?= $client['id'] ?>" class="btn btn-delete" 
                                               onclick="return confirm('Delete this client?')">
                                                <i class="fas fa-trash-alt"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon"><i class="fas fa-users-slash"></i></div>
                                <p>No clients found.</p></div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Workers Tab -->
        <div class="tab-content" id="workers-tab">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-hard-hat"></i> Worker Directory</h2>
                    <div class="search-bar">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" placeholder="Search workers..." id="worker-search">
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Worker</th><th>Barangay</th><th>Fee</th><th>Contact</th>
                                <th>Resume</th><th>Clearance</th><th>Medical</th><th>Age</th><th>Gender</th><th>DOB</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="worker-table-body">
                            <?php if ($worker_result->num_rows > 0): ?>
                                <?php while ($worker = $worker_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?= $worker['id'] ?></td>
                                        <td>
                                            <div class="user-info">
                                                <img src="uploads/<?= htmlspecialchars($worker['picture']) ?>" alt="" class="user-avatar">
                                                <div>
                                                    <div class="user-name"><?= htmlspecialchars($worker['first_name']) ?></div>
                                                    <div class="user-username">@<?= htmlspecialchars($worker['username']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($worker['begy']) ?></span></td>
                                        <td><span class="fee">₱<?= number_format($worker['service_fee'], 2) ?></span></td>
                                        <td><?= htmlspecialchars($worker['contact_num']) ?></td>
                                        <td>
                                            <?php if ($worker['resume']): ?>
                                                <a href="uploads/<?= htmlspecialchars($worker['resume']) ?>" target="_blank" class="file-link">
                                                    <i class="fas fa-file-alt"></i> View
                                                </a>
                                            <?php else: ?>
                                                <span class="document-missing"><i class="fas fa-times-circle"></i> N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($worker['barangay_clearance']): ?>
                                                <a href="uploads/<?= htmlspecialchars($worker['barangay_clearance']) ?>" target="_blank" class="document-link">
                                                    <i class="fas fa-file-alt"></i> View
                                                </a>
                                            <?php else: ?>
                                                <span class="document-missing"><i class="fas fa-times-circle"></i> N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($worker['drug_test_clearance']): ?>
                                                <a href="uploads/<?= htmlspecialchars($worker['drug_test_clearance']) ?>" target="_blank" class="document-link">
                                                    <i class="fas fa-file-medical"></i> View
                                                </a>
                                            <?php else: ?>
                                                <span class="document-missing"><i class="fas fa-times-circle"></i> N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($worker['age']) ?></td>
                                        <td><span class="badge badge-secondary"><?= htmlspecialchars($worker['gender']) ?></span></td>
                                        <td><?= date('M d, Y', strtotime($worker['date_of_birth'])) ?></td>
                                        <td class="action-cell">
                                            <a href="edit_user.php?type=worker&id=<?= $worker['id'] ?>" class="btn btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="?delete=1&type=worker&id=<?= $worker['id'] ?>" class="btn btn-delete" 
                                               onclick="return confirm('Delete this worker?')">
                                                <i class="fas fa-trash-alt"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="12"><div class="empty-state"><div class="empty-icon"><i class="fas fa-hard-hat"></i></div>
                                <p>No workers found.</p></div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div style="text-align: center;">
        <a href="admin_dashboard.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Home</a>
    </div>

    <script>
        // ================================================
        // MOBILE SIDEBAR FUNCTIONALITY
        // ================================================
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        // Toggle sidebar
        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : 'auto';
        });

        // Close sidebar when clicking overlay
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = 'auto';
        });

        // Close sidebar when clicking a link (mobile only)
        const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = 'auto';
                }
            });
        });

        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });

        // ================================================
        // TAB SWITCHING
        // ================================================
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.tab, .tab-content').forEach(el => el.classList.remove('active'));
                this.classList.add('active');
                document.getElementById(this.dataset.tab + '-tab').classList.add('active');
            });
        });

        // ================================================
        // SEARCH FUNCTIONALITY
        // ================================================
        function setupSearch(inputId, tableId) {
            const input = document.getElementById(inputId);
            const tbody = document.getElementById(tableId);
            if (input && tbody) {
                input.addEventListener('input', function() {
                    const term = this.value.toLowerCase();
                    tbody.querySelectorAll('tr').forEach(row => {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(term) || term === '' ? '' : 'none';
                    });
                });
            }
        }
        setupSearch('client-search', 'client-table-body');
        setupSearch('worker-search', 'worker-table-body');
    </script>
</body>
</html>
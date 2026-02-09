<?php
session_start();
include('db.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Check if worker ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = "No worker ID provided!";
    $_SESSION['message_type'] = "danger";
    header("Location: admin_review.php");
    exit();
}

$worker_id = intval($_GET['id']);

// Fetch worker details
$sql = "SELECT * FROM workers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = "Worker not found!";
    $_SESSION['message_type'] = "danger";
    header("Location: admin_review.php");
    exit();
}

$worker = $result->fetch_assoc();

// Build worker's full name from parts
$worker_name_parts = [];
if (!empty($worker['first_name'])) {
    $worker_name_parts[] = $worker['first_name'];
}
if (!empty($worker['middle_initial'])) {
    $worker_name_parts[] = $worker['middle_initial'] . '.';
}
if (!empty($worker['last_name'])) {
    $worker_name_parts[] = $worker['last_name'];
}
$worker_full_name = !empty($worker_name_parts) ? implode(' ', $worker_name_parts) : 'N/A';

// Define document list for checking
$documents = [
    'barangay_clearance' => 'Barangay Clearance',
    'voter_id' => 'Voter ID',
    'drug_test_clearance' => 'Medical Test'
];

// Count uploaded documents
$uploaded_docs = 0;
foreach ($documents as $field => $label) {
    if (!empty($worker[$field])) {
        $uploaded_docs++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Details - <?php echo htmlspecialchars($worker['first_name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/view_worker_details.css">

    <style>
        
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Worker Profile</h1>
            <div class="dashboard-actions">
                <a href="admin_review.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Review
                </a>
                <a href="admin_dashboard.php" class="btn btn-primary">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </div>
        </div>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                <i class="fas fa-info-circle" style="margin-right: 0.75rem;"></i>
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Worker #<?php echo $worker['id']; ?> Details</h2>
                <span class="card-subtitle">
                    <i class="far fa-calendar-alt" style="margin-right: 0.5rem;"></i>
                    Registered on: <?php echo date('F j, Y', strtotime($worker['created_at'])); ?>
                </span>
            </div>
            <div class="card-body">
                <div class="worker-profile">
                    <div class="profile-sidebar">
                        <div class="profile-image">
                            <?php if (!empty($worker['picture'])): ?>
                                <img src="uploads/<?php echo $worker['picture']; ?>" alt="<?php echo htmlspecialchars($worker['first_name']); ?>">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <h2 class="profile-name"><?php echo htmlspecialchars($worker['first_name']); ?></h2>
                        
                        <div class="status-badge status-<?php echo $worker['status']; ?>">
                            <?php echo ucfirst($worker['status']); ?>
                        </div>
                        
                        <!-- Document Progress -->
                        <div style="width: 100%">
                            <div class="progress-text">
                                <span>Documents Submitted</span>
                                <span><?php echo $uploaded_docs; ?></span>
                            </div>
   
                        </div>
                        
                        <div class="profile-actions">
                            <?php if ($worker['status'] == 'pending'): ?>
                                <a href="admin_review.php?action=approve&id=<?php echo $worker['id']; ?>" 
                                   class="btn btn-success btn-block" 
                                   onclick="return confirm('Are you sure you want to approve this worker?')">
                                    <i class="fas fa-check"></i> Approve Worker
                                </a>
                            <?php endif; ?>
                            
                            <a href="export_workers.php?type=pdf&worker_id=<?php echo $worker['id']; ?>" 
                               class="btn btn-primary btn-block">
                                <i class="fas fa-file-pdf"></i> Export as PDF
                            </a>
                            
                            <a href="admin_review.php?action=delete&id=<?php echo $worker['id']; ?>" 
                               class="btn btn-outline btn-block" 
                               onclick="return confirm('Are you sure you want to delete this worker? This action cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete Worker
                            </a>
                        </div>
                    </div>
                    
                    <div class="profile-content">
                        <div class="info-section">
                            <h3 class="info-title"><i class="fas fa-user" style="margin-right: 0.5rem;"></i> Personal Information</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-label">First Name</div>
                                    <div class="info-value"><?php echo htmlspecialchars($worker['first_name']); ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Middle Initial</div>
                                    <div class="info-value"><?php echo !empty($worker['middle_initial']) ? htmlspecialchars($worker['middle_initial']) : 'N/A'; ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Last Name</div>
                                    <div class="info-value"><?php echo htmlspecialchars($worker['last_name']); ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Age</div>
                                    <div class="info-value"><?php echo isset($worker['age']) ? $worker['age'] : 'N/A'; ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Gender</div>
                                    <div class="info-value"><?php echo isset($worker['gender']) ? ucfirst($worker['gender']) : 'N/A'; ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Date of Birth</div>
                                    <div class="info-value">
                                    <?php echo isset($worker['date_of_birth']) ? date('F j, Y', strtotime($worker['date_of_birth'])) : 'N/A'; ?>

                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Address</div>
                                    <div class="info-value"><?php echo htmlspecialchars($worker['residential_address'] ?? 'N/A'); ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Contact Number</div>
                                    <div class="info-value"><?php echo htmlspecialchars($worker['contact_num']); ?></div>
                                </div>
                                
                            
                        </div>
                        
                        <div class="info-section">
                            <h3 class="info-title"><i class="fas fa-briefcase" style="margin-right: 0.5rem;"></i> Skills & Experience</h3>
                            
                            <div class="info-item">
                                <div class="info-label">Skills</div>
                                <div class="info-value">
                                    <div class="skills-list">
                                        <?php 
                                        if (!empty($worker['skills'])) {
                                            $skills = explode(',', $worker['skills']);
                                            foreach ($skills as $skill) {
                                                echo '<span class="skill-tag">' . htmlspecialchars(trim($skill)) . '</span>';
                                            }
                                        } else {
                                            echo 'No skills listed';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <div class="info-label">Experience</div>
                                <div class="info-value">
                                    <?php echo !empty($worker['experience']) ? nl2br(htmlspecialchars($worker['experience'])) : 'No experience listed'; ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($worker['resume'])): ?>
                            <div class="info-item">
                                <div class="info-label">Resume</div>
                                <div class="info-value">
                                    <a href="uploads/<?php echo $worker['resume']; ?>" class="btn btn-primary btn-sm" target="_blank">
                                        <i class="fas fa-file-alt"></i> View Resume
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="info-section">
                            <h3 class="info-title"><i class="fas fa-file-alt" style="margin-right: 0.5rem;"></i> Documents</h3>
                            
                            <div class="document-grid">
                                <?php foreach ($documents as $field => $label): ?>
                                <div class="document-card">
                                    <div class="document-icon">
                                        <?php if (!empty($worker[$field])): ?>
                                            <i class="fas fa-file-alt document-uploaded"></i>
                                        <?php else: ?>
                                            <i class="fas fa-file-excel document-missing"></i>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="document-title"><?php echo $label; ?></div>
                                    
                                    <div class="document-status">
                                        <?php if (!empty($worker[$field])): ?>
                                            <span class="badge badge-approved">Uploaded</span>
                                        <?php else: ?>
                                            <span class="badge badge-pending">Missing</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!empty($worker[$field])): ?>
                                    <div class="document-actions" style="margin-top: 0.75rem;">
                                        <a href="uploads/<?php echo $worker[$field]; ?>" class="btn btn-primary btn-sm" target="_blank">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <?php if (!empty($worker['additional_comments'])): ?>
                        <div class="info-section">
                            <h3 class="info-title"><i class="fas fa-comment-alt" style="margin-right: 0.5rem;"></i> Additional Information</h3>
                            <div class="info-item">
                                <div class="info-value" style="padding: 0.75rem; background-color: var(--gray-100); border-radius: var(--radius);">
                                    <?php echo nl2br(htmlspecialchars($worker['additional_comments'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add smooth fade-in animation to elements
            const elements = document.querySelectorAll('.info-section, .profile-sidebar');
            elements.forEach((el, index) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(10px)';
                el.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                setTimeout(() => {
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, 100 * index);
            });
        });
    </script>
</body>
</html>
<?php
session_start();
include('db.php');

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id'])) {
    echo "Unauthorized access";
    exit();
}

if (!isset($_GET['id'])) {
    echo "No worker ID provided";
    exit();
}

$worker_id = intval($_GET['id']);
$sql = "SELECT * FROM workers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$result = $stmt->get_result();

if ($worker = $result->fetch_assoc()) {
?>
    <div class="worker-detail">
        <div>
            <?php if (!empty($worker['picture'])): ?>
                <img src="uploads/<?php echo $worker['picture']; ?>" alt="Worker Photo" class="worker-profile-pic">
            <?php else: ?>
                <div style="width: 150px; height: 150px; background: var(--gray-200); border-radius: var(--radius); display: flex; justify-content: center; align-items: center;">
                    <i class="fas fa-user-circle fa-4x" style="color: var(--gray-400);"></i>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($worker['resume'])): ?>
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="uploads/<?php echo $worker['resume']; ?>" download class="btn btn-outline btn-sm" style="padding: 0.5rem 1rem; font-size: 0.75rem;">
                        <i class="fas fa-download"></i> Download Resume
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="worker-info">
            <div class="info-group">
                <div class="info-label">Full Name</div>
                <div class="info-value"><?php echo htmlspecialchars($worker['full_name']); ?></div>
            </div>
            
            <div class="info-group">
                <div class="info-label">Username</div>
                <div class="info-value"><?php echo htmlspecialchars($worker['username']); ?></div>
            </div>
            
            <div style="display: flex; gap: 2rem;">
                <div class="info-group" style="flex: 1;">
                    <div class="info-label">Skills</div>
                    <div class="info-value"><?php echo htmlspecialchars($worker['skills']); ?></div>
                </div>
                
                <div class="info-group" style="flex: 1;">
                    <div class="info-label">Service Fee</div>
                    <div class="info-value">₱<?php echo number_format($worker['service_fee'], 2); ?></div>
                </div>
            </div>
            
            <div style="display: flex; gap: 2rem;">
                <div class="info-group" style="flex: 1;">
                    <div class="info-label">Contact Number</div>
                    <div class="info-value"><?php echo htmlspecialchars($worker['contact_num']); ?></div>
                </div>
                
                <div class="info-group" style="flex: 1;">
                    <div class="info-label">Barangay</div>
                    <div class="info-value"><?php echo htmlspecialchars($worker['begy']); ?></div>
                </div>
            </div>
            
            <div class="info-group">
                <div class="info-label">Residential Address</div>
                <div class="info-value"><?php echo htmlspecialchars($worker['residential_address']); ?></div>
            </div>
            
            <div class="info-group">
                <div class="info-label">Status</div>
                <div class="info-value">
                    <?php if ($worker['status'] == 'pending'): ?>
                        <span class="badge badge-pending">Pending</span>
                    <?php elseif ($worker['status'] == 'approved'): ?>
                        <span class="badge badge-approved">Approved</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div style="display: flex; gap: 1rem; margin-top: 1rem;">
        <?php if ($worker['status'] == 'pending'): ?>
            <a href="?action=approve&id=<?php echo $worker['id']; ?>" class="btn btn-success" style="flex: 1;" onclick="return confirm('Are you sure you want to approve this worker?')">
                <i class="fas fa-check"></i> Approve Application
            </a>
        <?php endif; ?>
        
        <a href="?action=delete&id=<?php echo $worker['id']; ?>" class="btn btn-danger" style="flex: 1;" onclick="return confirm('Are you sure you want to delete this worker? This action cannot be undone.')">
            <i class="fas fa-trash"></i> Delete Application
        </a>
    </div>
<?php
} else {
    echo '<div style="text-align: center; padding: 2rem;">
            <i class="fas fa-exclamation-triangle fa-3x" style="color: var(--warning);"></i>
            <p style="margin-top: 1rem; color: var(--gray-500);">Worker not found. They may have been deleted.</p>
          </div>';
}
?>
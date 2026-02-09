<?php
session_start();
include('db.php'); // Database connection

// Check if job ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('No job ID provided'); window.location='manage_jobs.php';</script>";
    exit;
}

$job_id = intval($_GET['id']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $job_title = $_POST['job_title'];
    $job_description = $_POST['job_description'];
    $schedule_date = $_POST['schedule_date'];
    $schedule_time = $_POST['schedule_time'];
    
    // Update job offer
    $update_sql = "UPDATE job_offers SET 
                    job_title = ?, 
                    job_description = ?, 
                    schedule_date = ?, 
                    schedule_time = ?
                   WHERE id = ?";
                   
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssssi", $job_title, $job_description, $schedule_date, $schedule_time, $job_id);
    
    if ($stmt->execute()) {
        echo "<script>
                Swal.fire({
                    title: 'Success!',
                    text: 'Job offer updated successfully.',
                    icon: 'success',
                    confirmButtonText: 'Continue'
                }).then((result) => {
                    window.location = 'manage_jobs.php';
                });
             </script>";
    } else {
        echo "<script>
                Swal.fire({
                    title: 'Error!',
                    text: 'Failed to update job offer: " . $conn->error . "',
                    icon: 'error',
                    confirmButtonText: 'Try Again'
                });
             </script>";
    }
}

// Fetch job data
$job_sql = "
    SELECT j.*, c.full_name AS client_name, c.id AS client_id
    FROM job_offers j
    JOIN clients c ON j.client_id = c.id
    WHERE j.id = ?
";

$stmt = $conn->prepare($job_sql);
$stmt->bind_param("i", $job_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Job not found'); window.location='manage_jobs.php';</script>";
    exit;
}

$job = $result->fetch_assoc();

// Fetch clients for dropdown
$clients_sql = "SELECT id, full_name FROM clients ORDER BY full_name";
$clients_result = $conn->query($clients_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Job Offer</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/edit_job.css">


      
</head>
<body>
  
        
        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="page-header">
                <div>
                    <div class="hamburger-menu" id="hamburgerMenu">
                        <i class="fas fa-bars"></i>
                    </div>
                    <h1 class="page-title">Edit Job Offer</h1>
                    <div class="breadcrumb">
                        <a href="admin_dashboard.php">Dashboard</a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="manage_jobs.php">Job Offers</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Edit Job</span>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-edit"></i> Modify Job Details
                    </h2>
                </div>
                <div class="card-body">
                    <div class="client-details">
                        <div class="client-name">
                            <i class="fas fa-user-tie"></i> 
                            Client: <?php echo htmlspecialchars($job['client_name']); ?>
                            <?php if (empty($job['accepted_by'])): ?>
                                <span class="status-badge status-pending">
                                    <i class="fas fa-clock"></i> Pending
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-accepted">
                                    <i class="fas fa-check-circle"></i> Accepted
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="client-info">
                            <i class="fas fa-id-card"></i> Job ID: #<?php echo $job_id; ?>
                        </div>
                    </div>
                    
                    <form action="" method="POST">
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="job_title">Job Title</label>
                                    <input type="text" id="job_title" name="job_title" class="form-control" 
                                           value="<?php echo htmlspecialchars($job['job_title']); ?>" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="client_id">Client</label>
                                    <select id="client_id" name="client_id" class="form-control" disabled>
                                        <?php while ($client = $clients_result->fetch_assoc()): ?>
                                        <option value="<?php echo $client['id']; ?>" 
                                            <?php echo ($client['id'] == $job['client_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($client['full_name']); ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <p class="form-hint">Client can't be changed. Create a new job offer if needed.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="job_description">Job Description</label>
                            <textarea id="job_description" name="job_description" class="form-control" 
                                      rows="6" required><?php echo htmlspecialchars($job['job_description']); ?></textarea>
                            <p class="form-hint">Provide detailed information about the job requirements and expectations.</p>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="schedule_date">Schedule Date</label>
                                    <input type="date" id="schedule_date" name="schedule_date" class="form-control" 
                                           value="<?php echo htmlspecialchars($job['schedule_date']); ?>" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="schedule_time">Schedule Time</label>
                                    <input type="time" id="schedule_time" name="schedule_time" class="form-control" 
                                           value="<?php echo htmlspecialchars($job['schedule_time']); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-footer">
                            <a href="manage_jobs.php" class="action-button danger">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="action-button primary">
                                <i class="fas fa-save"></i> Update Job
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Initialize date picker
        flatpickr("#schedule_date", {
            minDate: "today",
            dateFormat: "Y-m-d"
        });
        
        // Initialize time picker
        flatpickr("#schedule_time", {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true
        });
        
        // Mobile menu toggle
        const hamburgerMenu = document.getElementById('hamburgerMenu');
        const closeMenu = document.getElementById('closeMenu');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        
        hamburgerMenu.addEventListener('click', () => {
            sidebar.classList.add('active');
            overlay.classList.add('active');
        });
        
        closeMenu.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
        
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
        
        // Form validation
        const form = document.querySelector('form');
        form.addEventListener('submit', function(event) {
            const jobTitle = document.getElementById('job_title').value.trim();
            const jobDescription = document.getElementById('job_description').value.trim();
            
            if (!jobTitle || !jobDescription) {
                event.preventDefault();
                Swal.fire({
                    title: 'Validation Error',
                    text: 'Please fill in all required fields',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        });
    </script>
</body>
</html>
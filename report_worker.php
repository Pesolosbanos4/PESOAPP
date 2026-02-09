<?php
session_start();
include('db.php'); 

if (!isset($_SESSION['client_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_client.php';</script>";
    exit();
}

// Ensure worker ID is passed
if (!isset($_GET['worker_id']) || empty($_GET['worker_id'])) {
    echo "<script>alert('Invalid request.'); window.location='view_services.php';</script>";
    exit();
}

$worker_id = intval($_GET['worker_id']);

// Get worker information to display
$worker_sql = "SELECT full_name FROM workers WHERE id = ?";
$worker_stmt = $conn->prepare($worker_sql);
$worker_stmt->bind_param("i", $worker_id);
$worker_stmt->execute();
$worker_result = $worker_stmt->get_result();
$worker_name = "Worker";

if($worker_result->num_rows > 0) {
    $worker_data = $worker_result->fetch_assoc();
    $worker_name = $worker_data['full_name'];
}

// Handle report submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $client_username = $_SESSION['client_username'];

    $sql = "INSERT INTO worker_reports (worker_id, client_username, reason, created_at) 
            VALUES (?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $worker_id, $client_username, $reason);

    if ($stmt->execute()) {
        echo "<script>alert('Report submitted successfully!'); window.location='view_services.php';</script>";
    } else {
        echo "<script>alert('Failed to submit report. Please try again.'); window.location='view_services.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Worker</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="assets/css/report_worker.css">

</head>
<body>
    <div class="container">
        <div class="form-card">
            <div class="form-header">
                <h1><i class="fas fa-flag"></i> Report Worker</h1>
                <p>You are reporting: <span class="highlight"><?php echo htmlspecialchars($worker_name); ?></span></p>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="reason">Reason for Reporting:</label>
                    <textarea name="reason" id="reason" rows="6" required placeholder="Please describe the issue in detail..."></textarea>
                    <small>Your report will be reviewed by our administrators.</small>
                </div>
                
                <div class="form-actions">
                    <a href="view_services.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

<style>
   
</style>
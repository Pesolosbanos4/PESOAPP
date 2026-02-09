<?php 
session_start(); 
include('db.php');   

if (!isset($_SESSION['worker_username'])) {     
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";     
    exit(); 
}  

// Ensure client ID is passed 
if (!isset($_GET['client_id']) || empty($_GET['client_id'])) {     
    echo "<script>alert('Invalid request.'); window.location='view_clients.php';</script>";     
    exit(); 
}  

$client_id = intval($_GET['client_id']);  

// Get client information to display
$client_sql = "SELECT full_name FROM clients WHERE id = ?";
$client_stmt = $conn->prepare($client_sql);
$client_stmt->bind_param("i", $client_id);
$client_stmt->execute();
$client_result = $client_stmt->get_result();
$client_name = "Client";

if($client_result->num_rows > 0) {
    $client_data = $client_result->fetch_assoc();
    $client_name = $client_data['full_name'];
}

// Handle report submission 
if ($_SERVER["REQUEST_METHOD"] === "POST") {     
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);     
    $worker_username = $_SESSION['worker_username'];      
    
    $sql = "INSERT INTO client_reports (client_id, worker_username, reason, created_at)              
            VALUES (?, ?, ?, NOW())";     
    $stmt = $conn->prepare($sql);     
    $stmt->bind_param("iss", $client_id, $worker_username, $reason);      
    
    if ($stmt->execute()) {         
        echo "<script>alert('Report submitted successfully!'); window.location='view_clients.php';</script>";     
    } else {         
        echo "<script>alert('Failed to submit report. Please try again.'); window.location='view_clients.php';</script>";     
    } 
} 
?>  

<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Client</title> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="assets/css/report_client.css">

</head> 
<body>     
    <div class="container">
        <div class="form-card">
            <div class="form-header">
                <h1><i class="fas fa-flag"></i> Report Client</h1>
                <p>You are reporting: <span class="highlight"><?php echo htmlspecialchars($client_name); ?></span></p>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="reason">Reason for Reporting:</label>
                    <textarea name="reason" id="reason" rows="6" required placeholder="Please describe the issue in detail..."></textarea>
                    <small>Your report will be reviewed by our administrators.</small>
                </div>
                
                <div class="form-actions">
                    <a href="view_clients.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</body> 
</html>  

<style>
  
</style>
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
    <link rel="stylesheet" href="assets/css/view_client_reports.css">

    <style>
     
    </style>
</head>
<body>
    <div class="container">
        <h2>Available Clients</h2>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($client = $result->fetch_assoc()): ?>
                <div class="client-card">
                    <img src="uploads/<?php echo htmlspecialchars($client['picture']); ?>" alt="Client Picture">
                    <div class="client-info">
                        <p><strong>Username:</strong> <?php echo htmlspecialchars($client['username']); ?></p>
                        <p><strong>Full Name:</strong> <?php echo htmlspecialchars($client['full_name']); ?></p>
                        <p><strong>Begy:</strong> <?php echo htmlspecialchars($client['begy']); ?></p>
                        <p><strong>Contact Number:</strong> <?php echo htmlspecialchars($client['contact_num']); ?></p>
                    </div>
                    
                    <!-- Report Button -->
                    <a href="report_client.php?client_id=<?php echo $client['id']; ?>" class="report-btn">Report</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No available clients found.</p>
        <?php endif; ?>

        <a href="worker_profile.php" class="back-btn">Back to Profile</a>
    </div>
</body>
</html>

<?php
$conn->close();
?>

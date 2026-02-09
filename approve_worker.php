<?php
include('db.php');

if (isset($_GET['id'])) {
    $worker_id = intval($_GET['id']); // Convert to integer for safety

    // Check if worker exists
    $checkQuery = "SELECT id FROM workers WHERE id = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Approve the worker
        $query = "UPDATE workers SET verified = 1 WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $worker_id);

        if ($stmt->execute()) {
            echo "<script>alert('Worker approved!'); window.location='verify_workers.php';</script>";
        } else {
            echo "<script>alert('Error approving worker.');</script>";
        }
    } else {
        echo "<script>alert('Invalid Worker ID!');</script>";
    }
} else {
    echo "<script>alert('No worker ID provided!'); window.location='verify_workers.php';</script>";
}
?>

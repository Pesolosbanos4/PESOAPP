<?php
include('db.php');

if (isset($_GET['id'])) {
    $worker_id = intval($_GET['id']); // Convert to integer for safety

    // Get file path
    $query = "SELECT gov_id FROM workers WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $worker = $result->fetch_assoc();

    if ($worker) {
        $gov_id_path = $worker['gov_id'];

        // Delete the file if it exists
        if (!empty($gov_id_path) && file_exists($gov_id_path)) {
            unlink($gov_id_path);
        }

        // Update worker status to rejected
        $updateQuery = "UPDATE workers SET gov_id = NULL, work_history = NULL, verified = -1 WHERE id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("i", $worker_id);

        if ($stmt->execute()) {
            echo "<script>alert('Worker verification rejected.'); window.location='verify_workers.php';</script>";
        } else {
            echo "<script>alert('Error rejecting worker.');</script>";
        }
    } else {
        echo "<script>alert('Invalid Worker ID!'); window.location='verify_workers.php';</script>";
    }
} else {
    echo "<script>alert('No worker ID provided!'); window.location='verify_workers.php';</script>";
}
?>

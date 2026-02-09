<?php
session_start();
include('db.php');

if (!isset($_SESSION['worker_username'])) {
    header("Location: login_worker.php");
    exit();
}

$worker_username = $_SESSION['worker_username'];

// Fetch Worker ID and Points
$sql = "SELECT id, points FROM workers WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$worker_result = $stmt->get_result();

if ($worker_result->num_rows === 0) {
    echo "<script>alert('Worker not found. Please try again.'); window.location='worker_home.php';</script>";
    exit();
}

$worker = $worker_result->fetch_assoc();
$worker_id = $worker['id'];
$current_points = $worker['points'];

// Accept the Job
if (isset($_POST['job_id'])) {
    $job_id = intval($_POST['job_id']);

    // Start transaction to prevent race conditions
    $conn->begin_transaction();

    try {
        // Lock the job row and check if it's still available
        $check_sql = "SELECT id, client_id, client_username, schedule_date, schedule_time, status 
                      FROM job_offers 
                      WHERE id = ? AND status = 'Pending' 
                      FOR UPDATE";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $job_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        // Check if job is still available
        if ($check_result->num_rows === 0) {
            $conn->rollback();
            echo "<script>alert('Sorry, this job has already been accepted by another worker or is no longer available.'); window.location='worker_home.php';</script>";
            exit();
        }

        $job_data = $check_result->fetch_assoc();
        $client_id = $job_data['client_id'];
        $client_username = $job_data['client_username'];
        $schedule_date = $job_data['schedule_date'];
        $schedule_time = $job_data['schedule_time'];

        // Check if worker has enough points
        if ($current_points < 20) {
            $conn->rollback();
            echo "<script>alert('Insufficient points. You need at least 20 points to accept a job.'); window.location='buy_points.php';</script>";
            exit();
        }

        // Insert into hires table
        $insert_sql = "INSERT INTO hires (job_id, client_id, client_username, worker_id, schedule_date, schedule_time, status, created_at) 
                       VALUES (?, ?, ?, ?, ?, ?, 'Accepted', NOW())";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("iisiss", $job_id, $client_id, $client_username, $worker_id, $schedule_date, $schedule_time);
        
        if (!$insert_stmt->execute()) {
            throw new Exception("Error inserting into hires: " . $insert_stmt->error);
        }

        // Update job offer status to 'Accepted' and set accepted_by
        $update_sql = "UPDATE job_offers SET status = 'Accepted', accepted_by = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ii", $worker_id, $job_id);
        
        if (!$update_stmt->execute()) {
            throw new Exception("Error updating job status: " . $update_stmt->error);
        }

        // Deduct 20 points
        $new_points = $current_points - 20;
        $deduct_sql = "UPDATE workers SET points = ? WHERE id = ?";
        $deduct_stmt = $conn->prepare($deduct_sql);
        $deduct_stmt->bind_param("ii", $new_points, $worker_id);
        
        if (!$deduct_stmt->execute()) {
            throw new Exception("Error deducting points: " . $deduct_stmt->error);
        }

        // Notify the client
        $notif_sql_client = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
        $notif_stmt_client = $conn->prepare($notif_sql_client);
        $notif_message_client = "Worker '$worker_username' accepted your job offer.";
        $notif_stmt_client->bind_param("is", $client_id, $notif_message_client);
        
        if (!$notif_stmt_client->execute()) {
            throw new Exception("Error inserting client notification: " . $notif_stmt_client->error);
        }

        // Notify the worker
        $worker_notif_sql = "INSERT INTO notification_worker (worker_id, message, created_at) VALUES (?, ?, NOW())";
        $worker_notif_stmt = $conn->prepare($worker_notif_sql);
        $worker_notif_message = "You have an appointment on " . date("F j, Y", strtotime($schedule_date)) . 
                                " at " . date("g:i A", strtotime($schedule_time)) . " with " . $client_username . ".";
        $worker_notif_stmt->bind_param("is", $worker_id, $worker_notif_message);
        
        if (!$worker_notif_stmt->execute()) {
            throw new Exception("Error inserting worker notification: " . $worker_notif_stmt->error);
        }

        // Commit transaction - all operations succeeded
        $conn->commit();
        
        echo "<script>alert('Job accepted successfully! 20 points deducted. You now have " . $new_points . " points remaining.'); window.location='worker_home.php';</script>";

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        echo "<script>alert('Error accepting job: " . addslashes($e->getMessage()) . "'); window.location='worker_home.php';</script>";
    }

} else {
    echo "<script>alert('No job offer selected.'); window.location='worker_home.php';</script>";
}

$conn->close();
?>
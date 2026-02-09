<?php
/**
 * Automatic Points Reset Script
 * 
 * This script should be set up as a cron job to run daily
 * Example cron job: 0 0 * * * /usr/bin/php /path/to/your/website/automatic_reset_points.php
 */

// Include database connection
require_once 'db.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'points_reset_errors.log');

// Function to log activity
function logActivity($conn, $action_type, $message = '') {
    $admin_username = 'system_auto';
    $log_sql = "INSERT INTO activity_log (action_type, admin_username, action_date, notes) 
                VALUES (?, ?, NOW(), ?)";
    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("sss", $action_type, $admin_username, $message);
    $log_stmt->execute();
    return $log_stmt->affected_rows;
}

// Get all clients whose points need to be reset (last reset more than a month ago)
$select_sql = "SELECT id, username, points, last_reset FROM clients 
              WHERE last_reset < DATE_SUB(NOW(), INTERVAL 1 MONTH) OR last_reset IS NULL";
$select_result = $conn->query($select_sql);

if ($select_result) {
    $reset_count = 0;
    $reset_clients = [];
    
    // Process each client that needs a reset
    while ($client = $select_result->fetch_assoc()) {
        // Update the client's points and reset date
        $update_sql = "UPDATE clients SET points = 100, last_reset = NOW() WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $client['id']);
        
        if ($update_stmt->execute()) {
            $reset_count++;
            $reset_clients[] = $client['username'];
            
            // Create notification for the client
            $message = "Your points have been automatically reset to 100.";
            $notify_sql = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
            $notify_stmt = $conn->prepare($notify_sql);
            $notify_stmt->bind_param("is", $client['id'], $message);
            $notify_stmt->execute();
        }
    }
    
    // Log the bulk reset activity
    if ($reset_count > 0) {
        $client_list = implode(", ", $reset_clients);
        $log_message = "Reset points for $reset_count clients: $client_list";
        logActivity($conn, 'BULK_POINTS_RESET', $log_message);
        
        // Write to log file
        $log_file = fopen("points_reset_log.txt", "a");
        $timestamp = date("Y-m-d H:i:s");
        fwrite($log_file, "[$timestamp] $log_message\n");
        fclose($log_file);
        
        echo "Successfully reset points for $reset_count clients.\n";
    } else {
        echo "No clients needed points reset at this time.\n";
    }
} else {
    // Log error
    $error = "Error querying clients for points reset: " . $conn->error;
    error_log($error);
    echo $error;
}

// Close the connection
$conn->close();
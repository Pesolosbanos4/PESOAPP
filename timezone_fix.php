<?php
/**
 * TIMEZONE FIX
 * Add this code RIGHT AFTER include('db.php') in ALL your PHP files:
 * - forgot_password_worker.php
 * - reset_password_worker.php
 * - login_worker.php
 * - Any other files that use database timestamps
 */

// Set PHP timezone to Philippines
date_default_timezone_set('Asia/Manila');

// Set MySQL timezone to match PHP
// Add this after your database connection ($conn)
if (isset($conn) && $conn) {
    $conn->query("SET time_zone = '+08:00'");
}

/*
ALTERNATIVELY, you can add this to your db.php file once:
After the line where you create $conn, add:
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");
*/
?>
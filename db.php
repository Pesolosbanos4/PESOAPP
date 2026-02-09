<?php
// Database configuration
$servername = "localhost";
$username = "root";  // Change this to your database username
$password = "";      // Change this to your database password
$dbname = "capstone";  // Change this to your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// CRITICAL FIX: Set timezone for PHP and MySQL to match
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");

// Optional: Set charset to UTF-8 to prevent encoding issues
$conn->set_charset("utf8mb4");
?>
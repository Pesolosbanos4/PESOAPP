<?php
session_start();
include('db.php');

// Check if the worker is logged in
if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $worker_username = $_SESSION['worker_username'];
    $skill_to_train = mysqli_real_escape_string($conn, $_POST['skill_to_train']);
    $other_skill = isset($_POST['other_skill']) ? trim(mysqli_real_escape_string($conn, $_POST['other_skill'])) : '';
    $motivation = mysqli_real_escape_string($conn, $_POST['motivation']);

    if (empty($skill_to_train) || empty($motivation)) {
        echo "<script>alert('All fields are required!'); window.location='request_training.php';</script>";
        exit();
    }

    // Use other skill if selected
    if ($skill_to_train === 'other' && !empty($other_skill)) {
        $skill_to_train = $other_skill;
    }

    // Insert into training_requests
    $sql = "INSERT INTO training_requests (worker_username, skill_to_train, motivation, status) 
            VALUES ('$worker_username', '$skill_to_train', '$motivation', 'pending')";

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Your training request has been submitted successfully!'); window.location='worker_home.php';</script>";
    } else {
        echo "<script>alert('Error: Could not submit your request.'); window.location='worker_wordcloud.php';</script>";
    }
}
?>

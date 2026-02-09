<?php
header('Content-Type: application/json');

// Get job description from form or AJAX
$job_description = isset($_POST['job_description']) ? trim($_POST['job_description']) : '';

if (empty($job_description)) {
    echo json_encode(["error" => "Job description is required."]);
    exit;
}

// Path to Python file
$pythonScript = "C:\\xampp\\htdocs\\capstone\\python\\smart_job_matcher.py";

// Build shell command safely
$command = 'echo ' . escapeshellarg(json_encode(["job_description" => $job_description])) . ' | python ' . escapeshellarg($pythonScript);

// Execute Python script
$output = shell_exec($command);

// Return the JSON response
echo $output ? $output : json_encode([]);
?>

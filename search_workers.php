<?php
$job_description = "nail art"; // Example — you can get this dynamically from user input

$apiUrl = "http://localhost/capstone/recommend_workers.php";
$options = [
    "http" => [
        "header" => "Content-Type: application/x-www-form-urlencoded\r\n",
        "method" => "POST",
        "content" => http_build_query(["job_description" => $job_description])
    ]
];

$context = stream_context_create($options);
$response = file_get_contents($apiUrl, false, $context);
$workers = json_decode($response, true);

if (!empty($workers)) {
    foreach ($workers as $worker) {
        echo "<div>";
        echo "<b>{$worker['name']}</b> ({$worker['match_score']})<br>";
        echo "Skills: {$worker['skills']}<br>";
        echo "</div><hr>";
    }
} else {
    echo "<p>No matching workers found.</p>";
}
?>

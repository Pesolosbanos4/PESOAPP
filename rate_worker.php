<?php
session_start();
include 'db.php';

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit();
}

try {
    $worker_id = intval($_POST['worker_id'] ?? 0);
    $client_id = intval($_POST['client_id'] ?? 0);
    $rating = floatval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    // Validate
    if (!$worker_id || !$client_id || $rating <= 0 || empty($comment)) {
        echo json_encode(["status" => "error", "message" => "Missing required fields"]);
        exit();
    }

    // ✅ STEP 1: Insert review
    $stmt = $conn->prepare("
        INSERT INTO ratings (worker_id, client_id, rating, comment, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("iids", $worker_id, $client_id, $rating, $comment);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to save review: " . $stmt->error);
    }
    
    $review_id = $stmt->insert_id;
    $stmt->close();

    // ✅ STEP 2: Call Python AI
    $python_script = __DIR__ . DIRECTORY_SEPARATOR . "ai_recommend_nlp_multilang.py";
    
    if (!file_exists($python_script)) {
        error_log("Python script not found: $python_script");
        throw new Exception("AI script not found");
    }

    // Prepare JSON payload
    $payload = json_encode([
        "review_id" => $review_id,
        "worker_id" => $worker_id,
        "comment" => $comment,
        "rating" => $rating
    ], JSON_UNESCAPED_UNICODE);

    error_log("Payload: " . $payload);

    // Execute Python (Windows-specific handling)
    $python_exe = 'C:\Users\Administrator\AppData\Local\Programs\Python\Python314\python.exe';
    
    // Verify Python exists
    if (!file_exists($python_exe)) {
        throw new Exception("Python not found at: $python_exe");
    }
    
    // Use temporary file to avoid JSON escaping issues
    $temp_file = tempnam(sys_get_temp_dir(), 'ai_input_');
    file_put_contents($temp_file, $payload);
    
    // Build command using input redirection
    $command = "\"$python_exe\" " . escapeshellarg($python_script) . " < " . escapeshellarg($temp_file) . " 2>&1";

    error_log("Command: " . $command);
    $output = shell_exec($command);
    error_log("Python output: " . ($output ?? 'NULL'));
    
    // Clean up temp file
    @unlink($temp_file);

    if (empty($output)) {
        throw new Exception("Python script returned no output");
    }

    // Parse Python output
    $json_start = strpos($output, '{');
    if ($json_start !== false) {
        $json_output = substr($output, $json_start);
        $ai_response = json_decode($json_output, true);
    } else {
        $ai_response = json_decode($output, true);
    }

    if (!$ai_response || !isset($ai_response['status'])) {
        error_log("Invalid AI response: " . $output);
        throw new Exception("AI returned invalid response");
    }

    // ✅ STEP 3: Save AI recommendation to database
    if ($ai_response['status'] === 'success') {
        $ai_stmt = $conn->prepare("
            INSERT INTO ai_recommendations 
            (review_id, worker_id, requires_upskilling, recommendation, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        
        $requires_upskilling = $ai_response['requires_upskilling'] ? 1 : 0;
        $recommendation_text = $ai_response['recommendation'] ?? '';
        
        $ai_stmt->bind_param(
            "iiis",
            $review_id,
            $worker_id,
            $requires_upskilling,
            $recommendation_text
        );
        
        if (!$ai_stmt->execute()) {
            error_log("Failed to save AI recommendation: " . $ai_stmt->error);
        }
        
        $ai_stmt->close();

        // ✅ SUCCESS RESPONSE
        echo json_encode([
            "status" => "success",
            "message" => "Review and AI recommendation saved!",
            "review_id" => $review_id,
            "ai_recommendation" => $recommendation_text,
            "requires_upskilling" => $requires_upskilling
        ]);
    } else {
        // ⚠️ Partial success
        error_log("AI generation failed: " . ($ai_response['message'] ?? 'Unknown'));
        
        echo json_encode([
            "status" => "warning",
            "message" => "Review saved but AI recommendation failed",
            "review_id" => $review_id,
            "error" => $ai_response['message'] ?? 'Unknown error'
        ]);
    }

} catch (Exception $e) {
    error_log("Exception: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
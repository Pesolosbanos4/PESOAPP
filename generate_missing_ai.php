<?php
// Web-based AI recommendation generator for existing reviews
set_time_limit(300); // 5 minutes max
include 'db.php';

// Simple authentication (optional - remove if not needed)
$secret_key = 'generate123'; // Change this!
if (!isset($_GET['key']) || $_GET['key'] !== $secret_key) {
    die("Access denied. Add ?key=$secret_key to URL");
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Generate Missing AI Recommendations</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2563eb;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 10px;
        }
        .review-item {
            background: #f9fafb;
            padding: 15px;
            margin: 15px 0;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
        }
        .success {
            color: #059669;
            background: #d1fae5;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .error {
            color: #dc2626;
            background: #fee2e2;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .processing {
            color: #d97706;
            background: #fef3c7;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .stats {
            background: #dbeafe;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        pre {
            background: #1f2937;
            color: #10b981;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 AI Recommendation Generator</h1>
        
        <?php
        // Get reviews without AI recommendations
        $sql = "
            SELECT r.id as review_id, r.worker_id, r.comment, r.rating, c.full_name
            FROM ratings r
            LEFT JOIN ai_recommendations ai ON r.id = ai.review_id
            LEFT JOIN clients c ON r.client_id = c.id
            WHERE ai.id IS NULL
            ORDER BY r.id DESC
        ";
        
        $result = $conn->query($sql);
        $total_missing = $result->num_rows;
        
        echo "<div class='stats'>";
        echo "<strong>📊 Status:</strong> Found <strong>$total_missing</strong> reviews without AI recommendations.";
        echo "</div>";
        
        if ($total_missing == 0) {
            echo "<div class='success'>✅ All reviews already have AI recommendations!</div>";
        } else {
            $processed = 0;
            $success = 0;
            $failed = 0;
            
            while ($row = $result->fetch_assoc()) {
                $processed++;
                
                echo "<div class='review-item'>";
                echo "<strong>Review #{$row['review_id']}</strong> - {$row['full_name']}<br>";
                echo "<small>⭐ Rating: {$row['rating']} | Comment: " . htmlspecialchars($row['comment']) . "</small>";
                
                echo "<div class='processing'>⏳ Generating AI recommendation...</div>";
                
                // Prepare Python call
                $python_script = __DIR__ . DIRECTORY_SEPARATOR . "ai_recommend_nlp_multilang.py";
                
                if (!file_exists($python_script)) {
                    echo "<div class='error'>❌ Error: Python script not found at $python_script</div>";
                    $failed++;
                    echo "</div>";
                    continue;
                }
                
                $payload = json_encode([
                    "review_id" => $row['review_id'],
                    "worker_id" => $row['worker_id'],
                    "comment" => $row['comment'],
                    "rating" => floatval($row['rating'])
                ], JSON_UNESCAPED_UNICODE);
                
                // Define Python path explicitly
                $python_exe = 'C:\Users\Administrator\AppData\Local\Programs\Python\Python314\python.exe';
                
                // Verify Python exists
                if (!file_exists($python_exe)) {
                    echo "<div class='error'>❌ Python not found at: $python_exe</div>";
                    echo "</div>";
                    continue;
                }
                
                // Use temporary file to avoid JSON escaping issues
                $temp_file = tempnam(sys_get_temp_dir(), 'ai_input_');
                file_put_contents($temp_file, $payload);
                
                // Build command using input redirection
                $command = "\"$python_exe\" " . escapeshellarg($python_script) . " < " . escapeshellarg($temp_file) . " 2>&1";
                
                $output = shell_exec($command);
                
                $output = shell_exec($command);
                
                // Parse output
                $json_start = strpos($output, '{');
                if ($json_start !== false) {
                    $json_output = substr($output, $json_start);
                    $ai_response = json_decode($json_output, true);
                    
                    // Clean up temp file
                    @unlink($temp_file);
                    
                    if ($ai_response && isset($ai_response['status']) && $ai_response['status'] === 'success') {
                        // Save to database
                        $stmt = $conn->prepare("
                            INSERT INTO ai_recommendations 
                            (review_id, worker_id, requires_upskilling, recommendation, created_at)
                            VALUES (?, ?, ?, ?, NOW())
                        ");
                        
                        $requires = $ai_response['requires_upskilling'] ? 1 : 0;
                        $rec = $ai_response['recommendation'];
                        
                        $stmt->bind_param("iiis", $row['review_id'], $row['worker_id'], $requires, $rec);
                        
                        if ($stmt->execute()) {
                            $success++;
                            echo "<div class='success'>✅ Success! AI recommendation generated and saved.</div>";
                            echo "<pre>" . htmlspecialchars(substr($rec, 0, 200)) . "...</pre>";
                        } else {
                            $failed++;
                            echo "<div class='error'>❌ Database Error: " . $stmt->error . "</div>";
                        }
                        
                        $stmt->close();
                    } else {
                        $failed++;
                        $error_msg = $ai_response['message'] ?? 'Unknown error';
                        echo "<div class='error'>❌ AI Error: " . htmlspecialchars($error_msg) . "</div>";
                        echo "<pre>" . htmlspecialchars(substr($output, 0, 500)) . "</pre>";
                    }
                } else {
                    $failed++;
                    echo "<div class='error'>❌ Failed to parse AI output</div>";
                    echo "<pre>" . htmlspecialchars(substr($output, 0, 500)) . "</pre>";
                }
                
                echo "</div>";
                
                // Flush output for real-time display
                ob_flush();
                flush();
            }
            
            // Final summary
            echo "<div class='stats'>";
            echo "<h3>📈 Summary</h3>";
            echo "Total Processed: <strong>$processed</strong><br>";
            echo "✅ Successful: <strong style='color:#059669;'>$success</strong><br>";
            echo "❌ Failed: <strong style='color:#dc2626;'>$failed</strong>";
            echo "</div>";
        }
        
        $conn->close();
        ?>
        
        <hr style="margin: 30px 0;">
        <p><a href="javascript:location.reload()">🔄 Refresh Page</a> | <a href="worker_profile.php">👤 View Profile</a></p>
    </div>
</body>
</html>
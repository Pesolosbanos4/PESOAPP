<?php
/**
 * 🤖 AUTO-TRIGGER AI ANALYSIS ON NEW REVIEWS - WINDOWS COMPATIBLE
 */

// 🪟 Find Python executable on Windows
function findPythonPath() {
    // Try to find where Python is installed
    $output = [];
    exec('where python 2>&1', $output, $code);
    
    if ($code === 0 && !empty($output)) {
        return trim($output[0]);
    }
    
    // Try common installation locations
    $possible_paths = [
        'C:\Python314\python.exe',
        'C:\Python313\python.exe',
        'C:\Python312\python.exe',
        'C:\Python311\python.exe',
    ];
    
    $appdata = getenv('LOCALAPPDATA');
    if ($appdata) {
        $possible_paths[] = $appdata . '\Programs\Python\Python314\python.exe';
        $possible_paths[] = $appdata . '\Programs\Python\Python313\python.exe';
    }
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    return null;
}

function triggerAIAnalysis($review_id, $worker_id, $comment, $rating) {
    $python_exe = findPythonPath();
    
    if (!$python_exe) {
        error_log("AI Analysis: Python not found");
        return false;
    }
    
    // Prepare data for Python AI script
    $input_data = json_encode([
        'review_id' => $review_id,
        'worker_id' => $worker_id,
        'comment' => $comment,
        'rating' => floatval($rating)
    ]);
    
    // Path to Python script
    $python_script = __DIR__ . '\ai_recommend_nlp_multilang.py';
    
    if (!file_exists($python_script)) {
        error_log("AI Script not found: $python_script");
        return false;
    }
    
    // Create temporary file for input
    $temp_input = tempnam(sys_get_temp_dir(), 'ai_input_');
    file_put_contents($temp_input, $input_data);
    
    // Execute Python AI analysis in background
    $command = sprintf(
        'start /B "" "%s" "%s" < "%s" > NUL 2>&1',
        $python_exe,
        $python_script,
        $temp_input
    );
    
    pclose(popen($command, 'r'));
    
    // Clean up temp file after a delay (use Windows scheduled task or leave it)
    // Note: temp file will be cleaned up by system eventually
    
    error_log("AI Analysis triggered for review_id=$review_id, worker_id=$worker_id");
    
    return true;
}

/**
 * 🔧 ALTERNATIVE: Trigger AI for existing reviews
 * Run this ONCE to analyze all existing reviews
 */
function analyzeAllExistingReviews($conn) {
    $python_exe = findPythonPath();
    
    if (!$python_exe) {
        return 0;
    }
    
    $python_script = __DIR__ . '\ai_recommend_nlp_multilang.py';
    
    // Get all reviews that don't have AI analysis yet
    $sql = "
        SELECT r.id as review_id, r.worker_id, r.comment, r.rating
        FROM ratings r
        LEFT JOIN ai_recommendations ai ON r.id = ai.review_id
        WHERE ai.id IS NULL
        ORDER BY r.created_at DESC
    ";
    
    $result = $conn->query($sql);
    $count = 0;
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $input_data = json_encode([
                'review_id' => $row['review_id'],
                'worker_id' => $row['worker_id'],
                'comment' => $row['comment'],
                'rating' => floatval($row['rating'])
            ]);
            
            // Create temporary file
            $temp_input = tempnam(sys_get_temp_dir(), 'ai_input_');
            file_put_contents($temp_input, $input_data);
            
            // Execute synchronously for batch processing
            $command = sprintf(
                '"%s" "%s" < "%s" 2>&1',
                $python_exe,
                $python_script,
                $temp_input
            );
            
            exec($command, $output, $return_code);
            
            unlink($temp_input);
            
            if ($return_code === 0) {
                $count++;
            }
            
            // Wait 2 seconds between requests
            sleep(2);
        }
    }
    
    return $count;
}

/**
 * 🚀 WEB INTERFACE
 */
?>

<!DOCTYPE html>
<html>
<head>
    <title>AI Analysis Control Panel</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        .btn { padding: 12px 24px; background: #3182ce; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #2c5aa0; }
        .status { margin-top: 20px; padding: 15px; border-radius: 6px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .info { background: #d1ecf1; color: #0c5460; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 AI Analysis Control Panel</h1>
        <p>This page triggers AI analysis for reviews that don't have recommendations yet.</p>
        
        <?php
        $python_exe = findPythonPath();
        if (!$python_exe) {
            echo '<div class="status error">';
            echo '<strong>❌ Python Not Found</strong><br><br>';
            echo 'Please install Python 3.11+ from <a href="https://www.python.org/downloads/">python.org</a><br>';
            echo 'Make sure to check "Add Python to PATH" during installation.';
            echo '</div>';
        } else {
            echo '<div class="status success">';
            echo '<strong>✅ Python Found:</strong> ' . htmlspecialchars($python_exe);
            echo '</div>';
        }
        ?>
        
        <form method="POST">
            <button type="submit" name="analyze_all" class="btn" <?php echo !$python_exe ? 'disabled' : ''; ?>>
                🚀 Analyze All Missing Reviews
            </button>
        </form>
        
        <?php
        if (isset($_POST['analyze_all']) && $python_exe) {
            $conn = new mysqli("127.0.0.1", "root", "", "capstone");
            
            if ($conn->connect_error) {
                echo '<div class="status error">❌ Database connection failed: ' . htmlspecialchars($conn->connect_error) . '</div>';
            } else {
                echo '<div class="status info">🤖 Processing... This may take a few minutes.</div>';
                flush();
                ob_flush();
                
                $count = analyzeAllExistingReviews($conn);
                
                echo '<div class="status success">';
                echo "✅ Successfully triggered AI analysis for <strong>$count reviews</strong>!";
                echo '<br><br>Refresh the worker profiles to see the recommendations.';
                echo '</div>';
            }
        }
        ?>
        
        <div class="status info" style="margin-top: 30px;">
            <strong>📋 Requirements:</strong>
            <ul>
                <li>Python 3.11+ installed</li>
                <li>AI libraries: <code>pip install transformers torch mysql-connector-python</code></li>
                <li>ai_recommend_nlp_multilang.py in same directory</li>
                <li>Database table 'ai_recommendations' with all columns</li>
            </ul>
        </div>
        
        <div class="status info">
            <strong>🔍 Check AI Status:</strong>
            <?php
            $conn = new mysqli("127.0.0.1", "root", "", "capstone");
            
            if (!$conn->connect_error) {
                $sql = "
                    SELECT 
                        COUNT(*) as total_reviews,
                        (SELECT COUNT(*) FROM ai_recommendations) as analyzed_reviews
                    FROM ratings
                ";
                $result = $conn->query($sql);
                $stats = $result->fetch_assoc();
                
                echo "<p>Total Reviews: <strong>{$stats['total_reviews']}</strong></p>";
                echo "<p>AI Analyzed: <strong>{$stats['analyzed_reviews']}</strong></p>";
                echo "<p>Missing Analysis: <strong>" . ($stats['total_reviews'] - $stats['analyzed_reviews']) . "</strong></p>";
            }
            ?>
        </div>
    </div>
</body>
</html>
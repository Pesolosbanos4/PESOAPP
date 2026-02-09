<?php
/**
 * 🔍 DEBUG: Check why AI recommendations aren't showing - WINDOWS COMPATIBLE
 */

// 🔧 Database connection
$conn = new mysqli("127.0.0.1", "root", "", "capstone");

if ($conn->connect_error) {
    die("❌ Database connection failed: " . $conn->connect_error);
}

// 🪟 Find Python executable
function findPythonPath() {
    $output = [];
    exec('where python 2>&1', $output, $code);
    
    if ($code === 0 && !empty($output)) {
        return trim($output[0]);
    }
    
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

$python_exe = findPythonPath();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>AI System Debug</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        .section { background: #2d2d2d; padding: 20px; margin: 20px 0; border-radius: 8px; border-left: 4px solid #007acc; }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .warning { color: #dcdcaa; }
        h2 { color: #4ec9b0; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #3e3e3e; }
        th { background: #252526; color: #4ec9b0; }
        pre { background: #1e1e1e; padding: 10px; border-radius: 4px; overflow-x: auto; }
        .btn { padding: 10px 20px; background: #007acc; color: white; border: none; border-radius: 4px; cursor: pointer; margin-top: 10px; }
    </style>
</head>
<body>

<h1>🔍 AI System Status Checker</h1>

<!-- Check 1: Database Table -->
<div class="section">
    <h2>1️⃣ Database Table: ai_recommendations</h2>
    <?php
    $table_check = $conn->query("SHOW TABLES LIKE 'ai_recommendations'");
    if ($table_check && $table_check->num_rows > 0) {
        echo '<p class="success">✅ Table exists</p>';
        
        $columns = $conn->query("DESCRIBE ai_recommendations");
        echo '<table><tr><th>Column</th><th>Type</th><th>Null</th><th>Default</th></tr>';
        while ($col = $columns->fetch_assoc()) {
            echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Default']}</td></tr>";
        }
        echo '</table>';
    } else {
        echo '<p class="error">❌ Table does NOT exist!</p>';
        echo '<p class="warning">Run the SQL schema update first!</p>';
    }
    ?>
</div>

<!-- Check 2: Review Data -->
<div class="section">
    <h2>2️⃣ Reviews in Database</h2>
    <?php
    $reviews = $conn->query("
        SELECT 
            r.id, r.worker_id, r.rating, 
            SUBSTRING(r.comment, 1, 50) as comment_preview,
            r.created_at
        FROM ratings r
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    
    if ($reviews && $reviews->num_rows > 0) {
        echo "<p class='success'>✅ Found {$reviews->num_rows} reviews</p>";
        echo '<table><tr><th>Review ID</th><th>Worker ID</th><th>Rating</th><th>Comment</th><th>Date</th></tr>';
        while ($r = $reviews->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$r['id']}</td>";
            echo "<td>{$r['worker_id']}</td>";
            echo "<td>{$r['rating']}/5</td>";
            echo "<td>{$r['comment_preview']}...</td>";
            echo "<td>{$r['created_at']}</td>";
            echo "</tr>";
        }
        echo '</table>';
    } else {
        echo '<p class="error">❌ No reviews found</p>';
    }
    ?>
</div>

<!-- Check 3: AI Recommendations -->
<div class="section">
    <h2>3️⃣ AI Recommendations Generated</h2>
    <?php
    $ai_recs = $conn->query("
        SELECT 
            id, review_id, worker_id, sentiment, severity, priority,
            SUBSTRING(recommendation, 1, 100) as rec_preview,
            requires_upskilling, created_at
        FROM ai_recommendations
        ORDER BY created_at DESC
        LIMIT 10
    ");
    
    if ($ai_recs && $ai_recs->num_rows > 0) {
        echo "<p class='success'>✅ Found {$ai_recs->num_rows} AI recommendations</p>";
        echo '<table>';
        echo '<tr><th>ID</th><th>Review ID</th><th>Sentiment</th><th>Severity</th><th>Priority</th><th>Upskill?</th><th>Preview</th></tr>';
        while ($ai = $ai_recs->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$ai['id']}</td>";
            echo "<td>{$ai['review_id']}</td>";
            echo "<td>{$ai['sentiment']}</td>";
            echo "<td>{$ai['severity']}</td>";
            echo "<td>{$ai['priority']}</td>";
            echo "<td>" . ($ai['requires_upskilling'] ? 'YES' : 'NO') . "</td>";
            echo "<td>{$ai['rec_preview']}...</td>";
            echo "</tr>";
        }
        echo '</table>';
    } else {
        echo '<p class="error">❌ NO AI recommendations found!</p>';
        echo '<p class="warning">⚠️ This is why recommendations aren\'t showing on the profile page!</p>';
    }
    ?>
</div>

<!-- Check 4: Missing AI Analysis -->
<div class="section">
    <h2>4️⃣ Reviews Missing AI Analysis</h2>
    <?php
    $missing = $conn->query("
        SELECT 
            r.id as review_id,
            r.worker_id,
            r.rating,
            SUBSTRING(r.comment, 1, 80) as comment,
            r.created_at
        FROM ratings r
        LEFT JOIN ai_recommendations ai ON r.id = ai.review_id
        WHERE ai.id IS NULL
        ORDER BY r.created_at DESC
    ");
    
    if ($missing && $missing->num_rows > 0) {
        echo "<p class='warning'>⚠️ {$missing->num_rows} reviews need AI analysis!</p>";
        echo '<table><tr><th>Review ID</th><th>Worker ID</th><th>Rating</th><th>Comment</th><th>Date</th></tr>';
        while ($m = $missing->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$m['review_id']}</td>";
            echo "<td>{$m['worker_id']}</td>";
            echo "<td>{$m['rating']}/5</td>";
            echo "<td>{$m['comment']}...</td>";
            echo "<td>{$m['created_at']}</td>";
            echo "</tr>";
        }
        echo '</table>';
        
        echo '<div style="margin-top: 20px; padding: 15px; background: #2d4a2c; border-left: 4px solid #4ec9b0;">';
        echo '<strong>🚀 SOLUTION:</strong><br>';
        echo '1. Run in Command Prompt:<br>';
        echo '<pre>cd C:\xampp\htdocs\capstone
php batch_analyze_reviews.php</pre><br>';
        echo 'OR<br><br>';
        echo '2. <a href="trigger_ai_analysis.php" style="color: #4ec9b0;">Click here to open trigger page</a> and click "Analyze All Missing Reviews"';
        echo '</div>';
    } else {
        echo '<p class="success">✅ All reviews have AI analysis!</p>';
    }
    ?>
</div>

<!-- Check 5: Python Script -->
<div class="section">
    <h2>5️⃣ Python Script Status</h2>
    <?php
    $script_path = __DIR__ . '\ai_recommend_nlp_multilang.py';
    
    if (file_exists($script_path)) {
        echo "<p class='success'>✅ Python script found at: $script_path</p>";
        
        if ($python_exe) {
            echo "<p class='success'>✅ Python executable: $python_exe</p>";
            
            // Check Python version
            exec("\"$python_exe\" --version 2>&1", $py_version, $py_code);
            if ($py_code === 0) {
                echo "<p class='success'>✅ Python version: " . implode(' ', $py_version) . "</p>";
            }
            
            // Check transformers library
            exec("\"$python_exe\" -c \"import transformers; print(transformers.__version__)\" 2>&1", $tf_version, $tf_code);
            if ($tf_code === 0) {
                echo "<p class='success'>✅ Transformers library: " . implode('', $tf_version) . "</p>";
            } else {
                echo "<p class='error'>❌ Transformers library not installed</p>";
                echo "<p class='warning'>Install with: <code>pip install transformers torch mysql-connector-python</code></p>";
            }
        } else {
            echo "<p class='error'>❌ Python not found in PATH or common locations</p>";
            echo "<p class='warning'>Please install Python 3.11+ from python.org</p>";
        }
        
    } else {
        echo "<p class='error'>❌ Python script NOT found at: $script_path</p>";
    }
    ?>
</div>

<!-- Check 6: Test Analysis -->
<div class="section">
    <h2>6️⃣ Test AI Analysis (One Review)</h2>
    <?php
    if (isset($_POST['test_review_id']) && $python_exe) {
        $test_id = intval($_POST['test_review_id']);
        
        $test_review = $conn->query("
            SELECT id, worker_id, comment, rating 
            FROM ratings 
            WHERE id = $test_id
        ")->fetch_assoc();
        
        if ($test_review) {
            $input_data = json_encode([
                'review_id' => $test_review['id'],
                'worker_id' => $test_review['worker_id'],
                'comment' => $test_review['comment'],
                'rating' => floatval($test_review['rating'])
            ]);
            
            // Create temp file
            $temp_input = tempnam(sys_get_temp_dir(), 'ai_input_');
            file_put_contents($temp_input, $input_data);
            
            $command = sprintf(
                '"%s" "%s" < "%s" 2>&1',
                $python_exe,
                $script_path,
                $temp_input
            );
            
            echo "<p class='warning'>🤖 Running AI analysis... (may take 30-60 seconds on first run)</p>";
            flush();
            
            $output = [];
            exec($command, $output, $return_code);
            
            unlink($temp_input);
            
            echo "<pre>" . htmlspecialchars(implode("\n", $output)) . "</pre>";
            
            if ($return_code === 0) {
                echo "<p class='success'>✅ Analysis completed! Refresh the profile page to see results.</p>";
            } else {
                echo "<p class='error'>❌ Analysis failed with code: $return_code</p>";
            }
        }
    } else {
        $first_review = $conn->query("SELECT id FROM ratings LIMIT 1")->fetch_assoc();
        if ($first_review && $python_exe) {
            echo '<form method="POST">';
            echo '<input type="hidden" name="test_review_id" value="' . $first_review['id'] . '">';
            echo '<button type="submit" class="btn">🧪 Test AI Analysis on First Review</button>';
            echo '</form>';
        } elseif (!$python_exe) {
            echo '<p class="error">❌ Cannot test - Python not found</p>';
        }
    }
    ?>
</div>

</body>
</html>

<?php $conn->close(); ?>
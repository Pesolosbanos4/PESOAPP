<?php
/**
 * QUICK PYTHON DIAGNOSTIC FOR WINDOWS
 * Save as: quick_test.php
 * Access: http://localhost/capstone/quick_test.php
 */
?>
<!DOCTYPE html>
<html>
<head>
    <title>Quick Python Test</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .box { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .success { background: #d4edda; border-left: 5px solid #28a745; }
        .error { background: #f8d7da; border-left: 5px solid #dc3545; }
        .info { background: #d1ecf1; border-left: 5px solid #17a2b8; }
        pre { background: #2d2d2d; color: #0f0; padding: 15px; border-radius: 4px; overflow-x: auto; }
        h1 { color: #333; }
        h2 { color: #666; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; color: #d63384; }
    </style>
</head>
<body>
    <h1>🔍 Quick Python Diagnostic for Windows/XAMPP</h1>
    
    <?php
    echo '<div class="box info">';
    echo '<h2>System Information</h2>';
    echo '<strong>OS:</strong> ' . PHP_OS . '<br>';
    echo '<strong>PHP Version:</strong> ' . PHP_VERSION . '<br>';
    echo '<strong>Script Location:</strong> ' . __DIR__ . '<br>';
    echo '</div>';
    
    // Test 1: Python Command
    echo '<div class="box">';
    echo '<h2>Test 1: Python Command Test</h2>';
    
    $commands_to_try = ['python', 'py', 'python3'];
    $python_works = false;
    $working_command = null;
    
    foreach ($commands_to_try as $cmd) {
        echo "<p>Testing: <code>$cmd --version</code></p>";
        $result = @shell_exec("\"$cmd\" --version 2>&1");
        
        if ($result && stripos($result, 'python') !== false) {
            echo "<div class='success'>";
            echo "✅ <strong>SUCCESS!</strong> <code>$cmd</code> works!<br>";
            echo "Version: " . htmlspecialchars(trim($result));
            echo "</div>";
            $python_works = true;
            $working_command = $cmd;
            break;
        } else {
            echo "<div class='error'>";
            echo "❌ <code>$cmd</code> not found<br>";
            echo "Output: " . htmlspecialchars($result ?: 'No output');
            echo "</div>";
        }
    }
    
    if (!$python_works) {
        echo "<div class='error'>";
        echo "<h3>❌ Python Not Found!</h3>";
        echo "<strong>What to do:</strong><br>";
        echo "1. Download Python from: <a href='https://www.python.org/downloads/' target='_blank'>python.org</a><br>";
        echo "2. During installation, ✅ CHECK 'Add Python to PATH'<br>";
        echo "3. After installation, restart your computer<br>";
        echo "4. Open Command Prompt and type: <code>python --version</code><br>";
        echo "5. Come back and refresh this page<br>";
        echo "</div>";
    }
    
    echo '</div>';
    
    // Test 2: Script File Check
    echo '<div class="box">';
    echo '<h2>Test 2: Python Script File Check</h2>';
    
    $script_path = __DIR__ . '/upskilling_recommender.py';
    
    if (file_exists($script_path)) {
        echo "<div class='success'>";
        echo "✅ Script file found!<br>";
        echo "<strong>Location:</strong> $script_path<br>";
        echo "<strong>Size:</strong> " . number_format(filesize($script_path)) . " bytes";
        echo "</div>";
        $script_exists = true;
    } else {
        echo "<div class='error'>";
        echo "❌ Script file NOT found!<br>";
        echo "<strong>Expected location:</strong> $script_path<br>";
        echo "<strong>What to do:</strong> Upload upskilling_recommender.py to this directory";
        echo "</div>";
        $script_exists = false;
    }
    
    echo '</div>';
    
    // Test 3: Actual Execution
    if ($python_works && $script_exists) {
        echo '<div class="box">';
        echo '<h2>Test 3: Script Execution Test</h2>';
        
        $test_skill = 'nail tech';
        echo "<p>Testing with skill: <strong>$test_skill</strong></p>";
        
        $command = "\"$working_command\" \"$script_path\" \"$test_skill\" 2>&1";
        echo "<p>Command: <code>" . htmlspecialchars($command) . "</code></p>";
        
        echo "<h3>Executing...</h3>";
        $output = shell_exec($command);
        
        if (empty($output)) {
            echo "<div class='error'>";
            echo "❌ No output from script!<br>";
            echo "This might be a permissions issue.";
            echo "</div>";
        } else {
            echo "<h3>Raw Output:</h3>";
            echo "<pre>" . htmlspecialchars($output) . "</pre>";
            
            // Try to parse JSON
            $json_start = strpos($output, '{');
            $json_end = strrpos($output, '}');
            
            if ($json_start !== false && $json_end !== false) {
                $json_string = substr($output, $json_start, $json_end - $json_start + 1);
                $data = json_decode($json_string, true);
                
                if (json_last_error() === JSON_ERROR_NONE) {
                    echo "<div class='success'>";
                    echo "<h3>✅ JSON Parsed Successfully!</h3>";
                    
                    if ($data['success']) {
                        echo "<strong>Success:</strong> Yes<br>";
                        echo "<strong>Recommendations:</strong> " . count($data['recommendations']) . "<br><br>";
                        
                        echo "<h4>Sample Recommendations:</h4>";
                        echo "<ul>";
                        foreach (array_slice($data['recommendations'], 0, 3) as $rec) {
                            echo "<li>";
                            echo "<strong>" . htmlspecialchars($rec['skill']) . "</strong><br>";
                            echo htmlspecialchars($rec['reason']) . "<br>";
                            echo "<small>Difficulty: " . $rec['difficulty'] . " | Time: " . $rec['time'] . "</small>";
                            echo "</li>";
                        }
                        echo "</ul>";
                        
                        echo "<div style='background: #d4edda; padding: 15px; margin-top: 20px; border-radius: 5px;'>";
                        echo "<h3>🎉 EVERYTHING IS WORKING!</h3>";
                        echo "<p>Your upskilling system is ready to use. Go to your worker profile page to see it in action!</p>";
                        echo "</div>";
                    } else {
                        echo "<strong>Success:</strong> No<br>";
                        echo "<strong>Message:</strong> " . htmlspecialchars($data['message']);
                        echo "</div>";
                    }
                } else {
                    echo "<div class='error'>";
                    echo "❌ JSON parsing failed: " . json_last_error_msg();
                    echo "</div>";
                }
            } else {
                echo "<div class='error'>";
                echo "❌ No JSON found in output";
                echo "</div>";
            }
        }
        
        echo '</div>';
    }
    
    // Final Instructions
    echo '<div class="box info">';
    echo '<h2>Next Steps</h2>';
    
    if ($python_works && $script_exists) {
        echo "<h3>✅ System is Ready!</h3>";
        echo "<ol>";
        echo "<li>Go to your <strong>worker_profile.php</strong></li>";
        echo "<li>Make sure workers have skills filled in</li>";
        echo "<li>You should see beautiful recommendation cards</li>";
        echo "<li>If not, add <code>?debug=1</code> to the URL</li>";
        echo "</ol>";
    } else {
        echo "<h3>⚠️ Setup Required</h3>";
        echo "<ol>";
        if (!$python_works) {
            echo "<li><strong>Install Python:</strong> Download from <a href='https://www.python.org/downloads/' target='_blank'>python.org</a></li>";
            echo "<li>During installation, ✅ check 'Add Python to PATH'</li>";
            echo "<li>Restart your computer</li>";
        }
        if (!$script_exists) {
            echo "<li><strong>Upload Script:</strong> Place upskilling_recommender.py in " . __DIR__ . "</li>";
        }
        echo "<li>Refresh this page to test again</li>";
        echo "</ol>";
    }
    
    echo '</div>';
    
    // Manual Test Instructions
    echo '<div class="box">';
    echo '<h2>Manual Testing (Optional)</h2>';
    echo '<p>You can also test directly in Command Prompt:</p>';
    echo '<pre>';
    echo 'cd ' . __DIR__ . "\n";
    echo 'python --version' . "\n";
    echo 'python upskilling_recommender.py "nail tech"';
    echo '</pre>';
    echo '</div>';
    ?>
    
    <div style="text-align: center; margin: 30px 0;">
        <a href="?" style="display: inline-block; padding: 12px 24px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;">
            🔄 Refresh Test
        </a>
        <a href="test_upskilling.php" style="display: inline-block; padding: 12px 24px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin-left: 10px;">
            📊 Full Test Suite
        </a>
    </div>
</body>
</html>
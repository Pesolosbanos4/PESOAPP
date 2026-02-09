<?php
session_start();
include('db.php');

// SECURITY WARNING: DELETE THIS FILE AFTER DEBUGGING!
// This file shows sensitive database information

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Debug Tool</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            background: #1a1a1a;
            color: #00ff00;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #000;
            padding: 30px;
            border: 2px solid #00ff00;
            border-radius: 10px;
        }
        h1 {
            color: #00ff00;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 3px;
        }
        .warning {
            background: #ff0000;
            color: white;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
        }
        .section {
            background: #0a0a0a;
            border: 1px solid #00ff00;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .section h2 {
            color: #ffff00;
            margin-top: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            border: 1px solid #00ff00;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #003300;
            color: #00ff00;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background: #0a0a0a;
        }
        .status-ok {
            color: #00ff00;
        }
        .status-error {
            color: #ff0000;
        }
        .status-warning {
            color: #ffff00;
        }
        .code-block {
            background: #0a0a0a;
            border: 1px solid #333;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            overflow-x: auto;
        }
        .test-link {
            display: inline-block;
            background: #003300;
            color: #00ff00;
            padding: 10px 20px;
            text-decoration: none;
            border: 1px solid #00ff00;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .test-link:hover {
            background: #005500;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Password Reset Debug Tool</h1>
        
        <div class="warning">
            ⚠️ SECURITY WARNING: DELETE THIS FILE AFTER DEBUGGING! ⚠️
            <br>This file exposes sensitive database information!
        </div>

        <?php
        // Check database connection
        echo "<div class='section'>";
        echo "<h2>1. Database Connection</h2>";
        if ($conn) {
            echo "<p class='status-ok'>✅ Database connected successfully</p>";
            echo "<p>Database: " . htmlspecialchars($conn->server_info) . "</p>";
        } else {
            echo "<p class='status-error'>❌ Database connection failed: " . mysqli_connect_error() . "</p>";
            echo "</div></div></body></html>";
            exit;
        }
        echo "</div>";

        // Check if password_resets table exists
        echo "<div class='section'>";
        echo "<h2>2. Password Resets Table Structure</h2>";
        $table_check = $conn->query("SHOW TABLES LIKE 'password_resets'");
        if ($table_check && $table_check->num_rows > 0) {
            echo "<p class='status-ok'>✅ Table 'password_resets' exists</p>";
            
            // Show table structure
            $structure = $conn->query("DESCRIBE password_resets");
            if ($structure) {
                echo "<table>";
                echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
                while ($row = $structure->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        } else {
            echo "<p class='status-error'>❌ Table 'password_resets' does NOT exist!</p>";
            echo "<p class='status-warning'>You need to create this table. SQL:</p>";
            echo "<div class='code-block'>";
            echo "CREATE TABLE password_resets (<br>";
            echo "&nbsp;&nbsp;id INT AUTO_INCREMENT PRIMARY KEY,<br>";
            echo "&nbsp;&nbsp;email VARCHAR(255) NOT NULL,<br>";
            echo "&nbsp;&nbsp;token VARCHAR(255) NOT NULL,<br>";
            echo "&nbsp;&nbsp;expires_at DATETIME NOT NULL,<br>";
            echo "&nbsp;&nbsp;created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,<br>";
            echo "&nbsp;&nbsp;INDEX(token),<br>";
            echo "&nbsp;&nbsp;INDEX(email)<br>";
            echo ");";
            echo "</div>";
        }
        echo "</div>";

        // Show all tokens in the table
        echo "<div class='section'>";
        echo "<h2>3. Current Password Reset Tokens</h2>";
        $tokens = $conn->query("SELECT id, email, token, created_at, expires_at, 
                                (expires_at > NOW()) as is_valid 
                                FROM password_resets 
                                ORDER BY created_at DESC 
                                LIMIT 10");
        
        if ($tokens && $tokens->num_rows > 0) {
            echo "<p class='status-ok'>Found " . $tokens->num_rows . " token(s) in database</p>";
            echo "<table>";
            echo "<tr><th>ID</th><th>Email</th><th>Token (First 20 chars)</th><th>Created</th><th>Expires</th><th>Valid?</th><th>Test Link</th></tr>";
            
            while ($row = $tokens->fetch_assoc()) {
                $valid_class = $row['is_valid'] ? 'status-ok' : 'status-error';
                $valid_text = $row['is_valid'] ? '✅ Valid' : '❌ Expired';
                
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                echo "<td>" . htmlspecialchars(substr($row['token'], 0, 20)) . "...</td>";
                echo "<td>" . htmlspecialchars($row['created_at']) . "</td>";
                echo "<td>" . htmlspecialchars($row['expires_at']) . "</td>";
                echo "<td class='$valid_class'>" . $valid_text . "</td>";
                echo "<td><a href='reset_password_worker.php?token=" . urlencode($row['token']) . "' class='test-link' target='_blank'>Test</a></td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p class='status-warning'>⚠️ No tokens found in database</p>";
            echo "<p>This means either:</p>";
            echo "<ul>";
            echo "<li>No one has requested a password reset yet</li>";
            echo "<li>The forgot password page is not creating tokens</li>";
            echo "<li>All tokens have been deleted after use</li>";
            echo "</ul>";
        }
        echo "</div>";

        // Check workers table
        echo "<div class='section'>";
        echo "<h2>4. Workers Table Check</h2>";
        $workers = $conn->query("SELECT COUNT(*) as count FROM workers");
        if ($workers) {
            $worker_count = $workers->fetch_assoc()['count'];
            echo "<p class='status-ok'>✅ Found " . $worker_count . " worker(s) in database</p>";
            
            // Show sample emails
            $sample_workers = $conn->query("SELECT id, username, email FROM workers LIMIT 5");
            if ($sample_workers && $sample_workers->num_rows > 0) {
                echo "<p>Sample workers (first 5):</p>";
                echo "<table>";
                echo "<tr><th>ID</th><th>Username</th><th>Email</th></tr>";
                while ($row = $sample_workers->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        } else {
            echo "<p class='status-error'>❌ Could not query workers table</p>";
        }
        echo "</div>";

        // Server time check
        echo "<div class='section'>";
        echo "<h2>5. Server Time Check</h2>";
        $server_time = $conn->query("SELECT NOW() as server_time");
        if ($server_time) {
            $time = $server_time->fetch_assoc()['server_time'];
            echo "<p>PHP Time: " . date('Y-m-d H:i:s') . "</p>";
            echo "<p>MySQL Time: " . htmlspecialchars($time) . "</p>";
            
            $php_timestamp = strtotime(date('Y-m-d H:i:s'));
            $mysql_timestamp = strtotime($time);
            $diff = abs($php_timestamp - $mysql_timestamp);
            
            if ($diff > 60) {
                echo "<p class='status-warning'>⚠️ Warning: PHP and MySQL times differ by " . $diff . " seconds</p>";
            } else {
                echo "<p class='status-ok'>✅ PHP and MySQL times are synchronized</p>";
            }
        }
        echo "</div>";

        // Test token generation
        echo "<div class='section'>";
        echo "<h2>6. Test Token Generation</h2>";
        $test_token = bin2hex(random_bytes(32));
        echo "<p class='status-ok'>✅ PHP can generate tokens</p>";
        echo "<p>Sample token: " . htmlspecialchars($test_token) . "</p>";
        echo "<p>Token length: " . strlen($test_token) . " characters</p>";
        echo "</div>";

        // Check if email functions are available
        echo "<div class='section'>";
        echo "<h2>7. Email Function Check</h2>";
        if (function_exists('mail')) {
            echo "<p class='status-ok'>✅ PHP mail() function is available</p>";
        } else {
            echo "<p class='status-error'>❌ PHP mail() function is NOT available</p>";
        }
        
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            echo "<p class='status-ok'>✅ PHPMailer is installed</p>";
        } else {
            echo "<p class='status-warning'>⚠️ PHPMailer is not detected (you might be using mail())</p>";
        }
        echo "</div>";
        ?>

        <div class="section">
            <h2>8. Next Steps</h2>
            <ol>
                <li>If no tokens exist, go to <a href="forgot_password_worker.php" class="test-link">Forgot Password Page</a> and request a reset</li>
                <li>After requesting, refresh this page to see if a token was created</li>
                <li>Click the "Test" link next to any valid token to test the reset page</li>
                <li>Check your email inbox/spam for the reset email</li>
                <li><strong>DELETE THIS FILE</strong> when done debugging!</li>
            </ol>
        </div>
    </div>
</body>
</html>
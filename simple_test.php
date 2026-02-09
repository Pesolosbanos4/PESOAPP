<?php
// Simple Email Send Test - Actually sends a test email
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// TEST WITH CORRECT EMAIL ADDRESS
$test_from_email = 'pesolagunalosbanos@gmail.com'; // ✅ CORRECTED spelling
$test_app_password = 'qbjvwtkekmfvnali'; // Your App Password
$test_recipient = 'juliusdonguines2018@gmail.com'; // Where to send test email

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simple Email Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #28a745;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #dc3545;
        }
        pre {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            font-size: 12px;
        }
        .test-config {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        button {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #5568d3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Simple Email Send Test</h1>
        
        <div class="test-config">
            <h3>Test Configuration:</h3>
            <p><strong>From:</strong> pesolagunalosbanos@gmail.com</p>
            <p><strong>To:</strong> <?php echo htmlspecialchars($test_recipient); ?></p>
            <p><strong>App Password:</strong> <?php echo substr($test_app_password, 0, 4) . '...' . substr($test_app_password, -4); ?></p>
        </div>
        
        <?php
        if (isset($_POST['send_test'])) {
            echo '<h2>Test Results:</h2>';
            
            $mail = new PHPMailer(true);
            
            try {
                // Server settings
                $mail->SMTPDebug = 2;
                $mail->Debugoutput = function($str, $level) {
                    echo '<div style="background: #f4f4f4; padding: 5px; margin: 2px 0; font-size: 11px; font-family: monospace;">' . htmlspecialchars($str) . '</div>';
                };
                
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'pesolagunalosbanos@gmail.com'; // ✅ CORRECTED
                $mail->Password   = $test_app_password;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
                $mail->Port       = 465; // Try port 465
                
                // Recipients
                $mail->setFrom('pesolagunalosbanos@gmail.com', 'PESO Test');
                $mail->addAddress($test_recipient);
                
                // Content
                $mail->isHTML(true);
                $mail->Subject = 'Test Email from PESO System - ' . date('Y-m-d H:i:s');
                $mail->Body    = '<h2>Test Email</h2><p>This is a test email from your PESO system.</p><p>If you receive this, your email configuration is working correctly!</p><p><strong>Time sent:</strong> ' . date('Y-m-d H:i:s') . '</p>';
                $mail->AltBody = 'This is a test email from your PESO system. If you receive this, your email configuration is working!';
                
                $mail->send();
                
                echo '<div class="success">';
                echo '<h3>✅ SUCCESS!</h3>';
                echo '<p>Email sent successfully to ' . htmlspecialchars($test_recipient) . '</p>';
                echo '<p>Check your inbox!</p>';
                echo '</div>';
                
            } catch (Exception $e) {
                echo '<div class="error">';
                echo '<h3>❌ Failed to send email</h3>';
                echo '<p><strong>Error:</strong> ' . htmlspecialchars($mail->ErrorInfo) . '</p>';
                echo '<p><strong>Exception:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '</div>';
            }
        }
        ?>
        
        <form method="POST" style="margin-top: 30px;">
            <button type="submit" name="send_test">🚀 Send Test Email</button>
        </form>
        
        <div style="margin-top: 30px; padding: 15px; background: #fff3cd; border-radius: 5px;">
            <h4>📝 Note:</h4>
            <p>This will attempt to send a real email using Port 465 (SSL) instead of Port 587 (TLS).</p>
            <p>Make sure you've waited at least 2-3 minutes since creating the App Password!</p>
        </div>
    </div>
</body>
</html>
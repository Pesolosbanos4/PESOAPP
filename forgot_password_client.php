<?php
date_default_timezone_set('Asia/Manila'); // Set to Philippine timezone
session_start();
include('db.php');

// Include PHPMailer (Manual - No Composer needed)
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'config_email.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';
$message_type = '';

// Check database connection
if (!$conn) {
    die("Database connection failed. Please contact the administrator.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input = mysqli_real_escape_string($conn, trim($_POST['email_username']));
    
    // Check if input is a valid email format
    $is_email = filter_var($input, FILTER_VALIDATE_EMAIL);
    
    // Search for client by username OR email field (since email might be stored in either)
    // Check BOTH username and email columns, and also check if approved
    $sql = "SELECT * FROM clients WHERE (username = ? OR email = ?) AND status = 'approved'";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("ss", $input, $input);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $client = $result->fetch_assoc();
            
            // Determine the actual email to send to
            // Priority: use email field if exists and valid, otherwise use username if it's an email
            $send_to_email = '';
            
            if (!empty($client['email']) && filter_var($client['email'], FILTER_VALIDATE_EMAIL)) {
                $send_to_email = $client['email'];
            } elseif (filter_var($client['username'], FILTER_VALIDATE_EMAIL)) {
                $send_to_email = $client['username'];
            } else {
                $message = "No valid email address found for this account. Please contact the administrator.";
                $message_type = "error";
            }
            
            if (!empty($send_to_email)) {
                // Generate a unique token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store the token in database - include username for better tracking
                $insert_sql = "INSERT INTO password_resets (email, username, token, expires_at, created_at) 
                               VALUES (?, ?, ?, ?, NOW()) 
                               ON DUPLICATE KEY UPDATE username = ?, token = ?, expires_at = ?, created_at = NOW()";
                $insert_stmt = $conn->prepare($insert_sql);
                
                if ($insert_stmt) {
                    $insert_stmt->bind_param("sssssss", 
                        $send_to_email, 
                        $client['username'], 
                        $token, 
                        $expires,
                        $client['username'],
                        $token, 
                        $expires
                    );
                    
                    if ($insert_stmt->execute()) {
                        // Generate reset link dynamically based on current domain
                        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                        $host = $_SERVER['HTTP_HOST'];
                        $script_dir = rtrim(dirname($_SERVER['PHP_SELF']), '/');
                        $reset_link = $protocol . "://" . $host . $script_dir . "/reset_password_client.php?token=" . $token;
                        
                        // Send email using PHPMailer
                        $mail = new PHPMailer(true);
                        
                        try {
                            // SMTP Configuration
                            $mail->isSMTP();
                            $mail->Host       = SMTP_HOST;
                            $mail->SMTPAuth   = true;
                            $mail->Username   = SMTP_USERNAME;
                            $mail->Password   = SMTP_PASSWORD;
                            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;  // SSL
                            $mail->Port       = SMTP_PORT;                     // Port 465
                            
                            // Email settings
                            $mail->setFrom('pesolagunalosbanos@gmail.com', 'PESO Los Baños');
                            $mail->addAddress($send_to_email, $client['username']);
                            $mail->addReplyTo('pesolagunalosbanos@gmail.com', 'PESO Los Baños');
                            
                            // Content
                            $mail->isHTML(true);
                            $mail->Subject = 'Password Reset Request - PESO Los Baños';
                            $mail->Body    = "
                            <html>
                            <head>
                                <title>Password Reset Request</title>
                                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                            </head>
                            <body style='margin: 0; padding: 0; font-family: Arial, sans-serif;'>
                                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff;'>
                                    <div style='background-color: #77CDFF; color: white; padding: 20px; text-align: center;'>
                                        <h2 style='margin: 0; font-size: 24px;'>Password Reset Request</h2>
                                    </div>
                                    <div style='padding: 20px; background-color: #f9f9f9;'>
                                        <p style='font-size: 16px; line-height: 1.6;'>Hello " . htmlspecialchars($client['username']) . ",</p>
                                        <p style='font-size: 16px; line-height: 1.6;'>We received a request to reset your password for your PESO Los Baños client account.</p>
                                        <p style='font-size: 16px; line-height: 1.6;'>Click the button below to reset your password:</p>
                                        <div style='text-align: center; margin: 30px 0;'>
                                            <a href='" . $reset_link . "' style='display: inline-block; background-color: #77CDFF; color: white; padding: 12px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 16px;'>Reset Password</a>
                                        </div>
                                        <p style='font-size: 14px; line-height: 1.6;'>Or copy and paste this link into your browser:</p>
                                        <p style='word-break: break-all; color: #77CDFF; font-size: 14px;'>" . $reset_link . "</p>
                                        <p style='font-size: 16px; line-height: 1.6;'><strong>This link will expire in 1 hour.</strong></p>
                                        <p style='font-size: 16px; line-height: 1.6;'>If you didn't request this password reset, please ignore this email.</p>
                                        <hr style='margin: 30px 0; border: none; border-top: 1px solid #ddd;'>
                                        <p style='color: #666; font-size: 12px; line-height: 1.6;'>This is an automated message from PESO Los Baños. Please do not reply to this email.</p>
                                    </div>
                                </div>
                            </body>
                            </html>
                            ";
                            
                            $mail->AltBody = "Hello " . $client['username'] . ",\n\n" .
                                           "We received a request to reset your password.\n\n" .
                                           "Reset your password by visiting: " . $reset_link . "\n\n" .
                                           "This link will expire in 1 hour.\n\n" .
                                           "If you didn't request this, please ignore this email.";
                            
                            $mail->send();
                            
                            $message = "Password reset instructions have been sent to your email address.";
                            $message_type = "success";
                            
                        } catch (Exception $e) {
                            $message = "Failed to send email. Please try again later.";
                            $message_type = "error";
                            error_log("Mail Error: {$mail->ErrorInfo}");
                        }
                    } else {
                        $message = "Something went wrong. Please try again later.";
                        $message_type = "error";
                    }
                    $insert_stmt->close();
                } else {
                    $message = "Database error. Please try again later.";
                    $message_type = "error";
                }
            }
        } else {
            // Don't reveal whether account exists or not for security
            $message = "If your account is registered and approved, you will receive password reset instructions.";
            $message_type = "info";
        }
        $stmt->close();
    } else {
        $message = "Database error. Please try again later.";
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - PESO Los Baños</title>
    <link rel="stylesheet" href="assets/css/forgot_password_client.css">
</head>
<body>
    <div class="forgot-password-card">
        <div class="card-header">
            <a href="login_client.php" class="back-to-login">
                <span class="back-arrow">←</span> Back to Login
            </a>
            <h2>Reset Password</h2>
            <p>Enter your username or email address and we'll send you instructions to reset your password.</p>
        </div>
        
        <div class="card-body">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($message_type !== 'success'): ?>
            <form action="forgot_password_client.php" method="POST" id="forgotPasswordForm">
                <div class="form-group">
                    <label for="email_username">Username or Email</label>
                    <input type="text" class="form-control" name="email_username" id="email_username" 
                           placeholder="Enter your username or email address" 
                           value="<?php echo isset($_POST['email_username']) ? htmlspecialchars($_POST['email_username']) : ''; ?>"
                           required>
                    <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                        Enter the email or username you use to log in
                    </small>
                </div>
                
                <button type="submit" class="submit-btn" id="submitBtn">
                    <span class="btn-text">Send Reset Instructions</span>
                    <span class="btn-loader" style="display: none;">Sending...</span>
                </button>
            </form>
            <?php else: ?>
            <div class="success-actions">
                <a href="login_client.php" class="back-to-login-btn">Back to Login</a>
            </div>
            <?php endif; ?>
            
            <div class="help-text">
                <p>Remember your password? <a href="login_client.php">Sign in here</a></p>
                <p>Need help? Contact the administrator</p>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('forgotPasswordForm')?.addEventListener('submit', function() {
            const submitBtn = document.getElementById('submitBtn');
            const btnText = submitBtn.querySelector('.btn-text');
            const btnLoader = submitBtn.querySelector('.btn-loader');
            
            submitBtn.disabled = true;
            btnText.style.display = 'none';
            btnLoader.style.display = 'inline';
        });

        let isSubmitting = false;
        document.getElementById('forgotPasswordForm')?.addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }
            isSubmitting = true;
        });
    </script>
</body>
</html>
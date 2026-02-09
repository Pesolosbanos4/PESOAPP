<?php
session_start();
include('db.php');

// Set timezone to Philippines
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");

$message = '';
$message_type = '';
$token_valid = false;
$token = '';
$email_to_display = '';

// Check database connection
if (!$conn || $conn->connect_error) {
    die("Database connection failed.");
}

// Check if token exists
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = mysqli_real_escape_string($conn, $_GET['token']);

    $sql = "SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $token_valid = true;
            $reset_data = $result->fetch_assoc();
            $email_to_display = $reset_data['email'];
        } else {
            $message = "This password reset link is invalid or has expired.";
            $message_type = "error";
        }
        $stmt->close();
    } else {
        $message = "Database error. Please try again later.";
        $message_type = "error";
    }
} else {
    $message = "Invalid password reset link.";
    $message_type = "error";
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['reset_password'])) {
    $token = mysqli_real_escape_string($conn, $_POST['token']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($new_password) || empty($confirm_password)) {
        $message = "Please fill in all fields.";
        $message_type = "error";
        $token_valid = true;
    } elseif (strlen($new_password) < 8) {
        $message = "Password must be at least 8 characters long.";
        $message_type = "error";
        $token_valid = true;
    } elseif ($new_password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "error";
        $token_valid = true;
    } else {
        $sql = "SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $reset_data = $result->fetch_assoc();
                $email = $reset_data['email'];
                $email_to_display = $email;
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                $update_sql = "UPDATE clients SET password = ? WHERE (username = ? OR email = ?)";
                $update_stmt = $conn->prepare($update_sql);
                if ($update_stmt) {
                    $update_stmt->bind_param("sss", $hashed_password, $email, $email);
                    $update_stmt->execute();

                    if ($update_stmt->affected_rows > 0) {
                        $delete_sql = "DELETE FROM password_resets WHERE token = ?";
                        $delete_stmt = $conn->prepare($delete_sql);
                        if ($delete_stmt) {
                            $delete_stmt->bind_param("s", $token);
                            $delete_stmt->execute();
                            $delete_stmt->close();
                        }

                        $message = "Your password has been successfully reset. You can now log in.";
                        $message_type = "success";
                        $token_valid = false;
                    } else {
                        $message = "No matching client account found for this email.";
                        $message_type = "error";
                        $token_valid = true;
                    }
                    $update_stmt->close();
                } else {
                    $message = "Database error during update. Please try again.";
                    $message_type = "error";
                    $token_valid = true;
                }
            } else {
                $message = "This password reset link is invalid or has expired.";
                $message_type = "error";
                $token_valid = false;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Client</title>
    <style>
        * {
            margin: 0; 
            padding: 0; 
            box-sizing: border-box;
        }
        
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: white;
            min-height: 100vh;
            display: flex; 
            justify-content: center; 
            align-items: center;
            padding: 15px;
        }
        
        .reset-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 420px;
            width: 100%;
            overflow: hidden;
            animation: fadeIn 0.6s ease-in-out;
        }
        
        .card-header {
            background: linear-gradient(135deg, #5AB9EA, #77CDFF);
            color: #fff;
            padding: 25px 20px;
            text-align: center;
        }
        
        .card-header h2 {
            margin-bottom: 8px;
            font-size: clamp(20px, 5vw, 24px);
            font-weight: 600;
        }
        
        .card-header p {
            font-size: clamp(12px, 3vw, 14px);
            opacity: 0.95;
        }
        
        .card-body {
            padding: 25px 20px;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: clamp(13px, 3vw, 14px);
            line-height: 1.5;
        }
        
        .alert-success {
            background: #d4edda; 
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-error {
            background: #f8d7da; 
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .form-group {
            margin-bottom: 18px;
            position: relative;
        }
        
        .form-group label {
            font-weight: 500;
            display: block;
            margin-bottom: 6px;
            font-size: clamp(13px, 3vw, 14px);
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 45px 12px 14px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: clamp(14px, 3.5vw, 15px);
            transition: all 0.3s ease;
            background: #f9f9f9;
        }
        
        .form-control:focus {
            border-color: #764ba2;
            outline: none;
            box-shadow: 0 0 8px rgba(118,75,162,0.3);
            background: #fff;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 38px;
            cursor: pointer;
            color: #666;
            user-select: none;
            width: 20px;
            height: 20px;
            padding: 0;
            transition: color 0.3s ease;
        }
        
        .password-toggle:hover {
            color: #764ba2;
        }
        
        .password-toggle svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        
        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            border: none;
            padding: 13px 16px;
            border-radius: 8px;
            font-size: clamp(14px, 3.5vw, 15px);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(118,75,162,0.4);
        }
        
        .submit-btn:active:not(:disabled) {
            transform: translateY(0);
        }
        
        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .link-btn {
            display: inline-block;
            width: 100%;
            text-align: center;
            background: #77CDFF;
            color: white;
            padding: 13px 16px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 10px;
            font-weight: 600;
            font-size: clamp(14px, 3.5vw, 15px);
            transition: all 0.3s ease;
        }
        
        .link-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(118,75,162,0.4);
        }
        
        @keyframes fadeIn {
            from { 
                opacity: 0; 
                transform: translateY(20px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }
        
        .email-display {
            background: linear-gradient(135deg, #f0e7ff, #e7d9ff);
            color: #333;
            padding: 10px 12px;
            border-radius: 8px;
            text-align: center;
            font-size: clamp(12px, 3vw, 14px);
            margin-bottom: 15px;
            word-break: break-all;
            border: 1px solid #d0b3ff;
            font-weight: 500;
        }
        
        .password-requirements {
            background: #f8f9fa;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: clamp(12px, 3vw, 13px);
            border-left: 3px solid #667eea;
        }
        
        .password-requirements ul {
            margin: 8px 0 0 20px;
            color: #555;
        }
        
        .password-requirements li {
            margin: 4px 0;
            line-height: 1.5;
        }
        
        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .strength-weak { width: 33%; background: #f44336; }
        .strength-medium { width: 66%; background: #ff9800; }
        .strength-strong { width: 100%; background: #4caf50; }
        
        .strength-text {
            font-size: clamp(11px, 2.5vw, 12px);
            margin-top: 6px;
            font-weight: 500;
        }
        
        .match-message {
            font-size: clamp(11px, 2.5vw, 12px);
            margin-top: 6px;
            font-weight: 500;
        }
        
        /* Mobile optimizations */
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .reset-card {
                border-radius: 12px;
            }
            
            .card-header {
                padding: 20px 15px;
            }
            
            .card-body {
                padding: 20px 15px;
            }
            
            .form-control {
                padding: 11px 40px 11px 12px;
            }
            
            .submit-btn, .link-btn {
                padding: 12px 14px;
            }
        }
        
        /* Tablet and larger screens */
        @media (min-width: 481px) {
            .reset-card {
                max-width: 450px;
            }
        }
        
        @media (min-width: 768px) {
            body {
                padding: 20px;
            }
            
            .card-body {
                padding: 30px 25px;
            }
        }
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="card-header">
            <h2>Reset Your Password</h2>
            <p>Please enter your new password below.</p>
        </div>
        <div class="card-body">
            <?php if (!empty($email_to_display)): ?>
                <div class="email-display"><?php echo htmlspecialchars($email_to_display); ?></div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo ($message_type === 'success') ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($token_valid && $message_type !== 'success'): ?>
                <form method="POST" action="reset_password_client.php">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                    <div class="form-group">
                        <label>New Password:</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" required minlength="8">
                        <span class="password-toggle" onclick="togglePassword('new_password', this)">
                            <svg fill="currentColor" viewBox="0 0 24 24">
                                <path class="eye-open" d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                                <path class="eye-closed" style="display:none;" d="M2.81 2.81L1.39 4.22l2.27 2.27C2.61 8.07 1.79 9.96 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22l1.41-1.41L2.81 2.81zM12 17c-2.76 0-5-2.24-5-5 0-.77.18-1.5.49-2.14l1.57 1.57c-.04.18-.06.37-.06.57 0 1.66 1.34 3 3 3 .2 0 .38-.02.57-.07l1.56 1.57c-.64.31-1.37.49-2.14.49zm7.5-5c0-2.76-2.24-5-5-5-.77 0-1.5.18-2.14.49l-1.42-1.42C11.74 5.4 12.86 5 14 5c4.88 0 8.88 3.96 8.99 8.86L21.17 12c-.61-2.3-2.48-4.19-4.67-4.81z"/>
                            </svg>
                        </span>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password:</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="8">
                        <span class="password-toggle" onclick="togglePassword('confirm_password', this)">
                            <svg fill="currentColor" viewBox="0 0 24 24">
                                <path class="eye-open" d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                                <path class="eye-closed" style="display:none;" d="M2.81 2.81L1.39 4.22l2.27 2.27C2.61 8.07 1.79 9.96 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22l1.41-1.41L2.81 2.81zM12 17c-2.76 0-5-2.24-5-5 0-.77.18-1.5.49-2.14l1.57 1.57c-.04.18-.06.37-.06.57 0 1.66 1.34 3 3 3 .2 0 .38-.02.57-.07l1.56 1.57c-.64.31-1.37.49-2.14.49zm7.5-5c0-2.76-2.24-5-5-5-.77 0-1.5.18-2.14.49l-1.42-1.42C11.74 5.4 12.86 5 14 5c4.88 0 8.88 3.96 8.99 8.86L21.17 12c-.61-2.3-2.48-4.19-4.67-4.81z"/>
                            </svg>
                        </span>
                    </div>

                    <button type="submit" name="reset_password" class="submit-btn">Reset Password</button>
                </form>

            <?php elseif ($message_type === 'success'): ?>
                <a href="login_client.php" class="link-btn">Go to Login Page</a>
            <?php else: ?>
                <a href="forgot_password_client.php" class="link-btn">Request a New Reset Link</a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function togglePassword(fieldId, toggleIcon) {
            const field = document.getElementById(fieldId);
            const eyeOpen = toggleIcon.querySelector('.eye-open');
            const eyeClosed = toggleIcon.querySelector('.eye-closed');
            
            if (field.type === 'password') {
                field.type = 'text';
                eyeOpen.style.display = 'none';
                eyeClosed.style.display = 'block';
            } else {
                field.type = 'password';
                eyeOpen.style.display = 'block';
                eyeClosed.style.display = 'none';
            }
        }
    </script>
</body>
</html>
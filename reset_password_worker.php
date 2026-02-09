<?php
session_start();
include('db.php');

// ✅ Set timezone
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");

$message = '';
$message_type = '';
$token_valid = false;
$token = '';
$email_to_display = '';

// ✅ Check database connection
if (!$conn || $conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}

// ✅ Check if token exists in URL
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

// ✅ Handle password reset submission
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

                // ✅ Update password in workers table
                $update_sql = "UPDATE workers SET password = ? WHERE (username = ? OR email = ?)";
                $update_stmt = $conn->prepare($update_sql);
                if ($update_stmt) {
                    $update_stmt->bind_param("sss", $hashed_password, $email, $email);
                    $update_stmt->execute();

                    if ($update_stmt->affected_rows > 0) {
                        // ✅ Delete used token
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
                        $message = "No matching worker account found for this email.";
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
    <title>Reset Password - PESO Los Baños</title>
    <style>
        * {
            margin: 0; padding: 0; box-sizing: border-box;
        }
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: white;
            min-height: 100vh;
            display: flex; justify-content: center; align-items: center;
            padding: 20px;
        }
        .reset-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            max-width: 420px;
            width: 100%;
            overflow: hidden;
            animation: fadeIn 0.6s ease-in-out;
        }
        .card-header {
            background: linear-gradient(135deg, #5AB9EA, #77CDFF);
            color: #fff;
            padding: 25px;
            text-align: center;
        }
        .card-header h2 {
            margin-bottom: 8px;
            font-size: 24px;
        }
        .card-header p {
            font-size: 14px;
            opacity: 0.9;
        }
        .card-body {
            padding: 30px;
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .alert-success {
            background: #d4edda; color: #155724;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: #f8d7da; color: #721c24;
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
        }
        .form-control {
            width: 100%;
            padding: 12px 45px 12px 12px;
            border: 1.8px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border 0.3s ease;
        }
        .form-control:focus {
            border-color: #77CDFF;
            outline: none;
            box-shadow: 0 0 6px rgba(119,205,255,0.3);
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
            color: #5AB9EA;
        }
        
        .password-toggle svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, #5AB9EA, #77CDFF);
            color: #fff;
            border: none;
            padding: 13px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(90,185,234,0.3);
        }
        .link-btn {
            display: inline-block;
            width: 100%;
            text-align: center;
            background: linear-gradient(135deg, #5AB9EA, #77CDFF);
            color: white;
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 10px;
            font-weight: 600;
        }
        .link-btn:hover {
            box-shadow: 0 6px 14px rgba(90,185,234,0.3);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .email-display {
            background: #eef7ff;
            color: #333;
            padding: 8px;
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
            margin-bottom: 10px;
            word-break: break-all;
        }
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="card-header">
            <h2>Reset Your Password</h2>
            <p>Please enter your new password below</p>
        </div>
        <div class="card-body">
            <?php if (!empty($email_to_display)): ?>
                <div class="email-display">Account: <?php echo htmlspecialchars($email_to_display); ?></div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($token_valid && $message_type !== 'success'): ?>
                <form method="POST" action="reset_password_worker.php">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" required minlength="8">
                        <span class="password-toggle" onclick="togglePassword('new_password', this)">
                            <svg fill="currentColor" viewBox="0 0 24 24">
                                <path class="eye-open" d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                                <path class="eye-closed" style="display:none;" d="M2.81 2.81L1.39 4.22l2.27 2.27C2.61 8.07 1.79 9.96 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22l1.41-1.41L2.81 2.81zM12 17c-2.76 0-5-2.24-5-5 0-.77.18-1.5.49-2.14l1.57 1.57c-.04.18-.06.37-.06.57 0 1.66 1.34 3 3 3 .2 0 .38-.02.57-.07l1.56 1.57c-.64.31-1.37.49-2.14.49zm7.5-5c0-2.76-2.24-5-5-5-.77 0-1.5.18-2.14.49l-1.42-1.42C11.74 5.4 12.86 5 14 5c4.88 0 8.88 3.96 8.99 8.86L21.17 12c-.61-2.3-2.48-4.19-4.67-4.81z"/>
                            </svg>
                        </span>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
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
                <a href="login_worker.php" class="link-btn">Go to Login Page</a>
            <?php else: ?>
                <a href="forgot_password_worker.php" class="link-btn">Request a New Reset Link</a>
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

        // Password strength checker
        const passwordInput = document.getElementById('new_password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const confirmInput = document.getElementById('confirm_password');
        const matchMessage = document.getElementById('matchMessage');
        const submitBtn = document.getElementById('submitBtn');

        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                if (password.length >= 8) strength++;
                if (password.match(/[a-z]+/)) strength++;
                if (password.match(/[A-Z]+/)) strength++;
                if (password.match(/[0-9]+/)) strength++;
                if (password.match(/[$@#&!]+/)) strength++;
                
                if (strengthBar) {
                    strengthBar.className = 'password-strength-bar';
                    
                    if (password.length === 0) {
                        strengthText.textContent = '';
                        strengthBar.style.width = '0%';
                    } else if (strength <= 2) {
                        strengthBar.classList.add('strength-weak');
                        strengthText.textContent = 'Weak password';
                        strengthText.style.color = '#f44336';
                    } else if (strength <= 4) {
                        strengthBar.classList.add('strength-medium');
                        strengthText.textContent = 'Medium strength';
                        strengthText.style.color = '#ff9800';
                    } else {
                        strengthBar.classList.add('strength-strong');
                        strengthText.textContent = 'Strong password';
                        strengthText.style.color = '#4caf50';
                    }
                }
                
                checkPasswordMatch();
            });
        }

        if (confirmInput) {
            confirmInput.addEventListener('input', checkPasswordMatch);
        }

        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirm = confirmInput.value;
            
            if (matchMessage) {
                if (confirm.length === 0) {
                    matchMessage.textContent = '';
                    return;
                }
                
                if (password === confirm) {
                    matchMessage.textContent = '✓ Passwords match';
                    matchMessage.style.color = '#4caf50';
                } else {
                    matchMessage.textContent = '✗ Passwords do not match';
                    matchMessage.style.color = '#f44336';
                }
            }
        }

        // Form validation
        const form = document.getElementById('resetPasswordForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (password !== confirm) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    return false;
                }
                
                if (password.length < 8) {
                    e.preventDefault();
                    alert('Password must be at least 8 characters long!');
                    return false;
                }
                
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Resetting Password...';
                }
            });
        }
    </script>
</body>
</html>
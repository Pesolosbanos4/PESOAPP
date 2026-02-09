<?php
session_start();
include('db.php'); // Include your database connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); // Secure password input
    
    // Query to fetch client data along with status
    $sql = "SELECT * FROM clients WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        
        // Check if the status is 'approved' before proceeding with password verification
        if ($row['status'] == 'pending') {
            echo "<script>alert('Your account is still pending approval. Please wait for approval.'); window.location='login_client.php';</script>";
        } elseif (password_verify($password, $row['password'])) {
            $_SESSION['client_username'] = $row['username'];
            $_SESSION['client_id'] = $row['id'];  // Added client_id for rating system
            header("Location: client_home.php"); // Redirect to Client Profile
            exit();
        } else {
            echo "<script>alert('Invalid password. Please try again.'); window.location='login_client.php';</script>";
        }
    } else {
        echo "<script>alert('User not found. Please try again.'); window.location='login_client.php';</script>";
    }
    
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Login - PESO Los Baños</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: white;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, #77CDFF 0%, #4FBCFF 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .login-header h2 {
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.95;
        }

        .login-body {
            padding: 35px;
        }

        .alert {
            background: #fee;
            border: 1px solid #fcc;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .password-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .password-input-wrapper .form-control {
            padding-right: 45px;
        }

        .form-control:focus {
            outline: none;
            border-color: #77CDFF;
            background: white;
            box-shadow: 0 0 0 3px rgba(119, 205, 255, 0.1);
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.3s ease;
            user-select: none;
        }

        .toggle-password:hover {
            color: #77CDFF;
        }

        .toggle-password:focus {
            outline: none;
        }

        .toggle-password svg {
            transition: all 0.3s ease;
        }

        .password-note {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #77CDFF 0%, #4FBCFF 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 188, 255, 0.4);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .links {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            font-size: 14px;
        }

        .links a {
            color: #77CDFF;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .links a:hover {
            color: #4FBCFF;
            text-decoration: underline;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            font-size: 14px;
            color: #666;
        }

        .register-link a {
            color: #77CDFF;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .register-link a:hover {
            color: #4FBCFF;
            text-decoration: underline;
        }

        .back-link {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: #f8f9fa;
            color: #333;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
            border-top: 1px solid #e0e0e0;
        }

        .back-link:hover {
            background: #e9ecef;
            color: #77CDFF;
        }

        .back-icon {
            margin-right: 8px;
            font-size: 18px;
            font-weight: bold;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-card {
                max-width: 100%;
            }

            .login-header {
                padding: 25px 20px;
            }

            .login-header h2 {
                font-size: 24px;
            }

            .login-body {
                padding: 25px 20px;
            }

            .links {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <h2>Client Login</h2>
            <p>Access your account to find skilled workers</p>
        </div>
        
        <div class="login-body">
            <!-- Display Error Alerts -->
            <?php if (isset($error_message)): ?>
                <div class="alert"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form action="login_client.php" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" class="form-control" name="username" id="username" placeholder="Enter your username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-input-wrapper">
                        <input type="password" class="form-control" name="password" id="password" placeholder="Enter your password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                            <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path id="eyePath" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle id="eyeCircle" cx="12" cy="12" r="3"></circle>
                                <line id="eyeSlash" x1="0" y1="0" x2="0" y2="0" style="display: none;"></line>
                            </svg>
                        </button>
                    </div>
                    <p class="password-note">Your password is case-sensitive</p>
                </div>
                
                <button type="submit" class="login-btn">Sign In</button>
                
                <div class="links">
                    <a href="login_worker.php">Login as Worker</a>
                    <a href="forgot_password_client.php">Forgot Password?</a>
                </div>
            </form>
            
            <div class="register-link">
                Don't have an account? <a href="terms_condition.php">Register Now</a>
            </div>
        </div>
        
        <a href="index.php" class="back-link">
            <span class="back-icon">←</span> Back to Home
        </a>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyePath = document.getElementById('eyePath');
            const eyeCircle = document.getElementById('eyeCircle');
            const eyeSlash = document.getElementById('eyeSlash');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                // Show eye with slash (password visible)
                eyeSlash.setAttribute('x1', '3');
                eyeSlash.setAttribute('y1', '3');
                eyeSlash.setAttribute('x2', '21');
                eyeSlash.setAttribute('y2', '21');
                eyeSlash.style.display = 'block';
            } else {
                passwordInput.type = 'password';
                // Hide slash (password hidden)
                eyeSlash.style.display = 'none';
            }
        }
    </script>
</body>
</html>
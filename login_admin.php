<?php 
session_start(); 
include('db.php'); // Database connection file

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error_message = "Both fields are required.";
    } else {
        // Fetch admin details
        $sql = "SELECT * FROM admins WHERE username = ?";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Error preparing statement: " . $conn->error);
        }

        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            // Debugging: Display stored hashed password
            // echo "Stored Password: " . $admin['password']; exit();

            // Verify hashed password
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_username'] = $admin['username'];
                header("Location: admin_dashboard.php");
                exit();
            } else {
                $error_message = "Invalid password. Please try again.";
            }
        } else {
            $error_message = "Admin not found. Please try again.";
        }
    }
}
include('db.php');

$password = 'adminlosbanos123456';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$sql = "UPDATE admins SET password = ? WHERE username = 'adminlosbaños@gmail.com'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $hashed_password);

if ($stmt->execute()) {
    echo "";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PESO Los Baños Admin Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login_admin.css">

    <style>
        .password-wrapper {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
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

        .input-with-icon.password-input input {
            padding-right: 45px;
        }
    </style>
</head>
<body>
    <div class="page-container">
        <div class="login-container">
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h2>PESO Los Baños</h2>
                <p>Admin Portal</p>
            </div>
            
            <div class="login-form">
                <?php if(isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <div class="input-with-icon">
                            <i class="fas fa-user"></i>
                            <input type="text" id="username" name="username" placeholder="Enter your username" required value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-with-icon password-input password-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="Enter your password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                                <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path id="eyePath" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle id="eyeCircle" cx="12" cy="12" r="3"></circle>
                                    <line id="eyeSlash" x1="0" y1="0" x2="0" y2="0" style="display: none;"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
            </div>
            
        </div>
    </div>
    
    <div class="peso-branding">
        <p>© <?php echo date('Y'); ?> Public Employment Service Office | Los Baños, Laguna</p>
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
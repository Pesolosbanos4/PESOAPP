<?php
/**
 * Configuration File
 * IMPORTANT: Place this file OUTSIDE your web root for security
 * OR protect it with .htaccess
 */

// ==================== ENVIRONMENT ====================
define('ENVIRONMENT', 'development'); // 'development' or 'production'

// ==================== ERROR REPORTING ====================
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/php_errors.log');
}

// ==================== DATABASE CONFIGURATION ====================
if (ENVIRONMENT === 'production') {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') ?: '');
    define('DB_NAME', getenv('DB_NAME') ?: 'capstone');
} else {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'capstone');
}

// ==================== PYTHON CONFIGURATION ====================
if (getenv('PYTHON_PATH')) {
    define('PYTHON_PATH', getenv('PYTHON_PATH'));
} else {
    $python_candidates = [
        'python3',
        'python',
        '/usr/bin/python3',
        '/usr/local/bin/python3',
        'C:\\Python312\\python.exe',
        'C:\\Python311\\python.exe',
        'C:\\Users\\Administrator\\AppData\\Local\\Programs\\Python\\Python314\\python.exe'
    ];
    
    $python_path = 'python';
    foreach ($python_candidates as $candidate) {
        if (DIRECTORY_SEPARATOR === '\\') {
            if (file_exists($candidate)) {
                $python_path = $candidate;
                break;
            }
        } else {
            $check = shell_exec("which " . escapeshellarg($candidate) . " 2>/dev/null");
            if (!empty($check)) {
                $python_path = trim($check);
                break;
            }
        }
    }
    define('PYTHON_PATH', $python_path);
}

// ==================== APPLICATION SETTINGS ====================
define('SITE_URL', 'http://localhost/your-project'); // Change in production
define('SITE_NAME', 'Career Opportunities Hub');

// ==================== SESSION SETTINGS ====================
// Prevent modifying session ini settings after session_start()
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 3600);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', ENVIRONMENT === 'production' ? 1 : 0);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

define('SESSION_LIFETIME', 3600);

// ==================== SECURITY SETTINGS ====================
define('CSRF_TOKEN_LENGTH', 32);
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// ==================== RATE LIMITING ====================
define('MAX_REGISTRATIONS_PER_HOUR', 10);
define('MAX_API_CALLS_PER_MINUTE', 60);

// ==================== FILE UPLOAD SETTINGS ====================
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);
define('UPLOAD_PATH', __DIR__ . '/uploads/');

// ==================== ML SYSTEM SETTINGS ====================
define('ML_ENABLED', true);
define('ML_TIMEOUT', 30);
define('ML_CACHE_DURATION', 3600);

// ==================== LOGGING ====================
define('LOG_PATH', __DIR__ . '/logs/');
define('LOG_LEVEL', ENVIRONMENT === 'production' ? 'error' : 'debug');

if (!is_dir(LOG_PATH)) {
    mkdir(LOG_PATH, 0755, true);
}

// ==================== LOGGING FUNCTION ====================
function log_message($level, $message, $context = []) {
    $levels = ['debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];
    $current_level = $levels[LOG_LEVEL] ?? 1;

    if ($levels[$level] >= $current_level) {
        $timestamp = date('Y-m-d H:i:s');
        $context_str = !empty($context) ? json_encode($context) : '';
        $log_line = "[$timestamp] [$level] $message $context_str\n";

        $log_file = LOG_PATH . 'app_' . date('Y-m-d') . '.log';
        file_put_contents($log_file, $log_line, FILE_APPEND);
    }
}

// ==================== DATABASE CONNECTION ====================
function get_db_connection() {
    static $conn = null;

    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            log_message('error', 'Database connection failed: ' . $conn->connect_error);
            if (ENVIRONMENT === 'production') {
                die('Database connection error. Please try again later.');
            } else {
                die('Database Error: ' . $conn->connect_error);
            }
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// ==================== ENVIRONMENT VALIDATION ====================
function validate_environment() {
    $errors = [];

    if (!is_dir(UPLOAD_PATH)) {
        if (!mkdir(UPLOAD_PATH, 0755, true)) {
            $errors[] = 'Cannot create uploads directory';
        }
    }

    if (!is_writable(UPLOAD_PATH)) {
        $errors[] = 'Uploads directory is not writable';
    }

    if (!is_writable(LOG_PATH)) {
        $errors[] = 'Logs directory is not writable';
    }

    $python_check = shell_exec(PYTHON_PATH . ' --version 2>&1');
    if (empty($python_check)) {
        $errors[] = 'Python not found at: ' . PYTHON_PATH;
    }

    try {
        $conn = get_db_connection();
        if ($conn->connect_error) {
            $errors[] = 'Database connection failed';
        }
    } catch (Exception $e) {
        $errors[] = 'Database error: ' . $e->getMessage();
    }

    if (!empty($errors) && ENVIRONMENT === 'development') {
        echo '<div style="background:#fee; border:2px solid #c00; padding:15px; margin:20px;">';
        echo '<h3>Environment Configuration Errors:</h3><ul>';
        foreach ($errors as $error) {
            echo '<li>' . htmlspecialchars($error) . '</li>';
        }
        echo '</ul></div>';
    }

    return empty($errors);
}

if (ENVIRONMENT === 'development') {
    validate_environment();
}

// ==================== HELPER FUNCTIONS ====================
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function clean_output($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

function require_auth($role = null) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    if ($role && (!isset($_SESSION['role']) || $_SESSION['role'] !== $role)) {
        header('Location: unauthorized.php');
        exit();
    }
}

function check_rate_limit($user_id, $action, $max_attempts, $time_window) {
    $conn = get_db_connection();
    $conn->query("CREATE TABLE IF NOT EXISTS rate_limits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(50) NOT NULL,
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_action_time (user_id, action, attempt_time)
    )");

    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM rate_limits 
        WHERE user_id = ? 
        AND action = ? 
        AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND)
    ");
    $stmt->bind_param("isi", $user_id, $action, $time_window);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result['count'] >= $max_attempts) {
        return false;
    }

    $stmt = $conn->prepare("INSERT INTO rate_limits (user_id, action) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();

    return true;
}

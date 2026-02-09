<?php
session_start();
include('db.php'); 

if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

// Create registrations table if not exists
$create_table_sql = "CREATE TABLE IF NOT EXISTS user_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recommendation_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_registration (user_id, recommendation_id)
)";
$conn->query($create_table_sql);

// Create worker_history table if not exists
$create_history_table_sql = "CREATE TABLE IF NOT EXISTS worker_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    worker_id INT NOT NULL,
    job_title VARCHAR(255) NOT NULL,
    skills_used TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, 
    INDEX idx_worker_id (worker_id)
)";
$conn->query($create_history_table_sql);

// ========== GET WORKER ID AND PROFILE FROM USERNAME ==========
$worker_username = $_SESSION['worker_username'];

// Get the worker's complete profile
$verify_sql = "SELECT id, username, skills, other_skills FROM workers WHERE username = ?";
$verify_stmt = $conn->prepare($verify_sql);
$verify_stmt->bind_param("s", $worker_username);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();

if ($verify_result->num_rows === 0) {
    die("Error: Your worker profile was not found. Please contact support.");
}

$current_user = $verify_result->fetch_assoc();
$user_id = $current_user['id'];

// Get worker's work history for additional context
$history_sql = "SELECT job_title, skills_used, description FROM worker_history WHERE worker_id = ? ORDER BY created_at DESC LIMIT 10";
$history_stmt = $conn->prepare($history_sql);
$history_stmt->bind_param("i", $user_id);
$history_stmt->execute();
$history_result = $history_stmt->get_result();

$work_history = [];
while ($row = $history_result->fetch_assoc()) {
    $work_history[] = $row;
}

// Handle AJAX registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    header('Content-Type: application/json');
    $recommendation_id = intval($_POST['recommendation_id']);
    
    $register_sql = "INSERT IGNORE INTO user_registrations (user_id, recommendation_id) VALUES (?, ?)";
    $stmt = $conn->prepare($register_sql);
    $stmt->bind_param("ii", $user_id, $recommendation_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit();
}

// ========== ENHANCED NLP-BASED RECOMMENDATION SYSTEM ==========
$python_path = 'C:\\Users\\Administrator\\AppData\\Local\\Programs\\Python\\Python314\\python.exe';
$script_path = __DIR__ . '/recommend_jobs.py';  // Changed to match your actual filename

// Check if Python script exists
$script_exists = file_exists($script_path);
$python_exists = file_exists($python_path);

error_log("=== PYTHON SCRIPT CHECK ===");
error_log("Script Path: " . $script_path);
error_log("Script Exists: " . ($script_exists ? 'YES' : 'NO'));
error_log("Python Path: " . $python_path);
error_log("Python Exists: " . ($python_exists ? 'YES' : 'NO'));

// Prepare worker profile data as JSON
$worker_profile = [
    'user_id' => $user_id,
    'skills' => $current_user['skills'] ?? '',
    'other_skills' => $current_user['other_skills'] ?? '',
    'work_history' => $work_history
];

$profile_json = json_encode($worker_profile, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
error_log("Worker Profile JSON: " . $profile_json);

$recommendations = [];
$use_ml = false;
$ml_error = null;

// Only try to run Python if both script and Python exist
if ($script_exists && $python_exists) {
    // Write JSON to a temporary file to avoid shell escaping issues
    $temp_file = sys_get_temp_dir() . '/worker_profile_' . $user_id . '.json';
    file_put_contents($temp_file, $profile_json);
    
    // Execute Python script with temp file path
    $command = "\"$python_path\" \"$script_path\" \"$temp_file\" 2>&1";
    error_log("Executing command: " . $command);
    
    $output = shell_exec($command);
    
    // Clean up temp file
    @unlink($temp_file);

// Enhanced parsing with better debugging
if ($output) {
    error_log("========== PYTHON RAW OUTPUT ==========");
    error_log($output);
    error_log("========================================");
}
    
    // Try to find JSON in output
    $json_string = null;
    
    // Method 1: Find last line that starts with [
    $lines = explode("\n", trim($output));
    for ($i = count($lines) - 1; $i >= 0; $i--) {
        $line = trim($lines[$i]);
        if (!empty($line) && $line[0] === '[') {
            $json_string = $line;
            error_log("✓ Found JSON at line " . ($i + 1));
            break;
        }
    }
    
    // Method 2: Extract from last [ to last ]
    if (!$json_string) {
        $json_start = strrpos($output, '[');
        $json_end = strrpos($output, ']');
        
        if ($json_start !== false && $json_end !== false && $json_end > $json_start) {
            $json_string = substr($output, $json_start, $json_end - $json_start + 1);
            error_log("✓ Extracted JSON by position");
        }
    }
    
    if ($json_string) {
        error_log("JSON String (first 500 chars): " . substr($json_string, 0, 500));
        
        $decoded = json_decode($json_string, true);
        
        if (json_last_error() === JSON_ERROR_NONE) {
            if (is_array($decoded) && !empty($decoded)) {
                // Check if it's an error response
                if (isset($decoded[0]['error'])) {
                    $ml_error = $decoded[0]['error'];
                    error_log("✗ Python Error: " . $ml_error);
                } 
                // Check if it's valid recommendations
                else if (isset($decoded[0]['id']) && isset($decoded[0]['title'])) {
                    // Check if ML scores are present
                    if (isset($decoded[0]['match_percentage'])) {
                        $use_ml = true;
                        error_log("✓✓✓ ML ACTIVE - Found " . count($decoded) . " recommendations with scores");
                        
                        // Fetch registration status for each
                        foreach ($decoded as $rec) {
                            $check_sql = "SELECT user_id FROM user_registrations WHERE user_id = ? AND recommendation_id = ?";
                            $check_stmt = $conn->prepare($check_sql);
                            $check_stmt->bind_param("ii", $user_id, $rec['id']);
                            $check_stmt->execute();
                            $check_result = $check_stmt->get_result();
                            
                            $rec['is_registered'] = ($check_result->num_rows > 0);
                            $recommendations[] = $rec;
                            
                            error_log("  - ID {$rec['id']}: {$rec['match_percentage']}% - {$rec['title']}");
                        }
                    } else {
                        error_log("✗ Valid JSON but missing match_percentage field");
                        error_log("  Keys found: " . implode(", ", array_keys($decoded[0])));
                    }
                } else {
                    error_log("✗ JSON structure unexpected");
                    error_log("  Structure: " . print_r($decoded, true));
                }
            } else {
                error_log("✗ JSON decoded but empty or not array");
            }
        } else {
            error_log("✗ JSON decode failed: " . json_last_error_msg());
            error_log("  Attempted to decode: " . substr($json_string, 0, 200));
        }
    } else {
        error_log("✗ No JSON found in output");
    }
} else {
    if (!$script_exists) {
        $ml_error = "Python script not found at: " . $script_path;
        error_log("✗ " . $ml_error);
    }
    if (!$python_exists) {
        $ml_error = "Python executable not found at: " . $python_path;
        error_log("✗ " . $ml_error);
    }
}

error_log("FINAL STATUS: use_ml=" . ($use_ml ? 'YES' : 'NO') . ", recommendations_count=" . count($recommendations));

// Fallback to database if ML failed (show all, but without ranking)
if (empty($recommendations)) {
    error_log("Using database fallback");
    $sql = "SELECT r.*, 
                   CASE WHEN ur.user_id IS NOT NULL THEN 1 ELSE 0 END as is_registered 
            FROM recommendations r 
            LEFT JOIN user_registrations ur ON r.id = ur.recommendation_id AND ur.user_id = ?
            ORDER BY r.created_at DESC"; 
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $recommendations[] = $row;
    }
}

?>
<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8">     
    <meta name="viewport" content="width=device-width, initial-scale=1.0">     
    <title>Career Opportunities Hub - ML Powered</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 70px;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --light: #f8fafc;
            --dark: #1e293b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f4f8;
            color: #333;
            line-height: 1.6;
        }

        .page-wrapper { display: flex; min-height: 100vh; }

        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--dark);
            color: var(--light);
            padding: 1.5rem 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }

        .sidebar.collapsed { width: var(--sidebar-collapsed-width); }
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.05); }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 3px; }

        .sidebar-logo {
            text-align: center;
            padding: 20px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-logo img {
            max-width: 120px;
            height: auto;
            transition: all 0.3s ease;
        }
        
        .sidebar.collapsed .sidebar-logo img { max-width: 50px; }
        .sidebar.collapsed .sidebar-logo { padding: 15px 10px; }

        .sidebar-toggle {
            position: fixed;
            left: var(--sidebar-width);
            top: 20px;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            width: 30px;
            height: 40px;
            cursor: pointer;
            transition: left 0.3s;
            z-index: 1001;
            box-shadow: 2px 2px 5px rgba(0, 0, 0, 0.2);
        }

        .sidebar.collapsed + .sidebar-toggle { left: var(--sidebar-collapsed-width); }
        .sidebar-toggle:hover { background-color: var(--primary-dark); }
        .sidebar-toggle i { transition: transform 0.3s; }
        .sidebar.collapsed + .sidebar-toggle i { transform: rotate(180deg); }

        .sidebar-header {
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1.5rem;
            transition: padding 0.3s;
        }

        .sidebar.collapsed .sidebar-header { padding: 0 0.5rem 1.5rem; text-align: center; }

        .sidebar-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            transition: opacity 0.3s;
        }

        .sidebar.collapsed .sidebar-header h2 { opacity: 0; font-size: 0; }

        .nav-menu { list-style: none; }
        .nav-item { margin-bottom: 0.5rem; }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
            white-space: nowrap;
            overflow: hidden;
        }

        .sidebar.collapsed .nav-link { padding: 0.75rem; justify-content: center; }
        .nav-link:hover { background-color: rgba(255, 255, 255, 0.1); color: var(--light); }
        .nav-link.active { background-color: var(--primary); color: var(--light); }

        .nav-link i {
            min-width: 20px;
            margin-right: 0.75rem;
            font-size: 1.2rem;
            transition: margin 0.3s;
        }

        .sidebar.collapsed .nav-link i { margin-right: 0; }
        .sidebar.collapsed .nav-link span { opacity: 0; width: 0; overflow: hidden; }

        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left 0.3s;
            min-height: 100vh;
            padding: 25px;
        }

        .sidebar.collapsed ~ .main-content { margin-left: var(--sidebar-collapsed-width); }

        .header-section { margin-bottom: 30px; }

        .back-button {
            display: inline-flex;
            align-items: center;
            padding: 10px 20px;
            background-color: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
            margin-bottom: 20px;
        }

        .back-button:hover { background-color: var(--primary-dark); }
        .back-button i { margin-right: 8px; }

        .header-section h2 {
            font-size: 2rem;
            color: var(--dark);
        }

        .user-info-badge {
            display: inline-block;
            background: #e0f2fe;
            color: #0369a1;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-top: 10px;
            font-weight: 500;
        }

        .skills-display {
            background: #f0fdf4;
            border-left: 4px solid var(--success);
            padding: 12px 15px;
            margin-top: 10px;
            border-radius: 6px;
        }

        .skills-display strong {
            color: #166534;
            display: block;
            margin-bottom: 5px;
        }

        .skill-tag {
            display: inline-block;
            background: white;
            color: #166534;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin: 3px;
            border: 1px solid #86efac;
        }

        .ml-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin-left: 10px;
            font-weight: 600;
        }

        .error-badge {
            display: inline-block;
            background: #fee2e2;
            color: #991b1b;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-top: 10px;
        }

        .recommendation-list {
            display: grid;
            gap: 20px;
        }

        .recommendation-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }

        .recommendation-card.high-match {
            border-left: 5px solid var(--success);
        }

        .recommendation-card.medium-match {
            border-left: 5px solid var(--warning);
        }

        .recommendation-card.low-match {
            border-left: 5px solid var(--danger);
        }

        .recommendation-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.12);
        }

        .recommendation-card h3 {
            color: var(--primary);
            font-size: 1.4rem;
            margin-bottom: 15px;
            padding-right: 120px;
        }

        .match-score {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 8px 15px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 0.95rem;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }

        .match-score.high {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .match-score.medium {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .match-score.low {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        .match-details {
            background: #f9fafb;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 0.9rem;
            color: #666;
        }

        .matched-skills {
            margin-top: 8px;
        }

        .matched-skill {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
            margin: 2px;
        }

        .location-badge {
            display: inline-block;
            background: #e0f2fe;
            color: #0369a1;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .location-badge i { margin-right: 5px; }

        .card-content p {
            color: #555;
            margin-bottom: 15px;
            line-height: 1.7;
        }

        .date-time {
            display: flex;
            gap: 20px;
            color: #777;
            font-size: 0.9rem;
            margin-top: 15px;
        }

        .date i, .time i { margin-right: 6px; }

        .register-section { margin-top: 20px; }

        .register-btn {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
        }

        .register-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.3);
        }

        .register-btn.loading { opacity: 0.7; cursor: not-allowed; }
        .register-btn i { margin-right: 8px; }

        .registered-status {
            background: #dcfce7;
            color: #166534;
            padding: 12px 20px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            font-weight: 600;
        }

        .registered-status i { margin-right: 8px; }

        .menu-dots {
            background: none;
            border: none;
            color: #166534;
            cursor: pointer;
            padding: 5px 10px;
            margin-left: 10px;
            font-size: 1.2rem;
            transition: transform 0.2s;
        }

        .menu-dots:hover { transform: scale(1.2); }

        .proof-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9998;
            animation: fadeIn 0.3s ease;
        }

        .proof-backdrop.show { display: block; }

        .proof-menu {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            z-index: 9999;
            max-width: 450px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideIn 0.3s ease;
        }

        .proof-menu.show { display: block; }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { 
                transform: translate(-50%, -60%);
                opacity: 0;
            }
            to { 
                transform: translate(-50%, -50%);
                opacity: 1;
            }
        }

        .close-menu {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            color: #999;
            line-height: 1;
            transition: color 0.2s, transform 0.2s;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-menu:hover {
            color: #666;
            transform: rotate(90deg);
        }

        .proof-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 25px;
            text-align: center;
            padding-right: 30px;
        }

        .proof-title i { 
            margin-right: 10px; 
            font-size: 1.6rem;
        }

        .proof-details {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            color: #333;
            font-size: 0.95rem;
        }

        .proof-details:last-of-type { border-bottom: none; }

        .proof-details strong {
            color: #666;
            display: inline-block;
            min-width: 80px;
        }

        .proof-id {
            background: linear-gradient(135deg, #e0f2fe 0%, #dbeafe 100%);
            padding: 18px;
            border-radius: 10px;
            text-align: center;
            font-weight: 700;
            color: var(--primary);
            margin-top: 20px;
            font-size: 1.15rem;
            border: 2px solid #bfdbfe;
        }

        .proof-footer {
            font-size: 0.85rem;
            color: #666;
            text-align: center;
            margin-top: 20px;
            padding: 12px;
            background: #f9fafb;
            border-radius: 8px;
            line-height: 1.5;
        }

        .proof-footer i {
            color: var(--primary);
            margin-right: 5px;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px 15px;
            border-radius: 6px;
            margin-top: 10px;
        }

        @media (max-width: 992px) {
            .sidebar { width: var(--sidebar-collapsed-width); }
            .sidebar-toggle { left: var(--sidebar-collapsed-width); }
            .main-content { margin-left: var(--sidebar-collapsed-width); }
        }

        @media (max-width: 768px) {
            .recommendation-card h3 {
                font-size: 1.2rem;
                padding-right: 0;
            }

            .match-score {
                position: static;
                display: inline-block;
                margin-bottom: 15px;
                font-size: 0.85rem;
                padding: 6px 12px;
            }
        }

        @media (max-width: 576px) {
            .sidebar { 
                transform: translateX(-100%); 
                width: var(--sidebar-width); 
            }
            .sidebar.mobile-open { transform: translateX(0); }
            .sidebar-toggle { 
                left: 10px !important; 
                border-radius: 4px; 
            }
            .sidebar.mobile-open + .sidebar-toggle { 
                left: calc(var(--sidebar-width) + 10px) !important; 
            }
            .main-content { 
                margin-left: 0; 
                padding: 15px; 
            }
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .sidebar-overlay.show { display: block; }
    </style>
</head>
<body>
    <div class="proof-backdrop" id="proofBackdrop" onclick="closeAllProofMenus()"></div>

    <div class="page-wrapper">
        <div class="sidebar" id="sidebar">
            <div class="sidebar-logo">
                <img src="uploads/peso-1.png" alt="PESO Logo">
            </div>
            
            <div class="sidebar-header">
                <h2>Worker Portal</h2>
            </div>
            <div class="sidebar-nav">
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="worker_home.php" class="nav-link">
                            <i class="fas fa-home"></i>
                            <span>Home</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="view_recommendations.php" class="nav-link active">
                            <i class="fas fa-briefcase"></i>
                            <span>Job & Training Recommendations</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="view_clients.php" class="nav-link">
                            <i class="fas fa-users"></i>
                            <span>View Clients</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_profile.php" class="nav-link">
                            <i class="fas fa-user"></i>
                            <span>Your Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="edit_worker_profile.php" class="nav-link">
                            <i class="fas fa-user-edit"></i>
                            <span>Edit Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_wordcloud.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>Training Assessment Form</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="upload_verification.php" class="nav-link">
                            <i class="fas fa-id-card"></i>
                            <span>Upload Verification</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manage_hires.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>Manage Hires</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_history.php" class="nav-link">
                            <i class="fas fa-history"></i>
                            <span>History</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="chat_client.php" class="nav-link">
                            <i class="fas fa-comment-alt"></i>
                            <span>Messages</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="buy_points.php" class="nav-link">
                            <i class="fas fa-coins"></i>
                            <span>Buy Points</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-chevron-left"></i>
        </button>

        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <div class="main-content" id="mainContent">
            <div class="header-section">
                <a href="worker_home.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Back to Home
                </a>
                <h2>
                    Job & Training Recommendations 
                    <?php if ($use_ml): ?>
                        <span class="ml-badge">🤖 ML Powered</span>
                    <?php endif; ?>
                </h2>
                <p class="user-info-badge">
                    <i class="fas fa-user"></i>
                    Showing recommendations for: <strong><?php echo htmlspecialchars($current_user['username']); ?></strong> (ID: <?php echo $user_id; ?>)
                </p>
                
                <?php if (!empty($current_user['skills']) || !empty($current_user['other_skills'])): ?>
                <div class="skills-display">
                    <strong><i class="fas fa-tools"></i> Your Skills Profile:</strong>
                    <?php 
                    $all_skills = array_filter(array_merge(
                        explode(',', $current_user['skills'] ?? ''),
                        explode(',', $current_user['other_skills'] ?? '')
                    ));
                    foreach ($all_skills as $skill): 
                        $skill = trim($skill);
                        if (!empty($skill)):
                    ?>
                        <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
                <?php endif; ?>
                
                <div style="margin-top: 10px;">
                    <?php if ($use_ml): ?>
                        <p style="color: #666;"><i class="fas fa-lightbulb"></i> Personalized recommendations based on your skills and work history using advanced AI matching</p>
                    <?php elseif ($ml_error): ?>
                        <span class="error-badge">
                            <i class="fas fa-exclamation-triangle"></i>
                            ML System: <?php echo htmlspecialchars($ml_error); ?>
                        </span>
                    <?php else: ?>
                        <span class="error-badge">
                            <i class="fas fa-exclamation-triangle"></i>
                            ML system unavailable - Showing all opportunities
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="recommendation-list">  
                <?php if (count($recommendations) > 0): ?>
                    <?php foreach ($recommendations as $row): 
                        // Determine match level for styling
                        $match_class = '';
                        $match_level = '';
                        if (isset($row['match_percentage'])) {
                            if ($row['match_percentage'] >= 70) {
                                $match_class = 'high-match';
                                $match_level = 'high';
                            } elseif ($row['match_percentage'] >= 40) {
                                $match_class = 'medium-match';
                                $match_level = 'medium';
                            } else {
                                $match_class = 'low-match';
                                $match_level = 'low';
                            }
                        }
                    ?>             
                        <div class="recommendation-card <?php echo $match_class; ?>">
                            <?php if (isset($row['match_percentage']) && $row['match_percentage'] > 0): ?>
                                <div class="match-score <?php echo $match_level; ?>">
                                    <i class="fas fa-star"></i> <?php echo $row['match_percentage']; ?>% Match
                                </div>
                            <?php endif; ?>
                            
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            
                            <?php if (isset($row['matched_skills']) && !empty($row['matched_skills'])): ?>
                                <div class="match-details">
                                    <i class="fas fa-check-circle"></i> <strong>Matched Skills:</strong>
                                    <div class="matched-skills">
                                        <?php foreach ($row['matched_skills'] as $skill): ?>
                                            <span class="matched-skill"><?php echo htmlspecialchars($skill); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-content">
                                <div class="location-badge">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($row['location']); ?>
                                </div>
                                
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                                
                                <div class="date-time">
                                    <div class="date">
                                        <i class="far fa-calendar-alt"></i>
                                        <?php echo date("F j, Y", strtotime($row['created_at'] ?? 'now')); ?>
                                    </div>
                                    <div class="time">
                                        <i class="far fa-clock"></i>
                                        <?php echo date("g:i A", strtotime($row['created_at'] ?? 'now')); ?>
                                    </div>
                                </div>
                                
                                <div class="register-section">
                                    <?php if ($row['is_registered']): ?>
                                        <div class="registered-status">
                                            <i class="fas fa-check-circle"></i>
                                            Registered to this training
                                            <button class="menu-dots" onclick="toggleProofMenu(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <button class="register-btn" onclick="registerForTraining(<?php echo $row['id']; ?>, this, '<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['location'], ENT_QUOTES); ?>', '<?php echo date("F j, Y", strtotime($row['created_at'] ?? 'now')); ?>')">
                                            <i class="fas fa-user-plus"></i>
                                            Register Now
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>             
                        </div>
                        
                        <?php if ($row['is_registered']): ?>
                        <div class="proof-menu" id="proof-menu-<?php echo $row['id']; ?>">
                            <button class="close-menu" onclick="closeProofMenu(<?php echo $row['id']; ?>)">&times;</button>
                            <div class="proof-content">
                                <div class="proof-title">
                                    <i class="fas fa-certificate"></i>
                                    Registration Proof
                                </div>
                                <div class="proof-details">
                                    <strong>Training:</strong> <?php echo htmlspecialchars($row['title']); ?>
                                </div>
                                <div class="proof-details">
                                    <strong>Location:</strong> <?php echo htmlspecialchars($row['location']); ?>
                                </div>
                                <div class="proof-details">
                                    <strong>Date:</strong> <?php echo date("F j, Y", strtotime($row['created_at'] ?? 'now')); ?>
                                </div>
                                <div class="proof-id">
                                    <i class="fas fa-barcode"></i> Registration ID: REG-<?php echo str_pad($row['id'], 6, '0', STR_PAD_LEFT); ?>
                                </div>
                                <div class="proof-footer">
                                    <i class="fas fa-info-circle"></i>
                                    Show this proof when you arrive at the training location
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 15px;"></i>
                        <h3>No recommendations available at the moment</h3>
                        <p>Check back later for new opportunities!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const isMobile = window.innerWidth <= 576;
            
            const savedState = localStorage.getItem('sidebarCollapsed');
            const screenWidth = window.innerWidth;
            
            let initialCollapsed = savedState !== null ? savedState === 'true' : screenWidth <= 992;
            
            if (initialCollapsed && !isMobile) {
                sidebar.classList.add('collapsed');
            }
            
            sidebarToggle.addEventListener('click', function() {
                if (window.innerWidth <= 576) {
                    sidebar.classList.toggle('mobile-open');
                    sidebarOverlay.classList.toggle('show');
                } else {
                    const isCollapsed = sidebar.classList.toggle('collapsed');
                    localStorage.setItem('sidebarCollapsed', isCollapsed);
                }
            });
            
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('mobile-open');
                sidebarOverlay.classList.remove('show');
            });
            
            const currentLocation = location.href;
            const menuItems = document.querySelectorAll('.nav-link');
            menuItems.forEach(item => {
                if(item.href === currentLocation) {
                    item.classList.add('active');
                }
            });
        });

        function registerForTraining(recommendationId, buttonElement, title, location, date) {
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering...';
            buttonElement.classList.add('loading');
            
            const formData = new FormData();
            formData.append('action', 'register');
            formData.append('recommendation_id', recommendationId);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const registerSection = buttonElement.closest('.register-section');
                    const recommendationCard = buttonElement.closest('.recommendation-card');
                    
                    registerSection.innerHTML = `
                        <div class="registered-status">
                            <i class="fas fa-check-circle"></i>
                            Registered to this training
                            <button class="menu-dots" onclick="toggleProofMenu(${recommendationId})">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                        </div>
                    `;
                    
                    const proofMenu = document.createElement('div');
                    proofMenu.className = 'proof-menu';
                    proofMenu.id = `proof-menu-${recommendationId}`;
                    proofMenu.innerHTML = `
                        <button class="close-menu" onclick="closeProofMenu(${recommendationId})">&times;</button>
                        <div class="proof-content">
                            <div class="proof-title">
                                <i class="fas fa-certificate"></i>
                                Registration Proof
                            </div>
                            <div class="proof-details">
                                <strong>Training:</strong> ${title}
                            </div>
                            <div class="proof-details">
                                <strong>Location:</strong> ${location}
                            </div>
                            <div class="proof-details">
                                <strong>Date:</strong> ${date}
                            </div>
                            <div class="proof-id">
                                <i class="fas fa-barcode"></i> Registration ID: REG-${String(recommendationId).padStart(6, '0')}
                            </div>
                            <div class="proof-footer">
                                <i class="fas fa-info-circle"></i>
                                Show this proof when you arrive at the training location
                            </div>
                        </div>
                    `;
                    
                    recommendationCard.parentNode.insertBefore(proofMenu, recommendationCard.nextSibling);
                    
                } else {
                    buttonElement.closest('.register-section').innerHTML += `
                        <div class="error-message">
                            <i class="fas fa-exclamation-circle"></i>
                            Registration failed: ${data.error || 'Unknown error'}
                        </div>
                    `;
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = '<i class="fas fa-user-plus"></i> Register Now';
                    buttonElement.classList.remove('loading');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                buttonElement.closest('.register-section').innerHTML += `
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        Registration failed. Please try again.
                    </div>
                `;
                buttonElement.disabled = false;
                buttonElement.innerHTML = '<i class="fas fa-user-plus"></i> Register Now';
                buttonElement.classList.remove('loading');
            });
        }
        
        function toggleProofMenu(recommendationId) {
            const menu = document.getElementById(`proof-menu-${recommendationId}`);
            const backdrop = document.getElementById('proofBackdrop');
            
            if (!menu) {
                console.error('Menu not found for ID:', recommendationId);
                return;
            }
            
            const isVisible = menu.classList.contains('show');
            
            closeAllProofMenus();
            
            if (!isVisible) {
                menu.classList.add('show');
                backdrop.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }
        
        function closeProofMenu(recommendationId) {
            const menu = document.getElementById(`proof-menu-${recommendationId}`);
            const backdrop = document.getElementById('proofBackdrop');
            
            if (menu) {
                menu.classList.remove('show');
            }
            backdrop.classList.remove('show');
            document.body.style.overflow = '';
        }
        
        function closeAllProofMenus() {
            const allMenus = document.querySelectorAll('.proof-menu');
            const backdrop = document.getElementById('proofBackdrop');
            
            allMenus.forEach(menu => {
                menu.classList.remove('show');
            });
            
            backdrop.classList.remove('show');
            document.body.style.overflow = '';
        }
        
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeAllProofMenus();
            }
        });
    </script>
</body> 
</html>
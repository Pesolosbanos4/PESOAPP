<?php
session_start();
include('db.php'); 

if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

$worker_username = $_SESSION['worker_username'];

// Fetch worker details including date_of_birth
$sql = "SELECT * FROM workers WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $worker = $result->fetch_assoc();
} else {
    echo "<script>alert('Worker profile not found.'); window.location='login_worker.php';</script>";
    exit();
}

// Calculate average rating
$rating_sql = "SELECT AVG(rating) AS avg_rating FROM ratings WHERE worker_id = ?";
$rating_stmt = $conn->prepare($rating_sql);
$rating_stmt->bind_param("i", $worker['id']);
$rating_stmt->execute();
$rating_result = $rating_stmt->get_result();
$rating_data = $rating_result->fetch_assoc();

$average_rating = is_numeric($rating_data['avg_rating']) ? round($rating_data['avg_rating'], 1) : 0;

// Fetch comments with client name
$comments_sql = "
    SELECT r.rating, r.comment, r.feedback, r.created_at, c.full_name 
    FROM ratings r 
    JOIN clients c ON r.client_id = c.id 
    WHERE r.worker_id = ? 
    ORDER BY r.created_at DESC
";
$comments_stmt = $conn->prepare($comments_sql);
$comments_stmt->bind_param("i", $worker['id']);
$comments_stmt->execute();
$comments_result = $comments_stmt->get_result();

// Star rating logic
function displayStars($rating) {
    if (!is_numeric($rating)) return "☆☆☆☆☆";

    $fullStars = floor($rating); 
    $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
    $emptyStars = 5 - ($fullStars + $halfStar);

    return str_repeat("★", $fullStars) . ($halfStar ? "☆" : "") . str_repeat("☆", $emptyStars);
}

// Count total reviews
$total_reviews = $comments_result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($worker['full_name']); ?> - Worker Profile</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/worker_profile.css">
    
</head>
<body>
    <div class="page-wrapper">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <!-- Logo Section -->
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
                        <a href="view_recommendations.php" class="nav-link">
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
                        <a href="worker_profile.php" class="nav-link active">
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
                            <span>Training Assesment Form</span>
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

        <!-- Main Content -->
        <div class="content-wrapper" id="contentWrapper">
            <div class="page-container">
                <div class="profile-header">
                    <div class="header-title">
                        <h1>Your Profile</h1>
                    </div>
                    <div class="header-actions">
                        <a href="worker_home.php" class="btn btn-outline">
                            <i class="fas fa-home"></i> Home
                        </a>
                        <a href="logout.php" class="btn btn-primary">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>

                <div class="main-content">
                    <div class="profile-card">
                        <div class="profile-image-container">
                            <img src="uploads/<?php echo htmlspecialchars($worker['picture']); ?>" alt="<?php echo htmlspecialchars($worker['full_name']); ?>" class="profile-image">
                            <?php if ($average_rating >= 4.5): ?>
                                <div class="profile-badge">Top Rated</div>
                            <?php endif; ?>
                        </div>
                        <div class="profile-info">
                            <h2 class="profile-name"><?php echo htmlspecialchars($worker['full_name']); ?></h2>
                            <div class="profile-username">@<?php echo htmlspecialchars($worker['username']); ?></div>

                            <div class="profile-rating">
                                <div class="stars"><?php echo displayStars($average_rating); ?></div>
                                <div class="review-count"><?php echo $average_rating; ?> (<?php echo $total_reviews; ?> reviews)</div>
                            </div>

                            <div class="profile-divider"></div>

                            <!-- Basic Information -->
                            <div class="profile-detail">
                                <i class="fas fa-user"></i>
                                <span class="profile-label">First Name:</span>
                                <span class="profile-value"><?php echo htmlspecialchars($worker['first_name'] ?? 'Not specified'); ?></span>
                            </div>

                            <?php if (!empty($worker['middle_initial'])): ?>
                            <div class="profile-detail">
                                <i class="fas fa-user"></i>
                                <span class="profile-label">Middle Initial:</span>
                                <span class="profile-value"><?php echo htmlspecialchars($worker['middle_initial']); ?></span>
                            </div>
                            <?php endif; ?>

                            <div class="profile-detail">
                                <i class="fas fa-user"></i>
                                <span class="profile-label">Last Name:</span>
                                <span class="profile-value"><?php echo htmlspecialchars($worker['last_name'] ?? 'Not specified'); ?></span>
                            </div>

                            <div class="profile-detail">
                                <i class="fas fa-birthday-cake"></i>
                                <span class="profile-label">Age:</span>
                                <span class="profile-value"><?php echo htmlspecialchars($worker['age'] ?? 'Not specified'); ?></span>
                            </div>

                            <div class="profile-detail">
                                <i class="fas fa-venus-mars"></i>
                                <span class="profile-label">Gender:</span>
                                <span class="profile-value"><?php echo htmlspecialchars($worker['gender'] ?? 'Not specified'); ?></span>
                            </div>

                            <div class="profile-detail">
                                <i class="fas fa-cake"></i>
                                <span class="profile-label">Date of Birth:</span>
                                <span class="profile-value"><?php echo htmlspecialchars($worker['date_of_birth'] ?? 'Not specified'); ?></span>
                            </div>

<?php
// ======== PRIMARY SKILLS DISPLAY ========
$primary_skills_raw = $worker['skills'] ?? '';
$primary_skills = array_filter(array_map('trim', explode(',', $primary_skills_raw)), fn($v) => $v !== '');
$worker_skills_lower = array_map('strtolower', $primary_skills);

if (!empty($primary_skills)):
?>
<div class="profile-detail">
    <i class="fas fa-tools"></i>
    <span class="profile-label">Primary Skills:</span>
    <span class="profile-value"><?php echo htmlspecialchars(implode(', ', $primary_skills)); ?></span>
</div>
<?php endif; ?>

<?php
// ======== INTELLIGENT AI UPSKILLING RECOMMENDATION ========
$recommendations = [];
$ai_confidence = 'medium';
$ai_model_used = 'learning';

try {
    // Try Python AI first
    $python_script = __DIR__ . '/ai_recommender.py';
    
    if (file_exists($python_script)) {
        $worker_id = $worker['id'];
        $command = escapeshellcmd("python3 $python_script $worker_id 2>&1");
        $output = shell_exec($command);
        
        if ($output) {
            $result = json_decode($output, true);
            if ($result && isset($result['recommendations'])) {
                $recommendations = $result['recommendations'];
                $ai_model_used = $result['ai_model'] ?? 'ai_learning';
                $ai_confidence = $result['confidence'] ?? 'high';
            }
        }
    }
    
    // Fallback: Intelligent PHP AI
    if (empty($recommendations)) {
        $pdo = new PDO("mysql:host=127.0.0.1;dbname=capstone;charset=utf8mb4", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Fetch ALL workers
        $stmt = $pdo->prepare("
            SELECT skills, other_skills 
            FROM workers 
            WHERE id != :id
            AND (skills IS NOT NULL OR other_skills IS NOT NULL)
        ");
        $stmt->execute(['id' => $worker['id']]);
        $all_workers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // ======== INTELLIGENT AI FUNCTIONS ========
        
        function extract_skills($text) {
            if (empty($text)) return [];
            
            $text = trim($text);
            // Split by comma, semicolon, or newline
            $skills = preg_split('/[,;\n]+/', $text);
            
            $cleaned = [];
            foreach ($skills as $skill) {
                $skill = trim($skill);
                // Filter out noise
                if (strlen($skill) >= 3 && preg_match('/[a-zA-Z]/', $skill)) {
                    // Remove extra spaces
                    $skill = preg_replace('/\s+/', ' ', $skill);
                    $cleaned[] = $skill;
                }
            }
            
            return $cleaned;
        }
        
        function is_similar_to_target($skill, $target_skills, $threshold = 0.6) {
            $skill_lower = strtolower($skill);
            $skill_words = explode(' ', $skill_lower);
            
            foreach ($target_skills as $target) {
                $target_lower = strtolower($target);
                $target_words = explode(' ', $target_lower);
                
                // Check if one contains the other
                if (strpos($skill_lower, $target_lower) !== false || 
                    strpos($target_lower, $skill_lower) !== false) {
                    return true;
                }
                
                // Check word overlap
                $intersection = count(array_intersect($skill_words, $target_words));
                $overlap = count($target_words) > 0 ? $intersection / count($target_words) : 0;
                
                if ($overlap > $threshold) {
                    return true;
                }
            }
            
            return false;
        }
        
        function find_related_skills($target_skills, $all_workers) {
            $related_skills = [];
            $target_skills_lower = array_map('strtolower', $target_skills);
            
            foreach ($all_workers as $worker) {
                $text = ($worker['skills'] ?? '') . ',' . ($worker['other_skills'] ?? '');
                $worker_skills = extract_skills($text);
                $worker_skills_lower = array_map('strtolower', $worker_skills);
                
                // Check if this worker has any target skills
                $has_target = false;
                foreach ($worker_skills_lower as $ws) {
                    foreach ($target_skills_lower as $target) {
                        if (strpos($ws, $target) !== false || strpos($target, $ws) !== false) {
                            $has_target = true;
                            break 2;
                        }
                    }
                }
                
                // If they have target skill, get their OTHER skills
                if ($has_target) {
                    foreach ($worker_skills as $skill) {
                        if (!is_similar_to_target($skill, $target_skills)) {
                            $skill_key = strtolower($skill);
                            $related_skills[$skill_key] = [
                                'skill' => $skill,
                                'count' => ($related_skills[$skill_key]['count'] ?? 0) + 1
                            ];
                        }
                    }
                }
            }
            
            return $related_skills;
        }
        
        function generate_career_progressions($target_skills) {
            $progressions = [];
            
            $senior_levels = ['Senior', 'Lead', 'Master', 'Expert', 'Advanced'];
            $entry_levels = ['Junior', 'Assistant', 'Trainee', 'Apprentice'];
            $specializations = ['Specialist', 'Technician', 'Professional', 'Consultant'];
            
            foreach (array_slice($target_skills, 0, 2) as $skill) {
                $skill_lower = strtolower($skill);
                
                // Senior progressions
                foreach (array_slice($senior_levels, 0, 3) as $level) {
                    if (stripos($skill_lower, strtolower($level)) === false) {
                        $progressions[] = "$level $skill";
                    }
                }
                
                // Entry level
                $has_entry = false;
                foreach ($entry_levels as $entry) {
                    if (stripos($skill_lower, strtolower($entry)) !== false) {
                        $has_entry = true;
                        break;
                    }
                }
                if (!$has_entry) {
                    $progressions[] = "$skill Assistant";
                }
                
                // Specialization
                foreach (array_slice($specializations, 0, 2) as $spec) {
                    if (stripos($skill_lower, strtolower($spec)) === false) {
                        $progressions[] = "$skill $spec";
                    }
                }
            }
            
            return $progressions;
        }

        // ======== AI RECOMMENDATION ENGINE ========
        
        $target_skills = extract_skills($primary_skills_raw);
        
        if (!empty($target_skills)) {
            $recommendation_scores = [];
            
            // Strategy 1: Find related skills (HIGH PRIORITY)
            $related = find_related_skills($target_skills, $all_workers);
            
            foreach ($related as $skill_data) {
                $skill = $skill_data['skill'];
                $count = $skill_data['count'];
                
                // High weight for skills found in database
                $recommendation_scores[$skill] = ($recommendation_scores[$skill] ?? 0) + ($count * 2.0);
            }
            
            // Strategy 2: Career progressions (LOWER PRIORITY)
            $progressions = generate_career_progressions($target_skills);
            
            foreach ($progressions as $prog) {
                // Only add if NOT already in recommendations
                if (!isset($recommendation_scores[$prog])) {
                    $recommendation_scores[$prog] = 0.5;
                }
            }
            
            // Rank by score
            arsort($recommendation_scores);
            
            // Filter and format
            $seen_lower = array_map('strtolower', $target_skills);
            
            foreach ($recommendation_scores as $skill => $score) {
                $skill_lower = strtolower($skill);
                
                // Skip if already in target skills
                if (in_array($skill_lower, $seen_lower)) {
                    continue;
                }
                
                // Skip if too similar to target
                if (is_similar_to_target($skill, $target_skills, 0.7)) {
                    continue;
                }
                
                // Skip if weird characters or too long
                if (strlen($skill) > 50 || preg_match('/[^\w\s\-]/u', $skill)) {
                    continue;
                }
                
                // Add to recommendations
                $recommendations[] = ucwords($skill);
                $seen_lower[] = $skill_lower;
                
                if (count($recommendations) >= 5) {
                    break;
                }
            }
            
            // If still not enough, add progressions
            if (count($recommendations) < 5) {
                foreach ($progressions as $prog) {
                    if (!in_array(strtolower($prog), $seen_lower)) {
                        $recommendations[] = ucwords($prog);
                        $seen_lower[] = strtolower($prog);
                        
                        if (count($recommendations) >= 5) {
                            break;
                        }
                    }
                }
            }
        }
        
        $ai_model_used = 'php_ai_learning';
        $ai_confidence = 'medium';
    }

} catch (Exception $e) {
    $recommendations = [];
    $ai_model_used = 'error';
}
?>

<?php if (!empty($recommendations)): ?>
<div class="ai-recommendations-container">
    <div class="profile-detail ai-career-path">
        <i class="fas fa-brain"></i>
        <div class="ai-content-wrapper">
            <div class="ai-header">
                <span class="profile-label">🤖 AI Career Path Recommendations:</span>
                <span class="ai-subtitle">(Learned from database)</span>
            </div>
            <div class="ai-recommendations-list">
                <ul>
                    <?php foreach ($recommendations as $idx => $rec): ?>
                        <li class="recommendation-item">
                            <span class="recommendation-number"><?php echo $idx + 1; ?></span>
                            <strong class="recommendation-text"><?php echo htmlspecialchars($rec); ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="ai-footer">
                    ✨ AI discovered these recommendations by analyzing <?php echo count($all_workers ?? []); ?> workers with similar skills
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="profile-detail">
    <i class="fas fa-map-marker-alt"></i>
    <span class="profile-label">Barangay:</span>
    <span class="profile-value"><?php echo htmlspecialchars($worker['begy'] ?? ''); ?></span>
</div>

                            <div class="profile-detail">
                                <i class="fas fa-phone"></i>
                                <span class="profile-label">Contact:</span>
                                <span class="profile-value"><?php echo htmlspecialchars($worker['contact_num']); ?></span>
                            </div>

                            <?php if (!empty($worker['resume'])): ?>
                                <a href="uploads/<?php echo htmlspecialchars($worker['resume']); ?>" target="_blank" class="resume-link">
                                    <i class="fas fa-file-alt"></i> View Resume
                                </a>
                            <?php endif; ?>

                            <div class="service-fee">
                                <span class="fee-label">Service Fee</span>
                                <span class="fee-value">₱<?php echo number_format($worker['service_fee'], 2); ?></span>
                            </div>

                            <!-- Verification Documents Section -->
                            <h3 class="document-section-title">Verification Documents</h3>

                            <div class="profile-detail">
                                <i class="fas fa-id-card"></i>
                                <span class="profile-label">Government ID:</span>
                                <span class="profile-value">
                                    <?php if (!empty($worker['voter_id'])): ?>
                                        <a href="uploads/<?php echo htmlspecialchars($worker['voter_id']); ?>" target="_blank">View ID</a>
                                    <?php else: ?>
                                        <span class="empty-state">Not uploaded</span>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <div class="profile-detail">
                                <i class="fas fa-file-alt"></i>
                                <span class="profile-label">Barangay Clearance:</span>
                                <span class="profile-value">
                                    <?php if (!empty($worker['barangay_clearance'])): ?>
                                        <a href="uploads/<?php echo htmlspecialchars($worker['barangay_clearance']); ?>" target="_blank">View Document</a>
                                    <?php else: ?>
                                        <span class="empty-state">Not uploaded</span>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <div class="profile-detail">
                                <i class="fas fa-file-medical"></i>
                                <span class="profile-label">Medical Test Clearance:</span>
                                <span class="profile-value">
                                    <?php if (!empty($worker['drug_test_clearance'])): ?>
                                        <a href="uploads/<?php echo htmlspecialchars($worker['drug_test_clearance']); ?>" target="_blank">View Document</a>
                                    <?php else: ?>
                                        <span class="empty-state">Not uploaded</span>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <div class="profile-detail">
                                <i class="fas fa-briefcase"></i>
                                <span class="profile-label">Work History:</span>
                                <span class="profile-value"><?php echo htmlspecialchars($worker['work_history'] ?? 'Not provided'); ?></span>
                            </div>

                            <div class="profile-detail">
                                <i class="fas fa-check-circle"></i>
                                <span class="profile-label">Verification Status:</span>
                                <span class="profile-value">
                                    <?php echo ($worker['verified'] == 1) ? '✅ Verified' : '⏳ Pending Verification'; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <?php
// ✅ Define your current worker's ID (from URL or fallback for testing)
$worker_id = isset($_GET['id']) ? intval($_GET['id']) : 46;

// ✅ Fetch all client reviews for this worker
$comments_sql = "
    SELECT 
        r.id AS review_id,
        r.rating,
        r.comment,
        r.feedback,
        r.created_at,
        c.full_name
    FROM ratings r
    JOIN clients c ON r.client_id = c.id
    WHERE r.worker_id = ?
    ORDER BY r.created_at DESC
";
$comments_stmt = $conn->prepare($comments_sql);
$comments_stmt->bind_param("i", $worker_id);
$comments_stmt->execute();
$comments_result = $comments_stmt->get_result();
$total_reviews = $comments_result->num_rows;
?>

<!-- ✅ Reviews Section -->
<div class="reviews-section" style="margin-top:25px;">
    <h3 class="section-title" style="margin-bottom:15px; font-weight:700; font-size:20px; color:#1a202c;">
        <i class="fas fa-comment-alt" style="color:#3182ce;"></i>
        Client Reviews (<?php echo $total_reviews; ?>)
    </h3>

    <?php if ($comments_result && $comments_result->num_rows > 0): ?>
        <?php while ($comment = $comments_result->fetch_assoc()): ?>
            <?php
            // ✅ Get AI recommendation for this specific review
            $ai_sql = "
                SELECT recommendation, requires_upskilling
                FROM ai_recommendations 
                WHERE review_id = ? 
                ORDER BY id DESC 
                LIMIT 1
            ";
            $ai_stmt = $conn->prepare($ai_sql);
            $ai_stmt->bind_param("i", $comment['review_id']);
            $ai_stmt->execute();
            $ai_result = $ai_stmt->get_result();
            $ai_row = $ai_result->fetch_assoc();
            $ai_recommendation = $ai_row ? trim($ai_row['recommendation']) : null;
            $requires_upskilling = $ai_row ? intval($ai_row['requires_upskilling']) : 0;
            $ai_stmt->close();
            
            // Add emojis back in PHP (they were removed from Python for Windows compatibility)
            if ($ai_recommendation) {
                $ai_recommendation = str_replace('[AI TRAINING]', '🎓', $ai_recommendation);
                $ai_recommendation = str_replace('[SUCCESS]', '✅', $ai_recommendation);
                $ai_recommendation = str_replace('[INFO]', '📚', $ai_recommendation);
            }
            
            // Debug (remove after testing)
            // error_log("Review ID: " . $comment['review_id'] . " | AI Found: " . ($ai_row ? 'YES' : 'NO'));
            ?>

            <div class="review-card" 
                 style="background:#fff; border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,0.1); padding:15px; margin-bottom:20px;">
                 
                <!-- 🔹 Header -->
                <div class="review-header" 
                     style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <div class="reviewer-name" style="font-weight:600; color:#2d3748;">
                        <?php echo htmlspecialchars($comment['full_name']); ?>
                    </div>
                    <div class="review-date" style="color:#718096; font-size:14px;">
                        <?php echo date("F d, Y", strtotime($comment['created_at'])); ?>
                    </div>
                </div>

                <!-- ⭐ Rating -->
                <div class="review-stars" style="margin-bottom:8px;">
                    <?php echo displayStars($comment['rating']); ?>
                </div>

                <!-- 💬 Comment -->
                <div class="review-comment" style="margin-bottom:10px; color:#2d3748; font-size:15px;">
                    <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                </div>

                <!-- 🗨️ Worker Feedback -->
                <?php if (!empty($comment['feedback'])): ?>
                    <div class="review-feedback" 
                         style="margin-top:8px; background:#f0fdf4; border:1px solid #bbf7d0; padding:8px 10px; border-radius:6px;">
                        <strong style="color:#166534;">Your Response:</strong> 
                        <span style="color:#15803d;">
                            <?php echo nl2br(htmlspecialchars($comment['feedback'])); ?>
                        </span>
                    </div>
                <?php endif; ?>

<!-- 🎯 Professional Development Recommendations -->
<?php if (!empty($ai_recommendation) && $requires_upskilling): ?>
                    <div class="upskilling-recommendations" 
                         style="margin-top:16px; background:#ffffff; 
                                padding:20px; border-radius:12px; border:1px solid #e5e7eb;
                                box-shadow:0 2px 8px rgba(0,0,0,0.06);">
                        <div style="display:flex; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:2px solid #fee2e2;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" style="margin-right:10px;">
                                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                            <strong style="color:#1f2937; font-size:16px; font-weight:600;">Areas for Improvement</strong>
                        </div>
                        <div style="color:#374151; font-size:14px; line-height:1.7; white-space:pre-wrap;">
                            <?php echo nl2br(htmlspecialchars($ai_recommendation)); ?>
                        </div>
                        <div style="margin-top:14px; padding-top:12px; border-top:1px solid #f3f4f6;">
                            <span style="color:#6b7280; font-size:12px; font-style:italic;">
                                💡 Tip: Focus on these areas to enhance your service quality
                            </span>
                        </div>
                    </div>
                <?php elseif (!empty($ai_recommendation)): ?>
                    <!-- Positive Performance Feedback -->
                    <div class="positive-feedback" 
                         style="margin-top:16px; background:#ffffff; 
                                padding:20px; border-radius:12px; border:1px solid #e5e7eb;
                                box-shadow:0 2px 8px rgba(0,0,0,0.06);">
                        <div style="display:flex; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:2px solid #dbeafe;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" style="margin-right:10px;">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <strong style="color:#1f2937; font-size:16px; font-weight:600;">Performance Highlights</strong>
                        </div>
                        <div style="color:#374151; font-size:14px; line-height:1.7; white-space:pre-wrap;">
                            <?php echo nl2br(htmlspecialchars($ai_recommendation)); ?>
                        </div>
                        <div style="margin-top:14px; padding-top:12px; border-top:1px solid #f3f4f6;">
                            <span style="color:#6b7280; font-size:12px; font-style:italic;">
                                ⭐ Keep up the excellent work!
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>

    <?php else: ?>
        <!-- 📋 No Reviews State -->
        <div class="no-reviews" 
             style="text-align:center; padding:50px 30px; border:2px dashed #e5e7eb; 
                    border-radius:12px; background:#fafbfc;">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5" style="margin:0 auto 20px;">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
            <h3 style="color:#374151; font-size:18px; font-weight:600; margin-bottom:8px;">No Reviews Yet</h3>
            <p style="color:#6b7280; font-size:14px; line-height:1.6; max-width:400px; margin:0 auto;">
                Your client reviews will appear here once you complete jobs.<br>
                Build your reputation by delivering quality service.
            </p>
        </div>
    <?php endif; ?>
</div>

<style>
/* Professional Smooth Animations */
.review-card {
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

.review-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12) !important;
}

.upskilling-recommendations,
.positive-feedback {
    animation: fadeInUp 0.4s ease-out;
    position: relative;
}

.upskilling-recommendations::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #dc2626 0%, #ef4444 100%);
    border-radius: 12px 0 0 12px;
}

.positive-feedback::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #2563eb 0%, #3b82f6 100%);
    border-radius: 12px 0 0 12px;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .upskilling-recommendations,
    .positive-feedback {
        padding: 16px !important;
    }
    
    .no-reviews {
        padding: 40px 20px !important;
    }
}

/* Smooth SVG Icon Animations */
.upskilling-recommendations svg,
.positive-feedback svg {
    animation: iconPulse 2s ease-in-out infinite;
}

@keyframes iconPulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.7;
    }
}
</style>
    <script>
        // Sidebar State Management Script
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const contentWrapper = document.getElementById('contentWrapper');
            
            // Create toggle button
            const sidebarToggle = document.createElement('button');
            sidebarToggle.className = 'sidebar-toggle';
            sidebarToggle.id = 'sidebarToggle';
            sidebarToggle.innerHTML = '<i class="fas fa-chevron-left"></i>';
            document.body.appendChild(sidebarToggle);
            
            // Function to apply sidebar state
            function applySidebarState(isCollapsed) {
                if (isCollapsed) {
                    sidebar.classList.add('collapsed');
                    sidebar.classList.remove('expanded');
                    contentWrapper.classList.add('expanded');
                    sidebarToggle.classList.add('collapsed');
                    sidebarToggle.classList.remove('expanded');
                } else {
                    sidebar.classList.remove('collapsed');
                    sidebar.classList.add('expanded');
                    contentWrapper.classList.remove('expanded');
                    sidebarToggle.classList.remove('collapsed');
                    sidebarToggle.classList.add('expanded');
                }
            }
            
            // Get saved state from localStorage
            const savedState = localStorage.getItem('sidebarCollapsed');
            const screenWidth = window.innerWidth;
            
            // Determine initial state
            let initialCollapsed;
            if (savedState !== null) {
                initialCollapsed = savedState === 'true';
            } else {
                initialCollapsed = screenWidth <= 992;
            }
            
            // Apply initial state
            applySidebarState(initialCollapsed);
            
            // Toggle sidebar on button click
            sidebarToggle.addEventListener('click', function() {
                const isCurrentlyCollapsed = sidebar.classList.contains('collapsed');
                const newState = !isCurrentlyCollapsed;
                
                applySidebarState(newState);
                localStorage.setItem('sidebarCollapsed', newState);
            });
            
            // Mobile overlay for closing sidebar
            if (window.innerWidth <= 576) {
                const overlay = document.createElement('div');
                overlay.className = 'sidebar-overlay';
                overlay.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none;';
                document.body.appendChild(overlay);
                
                const checkOverlay = function() {
                    if (sidebar.classList.contains('expanded') && window.innerWidth <= 576) {
                        overlay.style.display = 'block';
                    } else {
                        overlay.style.display = 'none';
                    }
                };
                
                sidebarToggle.addEventListener('click', checkOverlay);
                
                overlay.addEventListener('click', function() {
                    applySidebarState(true);
                    localStorage.setItem('sidebarCollapsed', 'true');
                    overlay.style.display = 'none';
                });
            }
            
            // Handle active nav link
            const currentLocation = location.href;
            const menuItems = document.querySelectorAll('.nav-link');
            menuItems.forEach(item => {
                if(item.href === currentLocation) {
                    item.classList.add('active');
                }
            });
        });
    </script>

    <style>
        /* Sidebar styles */
        :root {
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 70px;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --light: #f8fafc;
            --dark: #1e293b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f4f8;
            color: #333;
            line-height: 1.6;
        }

        .page-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--dark);
            color: var(--light);
            padding: 1.5rem 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
            z-index: 1000;
            left: 0;
            top: 0;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
        }

        .sidebar.expanded {
            width: var(--sidebar-width);
        }

        .sidebar.collapsed .sidebar-header h2, 
        .sidebar.collapsed .sidebar-header p, 
        .sidebar.collapsed .nav-link span {
            opacity: 0;
            visibility: hidden;
            width: 0;
            display: none;
        }

        .sidebar.expanded .sidebar-header h2, 
        .sidebar.expanded .sidebar-header p, 
        .sidebar.expanded .nav-link span {
            opacity: 1;
            visibility: visible;
            display: block;
        }

        .sidebar.collapsed .sidebar-header {
            padding: 1rem 0;
            text-align: center;
        }

        .sidebar.expanded .sidebar-header {
            padding: 0 1.5rem 1.5rem;
            text-align: left;
        }

        .sidebar.collapsed .nav-link {
            padding: 0.75rem 0;
            justify-content: center;
        }

        .sidebar.expanded .nav-link {
            padding: 0.75rem 1.5rem;
            justify-content: flex-start;
        }

        .sidebar.collapsed .nav-link i {
            margin-right: 0;
            font-size: 1.25rem;
        }

        .sidebar.expanded .nav-link i {
            margin-right: 0.75rem;
            font-size: 1.2rem;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Logo styling */
        .sidebar-logo {
            text-align: center;
            padding: 20px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-logo img {
            max-width: 120px;
            height: auto;
            display: block;
            margin: 0 auto;
            transition: all 0.3s ease;
        }
        
        .sidebar.collapsed .sidebar-logo img {
            max-width: 50px;
        }
        
        .sidebar.collapsed .sidebar-logo {
            padding: 15px 10px;
        }

        .sidebar-toggle {
            position: fixed;
            left: var(--sidebar-width);
            top: 20px;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            width: 24px;
            height: 36px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1001;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
        }

        .sidebar-toggle:hover {
            background-color: var(--primary-dark);
        }

        .sidebar-toggle.collapsed {
            left: var(--sidebar-collapsed-width);
        }

        .sidebar-toggle.expanded {
            left: var(--sidebar-width);
        }

        .sidebar-toggle i {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar-toggle.collapsed i {
            transform: rotate(180deg);
        }

        .sidebar-toggle.expanded i {
            transform: rotate(0deg);
        }

        .sidebar-header {
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--light);
            white-space: nowrap;
            transition: all 0.3s ease;
        }

        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.8;
            margin-top: 0.5rem;
            transition: all 0.3s ease;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: var(--light);
        }

        .nav-link.active {
            background-color: var(--primary);
            color: var(--light);
            border-radius: 0 4px 4px 0;
        }

        .nav-link i {
            margin-right: 0.75rem;
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .nav-link span {
            transition: all 0.3s ease;
        }

        /* Main Content Area */
        .content-wrapper {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            width: calc(100% - var(--sidebar-width));
        }

        .content-wrapper.expanded {
            margin-left: var(--sidebar-collapsed-width);
            width: calc(100% - var(--sidebar-collapsed-width));
        }

        .page-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 25px;
        }

        /* AI Recommendations Styling */
        .ai-recommendations-container {
            margin: 15px 0;
        }

        .profile-detail.ai-career-path {
            display: block;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border: 2px solid #e0e7ff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.08);
        }

        .profile-detail.ai-career-path > i {
            display: inline-block;
            color: #667eea;
            font-size: 24px;
            margin-bottom: 12px;
        }

        .ai-content-wrapper {
            width: 100%;
        }

        .ai-header {
            margin-bottom: 16px;
        }

        .ai-header .profile-label {
            display: block;
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 4px;
        }

        .ai-subtitle {
            font-size: 13px;
            color: #666;
            font-weight: normal;
            font-style: italic;
        }

        .ai-recommendations-list ul {
            list-style-type: none;
            padding-left: 0;
            margin: 0;
        }

        .recommendation-item {
            padding: 12px 16px;
            margin: 8px 0;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.08) 100%);
            border-left: 4px solid #667eea;
            border-radius: 8px;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .recommendation-item:hover {
            transform: translateX(5px);
            box-shadow: 0 3px 10px rgba(102, 126, 234, 0.15);
        }

        .recommendation-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            font-size: 13px;
            font-weight: bold;
            margin-right: 12px;
            flex-shrink: 0;
        }

        .recommendation-text {
            color: #333;
            font-size: 15px;
            font-weight: 600;
        }

        .ai-footer {
            margin-top: 16px;
            padding: 12px 16px;
            background: #f8f9fa;
            border-radius: 8px;
            color: #888;
            font-style: italic;
            font-size: 13px;
            border-left: 3px solid #667eea;
        }

        @media (max-width: 992px) {
            .content-wrapper {
                margin-left: var(--sidebar-collapsed-width);
                width: calc(100% - var(--sidebar-collapsed-width));
            }
        }

        @media (max-width: 576px) {
            .sidebar {
                transform: translateX(-100%);
                width: var(--sidebar-width);
            }
            
            .sidebar.collapsed {
                transform: translateX(-100%);
            }
            
            .sidebar.expanded {
                transform: translateX(0);
                width: var(--sidebar-width);
            }
            
            .sidebar-toggle {
                left: 0 !important;
            }
            
            .sidebar-toggle.collapsed {
                left: 0 !important;
            }
            
            .sidebar-toggle.expanded {
                left: var(--sidebar-width) !important;
            }
            
            .content-wrapper {
                margin-left: 0;
                width: 100%;
            }
            
            .content-wrapper.expanded {
                margin-left: 0;
                width: 100%;
            }

            .page-container {
                padding: 15px;
            }

            .sidebar-logo img {
                max-width: 100px;
            }

            .recommendation-item {
                flex-direction: row;
                padding: 10px 12px;
            }

            .recommendation-number {
                width: 24px;
                height: 24px;
                font-size: 11px;
            }

            .recommendation-text {
                font-size: 14px;
            }
        }
    </style>
</body>
</html>

<?php $conn->close(); ?>
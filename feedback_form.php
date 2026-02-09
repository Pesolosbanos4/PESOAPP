<?php
session_start();
include('db.php');

if (!isset($_SESSION['client_username'])) {
    header("Location: login_client.php");
    exit();
}

$client_username = htmlspecialchars($_SESSION['client_username']);
$worker_name = isset($_GET['worker_name']) ? htmlspecialchars($_GET['worker_name']) : '';
$hire_id = isset($_GET['hire_id']) ? intval($_GET['hire_id']) : 0;

// Get client ID
$sql = "SELECT id FROM clients WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $client_username);
$stmt->execute();
$result = $stmt->get_result();
$client = $result->fetch_assoc();
$client_id = $client['id'];

// Get worker ID from name
$worker_sql = "SELECT id FROM workers WHERE first_name = ?";
$worker_stmt = $conn->prepare($worker_sql);
$worker_stmt->bind_param("s", $worker_name);
$worker_stmt->execute();
$worker_result = $worker_stmt->get_result();
$worker_data = $worker_result->fetch_assoc();
$worker_id = $worker_data['id'] ?? 0;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating']);
    $review_text = htmlspecialchars($_POST['review_text']);
    $report_issue = isset($_POST['report_issue']) ? 1 : 0;
    $report_type = isset($_POST['report_type']) ? $_POST['report_type'] : '';
    $report_description = isset($_POST['report_description']) ? htmlspecialchars($_POST['report_description']) : '';

    // Validate rating
    if ($rating < 1 || $rating > 5) {
        echo "<script>alert('Invalid rating. Please select 1-5 stars.'); window.location='feedback_form.php?worker_name=$worker_name&hire_id=$hire_id';</script>";
        exit();
    }

    // Insert review
    $insert_review = "INSERT INTO worker_reviews (worker_id, client_id, hire_id, rating, review_text) VALUES (?, ?, ?, ?, ?)";
    $review_stmt = $conn->prepare($insert_review);
    $review_stmt->bind_param("iiiis", $worker_id, $client_id, $hire_id, $rating, $review_text);
    $review_stmt->execute();

    // Update worker's completed jobs count and average rating
    $update_worker = "
        UPDATE workers 
        SET completed_jobs = completed_jobs + 1,
            total_rating = (
                SELECT AVG(rating) 
                FROM worker_reviews 
                WHERE worker_id = ?
            )
        WHERE id = ?";
    $update_stmt = $conn->prepare($update_worker);
    $update_stmt->bind_param("ii", $worker_id, $worker_id);
    $update_stmt->execute();

    // Handle report if checkbox was checked
    if ($report_issue && !empty($report_type)) {
        $insert_report = "INSERT INTO worker_reports (worker_id, client_id, hire_id, report_type, description) VALUES (?, ?, ?, ?, ?)";
        $report_stmt = $conn->prepare($insert_report);
        $report_stmt->bind_param("iiiss", $worker_id, $client_id, $hire_id, $report_type, $report_description);
        $report_stmt->execute();

        // Auto-issue strike for serious issues
        if (in_array($report_type, ['No Show', 'Scam']) || $rating <= 2) {
            // Check current strike count
            $strike_check = "SELECT strike_count FROM workers WHERE id = ?";
            $strike_stmt = $conn->prepare($strike_check);
            $strike_stmt->bind_param("i", $worker_id);
            $strike_stmt->execute();
            $strike_result = $strike_stmt->get_result();
            $strike_data = $strike_result->fetch_assoc();
            $current_strikes = $strike_data['strike_count'];
            $new_strike_count = $current_strikes + 1;

            // Insert strike record
            $strike_reason = "Report: $report_type - Rating: $rating stars";
            $insert_strike = "INSERT INTO worker_strikes (worker_id, reason, strike_number, hire_id, issued_by_client) VALUES (?, ?, ?, ?, ?)";
            $strike_insert_stmt = $conn->prepare($insert_strike);
            $strike_insert_stmt->bind_param("isiii", $worker_id, $strike_reason, $new_strike_count, $hire_id, $client_id);
            $strike_insert_stmt->execute();

            // Update worker strike count and suspension status
            if ($new_strike_count >= 3) {
                // Permanent ban
                $update_strikes = "UPDATE workers SET strike_count = ?, is_suspended = 1, suspension_until = NULL WHERE id = ?";
            } elseif ($new_strike_count == 2) {
                // 30-day suspension
                $update_strikes = "UPDATE workers SET strike_count = ?, is_suspended = 1, suspension_until = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE id = ?";
            } else {
                // 7-day suspension
                $update_strikes = "UPDATE workers SET strike_count = ?, is_suspended = 1, suspension_until = DATE_ADD(NOW(), INTERVAL 7 DAY) WHERE id = ?";
            }
            
            $update_strike_stmt = $conn->prepare($update_strikes);
            $update_strike_stmt->bind_param("ii", $new_strike_count, $worker_id);
            $update_strike_stmt->execute();

            // Notify worker
            $notify_message = "You have received strike #$new_strike_count. Reason: $strike_reason";
            $notify_sql = "INSERT INTO notifications (worker_id, message, created_at) VALUES (?, ?, NOW())";
            $notify_stmt = $conn->prepare($notify_sql);
            $notify_stmt->bind_param("is", $worker_id, $notify_message);
            $notify_stmt->execute();
        }
    }

    echo "<script>alert('Thank you for your feedback!'); window.location='client_home.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Feedback</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: white;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .feedback-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .worker-name {
            color: #667eea;
            font-size: 20px;
            margin-bottom: 30px;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .star-rating {
            display: flex;
            gap: 10px;
            font-size: 40px;
            margin-top: 10px;
        }
        
        .star {
            cursor: pointer;
            color: #ddd;
            transition: color 0.2s;
        }
        
        .star:hover,
        .star.active {
            color: #ffc107;
        }
        
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            resize: vertical;
            min-height: 100px;
        }
        
        textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .report-section {
            display: none;
            background: #fff3cd;
            padding: 20px;
            border-radius: 10px;
            margin-top: 15px;
            border: 2px solid #ffc107;
        }
        
        .report-section.active {
            display: block;
        }
        
        select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        button {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        input[type="hidden"] {
            display: none;
        }
        
        .required {
            color: red;
        }
    </style>
</head>
<body>
    <div class="feedback-container">
        <h1>Leave Feedback</h1>
        <div class="worker-name">For: <?php echo $worker_name; ?></div>
        
        <form method="POST" id="feedbackForm">
            <div class="form-group">
                <label>Rating <span class="required">*</span></label>
                <div class="star-rating" id="starRating">
                    <span class="star" data-rating="1">★</span>
                    <span class="star" data-rating="2">★</span>
                    <span class="star" data-rating="3">★</span>
                    <span class="star" data-rating="4">★</span>
                    <span class="star" data-rating="5">★</span>
                </div>
                <input type="hidden" name="rating" id="ratingInput" value="0" required>
            </div>
            
            <div class="form-group">
                <label for="review_text">Your Review</label>
                <textarea name="review_text" id="review_text" placeholder="Share your experience with this worker..." required></textarea>
            </div>
            
            <div class="checkbox-group">
                <input type="checkbox" id="report_issue" name="report_issue">
                <label for="report_issue" style="margin: 0;">Report an issue with this worker</label>
            </div>
            
            <div class="report-section" id="reportSection">
                <div class="form-group">
                    <label for="report_type">Issue Type <span class="required">*</span></label>
                    <select name="report_type" id="report_type">
                        <option value="">-- Select Issue --</option>
                        <option value="No Show">Worker didn't show up</option>
                        <option value="Poor Quality">Poor quality work</option>
                        <option value="Scam">Scam / Fraudulent behavior</option>
                        <option value="Rude Behavior">Rude or unprofessional</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="report_description">Describe the issue</label>
                    <textarea name="report_description" id="report_description" placeholder="Please provide details about the issue..."></textarea>
                </div>
            </div>
            
            <div class="btn-group">
                <button type="button" class="btn-secondary" onclick="window.location='client_home.php'">Cancel</button>
                <button type="submit" class="btn-primary">Submit Feedback</button>
            </div>
        </form>
    </div>
    
    <script>
        // Star rating functionality
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('ratingInput');
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.getAttribute('data-rating');
                ratingInput.value = rating;
                
                stars.forEach(s => {
                    if (s.getAttribute('data-rating') <= rating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
            
            star.addEventListener('mouseenter', function() {
                const rating = this.getAttribute('data-rating');
                stars.forEach(s => {
                    if (s.getAttribute('data-rating') <= rating) {
                        s.style.color = '#ffc107';
                    } else {
                        s.style.color = '#ddd';
                    }
                });
            });
        });
        
        document.querySelector('.star-rating').addEventListener('mouseleave', function() {
            const currentRating = ratingInput.value;
            stars.forEach(s => {
                if (s.getAttribute('data-rating') <= currentRating) {
                    s.style.color = '#ffc107';
                } else {
                    s.style.color = '#ddd';
                }
            });
        });
        
        // Report section toggle
        document.getElementById('report_issue').addEventListener('change', function() {
            const reportSection = document.getElementById('reportSection');
            if (this.checked) {
                reportSection.classList.add('active');
                document.getElementById('report_type').required = true;
            } else {
                reportSection.classList.remove('active');
                document.getElementById('report_type').required = false;
            }
        });
        
        // Form validation
        document.getElementById('feedbackForm').addEventListener('submit', function(e) {
            const rating = ratingInput.value;
            if (rating == 0) {
                e.preventDefault();
                alert('Please select a rating before submitting.');
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
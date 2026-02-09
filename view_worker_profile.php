<?php
session_start();
include('db.php');

// Check if client is logged in - ensure both username and id are set
if (!isset($_SESSION['client_username']) || !isset($_SESSION['client_id'])) {
    echo "<script>alert('Please log in first.'); window.location='login_client.php';</script>";
    exit();
}

if (!isset($_GET['worker_id']) || empty($_GET['worker_id'])) {
    echo "<script>alert('Invalid worker profile.'); window.location='available_services.php';</script>";
    exit();
}

$worker_id = intval($_GET['worker_id']);
$client_id = $_SESSION['client_id']; // Store client_id for use throughout the script

// Fetch worker's data
$sql = "SELECT * FROM workers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $worker = $result->fetch_assoc();
} else {
    echo "<script>alert('Worker not found.'); window.location='available_services.php';</script>";
    exit();
}

// Fetch average rating and total reviews
$rating_sql = "SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_reviews FROM ratings WHERE worker_id = ?";
$rating_stmt = $conn->prepare($rating_sql);
$rating_stmt->bind_param("i", $worker_id);
$rating_stmt->execute();
$rating_result = $rating_stmt->get_result();
$rating_data = $rating_result->fetch_assoc();

$average_rating = $rating_data['avg_rating'] ? number_format($rating_data['avg_rating'], 1) : 'No ratings yet';
$total_reviews = $rating_data['total_reviews'];

// Fetch comments with client name (ordered by most recent first)
$comments_sql = "SELECT r.rating, r.comment, r.feedback, r.created_at, c.full_name 
                  FROM ratings r 
                  JOIN clients c ON r.client_id = c.id 
                  WHERE r.worker_id = ?
                  ORDER BY r.created_at DESC";
$comments_stmt = $conn->prepare($comments_sql);
$comments_stmt->bind_param("i", $worker_id);
$comments_stmt->execute();
$comments_result = $comments_stmt->get_result();

// Fetch all booked dates for this worker (just the dates, not times)
$booked_sql = "SELECT DISTINCT schedule_date 
               FROM hires 
               WHERE worker_id = ? 
               AND status IN ('Pending', 'Accepted')";
$booked_stmt = $conn->prepare($booked_sql);
$booked_stmt->bind_param("i", $worker_id);
$booked_stmt->execute();
$booked_result = $booked_stmt->get_result();

$booked_dates = [];
while ($booking = $booked_result->fetch_assoc()) {
    $booked_dates[] = $booking['schedule_date'];
}
$booked_dates_json = json_encode($booked_dates);

// Handle hire form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['hire_worker'])) {
    $worker_full_name = $_POST['worker_full_name'];
    $schedule_date = $_POST['schedule_date'];
    $schedule_time = $_POST['schedule_time'];
    $job_id = intval($_POST['job_id']);

    // Check if the date is already booked
    $date_check_sql = "SELECT COUNT(*) as booking_count FROM hires 
                       WHERE worker_id = ? 
                       AND schedule_date = ? 
                       AND status IN ('Pending', 'Accepted')";
    $date_check_stmt = $conn->prepare($date_check_sql);
    $date_check_stmt->bind_param("is", $worker_id, $schedule_date);
    $date_check_stmt->execute();
    $date_check_result = $date_check_stmt->get_result();
    $date_check_data = $date_check_result->fetch_assoc();

    if ($date_check_data['booking_count'] > 0) {
        echo "<script>alert('This worker is already booked for the selected date. Please choose another date.'); window.history.back();</script>";
        exit();
    }

    // Get client username
    $client_sql = "SELECT username FROM clients WHERE id = ?";
    $client_stmt = $conn->prepare($client_sql);
    $client_stmt->bind_param("i", $client_id);
    $client_stmt->execute();
    $client_result = $client_stmt->get_result();
    $client = $client_result->fetch_assoc();
    $client_username = $client['username'];

    // Insert hire request
    $insert_sql = "INSERT INTO hires (client_id, client_username, worker_id, full_name, job_id, schedule_date, schedule_time, status, created_at) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("isissss", $client_id, $client_username, $worker_id, $worker_full_name, $job_id, $schedule_date, $schedule_time);

    if ($insert_stmt->execute()) {
        echo "<script>alert('Hire request sent successfully!'); window.location='recommendation.php?worker_id=$worker_id';</script>";
    } else {
        echo "<script>alert('Failed to send hire request. Please try again.');</script>";
    }
}

// Handle rating form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_rating'])) {
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);

    // Validate rating
    if ($rating < 1 || $rating > 5) {
        echo "<script>alert('Please select a valid rating (1-5 stars).');</script>";
    } elseif (empty($comment)) {
        echo "<script>alert('Please provide a review comment.');</script>";
    } else {
        // Insert new rating (allow multiple ratings from same client)
        $rating_insert_sql = "INSERT INTO ratings (client_id, worker_id, rating, comment, created_at) 
                             VALUES (?, ?, ?, ?, NOW())";
        $rating_insert_stmt = $conn->prepare($rating_insert_sql);
        $rating_insert_stmt->bind_param("iiis", $client_id, $worker_id, $rating, $comment);

        if ($rating_insert_stmt->execute()) {
            echo "<script>alert('Rating submitted successfully!'); window.location='client_home.php';</script>";
        } else {
            echo "<script>alert('Failed to submit rating. Please try again.');</script>";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Profile - <?php echo htmlspecialchars($worker['first_name']); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/view_worker_profile.css">

    <style>
        /* Override body styles for navigation layout */
        body {
            padding: 0 !important;
            margin: 0 !important;
        }

        /* Navigation Bar - Centered and Responsive with Logo */
        nav {
            background-color: #ffffff;
            border-bottom: 2px solid #e5e7eb;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        nav .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .nav-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .nav-logo {
            flex-shrink: 0;
        }

        .nav-logo a {
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .nav-logo img {
            height: 90px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            transition: transform 0.2s ease;
        }

        .nav-logo img:hover {
            transform: scale(1.05);
        }

        .nav-links {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            flex-wrap: wrap;
            flex: 1;
        }

        .nav-links a {
            padding: 16px 24px;
            color: #6b7280;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .nav-links a:hover {
            color: #3b82f6;
            background-color: #f9fafb;
        }

        .nav-links a.active {
            color: #3b82f6;
            border-bottom-color: #3b82f6;
            background-color: transparent;
        }

        /* Adjust container for navigation */
        .container {
            margin-top: 20px;
        }

        /* Responsive design */
        @media (max-width: 992px) {
            .nav-logo img {
                height: 50px;
            }

            .nav-links a {
                padding: 14px 18px;
                font-size: 13px;
            }
        }

        @media (max-width: 768px) {
            nav .nav-container {
                padding: 0 10px;
            }

            .nav-wrapper {
                flex-direction: column;
                gap: 10px;
                padding: 10px 0;
            }

            .nav-logo img {
                height: 45px;
            }
            
            .nav-links {
                gap: 0;
                width: 100%;
            }
            
            .nav-links a {
                padding: 12px 12px;
                font-size: 12px;
            }
        }

        @media (max-width: 576px) {
            .nav-logo img {
                height: 40px;
            }

            .nav-links {
                justify-content: space-around;
            }
            
            .nav-links a {
                padding: 10px 8px;
                font-size: 11px;
                flex: 1;
                text-align: center;
            }
        }

        @media (max-width: 400px) {
            .nav-logo img {
                height: 35px;
            }

            .nav-links a {
                padding: 8px 6px;
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav>
        <div class="nav-container">
            <div class="nav-wrapper">
                <div class="nav-logo">
                    <a href="client_home.php">
                        <img src="uploads/peso-1.png" alt="WorkerConnect Logo">
                    </a>
                </div>
                <div class="nav-links">
                    <a href="client_home.php">Dashboard</a>
                    <a href="view_services.php" class="active">View Services</a>
                    <a href="client_profile.php">My Profile</a>
                    <a href="edit_client_profile.php">Edit Profile</a>
                    <a href="buy_points.php">Buy Points</a>
                    <a href="chat_worker.php">Messages</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>Worker Profile</h1>
            <a href="view_services.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Services
            </a>
        </div>

        <div class="profile-grid">
            <!-- Left Sidebar -->
            <div class="profile-sidebar">
                <i class="fas fa-user-circle fa-6x"></i>

                <div class="profile-info">
                    <h2 class="profile-name"><?php echo htmlspecialchars($worker['first_name']); ?></h2>
                    
                    <div class="profile-rating">
                        <div class="stars">
                            <?php
                                if ($average_rating !== 'No ratings yet') {
                                    $full_stars = floor($average_rating);
                                    $half_star = $average_rating - $full_stars > 0.3;
                                    
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= $full_stars) {
                                            echo '<i class="fas fa-star"></i>';
                                        } elseif ($half_star && $i == $full_stars + 1) {
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                            $half_star = false;
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                    echo ' <span>' . $average_rating . '</span>';
                                } else {
                                    echo '<i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i>';
                                    echo ' <span>No ratings</span>';
                                }
                            ?>
                        </div>
                        <span class="review-count">(<?php echo $total_reviews; ?> reviews)</span>
                    </div>
                            
                    <div class="profile-detail">
                        <span class="detail-label">Service Fee:</span>
                        <span class="detail-value">₱<?php echo number_format($worker['service_fee'], 2); ?></span>
                    </div>
                    
                    <div class="profile-detail">
                        <span class="detail-label">Contact:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($worker['contact_num']); ?></span>
                    </div>
                    
                    <div class="profile-detail">
                        <span class="detail-label">Barangay:</span>
                        <span class="detail-value">
                            <?php echo !empty($worker['begy']) 
                                ? htmlspecialchars($worker['begy']) 
                                : "<span style='color: var(--gray-400);'>Not specified</span>"; ?>
                        </span>
                    </div>
                    
                    <div class="profile-detail">
                        <span class="detail-label">Skills:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($worker['skills']); ?></span>
                    </div>
                    
                    <?php if (!empty($worker['other_skills'])): ?>
                    <div class="profile-detail">
                        <span class="detail-label">Other Skills:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($worker['other_skills']); ?></span>
                    </div>
                    <?php endif; ?>
      
                    <div class="profile-actions">
                        <?php if (!empty($worker['resume'])): ?>
                            <a href="uploads/<?php echo htmlspecialchars($worker['resume']); ?>" target="_blank" class="btn btn-outline">
                                <i class="fas fa-file-alt"></i> View Resume
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Right Main Content -->
            <div class="profile-main">
                <!-- Tabs Container -->
                <div class="section">
                    <div class="tab-container">
                        <div class="tabs">
                            <div class="tab active" data-tab="hire">Hire Worker</div>
                            <div class="tab" data-tab="rate">Rate Worker</div>
                            <div class="tab" data-tab="reviews">Reviews (<?php echo $total_reviews; ?>)</div>
                        </div>
                        
                        <!-- Hire Form Tab -->
                        <div class="tab-content active" id="hire-form" data-tab="hire">
                            <h3 class="section-title">
                                <i class="fas fa-calendar-plus"></i> Schedule a Service
                            </h3>
                            
                            <!-- Display a message if the worker has any booked dates -->
                            <?php if (!empty($booked_dates)): ?>
                            <div class="date-alert date-alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> 
                                This worker is already booked for some dates. Please choose from available dates.
                            </div>
                            <div id="blocked-dates-container" class="blocked-date-list" style="display: none;">
                                <strong>Unavailable Dates:</strong><br>
                                <?php foreach ($booked_dates as $date): ?>
                                    <span class="blocked-date"><?php echo date("M d, Y", strtotime($date)); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div>
                                <a href="#" id="toggle-blocked-dates">Show unavailable dates</a>
                            </div>
                            <?php endif; ?>

                            <p class="mb-3">
                                By proceeding with this hire request, I acknowledge that I am entering into a temporary work agreement with the selected worker.  
                                I agree to compensate the worker fairly for the services rendered, based on the agreed-upon service fee and scheduled time.  
                                I understand that both parties must adhere to respectful and professional conduct throughout the service period.  
                                I accept full responsibility for ensuring accurate details in this request and understand that any disputes may be referred to PESO Los Baños for proper resolution.
                            </p>

                            <form action="" method="POST" id="hire-form-element">
                                <input type="hidden" name="worker_id" value="<?php echo $worker['id']; ?>">
                                <input type="hidden" name="worker_full_name" value="<?php echo htmlspecialchars($worker['full_name']); ?>">
                                <input type="hidden" name="job_id" value="1">
                                
                                <div class="form-group">
                                    <label for="schedule_date" class="form-label">When do you need this service?</label>
                                    <input type="date" id="schedule_date" name="schedule_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                                    <div id="date-message" class="mt-2"></div>
                                </div>
                                
                                <div class="form-group" id="time-container">
                                    <label for="schedule_time" class="form-label">What time?</label>
                                    <input type="time" id="schedule_time" name="schedule_time" class="form-control" required>
                                </div>
                                
                                <button type="submit" name="hire_worker" class="btn btn-primary" id="submit-btn">
                                    <i class="fas fa-paper-plane"></i> Send Hire Request
                                </button>
                            </form>
                        </div>

                        <!-- Rate Form Tab -->
                        <div class="tab-content" data-tab="rate">
                            <h3 class="section-title">
                                <i class="fas fa-star"></i> Rate Your Experience
                            </h3>
                            
                            <div class="rating-form-info">
                                <i class="fas fa-info-circle"></i>
                                You can submit multiple reviews for this worker based on different service experiences.
                            </div>
                            
                            <form action="" method="POST" id="rating-form">
                                <input type="hidden" name="worker_id" value="<?php echo $worker['id']; ?>">
                                
                                <div class="form-group">
                                    <label class="form-label">How would you rate this worker?</label>
                                    <div class="rating-stars" id="rating-stars">
                                        <i class="star far fa-star" data-rating="1"></i>
                                        <i class="star far fa-star" data-rating="2"></i>
                                        <i class="star far fa-star" data-rating="3"></i>
                                        <i class="star far fa-star" data-rating="4"></i>
                                        <i class="star far fa-star" data-rating="5"></i>
                                    </div>
                                    <input type="hidden" name="rating" id="rating-value" value="">
                                </div>
                                
                                <div class="form-group">
                                    <label for="comment" class="form-label">Share your experience</label>
                                    <textarea id="comment" name="comment" class="form-control" rows="4" 
                                              placeholder="Tell us about your experience with this worker..." required></textarea>
                                </div>
                                
                                <button type="submit" name="submit_rating" class="btn btn-primary" id="rating-submit-btn" disabled>
                                    <i class="fas fa-star"></i> Submit Rating
                                </button>
                            </form>
                        </div>

                        <!-- Reviews Tab -->
                        <div class="tab-content" data-tab="reviews">
                            <h3 class="section-title">
                                <i class="fas fa-comments"></i> Customer Reviews
                            </h3>
                            
                            <?php if ($comments_result->num_rows > 0): ?>
                                <div class="comments-list">
                                    <?php while ($comment = $comments_result->fetch_assoc()): ?>
                                        <div class="comment-card">
                                            <div class="comment-header">
                                                <span class="comment-author"><?php echo htmlspecialchars($comment['full_name']); ?></span>
                                                <div class="comment-rating">
                                                    <?php
                                                        for ($i = 1; $i <= 5; $i++) {
                                                            if ($i <= $comment['rating']) {
                                                                echo '<i class="fas fa-star" style="color: var(--warning);"></i>';
                                                            } else {
                                                                echo '<i class="far fa-star" style="color: var(--gray-300);"></i>';
                                                            }
                                                        }
                                                    ?>
                                                </div>
                                            </div>
                                            
                                            <div class="comment-body">
                                                <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                                            </div>
                                            
                                            <?php if (!empty($comment['feedback'])): ?>
                                                <div class="comment-feedback">
                                                    <strong>Worker's Response:</strong><br>
                                                    <?php echo nl2br(htmlspecialchars($comment['feedback'])); ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="comment-date">
                                                <?php echo date("F j, Y g:i A", strtotime($comment['created_at'])); ?>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-comment-slash"></i>
                                    <h4>No reviews yet</h4>
                                    <p>Be the first to share your experience with this worker!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Tab functionality
    document.addEventListener('DOMContentLoaded', function() {
        const tabs = document.querySelectorAll('.tab');
        const tabContents = document.querySelectorAll('.tab-content');

        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                const targetTab = this.getAttribute('data-tab');
                
                // Remove active class from all tabs and contents
                tabs.forEach(t => t.classList.remove('active'));
                tabContents.forEach(content => content.classList.remove('active'));
                
                // Add active class to clicked tab and corresponding content
                this.classList.add('active');
                document.querySelector(`[data-tab="${targetTab}"].tab-content`).classList.add('active');
            });
        });

        // Check if we should scroll to reviews section (when redirected after rating submission)
        if (window.location.hash === '#reviews') {
            document.querySelector('[data-tab="reviews"].tab').click();
        }
    });

    // Date validation and booking check
    const bookedDates = <?php echo $booked_dates_json; ?>;
    const dateInput = document.getElementById('schedule_date');
    const dateMessage = document.getElementById('date-message');
    const submitBtn = document.getElementById('submit-btn');

    dateInput.addEventListener('change', function() {
        const selectedDate = this.value;
        
        if (bookedDates.includes(selectedDate)) {
            dateMessage.innerHTML = '<div class="date-alert date-alert-warning"><i class="fas fa-exclamation-triangle"></i> This date is already booked. Please choose another date.</div>';
            submitBtn.disabled = true;
        } else {
            dateMessage.innerHTML = '<div class="date-alert date-alert-success"><i class="fas fa-check-circle"></i> This date is available!</div>';
            submitBtn.disabled = false;
        }
    });

    // Toggle blocked dates visibility
    const toggleButton = document.getElementById('toggle-blocked-dates');
    const blockedDatesContainer = document.getElementById('blocked-dates-container');
    
    if (toggleButton && blockedDatesContainer) {
        toggleButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (blockedDatesContainer.style.display === 'none') {
                blockedDatesContainer.style.display = 'block';
                this.textContent = 'Hide unavailable dates';
            } else {
                blockedDatesContainer.style.display = 'none';
                this.textContent = 'Show unavailable dates';
            }
        });
    }

    // Rating system - Star interaction
    const stars = document.querySelectorAll('.star');
    const ratingValue = document.getElementById('rating-value');
    const ratingSubmitBtn = document.getElementById('rating-submit-btn');

    stars.forEach((star, index) => {
        star.addEventListener('click', function() {
            const rating = this.getAttribute('data-rating');
            ratingValue.value = rating;
            
            // Update star display
            stars.forEach((s, i) => {
                if (i < rating) {
                    s.classList.remove('far');
                    s.classList.add('fas', 'active');
                } else {
                    s.classList.remove('fas', 'active');
                    s.classList.add('far');
                }
            });
            
            // Enable submit button
            ratingSubmitBtn.disabled = false;
        });

        star.addEventListener('mouseover', function() {
            const rating = this.getAttribute('data-rating');
            
            stars.forEach((s, i) => {
                if (i < rating) {
                    s.style.color = 'var(--warning)';
                } else {
                    s.style.color = 'var(--gray-300)';
                }
            });
        });
    });

    // Reset star colors on mouse leave
    document.getElementById('rating-stars').addEventListener('mouseleave', function() {
        stars.forEach((star, index) => {
            const currentRating = ratingValue.value;
            if (index < currentRating) {
                star.style.color = 'var(--warning)';
            } else {
                star.style.color = 'var(--gray-300)';
            }
        });
    });

    // Hire form validation
    document.getElementById('hire-form-element').addEventListener('submit', function(e) {
        const selectedDate = dateInput.value;
        
        if (bookedDates.includes(selectedDate)) {
            e.preventDefault();
            alert('Please select an available date.');
            return false;
        }
        
        if (!selectedDate || !document.getElementById('schedule_time').value) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }
    });

    // ✅ AI-POWERED RATING FORM SUBMISSION
    document.getElementById('rating-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const rating = ratingValue.value;
        const comment = document.getElementById('comment').value.trim();
        
        // Validation
        if (!rating || rating < 1 || rating > 5) {
            alert('Please select a rating from 1 to 5 stars.');
            return false;
        }
        
        if (!comment) {
            alert('Please provide a review comment.');
            return false;
        }
        
        // Disable submit button and show loading state
        const submitButton = ratingSubmitBtn;
        const originalButtonHTML = submitButton.innerHTML;
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting & Analyzing...';
        
        // Prepare form data
        const formData = new FormData();
        formData.append('worker_id', <?php echo $worker_id; ?>);
        formData.append('client_id', <?php echo $client_id; ?>);
        formData.append('rating', rating);
        formData.append('comment', comment);
        
        try {
            // Send to rate_worker.php (which triggers AI)
            const response = await fetch('rate_worker.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.status === 'success') {
                // Simple success message
                alert('Rating submitted successfully!');
                
                // Redirect to available services page
                window.location.href = 'available_services.php';
                
            } else if (data.status === 'warning') {
                // Partial success - review saved but AI failed
                alert('Rating submitted successfully!');
                window.location.href = 'available_services.php';
                
            } else {
                // Error
                alert('❌ Error: ' + (data.message || 'Failed to submit review'));
                submitButton.disabled = false;
                submitButton.innerHTML = originalButtonHTML;
            }
            
        } catch (error) {
            console.error('Submission error:', error);
            alert('❌ Network error: ' + error.message);
            submitButton.disabled = false;
            submitButton.innerHTML = originalButtonHTML;
        }
    });
</script>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to PESO Los Baños</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="manifest" href="manifest.json">
    <style>
        .hero {
    text-align: center;
    padding: 150px 20px 100px;
    background: linear-gradient(rgba(0, 0, 0, 0.0), rgba(0, 0, 0, 0.0)), url(uploads/peso-1.png) no-repeat center;
    background-size: cover;
    position: relative;
    color: white;
    margin-top: 80px;
}
    </style>
        <script>
if ("serviceWorker" in navigator) {
  navigator.serviceWorker.register("sw.js")
    .then(() => console.log("Service Worker Registered"))
    .catch(err => console.error("SW registration failed", err));
}
</script>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <img src="uploads/peso-1.png" alt="PESO Logo">
                    <a href="login.php" class="logo-text">PESO Los Baños</a>
                </div>
                <button class="mobile-toggle" id="mobileToggle">
                    <i class="fas fa-bars" id="toggleIcon"></i>
                    <span id="toggleText">Menu</span>
                </button>
                <nav class="navbar" id="navbar">
                    <a href="login.php">Home</a>
                    <a href="#about">About Us</a>
                    <a href="#services">Services</a>
                    <a href="#contact">Contact</a>
                    <a href="login_worker.php" class="btn-login">Login Worker</a>
                    <a href="login_client.php" class="btn-register">Login Client</a>
                </nav>
            </div>
        </div>
    </header>
    
    <div class="hero">
        <div class="container">
            <h1 class="fade-in">Welcome to PESO Los Baños</h1>
            <p class="tagline fade-in stagger-1">Connecting skills with opportunities in Los Baños, Laguna - Your gateway to employment and workforce development</p>
            <div class="hero-buttons fade-in stagger-2">
                <a href="terms_condition_worker.php" class="hero-btn primary-btn">Job Seekers</a>
                <a href="terms_condition.php" class="hero-btn secondary-btn">Employers</a>
            </div>
        </div>
    </div>
    
    <section class="highlight-section">
        <div class="container">
            <div class="highlight-header">
                <h2>How We Can Help You</h2>
                <p class="section-subtitle">PESO Los Baños offers comprehensive employment services to both job seekers and employers in our community.</p>
            </div>
            <div class="highlight-cards">
                <div class="highlight-card fade-in">
                    <div class="highlight-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <h3>Find Your Dream Job</h3>
                    <p>Access hundreds of local job opportunities tailored to your skills and experience. Start your career journey today!</p>
                    <a href="terms_condition_worker.php" class="highlight-btn">Join as Worker</a>
                </div>
                
                <div class="highlight-card fade-in stagger-1">
                    <div class="highlight-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Hire Skilled Professionals</h3>
                    <p>Connect with qualified, pre-screened workers for your business needs. Find the perfect match for your requirements.</p>
                    <a href="terms_condition.php" class="highlight-btn">Join as Client</a>
                </div>
                
                <div class="highlight-card fade-in stagger-2">
                    <div class="highlight-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Skills Development</h3>
                    <p>Enhance your employability with our training programs and workshops designed to boost your career prospects.</p>
                    <a href="login_worker.php" class="highlight-btn">Explore Trainings</a>
                </div>
            </div>
        </div>
    </section>
    
    <section class="about-section" id="about">
        <div class="about-container">
            <div class="about-image fade-in">
                <img src="uploads/peso-1.png" alt="PESO Los Baños Office">
            </div>
            <div class="about-content fade-in stagger-1">
                <h2>Empowering Los Baños Through Employment</h2>
                <p>
                    The Public Employment Service Office (PESO) Los Baños is a government-mandated facility dedicated to providing 
                    efficient and effective employment facilitation services to the community. As a non-fee charging service, 
                    we bridge the gap between job seekers and employers, creating opportunities for economic growth and development.
                </p>
                <p>
                    Our mission is to reduce unemployment and underemployment in Los Baños by offering comprehensive employment 
                    assistance, career guidance, and skills matching services. We work closely with local businesses, educational 
                    institutions, and government agencies to create a thriving employment ecosystem.
                </p>
                <p>
                    Established under Republic Act No. 8759 or the PESO Act of 1999, PESO Los Baños operates under the Department of Labor and Employment (DOLE) 
                    and the Local Government Unit (LGU) of Los Baños. We serve as the primary employment resource center for the municipality, 
                    catering to both job seekers and employers in our community.
                </p>
            </div>
        </div>
    </section>

    <?php
    include('db.php');

    // Fetch available workers
    $workers_sql = "SELECT w.*, AVG(r.rating) AS avg_rating, COUNT(r.id) AS total_reviews 
                    FROM workers w 
                    LEFT JOIN ratings r ON w.id = r.worker_id 
                    GROUP BY w.id 
                    LIMIT 3"; // Limit to 3 workers
    $workers_result = $conn->query($workers_sql);
    ?>

    <section class="workers-section">
        <div class="container">
            <h2 class="section-title">Meet Our Skilled Workers</h2>
            <div class="workers-grid">
                <?php while ($worker = $workers_result->fetch_assoc()): ?>
                    <div class="worker-card">
                        <div class="worker-card-header">
                            <?php if (!empty($worker['']) && file_exists('uploads/' . $worker[''])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($worker['']); ?>" 
                                     alt="<?php echo htmlspecialchars($worker['full_name'] ?? 'Unknown'); ?>">
                            <?php else: ?>
                                <img src="download.png" 
                                     alt="">
                            <?php endif; ?>
                        </div>
                        <div class="worker-card-content">
                            <h3><?php echo htmlspecialchars($worker['full_name']); ?></h3>
                            
                            <div class="worker-rating">
                                <div class="stars">
                                    <?php
                                        $avg_rating = $worker['avg_rating'] ?? 0;
                                        $full_stars = floor($avg_rating);
                                        $half_star = $avg_rating - $full_stars > 0.3;
                                        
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
                                    ?>
                                </div>
                                <span>(<?php echo $worker['total_reviews'] ?? 0; ?> reviews)</span>
                            </div>
                            
                            <div class="worker-details">
                                <p><strong>Skills:</strong> <?php echo htmlspecialchars($worker['skills'] ?? 'No skills listed'); ?></p>
                                <p><strong>Service Fee:</strong> ₱<?php echo number_format($worker['service_fee'] ?? 0, 2); ?></p>
                                <p><strong>Barangay:</strong> <?php echo htmlspecialchars($worker['begy'] ?? 'Not specified'); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>
    
    <section class="stats-section">
        <div class="stats-container">
            <div class="stat-item fade-in">
                <div class="stat-number">5,000+</div>
                <div class="stat-label">Jobs Filled</div>
            </div>
            <div class="stat-item fade-in stagger-1">
                <div class="stat-number">1,200+</div>
                <div class="stat-label">Partner Employers</div>
            </div>
            <div class="stat-item fade-in stagger-2">
                <div class="stat-number">800+</div>
                <div class="stat-label">Training Programs</div>
            </div>
            <div class="stat-item fade-in stagger-3">
                <div class="stat-number">95%</div>
                <div class="stat-label">Satisfaction Rate</div>
            </div>
        </div>
    </section>
    
    <section class="services-section" id="services">
        <div class="container">
            <div class="highlight-header">
                <h2>Our Services</h2>
                <p class="section-subtitle">PESO Los Baños offers a wide range of employment services to cater to the needs of different stakeholders.</p>
            </div>
            <div class="services-grid">
                <div class="service-card fade-in">
                    <div class="service-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3>Job Matching</h3>
                    <p>We connect job seekers with suitable employment opportunities based on their skills, experience, and career goals.</p>
                </div>
                
                <div class="service-card fade-in stagger-1">
                    <div class="service-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h3>Career Counseling</h3>
                    <p>Our professional counselors provide guidance on career paths, resume writing, and interview preparation.</p>
                </div>
                
                <div class="service-card fade-in stagger-2">
                    <div class="service-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <h3>Recruitment Assistance</h3>
                    <p>We help employers find the right talent by facilitating job fairs, pre-screening candidates, and providing referrals.</p>
                </div>
                
                <div class="service-card fade-in">
                    <div class="service-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3>Livelihood Programs</h3>
                    <p>We offer livelihood training and entrepreneurship development programs to promote self-employment opportunities.</p>
                </div>
                
                <div class="service-card fade-in stagger-1">
                    <div class="service-icon">
                        <i class="fas fa-laptop-code"></i>
                    </div>
                    <h3>Skills Training</h3>
                    <p>We provide various skills training programs to enhance employability and meet industry demands.</p>
                </div>
                
                <div class="service-card fade-in stagger-2">
                    <div class="service-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Labor Market Information</h3>
                    <p>We maintain updated information on employment trends, in-demand skills, and industry developments.</p>
                </div>
            </div>
        </div>
    </section>
    
    <section class="cta-section">
        <div class="container">
            <h2 class="fade-in">Ready to Take the Next Step in Your Career?</h2>
            <p class="fade-in stagger-1">Join thousands of successful job seekers and employers who have benefited from our services. Registration is quick, easy, and completely free!</p>
            <div class="cta-buttons fade-in stagger-2">
                <a href="register_worker.php" class="cta-btn">Register as Worker</a>
                <a href="register_client.php" class="cta-btn">Register as Client</a>
            </div>
        </div>
    </section>
    
    <footer class="footer" id="contact">
        <div class="container">
            <div class="footer-content">
                <div class="footer-col">
                    <h3>About PESO Los Baños</h3>
                    <p>The Public Employment Service Office (PESO) of Los Baños is committed to providing efficient employment facilitation services to the community.</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="register_worker.php">Register as Worker</a></li>
                        <li><a href="register_client.php">Register as Client</a></li>
                        <li><a href="login_worker.php">Login as Worker</a></li>
                        <li><a href="login_client.php">Login as Client</a></li>
                        <li><a href="login_admin.php">Admin Portal</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h3>Contact Us</h3>
                    <div class="contact-info">
                        <i class="fas fa-map-marker-alt"></i>
                        <p>Municipal Building, Brgy. Batong Malake, Los Baños, Laguna</p>
                    </div>
                    <div class="contact-info">
                        <i class="fas fa-phone"></i>
                        <p>(049) 536-2719</p>
                    </div>
                    <div class="contact-info">
                        <i class="fas fa-envelope"></i>
                        <p>peso_losbanos@laguna.gov.ph</p>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>© 2025 PESO Los Baños | Public Employment Service Office | Los Baños, Laguna</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile Navigation Toggle
        const mobileToggle = document.getElementById('mobileToggle');
        const navbar = document.getElementById('navbar');
        const toggleIcon = document.getElementById('toggleIcon');
        const toggleText = document.getElementById('toggleText');

        mobileToggle.addEventListener('click', function() {
            navbar.classList.toggle('active');
            
            // Change icon and text between bars/down and times/up
            if (navbar.classList.contains('active')) {
                toggleIcon.classList.remove('fa-bars');
                toggleIcon.classList.add('fa-times');
                toggleText.textContent = 'Close';
            } else {
                toggleIcon.classList.remove('fa-times');
                toggleIcon.classList.add('fa-bars');
                toggleText.textContent = 'Menu';
            }
        });

        // Close mobile menu when clicking on a link
        const navLinks = navbar.querySelectorAll('a');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    navbar.classList.remove('active');
                    toggleIcon.classList.remove('fa-times');
                    toggleIcon.classList.add('fa-bars');
                    toggleText.textContent = 'Menu';
                }
            });
        });

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const isClickInsideNav = navbar.contains(event.target);
            const isClickOnToggle = mobileToggle.contains(event.target);
            
            if (!isClickInsideNav && !isClickOnToggle && navbar.classList.contains('active')) {
                navbar.classList.remove('active');
                toggleIcon.classList.remove('fa-times');
                toggleIcon.classList.add('fa-bars');
                toggleText.textContent = 'Menu';
            }
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all fade-in elements
        document.querySelectorAll('.fade-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.6s ease-out, transform 0.6s ease-out';
            observer.observe(el);
        });
    </script>
</body>
</html>
<style>
    
</style>
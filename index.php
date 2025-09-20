<?php
/**
 * InternConnect - Main Homepage
 * Entry point for the internship portal
 */

require_once 'config.php';
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

set_security_headers();
session_start();

$auth = new Auth();
$current_user = $auth->getCurrentUser();

// Get featured internships
try {
    $featured_sql = "SELECT i.*, cp.company_name, cp.logo_path 
                     FROM internships i 
                     JOIN company_profiles cp ON i.company_id = cp.user_id 
                     WHERE i.status = 'approved' AND i.featured = 1 
                     AND i.application_deadline > CURDATE() 
                     ORDER BY i.created_at DESC LIMIT 6";
    $featured_internships = $db->fetchAll($featured_sql);
    
    // Get site statistics
    $stats_sql = "SELECT 
                    (SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = 1) as total_students,
                    (SELECT COUNT(*) FROM users WHERE role = 'company' AND is_active = 1) as total_companies,
                    (SELECT COUNT(*) FROM internships WHERE status = 'approved') as total_internships,
                    (SELECT COUNT(*) FROM reviews WHERE is_approved = 1) as total_reviews";
    $stats = $db->fetch($stats_sql);
    
} catch (Exception $e) {
    error_log("Homepage error: " . $e->getMessage());
    $featured_internships = [];
    $stats = ['total_students' => 0, 'total_companies' => 0, 'total_internships' => 0, 'total_reviews' => 0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="InternConnect - Find your perfect internship with student reviews and company insights">
    <meta name="keywords" content="internships, jobs, students, companies, reviews, career">
    <meta name="author" content="InternConnect">
    
    <title><?= SITE_NAME ?> - Connect Students & Companies Through Internships</title>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/index.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <!-- Open Graph Meta -->
    <meta property="og:title" content="<?= SITE_NAME ?>">
    <meta property="og:description" content="Connect students and companies through quality internships with authentic reviews">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= SITE_URL ?>">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="container">
                <div class="navbar-content">
                    <div class="navbar-brand">
                        <a href="index.php" class="brand-link">
                            <img src="assets/images/logo.PNG" alt="<?= SITE_NAME ?>" class="brand-logo">
                            <span class="brand-text"><?= SITE_NAME ?></span>
                        </a>
                    </div>
                    
                    <div class="navbar-nav">
                        <?php if ($current_user): ?>
                            <a href="<?= strtolower($current_user['role']) ?>/dashboard.php" class="nav-link">
                                Dashboard
                            </a>
                            <div class="nav-dropdown">
                                <button class="nav-link dropdown-toggle">
                                    <?= htmlspecialchars($current_user['first_name']) ?>
                                </button>
                                <div class="dropdown-menu">
                                    <a href="<?= strtolower($current_user['role']) ?>/profile.php" class="dropdown-item">
                                        Profile
                                    </a>
                                    <a href="api/logout.php" class="dropdown-item">
                                        Logout
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="nav-link">Login</a>
                            <a href="register.php" class="btn btn-primary">Get Started</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">
                    Find Your Perfect <span class="text-gradient">Internship</span>
                </h1>
                <p class="hero-description">
                    Connect with top companies, gain valuable experience, and share your journey 
                    with future interns through our comprehensive review system.
                </p>
                
                <?php if (!$current_user): ?>
                <div class="hero-cta">
                    <a href="register.php?role=student" class="btn btn-primary btn-lg">
                        I'm a Student
                    </a>
                    <a href="register.php?role=company" class="btn btn-secondary btn-lg">
                        We're a Company
                    </a>
                </div>
                <?php else: ?>
                <div class="hero-cta">
                    <a href="<?= strtolower($current_user['role']) ?>/dashboard.php" class="btn btn-primary btn-lg">
                        Go to Dashboard
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="hero-image">
                <img src="assets/images/hero-illustration.PNG" alt="Students and companies connecting" class="hero-img">
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['total_students']) ?>+</div>
                    <div class="stat-label">Active Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['total_companies']) ?>+</div>
                    <div class="stat-label">Partner Companies</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['total_internships']) ?>+</div>
                    <div class="stat-label">Internships Posted</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['total_reviews']) ?>+</div>
                    <div class="stat-label">Student Reviews</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Internships Section -->
    <?php if (!empty($featured_internships)): ?>
    <section class="featured-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Featured Internships</h2>
                <p class="section-description">
                    Discover handpicked opportunities from top companies
                </p>
            </div>
            
            <div class="internships-grid">
                <?php foreach ($featured_internships as $internship): ?>
                <div class="internship-card">
                    <div class="card-header">
                        <div class="company-info">
                            <?php if ($internship['logo_path']): ?>
                                <img src="<?= get_upload_url($internship['logo_path']) ?>" 
                                     alt="<?= htmlspecialchars($internship['company_name']) ?>" 
                                     class="company-logo">
                            <?php else: ?>
                                <div class="company-logo-placeholder">
                                    <?= substr($internship['company_name'], 0, 1) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <h3 class="internship-title"><?= htmlspecialchars($internship['title']) ?></h3>
                                <p class="company-name"><?= htmlspecialchars($internship['company_name']) ?></p>
                            </div>
                        </div>
                        <span class="badge badge-success">Featured</span>
                    </div>
                    
                    <div class="card-body">
                        <div class="internship-details">
                            <div class="detail-item">
                                <i class="icon-location"></i>
                                <span><?= htmlspecialchars($internship['location']) ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="icon-calendar"></i>
                                <span><?= htmlspecialchars($internship['duration']) ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="icon-money"></i>
                                <span>$<?= number_format($internship['stipend']) ?>/month</span>
                            </div>
                        </div>
                        
                        <p class="internship-description">
                            <?= substr(htmlspecialchars($internship['description']), 0, 120) ?>...
                        </p>
                    </div>
                    
                    <div class="card-footer">
                        <div class="deadline">
                            <small class="text-muted">
                                Deadline: <?= date('M d, Y', strtotime($internship['application_deadline'])) ?>
                            </small>
                        </div>
                        <?php if ($current_user && $current_user['role'] === 'student'): ?>
                            <a href="student/internships.php?id=<?= $internship['id'] ?>" class="btn btn-primary btn-sm">
                                View Details
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline btn-sm">
                                Login to Apply
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="section-cta">
                <?php if ($current_user && $current_user['role'] === 'student'): ?>
                    <a href="student/internships.php" class="btn btn-primary">Browse All Internships</a>
                <?php else: ?>
                    <a href="register.php?role=student" class="btn btn-primary">Join as Student</a>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Why Choose <?= SITE_NAME ?>?</h2>
                <p class="section-description">
                    Our platform connects students and companies through authentic experiences
                </p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="icon-search"></i>
                    </div>
                    <h3 class="feature-title">Smart Matching</h3>
                    <p class="feature-description">
                        Advanced filters to find internships that match your skills, location, and career goals.
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="icon-review"></i>
                    </div>
                    <h3 class="feature-title">Authentic Reviews</h3>
                    <p class="feature-description">
                        Read honest reviews from previous interns to make informed decisions about your future.
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="icon-company"></i>
                    </div>
                    <h3 class="feature-title">Verified Companies</h3>
                    <p class="feature-description">
                        All partner companies are verified to ensure legitimate and quality internship opportunities.
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="icon-support"></i>
                    </div>
                    <h3 class="feature-title">Ongoing Support</h3>
                    <p class="feature-description">
                        Get support throughout your internship journey, from application to completion.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content">
                <h2 class="cta-title">Ready to Start Your Journey?</h2>
                <p class="cta-description">
                    Join thousands of students and companies already using <?= SITE_NAME ?> to build better futures.
                </p>
                <?php if (!$current_user): ?>
                <div class="cta-buttons">
                    <a href="register.php?role=student" class="btn btn-primary btn-lg">Join as Student</a>
                    <a href="register.php?role=company" class="btn btn-secondary btn-lg">Post Internships</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-brand">
                        <h3><?= SITE_NAME ?></h3>
                        <p>Connecting students and companies through quality internships with authentic reviews.</p>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>For Students</h4>
                    <ul class="footer-links">
                        <li><a href="student/internships.php">Browse Internships</a></li>
                        <li><a href="register.php?role=student">Sign Up</a></li>
                        <li><a href="student/reviews.php">Read Reviews</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>For Companies</h4>
                    <ul class="footer-links">
                        <li><a href="register.php?role=company">Post Internships</a></li>
                        <li><a href="company/dashboard.php">Company Dashboard</a></li>
                        <li><a href="company/view-reviews.php">View Reviews</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul class="footer-links">
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="help.php">Help Center</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                        <li><a href="terms.php">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    <script src="assets/js/index.js"></script>
</body>
</html>
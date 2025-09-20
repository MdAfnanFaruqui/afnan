<?php
/**
 * Student Dashboard - InternConnect Portal
 * Main dashboard for student users
 */

require_once '../config.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

set_security_headers();
session_start();

$auth = new Auth();

// Check authentication and role
if (!$auth->isLoggedIn() || !$auth->hasRole('student')) {
    header('Location: ../login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$current_user = $auth->getCurrentUser();

try {
    // Get student profile
    $profile_sql = "SELECT sp.*, u.email, u.phone, u.profile_image 
                    FROM student_profiles sp 
                    JOIN users u ON sp.user_id = u.id 
                    WHERE sp.user_id = ?";
    $student_profile = $db->fetch($profile_sql, [$current_user['id']]);
    
    // Get dashboard statistics
    $stats_sql = "SELECT 
                    (SELECT COUNT(*) FROM applications WHERE student_id = ?) as total_applications,
                    (SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'accepted') as accepted_applications,
                    (SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'under_review') as pending_applications,
                    (SELECT COUNT(*) FROM reviews WHERE student_id = ?) as total_reviews";
    $stats = $db->fetch($stats_sql, [
        $current_user['id'], 
        $current_user['id'], 
        $current_user['id'], 
        $current_user['id']
    ]);
    
    // Get recent applications
    $applications_sql = "SELECT a.*, i.title, i.location, i.stipend, i.application_deadline,
                         cp.company_name, cp.logo_path
                         FROM applications a
                         JOIN internships i ON a.internship_id = i.id
                         JOIN company_profiles cp ON i.company_id = cp.user_id
                         WHERE a.student_id = ?
                         ORDER BY a.applied_at DESC LIMIT 5";
    $recent_applications = $db->fetchAll($applications_sql, [$current_user['id']]);
    
    // Get recommended internships (based on skills and profile)
    $skills = $student_profile['skills'] ?? '';
    $recommended_sql = "SELECT i.*, cp.company_name, cp.logo_path,
                        CASE WHEN si.id IS NOT NULL THEN 1 ELSE 0 END as is_saved
                        FROM internships i
                        JOIN company_profiles cp ON i.company_id = cp.user_id
                        LEFT JOIN saved_internships si ON i.id = si.internship_id AND si.student_id = ?
                        LEFT JOIN applications a ON i.id = a.internship_id AND a.student_id = ?
                        WHERE i.status = 'approved' 
                        AND i.application_deadline > CURDATE()
                        AND a.id IS NULL"; // Not already applied
    
    $recommended_params = [$current_user['id'], $current_user['id']];
    
    if (!empty($skills)) {
        $skill_array = array_map('trim', explode(',', $skills));
        $skill_conditions = [];
        foreach ($skill_array as $skill) {
            $skill_conditions[] = "i.skills_required LIKE ?";
            $recommended_params[] = "%{$skill}%";
        }
        if (!empty($skill_conditions)) {
            $recommended_sql .= " AND (" . implode(" OR ", $skill_conditions) . ")";
        }
    }
    
    $recommended_sql .= " ORDER BY i.featured DESC, i.created_at DESC LIMIT 6";
    $recommended_internships = $db->fetchAll($recommended_sql, $recommended_params);
    
    // Get saved internships count
    $saved_count_sql = "SELECT COUNT(*) as count FROM saved_internships WHERE student_id = ?";
    $saved_count = $db->fetch($saved_count_sql, [$current_user['id']])['count'] ?? 0;
    
} catch (Exception $e) {
    error_log("Student dashboard error: " . $e->getMessage());
    $student_profile = null;
    $stats = ['total_applications' => 0, 'accepted_applications' => 0, 'pending_applications' => 0, 'total_reviews' => 0];
    $recent_applications = [];
    $recommended_internships = [];
    $saved_count = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Student Dashboard - Manage your internship applications and profile">
    
    <title>Dashboard - <?= SITE_NAME ?></title>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="../css/global.css">
    <link rel="stylesheet" href="../css/student-dashboard.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/images/favicon.ico">
</head>
<body>
    <!-- Navigation -->
    <nav class="dashboard-nav">
        <div class="container">
            <div class="nav-content">
                <div class="nav-brand">
                    <a href="../index.php" class="brand-link">
                        <img src="../assets/images/logo.svg" alt="<?= SITE_NAME ?>" class="brand-logo">
                        <span class="brand-text"><?= SITE_NAME ?></span>
                    </a>
                </div>
                
                <div class="nav-menu">
                    <a href="dashboard.php" class="nav-link active">
                        <i class="icon-dashboard"></i>
                        Dashboard
                    </a>
                    <a href="internships.php" class="nav-link">
                        <i class="icon-search"></i>
                        Browse Internships
                    </a>
                    <a href="applications.php" class="nav-link">
                        <i class="icon-applications"></i>
                        My Applications
                        <?php if ($stats['pending_applications'] > 0): ?>
                            <span class="badge badge-primary"><?= $stats['pending_applications'] ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="reviews.php" class="nav-link">
                        <i class="icon-reviews"></i>
                        Reviews
                    </a>
                </div>
                
                <div class="nav-user">
                    <div class="user-dropdown">
                        <button class="user-toggle">
                            <?php if ($current_user['profile_image']): ?>
                                <img src="<?= get_upload_url($current_user['profile_image']) ?>" alt="Profile" class="user-avatar">
                            <?php else: ?>
                                <div class="user-avatar-placeholder">
                                    <?= strtoupper(substr($current_user['first_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <span class="user-name"><?= htmlspecialchars($current_user['first_name']) ?></span>
                            <i class="icon-chevron-down"></i>
                        </button>
                        
                        <div class="user-menu">
                            <a href="profile.php" class="menu-item">
                                <i class="icon-user"></i>
                                Profile
                            </a>
                            <a href="settings.php" class="menu-item">
                                <i class="icon-settings"></i>
                                Settings
                            </a>
                            <hr class="menu-divider">
                            <a href="../api/logout.php" class="menu-item">
                                <i class="icon-logout"></i>
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="container">
            <!-- Welcome Header -->
            <div class="dashboard-header">
                <div class="header-content">
                    <h1 class="dashboard-title">
                        Welcome back, <?= htmlspecialchars($current_user['first_name']) ?>!
                    </h1>
                    <p class="dashboard-subtitle">
                        Here's what's happening with your internship journey
                    </p>
                </div>
                
                <div class="header-actions">
                    <a href="internships.php" class="btn btn-primary">
                        <i class="icon-plus"></i>
                        Find Internships
                    </a>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="icon-applications"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?= $stats['total_applications'] ?></div>
                            <div class="stat-label">Total Applications</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="icon-check"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?= $stats['accepted_applications'] ?></div>
                            <div class="stat-label">Accepted</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i class="icon-clock"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?= $stats['pending_applications'] ?></div>
                            <div class="stat-label">Under Review</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon info">
                            <i class="icon-star"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?= $stats['total_reviews'] ?></div>
                            <div class="stat-label">Reviews Written</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Completion Alert -->
            <?php if (!$student_profile || empty($student_profile['university']) || empty($student_profile['skills'])): ?>
            <div class="alert alert-info">
                <div class="alert-content">
                    <i class="icon-info"></i>
                    <div>
                        <strong>Complete your profile</strong> to get better internship recommendations.
                        <a href="profile.php" class="alert-link">Update now →</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Dashboard Content Grid -->
            <div class="dashboard-content">
                <!-- Recent Applications -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2 class="card-title">Recent Applications</h2>
                        <a href="applications.php" class="card-action">View All</a>
                    </div>
                    
                    <div class="card-body">
                        <?php if (!empty($recent_applications)): ?>
                            <div class="applications-list">
                                <?php foreach ($recent_applications as $application): ?>
                                <div class="application-item">
                                    <div class="application-info">
                                        <div class="company-logo">
                                            <?php if ($application['logo_path']): ?>
                                                <img src="<?= get_upload_url($application['logo_path']) ?>" alt="<?= htmlspecialchars($application['company_name']) ?>">
                                            <?php else: ?>
                                                <div class="logo-placeholder">
                                                    <?= strtoupper(substr($application['company_name'], 0, 1)) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="application-details">
                                            <h3 class="application-title"><?= htmlspecialchars($application['title']) ?></h3>
                                            <p class="application-company"><?= htmlspecialchars($application['company_name']) ?></p>
                                            <div class="application-meta">
                                                <span class="meta-item">
                                                    <i class="icon-location"></i>
                                                    <?= htmlspecialchars($application['location']) ?>
                                                </span>
                                                <span class="meta-item">
                                                    <i class="icon-calendar"></i>
                                                    Applied <?= date('M d', strtotime($application['applied_at'])) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="application-status">
                                        <span class="status-badge status-<?= $application['status'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $application['status'])) ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="icon-applications"></i>
                                <h3>No applications yet</h3>
                                <p>Start applying to internships to see your progress here.</p>
                                <a href="internships.php" class="btn btn-primary">Browse Internships</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recommended Internships -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2 class="card-title">Recommended for You</h2>
                        <a href="internships.php" class="card-action">View All</a>
                    </div>
                    
                    <div class="card-body">
                        <?php if (!empty($recommended_internships)): ?>
                            <div class="internships-grid">
                                <?php foreach (array_slice($recommended_internships, 0, 3) as $internship): ?>
                                <div class="internship-card">
                                    <div class="internship-header">
                                        <div class="company-info">
                                            <?php if ($internship['logo_path']): ?>
                                                <img src="<?= get_upload_url($internship['logo_path']) ?>" alt="<?= htmlspecialchars($internship['company_name']) ?>" class="company-logo">
                                            <?php else: ?>
                                                <div class="company-logo-placeholder">
                                                    <?= strtoupper(substr($internship['company_name'], 0, 1)) ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="internship-info">
                                                <h3 class="internship-title"><?= htmlspecialchars($internship['title']) ?></h3>
                                                <p class="company-name"><?= htmlspecialchars($internship['company_name']) ?></p>
                                            </div>
                                        </div>
                                        
                                        <?php if ($internship['featured']): ?>
                                            <span class="badge badge-success">Featured</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="internship-details">
                                        <div class="detail-item">
                                            <i class="icon-location"></i>
                                            <?= htmlspecialchars($internship['location']) ?>
                                        </div>
                                        <div class="detail-item">
                                            <i class="icon-money"></i>
                                            $<?= number_format($internship['stipend']) ?>/month
                                        </div>
                                        <div class="detail-item">
                                            <i class="icon-calendar"></i>
                                            Due <?= date('M d', strtotime($internship['application_deadline'])) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="internship-actions">
                                        <button class="btn btn-outline btn-sm save-btn" data-id="<?= $internship['id'] ?>">
                                            <i class="icon-heart <?= $internship['is_saved'] ? 'filled' : '' ?>"></i>
                                        </button>
                                        <a href="internships.php?id=<?= $internship['id'] ?>" class="btn btn-primary btn-sm">
                                            Apply Now
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="icon-search"></i>
                                <h3>No recommendations yet</h3>
                                <p>Complete your profile to get personalized internship recommendations.</p>
                                <a href="profile.php" class="btn btn-primary">Update Profile</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/dashboard.js"></script>
    <script>
        // Save/unsave internship functionality
        document.addEventListener('DOMContentLoaded', function() {
            const saveButtons = document.querySelectorAll('.save-btn');
            
            saveButtons.forEach(button => {
                button.addEventListener('click', async function() {
                    const internshipId = this.dataset.id;
                    const icon = this.querySelector('.icon-heart');
                    const isSaved = icon.classList.contains('filled');
                    
                    try {
                        const response = await InternConnect.http.post('../api/save-internship.php', {
                            internship_id: internshipId,
                            action: isSaved ? 'remove' : 'add'
                        });
                        
                        if (response.success) {
                            icon.classList.toggle('filled');
                            const message = isSaved ? 'Removed from saved' : 'Added to saved';
                            InternConnect.ui.showNotification(message, 'success');
                        }
                    } catch (error) {
                        InternConnect.ui.showNotification('Failed to update saved internships', 'error');
                    }
                });
            });
        });
    </script>
</body>
</html>
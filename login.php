<?php
/**
 * Login Page - InternConnect Portal
 * User authentication interface
 */

require_once 'config.php';
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

set_security_headers();
session_start();

$auth = new Auth();
$error = '';
$success = '';

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    $user = $auth->getCurrentUser();
    $redirect_url = strtolower($user['role']) . '/dashboard.php';
    header("Location: $redirect_url");
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        try {
            $user = $auth->login($email, $password, $remember_me);
            
            // Redirect based on user role
            $redirect_url = strtolower($user['role']) . '/dashboard.php';
            if (isset($_GET['redirect'])) {
                $redirect_url = urldecode($_GET['redirect']);
            }
            
            header("Location: $redirect_url");
            exit;
            
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Get redirect parameter for post-login navigation
$redirect = $_GET['redirect'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login to <?= SITE_NAME ?> - Access your internship portal account">
    
    <title>Login - <?= SITE_NAME ?></title>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/login.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
</head>
<body class="auth-body">
    <div class="auth-container">
        <!-- Header -->
        <header class="auth-header">
            <a href="index.php" class="back-link">
                <i class="icon-arrow-left"></i>
                Back to Home
            </a>
        </header>

        <!-- Login Form -->
        <div class="auth-card">
            <div class="auth-card-header">
                <div class="auth-logo">
                    <img src="assets/images/logo.PNG" alt="<?= SITE_NAME ?>" class="logo-img">
                </div>
                <h1 class="auth-title">Welcome Back</h1>
                <p class="auth-subtitle">Sign in to your account to continue</p>
            </div>

            <div class="auth-card-body">
                <?php if ($error): ?>
                    <div class="alert alert-warning" role="alert">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert">
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form" novalidate>
                    <?php if ($redirect): ?>
                        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <i class="input-icon icon-email"></i>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                class="form-control" 
                                placeholder="Enter your email address"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                required
                                autocomplete="email"
                            >
                        </div>
                        <div class="form-error" id="email-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <i class="input-icon icon-lock"></i>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="form-control" 
                                placeholder="Enter your password"
                                required
                                autocomplete="current-password"
                            >
                            <button type="button" class="password-toggle" id="togglePassword">
                                <i class="icon-eye"></i>
                            </button>
                        </div>
                        <div class="form-error" id="password-error"></div>
                    </div>

                    <div class="form-group">
                        <div class="form-options">
                            <label class="checkbox-wrapper">
                                <input type="checkbox" name="remember_me" id="remember_me">
                                <span class="checkbox-custom"></span>
                                <span class="checkbox-label">Remember me</span>
                            </label>
                            <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-full submit-btn">
                        <span class="btn-text">Sign In</span>
                        <div class="spinner hidden" id="loginSpinner"></div>
                    </button>
                </form>

                <!-- Demo Accounts (Development Only) -->
                <?php if (!is_production()): ?>
                <div class="demo-accounts">
                    <h4 class="demo-title">Demo Accounts</h4>
                    <div class="demo-buttons">
                        <button type="button" class="btn btn-outline btn-sm demo-login" data-email="john.doe@student.com" data-password="password">
                            Demo Student
                        </button>
                        <button type="button" class="btn btn-outline btn-sm demo-login" data-email="jane.smith@company.com" data-password="password">
                            Demo Company
                        </button>
                        <button type="button" class="btn btn-outline btn-sm demo-login" data-email="admin@internportal.com" data-password="password">
                            Demo Admin
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="auth-card-footer">
                <p class="auth-footer-text">
                    Don't have an account? 
                    <a href="register.php" class="auth-link">Create one here</a>
                </p>
            </div>
        </div>

        <!-- Alternative Login Methods (Future Enhancement) -->
        <div class="auth-alternatives">
            <div class="divider">
                <span class="divider-text">Or continue with</span>
            </div>
            
            <div class="social-buttons">
                <button type="button" class="btn btn-outline social-btn" disabled>
                    <i class="icon-google"></i>
                    Google
                </button>
                <button type="button" class="btn btn-outline social-btn" disabled>
                    <i class="icon-linkedin"></i>
                    LinkedIn
                </button>
            </div>
            <p class="social-note">Social login coming soon</p>
        </div>

        <!-- Footer -->
        <footer class="auth-footer">
            <div class="auth-footer-links">
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
                <a href="contact.php">Contact Support</a>
            </div>
            <p class="auth-footer-copy">
                &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
            </p>
        </footer>
    </div>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    <script>
        // Form validation and enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.auth-form');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const togglePassword = document.getElementById('togglePassword');
            const submitBtn = document.querySelector('.submit-btn');
            const spinner = document.getElementById('loginSpinner');
            
            // Password toggle functionality
            togglePassword?.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                const icon = this.querySelector('i');
                icon.className = type === 'password' ? 'icon-eye' : 'icon-eye-off';
            });
            
            // Form submission handling
            form?.addEventListener('submit', function(e) {
                if (!validateForm()) {
                    e.preventDefault();
                    return;
                }
                
                // Show loading state
                submitBtn.disabled = true;
                document.querySelector('.btn-text').textContent = 'Signing In...';
                spinner?.classList.remove('hidden');
            });
            
            // Real-time validation
            emailInput?.addEventListener('blur', validateEmail);
            passwordInput?.addEventListener('blur', validatePassword);
            
            // Demo account login (development only)
            const demoButtons = document.querySelectorAll('.demo-login');
            demoButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    emailInput.value = this.dataset.email;
                    passwordInput.value = this.dataset.password;
                });
            });
            
            function validateForm() {
                const emailValid = validateEmail();
                const passwordValid = validatePassword();
                return emailValid && passwordValid;
            }
            
            function validateEmail() {
                const email = emailInput.value.trim();
                const errorElement = document.getElementById('email-error');
                
                if (!email) {
                    showError(errorElement, 'Email is required');
                    return false;
                }
                
                if (!isValidEmail(email)) {
                    showError(errorElement, 'Please enter a valid email address');
                    return false;
                }
                
                clearError(errorElement);
                return true;
            }
            
            function validatePassword() {
                const password = passwordInput.value;
                const errorElement = document.getElementById('password-error');
                
                if (!password) {
                    showError(errorElement, 'Password is required');
                    return false;
                }
                
                clearError(errorElement);
                return true;
            }
            
            function isValidEmail(email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return emailRegex.test(email);
            }
            
            function showError(element, message) {
                element.textContent = message;
                element.parentElement.querySelector('.form-control').classList.add('error');
            }
            
            function clearError(element) {
                element.textContent = '';
                element.parentElement.querySelector('.form-control').classList.remove('error');
            }
        });
    </script>
</body>
</html>
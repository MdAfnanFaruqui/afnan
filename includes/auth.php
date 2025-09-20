<?php
/**
 * Authentication and Authorization Class
 * Handles user login, registration, and access control
 */

require_once 'db_connect.php';

class Auth {
    private $db;
    private $session_lifetime;
    private $max_attempts;
    private $lockout_duration;

    public function __construct() {
        global $db;
        $this->db = $db;
        $this->session_lifetime = SESSION_LIFETIME;
        $this->max_attempts = MAX_LOGIN_ATTEMPTS;
        $this->lockout_duration = LOCKOUT_DURATION;
        
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Register new user
     */
    public function register($email, $password, $first_name, $last_name, $role, $phone = null) {
        // Validate input
        if (!$this->validateEmail($email)) {
            throw new Exception("Invalid email format");
        }

        if (!$this->validatePassword($password)) {
            throw new Exception("Password must be at least 8 characters with uppercase, lowercase, number, and special character");
        }

        if (!in_array($role, array_keys(USER_ROLES))) {
            throw new Exception("Invalid user role");
        }

        // Check if email already exists
        if ($this->emailExists($email)) {
            throw new Exception("Email already registered");
        }

        // Hash password
        $password_hash = password_hash($password, HASH_ALGO);
        
        // Generate verification token
        $verification_token = bin2hex(random_bytes(32));

        try {
            $this->db->beginTransaction();

            // Insert user
            $sql = "INSERT INTO users (email, password, first_name, last_name, role, phone, verification_token) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $user_id = $this->db->insert($sql, [
                $email, $password_hash, $first_name, $last_name, $role, $phone, $verification_token
            ]);

            // Create role-specific profile
            if ($role === 'student') {
                $this->createStudentProfile($user_id);
            } elseif ($role === 'company') {
                $this->createCompanyProfile($user_id);
            }

            $this->db->commit();

            // Send verification email (in production)
            // $this->sendVerificationEmail($email, $verification_token);

            return $user_id;

        } catch (Exception $e) {
            $this->db->rollback();
            throw new Exception("Registration failed: " . $e->getMessage());
        }
    }

    /**
     * Login user
     */
    public function login($email, $password, $remember_me = false) {
        // Check for account lockout
        if ($this->isAccountLocked($email)) {
            throw new Exception("Account temporarily locked due to multiple failed attempts");
        }

        // Get user data
        $sql = "SELECT id, email, password, first_name, last_name, role, is_active, email_verified 
                FROM users WHERE email = ? LIMIT 1";
        
        $user = $this->db->fetch($sql, [$email]);

        if (!$user || !password_verify($password, $user['password'])) {
            $this->recordFailedAttempt($email);
            throw new Exception("Invalid email or password");
        }

        // Check if account is active
        if (!$user['is_active']) {
            throw new Exception("Account has been deactivated");
        }

        // Check email verification (optional in development)
        // if (!$user['email_verified']) {
        //     throw new Exception("Please verify your email before logging in");
        // }

        // Clear failed attempts
        $this->clearFailedAttempts($email);

        // Create session
        $this->createSession($user, $remember_me);

        // Log successful login
        $this->logUserActivity($user['id'], 'login', 'User logged in successfully');

        return $user;
    }

    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logUserActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }

        // Destroy session
        $_SESSION = [];
        session_destroy();

        // Clear remember me cookie
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', time() - 3600, '/');
        }

        return true;
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
            return false;
        }

        // Check session timeout
        if (time() - $_SESSION['login_time'] > $this->session_lifetime) {
            $this->logout();
            return false;
        }

        // Update last activity
        $_SESSION['last_activity'] = time();
        
        return true;
    }

    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $sql = "SELECT u.*, 
                CASE 
                    WHEN u.role = 'student' THEN sp.university
                    WHEN u.role = 'company' THEN cp.company_name
                    ELSE NULL
                END as display_name
                FROM users u
                LEFT JOIN student_profiles sp ON u.id = sp.user_id
                LEFT JOIN company_profiles cp ON u.id = cp.user_id
                WHERE u.id = ? AND u.is_active = 1";

        return $this->db->fetch($sql, [$_SESSION['user_id']]);
    }

    /**
     * Check user role
     */
    public function hasRole($role) {
        $user = $this->getCurrentUser();
        return $user && $user['role'] === $role;
    }

    /**
     * Check if user can access resource
     */
    public function canAccess($required_role) {
        if (!$this->isLoggedIn()) {
            return false;
        }

        $user = $this->getCurrentUser();
        if (!$user) {
            return false;
        }

        // Admin can access everything
        if ($user['role'] === 'admin') {
            return true;
        }

        // Check specific role
        if (is_array($required_role)) {
            return in_array($user['role'], $required_role);
        } else {
            return $user['role'] === $required_role;
        }
    }

    /**
     * Change password
     */
    public function changePassword($user_id, $current_password, $new_password) {
        // Get current password hash
        $sql = "SELECT password FROM users WHERE id = ?";
        $user = $this->db->fetch($sql, [$user_id]);

        if (!$user || !password_verify($current_password, $user['password'])) {
            throw new Exception("Current password is incorrect");
        }

        if (!$this->validatePassword($new_password)) {
            throw new Exception("New password does not meet requirements");
        }

        // Update password
        $new_hash = password_hash($new_password, HASH_ALGO);
        $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
        
        if ($this->db->execute($sql, [$new_hash, $user_id])) {
            $this->logUserActivity($user_id, 'password_change', 'Password changed successfully');
            return true;
        }

        return false;
    }

    /**
     * Reset password
     */
    public function resetPassword($email) {
        $sql = "SELECT id FROM users WHERE email = ? AND is_active = 1";
        $user = $this->db->fetch($sql, [$email]);

        if (!$user) {
            // Don't reveal if email exists
            return true;
        }

        // Generate reset token
        $reset_token = bin2hex(random_bytes(32));
        $reset_expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

        // Update user with reset token
        $sql = "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?";
        $this->db->execute($sql, [$reset_token, $reset_expires, $user['id']]);

        // Send reset email (implement in production)
        // $this->sendPasswordResetEmail($email, $reset_token);

        return true;
    }

    /**
     * Verify reset token and update password
     */
    public function updatePasswordWithToken($token, $new_password) {
        $sql = "SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW() AND is_active = 1";
        $user = $this->db->fetch($sql, [$token]);

        if (!$user) {
            throw new Exception("Invalid or expired reset token");
        }

        if (!$this->validatePassword($new_password)) {
            throw new Exception("Password does not meet requirements");
        }

        // Update password and clear token
        $password_hash = password_hash($new_password, HASH_ALGO);
        $sql = "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL, updated_at = NOW() WHERE id = ?";
        
        if ($this->db->execute($sql, [$password_hash, $user['id']])) {
            $this->logUserActivity($user['id'], 'password_reset', 'Password reset completed');
            return true;
        }

        return false;
    }

    // Private helper methods
    
    private function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function validatePassword($password) {
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number, 1 special character
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password);
    }

    private function emailExists($email) {
        $sql = "SELECT id FROM users WHERE email = ?";
        $result = $this->db->fetch($sql, [$email]);
        return !empty($result);
    }

    private function createSession($user, $remember_me = false) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();

        // Generate session token for additional security
        $_SESSION['session_token'] = bin2hex(random_bytes(32));

        if ($remember_me) {
            $remember_token = bin2hex(random_bytes(32));
            setcookie('remember_me', $remember_token, time() + REMEMBER_ME_DURATION, '/');
            
            // Store token in database (implement if needed)
        }
    }

    private function createStudentProfile($user_id) {
        $sql = "INSERT INTO student_profiles (user_id) VALUES (?)";
        $this->db->execute($sql, [$user_id]);
    }

    private function createCompanyProfile($user_id) {
        $sql = "INSERT INTO company_profiles (user_id, company_name) VALUES (?, ?)";
        $this->db->execute($sql, [$user_id, 'Company Name (Please Update)']);
    }

    private function isAccountLocked($email) {
        // Simple file-based lockout (implement Redis/database for production)
        $lockout_file = __DIR__ . '/../logs/lockouts.json';
        if (!file_exists($lockout_file)) {
            return false;
        }

        $lockouts = json_decode(file_get_contents($lockout_file), true) ?: [];
        
        if (isset($lockouts[$email])) {
            $lockout_data = $lockouts[$email];
            
            // Check if lockout has expired
            if (time() - $lockout_data['time'] > $this->lockout_duration) {
                unset($lockouts[$email]);
                file_put_contents($lockout_file, json_encode($lockouts));
                return false;
            }
            
            return $lockout_data['attempts'] >= $this->max_attempts;
        }

        return false;
    }

    private function recordFailedAttempt($email) {
        $lockout_file = __DIR__ . '/../logs/lockouts.json';
        $lockouts = [];
        
        if (file_exists($lockout_file)) {
            $lockouts = json_decode(file_get_contents($lockout_file), true) ?: [];
        }

        if (!isset($lockouts[$email])) {
            $lockouts[$email] = ['attempts' => 0, 'time' => time()];
        }

        $lockouts[$email]['attempts']++;
        $lockouts[$email]['time'] = time();

        file_put_contents($lockout_file, json_encode($lockouts));
    }

    private function clearFailedAttempts($email) {
        $lockout_file = __DIR__ . '/../logs/lockouts.json';
        if (file_exists($lockout_file)) {
            $lockouts = json_decode(file_get_contents($lockout_file), true) ?: [];
            unset($lockouts[$email]);
            file_put_contents($lockout_file, json_encode($lockouts));
        }
    }

    private function logUserActivity($user_id, $action, $details) {
        $sql = "INSERT INTO admin_logs (admin_id, action, target_type, details, ip_address, user_agent) 
                VALUES (?, ?, 'user', ?, ?, ?)";
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $this->db->execute($sql, [$user_id, $action, $details, $ip, $user_agent]);
    }
}

?>
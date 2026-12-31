<?php
/**
 * Authentication Functions
 */

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Get current admin user
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'] ?? 0,
        'username' => $_SESSION['admin_username'] ?? '',
        'email' => $_SESSION['admin_email'] ?? ''
    ];
}

// Login admin user
function loginAdmin($username, $password) {
    global $pdo;
    
    try {
        // Check login attempts
        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE (username = ? OR email = ?) AND is_active = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Check login attempts
        if ($user['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            return ['success' => false, 'message' => 'Account locked due to too many failed attempts'];
        }
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Reset login attempts
            $stmt = $pdo->prepare("UPDATE admin_users SET login_attempts = 0, last_login = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Set session
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_login_time'] = time();
            
            return ['success' => true, 'message' => 'Login successful'];
        } else {
            // Increment login attempts
            $stmt = $pdo->prepare("UPDATE admin_users SET login_attempts = login_attempts + 1 WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
    } catch(Exception $e) {
        error_log("loginAdmin error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Login error occurred'];
    }
}

// Logout admin user
function logoutAdmin() {
    session_unset();
    session_destroy();
    return true;
}

// Check session timeout
function checkSessionTimeout() {
    if (isAdminLoggedIn()) {
        $loginTime = $_SESSION['admin_login_time'] ?? 0;
        if (time() - $loginTime > SESSION_TIMEOUT) {
            logoutAdmin();
            return false;
        }
        $_SESSION['admin_login_time'] = time(); // Refresh session
    }
    return true;
}

// Require admin login
function requireAdminLogin() {
    if (!checkSessionTimeout() || !isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}
?>
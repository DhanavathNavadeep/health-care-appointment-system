<?php
/**
 * Authentication and Authorization Helper
 */

require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/jwt_helper.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize database connection safely
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/audit_helper.php';

// Try to restore session via JWT or Remember Me cookie
if (!isset($_SESSION['user_id'])) {
    // 1. Check JWT session cookie
    if (isset($_COOKIE['jwt_session'])) {
        $jwtData = verifyJWT($_COOKIE['jwt_session']);
        if ($jwtData) {
            $_SESSION['user_id'] = $jwtData['user_id'];
            $_SESSION['username'] = $jwtData['username'];
            $_SESSION['email'] = $jwtData['email'];
            $_SESSION['role'] = $jwtData['role'];
            $_SESSION['last_activity'] = time();
            
            logAudit($jwtData['user_id'], 'session_restore_jwt', 'Session restored via secure JWT token');
        }
    }
    
    // 2. Check Remember Me cookie
    if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
        $parts = explode(':', $_COOKIE['remember_me']);
        if (count($parts) === 2) {
            list($selector, $validator) = $parts;
            try {
                $db = getDBConnection();
                $stmt = $db->prepare("SELECT id, user_id, hashed_validator, expires FROM user_tokens WHERE selector = ?");
                $stmt->execute([$selector]);
                $tokenRecord = $stmt->fetch();
                
                if ($tokenRecord && strtotime($tokenRecord['expires']) > time()) {
                    if (hash_equals($tokenRecord['hashed_validator'], hash('sha256', $validator))) {
                        // Retrieve User Details
                        $stmt = $db->prepare("SELECT id, username, email, role FROM users WHERE id = ? AND status = 'active'");
                        $stmt->execute([$tokenRecord['user_id']]);
                        $user = $stmt->fetch();
                        
                        if ($user) {
                            // Log User In
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['email'] = $user['email'];
                            $_SESSION['role'] = $user['role'];
                            $_SESSION['last_activity'] = time();
                            
                            // Generate new JWT session
                            $payload = [
                                'user_id' => $user['id'],
                                'username' => $user['username'],
                                'email' => $user['email'],
                                'role' => $user['role'],
                                'exp' => time() + 86400 // 24 hours
                            ];
                            setcookie('jwt_session', generateJWT($payload), time() + 86400, '/', '', false, true);
                            
                            // Log audit trail
                            logAudit($user['id'], 'login_remember_me', 'User logged in via Remember Me cookie token');
                        }
                    }
                }
            } catch (Exception $e) {
                // Silently ignore db lookup issues
            }
        }
    }
}

// Prevent Session Hijacking: Bind session to user IP and User Agent
if (isset($_SESSION['user_id'])) {
    if (!isset($_SESSION['user_ip'])) {
        $_SESSION['user_ip'] = $_SERVER['REMOTE_ADDR'];
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
    } else {
        if ($_SESSION['user_ip'] !== $_SERVER['REMOTE_ADDR'] || $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            session_unset();
            session_destroy();
            
            // Clear cookies
            setcookie('jwt_session', '', time() - 3600, '/');
            setcookie('remember_me', '', time() - 3600, '/');
            
            header("Location: " . SITE_URL . "/login.php?error=session_invalid");
            exit();
        }
    }
}

// Session Timeout Handler (30 mins inactivity)
if (isset($_SESSION['user_id']) && isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    // If JWT is still valid, we can extend session instead of timing out
    if (isset($_COOKIE['jwt_session'])) {
        $jwtData = verifyJWT($_COOKIE['jwt_session']);
        if ($jwtData) {
            $_SESSION['last_activity'] = time();
        } else {
            session_unset();
            session_destroy();
            setcookie('jwt_session', '', time() - 3600, '/');
            setcookie('remember_me', '', time() - 3600, '/');
            header("Location: " . SITE_URL . "/login.php?error=timeout");
            exit();
        }
    } else {
        session_unset();
        session_destroy();
        header("Location: " . SITE_URL . "/login.php?error=timeout");
        exit();
    }
}
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}

/**
 * Check if the user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Require user login. Redirect if not authenticated.
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: " . SITE_URL . "/login.php");
        exit();
    }
}

/**
 * Require a specific role. Redirect if unauthorized.
 * @param array|string $allowedRoles
 */
function requireRole($allowedRoles) {
    requireLogin();
    
    $allowed = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    
    if (!in_array($_SESSION['role'], $allowed)) {
        header("Location: " . SITE_URL . "/dashboard.php?error=unauthorized");
        exit();
    }
}

/**
 * Validate CSRF token
 * @param string $token
 * @return bool
 */
function validateCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

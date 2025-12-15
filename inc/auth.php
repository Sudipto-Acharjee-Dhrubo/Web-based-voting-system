<?php
/**
 * Authentication and Authorization Functions
 * Handles session validation and user role checking
 */

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if user is voter
 * @return bool
 */
function isVoter() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'voter';
}

/**
 * Require user to be logged in
 * Redirect to login page if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . getBaseUrl() . '/public/login.php');
        exit();
    }
}

/**
 * Require user to be admin
 * Redirect to appropriate page if not admin
 */
function requireAdmin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . getBaseUrl() . '/public/login.php');
        exit();
    }
    
    if (!isAdmin()) {
        header('Location: ' . getBaseUrl() . '/public/index.php');
        exit();
    }
}

/**
 * Require user to be voter
 * Redirect to appropriate page if not voter
 */
function requireVoter() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . getBaseUrl() . '/public/login.php');
        exit();
    }
    
    if (!isVoter()) {
        if (isAdmin()) {
            header('Location: ' . getBaseUrl() . '/admin/dashboard.php');
        } else {
            header('Location: ' . getBaseUrl() . '/public/index.php');
        }
        exit();
    }
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get current username
 * @return string|null
 */
function getCurrentUsername() {
    return isset($_SESSION['username']) ? $_SESSION['username'] : null;
}

/**
 * Get current user role
 * @return string|null
 */
function getCurrentUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

/**
 * Get base URL dynamically
 * @return string
 */
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = dirname($_SERVER['SCRIPT_NAME']);
    
    // Remove /public or /admin from path if present
    $script = str_replace(['/public', '/admin'], '', $script);
    
    return $protocol . '://' . $host . $script;
}

/**
 * Sanitize output to prevent XSS
 * @param string $data
 * @return string
 */
function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Check if user has voted in a specific election
 * @param PDO $pdo
 * @param int $user_id
 * @param int $election_id
 * @return bool
 */
function hasVoted($pdo, $user_id, $election_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE user_id = ? AND election_id = ?");
    $stmt->execute([$user_id, $election_id]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Validate CSRF token (optional enhancement)
 * @return bool
 */
function validateCSRFToken() {
    if (isset($_POST['csrf_token']) && isset($_SESSION['csrf_token'])) {
        return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    }
    return false;
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Prevent direct access to this file
 */
if (basename($_SERVER['PHP_SELF']) === 'auth.php') {
    die('Direct access not permitted');
}
?>
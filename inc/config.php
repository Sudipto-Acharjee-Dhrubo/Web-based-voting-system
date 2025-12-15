<?php
/**
 * Database Configuration
 * PDO connection for MySQL database
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'voting_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Database charset
define('DB_CHARSET', 'utf8mb4');

// Site configuration
define('SITE_NAME', 'Voting System');
define('SITE_URL', 'http://localhost/voting-system');

// Timezone
date_default_timezone_set('Asia/Dhaka');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Create PDO instance with error mode exception
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // Log error and show user-friendly message
    error_log("Database Connection Error: " . $e->getMessage());
    die("Database connection failed. Please contact the administrator.");
}

/**
 * Security: Prevent direct access
 * This file should only be included, never accessed directly
 */
if (basename($_SERVER['PHP_SELF']) === 'config.php') {
    die('Direct access not permitted');
}
?>
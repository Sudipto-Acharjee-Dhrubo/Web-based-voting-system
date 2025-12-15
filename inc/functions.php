<?php
/**
 * Helper Functions
 * Reusable utility functions for the voting system
 */

/**
 * Format date to readable format
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Format date with time
 * @param string $datetime
 * @return string
 */
function formatDateTime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

/**
 * Time ago function
 * @param string $datetime
 * @return string
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $difference = time() - $timestamp;
    
    if ($difference < 60) {
        return 'just now';
    } elseif ($difference < 3600) {
        $mins = round($difference / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 86400) {
        $hours = round($difference / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 2592000) {
        $days = round($difference / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}

/**
 * Check if user has voted in an election
 * @param PDO $pdo
 * @param int $user_id
 * @param int $election_id
 * @return bool
 */
function hasUserVoted($pdo, $user_id, $election_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE user_id = ? AND election_id = ?");
    $stmt->execute([$user_id, $election_id]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Get election status badge class
 * @param string $status
 * @return string
 */
function getStatusBadgeClass($status) {
    $classes = [
        'active' => 'badge-active',
        'closed' => 'badge-closed',
        'draft' => 'badge-draft'
    ];
    return $classes[$status] ?? 'badge-default';
}

/**
 * Get election status with icon
 * @param string $status
 * @return string
 */
function getStatusWithIcon($status) {
    $icons = [
        'active' => '✓',
        'closed' => '🔒',
        'draft' => '📝'
    ];
    return ($icons[$status] ?? '') . ' ' . ucfirst($status);
}

/**
 * Calculate participation rate
 * @param int $votes_cast
 * @param int $total_voters
 * @return float
 */
function calculateParticipationRate($votes_cast, $total_voters) {
    if ($total_voters == 0) {
        return 0;
    }
    return round(($votes_cast / $total_voters) * 100, 1);
}

/**
 * Calculate percentage
 * @param int $part
 * @param int $total
 * @param int $decimals
 * @return float
 */
function calculatePercentage($part, $total, $decimals = 1) {
    if ($total == 0) {
        return 0;
    }
    return round(($part / $total) * 100, $decimals);
}

/**
 * Truncate text
 * @param string $text
 * @param int $length
 * @param string $suffix
 * @return string
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Get election winner
 * @param PDO $pdo
 * @param int $election_id
 * @return array|null
 */
function getElectionWinner($pdo, $election_id) {
    $stmt = $pdo->prepare("SELECT c.*, COUNT(v.id) as vote_count 
                          FROM candidates c
                          LEFT JOIN votes v ON c.id = v.candidate_id
                          WHERE c.election_id = ?
                          GROUP BY c.id
                          ORDER BY vote_count DESC
                          LIMIT 1");
    $stmt->execute([$election_id]);
    return $stmt->fetch();
}

/**
 * Get total votes for election
 * @param PDO $pdo
 * @param int $election_id
 * @return int
 */
function getTotalVotes($pdo, $election_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE election_id = ?");
    $stmt->execute([$election_id]);
    return (int)$stmt->fetchColumn();
}

/**
 * Get total candidates for election
 * @param PDO $pdo
 * @param int $election_id
 * @return int
 */
function getTotalCandidates($pdo, $election_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM candidates WHERE election_id = ?");
    $stmt->execute([$election_id]);
    return (int)$stmt->fetchColumn();
}

/**
 * Get assigned voters count
 * @param PDO $pdo
 * @param int $election_id
 * @return int
 */
function getAssignedVotersCount($pdo, $election_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM election_voters WHERE election_id = ?");
    $stmt->execute([$election_id]);
    return (int)$stmt->fetchColumn();
}

/**
 * Check if election is active
 * @param array $election
 * @return bool
 */
function isElectionActive($election) {
    $now = time();
    $start = strtotime($election['start_date']);
    $end = strtotime($election['end_date']);
    
    return $election['status'] === 'active' && $now >= $start && $now <= $end;
}

/**
 * Generate random color for charts
 * @return string
 */
function randomColor() {
    return sprintf('#%06X', mt_rand(0, 0xFFFFFF));
}

/**
 * Sanitize filename
 * @param string $filename
 * @return string
 */
function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    return $filename;
}

/**
 * Check if string is valid URL
 * @param string $url
 * @return bool
 */
function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Send email notification (placeholder for future implementation)
 * @param string $to
 * @param string $subject
 * @param string $message
 * @return bool
 */
function sendEmailNotification($to, $subject, $message) {
    // TODO: Implement email sending using PHPMailer or similar
    // For now, just log it
    error_log("Email to: $to | Subject: $subject | Message: $message");
    return true;
}

/**
 * Log activity (for audit trail)
 * @param PDO $pdo
 * @param int $user_id
 * @param string $action
 * @param string $description
 */
function logActivity($pdo, $user_id, $action, $description) {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, created_at) 
                              VALUES (?, ?, ?, NOW())");
        $stmt->execute([$user_id, $action, $description]);
    } catch (PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

/**
 * Get user's IP address
 * @return string
 */
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * Debug function (only in development)
 * @param mixed $data
 */
function debug($data) {
    if (defined('DEBUG_MODE') && DEBUG_MODE) {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
    }
}

/**
 * Create success message
 * @param string $message
 * @return string
 */
function successMessage($message) {
    return '<div class="alert alert-success">' . htmlspecialchars($message) . '</div>';
}

/**
 * Create error message
 * @param string $message
 * @return string
 */
function errorMessage($message) {
    return '<div class="alert alert-error">' . htmlspecialchars($message) . '</div>';
}

/**
 * Create info message
 * @param string $message
 * @return string
 */
function infoMessage($message) {
    return '<div class="alert alert-info">' . htmlspecialchars($message) . '</div>';
}

/**
 * Redirect with message
 * @param string $url
 * @param string $message
 * @param string $type
 */
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit();
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

/**
 * Prevent direct access to this file
 */
if (basename($_SERVER['PHP_SELF']) === 'functions.php') {
    die('Direct access not permitted');
}
?>
<?php
/**
 * Common Header Navigation
 * Included in all pages for consistent navigation
 */

// Determine current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$is_voter = isset($_SESSION['role']) && $_SESSION['role'] === 'voter';
$is_logged_in = isset($_SESSION['user_id']);

// Get flash message if exists (check if function exists first)
$flash = function_exists('getFlashMessage') ? getFlashMessage() : null;
?>

<header class="site-header">
    <div class="header-container">
        <!-- Logo/Brand -->
        <div class="header-brand">
            <a href="<?php echo $is_admin ? '../admin/dashboard.php' : '../public/index.php'; ?>">
                <h1>🗳️ <?php echo defined('SITE_NAME') ? SITE_NAME : 'Voting System'; ?></h1>
            </a>
        </div>
        
        <!-- Navigation Menu -->
        <nav class="header-nav">
            <?php if ($is_logged_in): ?>
                
                <?php if ($is_admin): ?>
                    <!-- Admin Menu -->
                    <a href="../admin/dashboard.php" 
                       class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                        Dashboard
                    </a>
                    <a href="../admin/create_election.php" 
                       class="<?php echo $current_page === 'create_election.php' ? 'active' : ''; ?>">
                        Create Election
                    </a>
                    <a href="../admin/manage_elections.php" 
                       class="<?php echo $current_page === 'manage_elections.php' ? 'active' : ''; ?>">
                        Elections
                    </a>
                    <a href="../admin/view_results.php" 
                       class="<?php echo $current_page === 'view_results.php' ? 'active' : ''; ?>">
                        Results
                    </a>
                    <a href="../public/index.php">View Site</a>
                
                <?php else: ?>
                    <!-- Voter Menu -->
                    <a href="../public/index.php" 
                       class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                        Home
                    </a>
                    <a href="../public/vote.php" 
                       class="<?php echo $current_page === 'vote.php' ? 'active' : ''; ?>">
                        Vote
                    </a>
                    <a href="../public/results.php" 
                       class="<?php echo $current_page === 'results.php' ? 'active' : ''; ?>">
                        Results
                    </a>
                    <a href="../public/approved_products.php" 
                       class="<?php echo $current_page === 'approved_products.php' ? 'active' : ''; ?>">
                        Approved Products
                    </a>
                <?php endif; ?>
                
            <?php else: ?>
                <!-- Guest Menu -->
                <a href="../public/index.php" 
                   class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                    Home
                </a>
                <a href="../public/approved_products.php" 
                   class="<?php echo $current_page === 'approved_products.php' ? 'active' : ''; ?>">
                    Approved Products
                </a>
            <?php endif; ?>
        </nav>
        
        <!-- User Menu -->
        <div class="header-user">
            <?php if ($is_logged_in): ?>
                <div class="user-dropdown">
                    <button class="user-dropdown-btn">
                        <span class="user-icon">👤</span>
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <span class="dropdown-arrow">▼</span>
                    </button>
                    <div class="user-dropdown-menu">
                        <div class="dropdown-header">
                            <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                            <small><?php echo ucfirst($_SESSION['role']); ?></small>
                        </div>
                        <div class="dropdown-divider"></div>
                        <?php if ($is_admin): ?>
                            <a href="../admin/dashboard.php">Admin Dashboard</a>
                        <?php else: ?>
                            <a href="../public/vote.php">My Votes</a>
                        <?php endif; ?>
                        <a href="../public/logout.php" class="logout-link">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="../public/login.php" class="btn btn-primary btn-small">Login</a>
                <a href="../public/register.php" class="btn btn-secondary btn-small">Register</a>
            <?php endif; ?>
        </div>
        
        <!-- Mobile Menu Toggle -->
        <button class="mobile-menu-toggle" id="mobileMenuToggle">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>
</header>

<!-- Flash Messages -->
<?php if ($flash): ?>
    <div class="flash-message flash-<?php echo htmlspecialchars($flash['type']); ?>">
        <div class="flash-content">
            <?php echo htmlspecialchars($flash['message']); ?>
            <button class="flash-close" onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    </div>
<?php endif; ?>

<!-- Mobile Navigation Overlay -->
<div class="mobile-nav-overlay" id="mobileNavOverlay">
    <div class="mobile-nav-content">
        <button class="mobile-nav-close" id="mobileNavClose">×</button>
        
        <nav class="mobile-nav">
            <?php if ($is_logged_in): ?>
                <div class="mobile-user-info">
                    <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                    <small><?php echo ucfirst($_SESSION['role']); ?></small>
                </div>
                
                <?php if ($is_admin): ?>
                    <a href="../admin/dashboard.php">Dashboard</a>
                    <a href="../admin/create_election.php">Create Election</a>
                    <a href="../admin/manage_elections.php">Elections</a>
                    <a href="../admin/view_results.php">Results</a>
                    <a href="../public/index.php">View Site</a>
                <?php else: ?>
                    <a href="../public/index.php">Home</a>
                    <a href="../public/vote.php">Vote</a>
                    <a href="../public/results.php">Results</a>
                    <a href="../public/approved_products.php">Approved Products</a>
                <?php endif; ?>
                
                <a href="../public/logout.php" class="logout-link">Logout</a>
            <?php else: ?>
                <a href="../public/index.php">Home</a>
                <a href="../public/approved_products.php">Approved Products</a>
                <a href="../public/login.php">Login</a>
                <a href="../public/register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</div>

<script>
// User dropdown toggle
document.querySelector('.user-dropdown-btn')?.addEventListener('click', function() {
    this.parentElement.classList.toggle('active');
});

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const dropdown = document.querySelector('.user-dropdown');
    if (dropdown && !dropdown.contains(e.target)) {
        dropdown.classList.remove('active');
    }
});

// Mobile menu toggle
const mobileMenuToggle = document.getElementById('mobileMenuToggle');
const mobileNavOverlay = document.getElementById('mobileNavOverlay');
const mobileNavClose = document.getElementById('mobileNavClose');

mobileMenuToggle?.addEventListener('click', function() {
    mobileNavOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
});

mobileNavClose?.addEventListener('click', function() {
    mobileNavOverlay.classList.remove('active');
    document.body.style.overflow = '';
});

mobileNavOverlay?.addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// Auto-hide flash messages after 5 seconds
setTimeout(function() {
    const flashMessages = document.querySelectorAll('.flash-message');
    flashMessages.forEach(function(msg) {
        msg.style.opacity = '0';
        setTimeout(function() { msg.remove(); }, 300);
    });
}, 5000);
</script>

<style>
/* Header Styles */
.site-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1rem 0;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    position: sticky;
    top: 0;
    z-index: 1000;
}

.header-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 2rem;
}

.header-brand h1 {
    margin: 0;
    font-size: 1.5rem;
}

.header-brand a {
    color: white;
    text-decoration: none;
}

.header-nav {
    display: flex;
    gap: 1.5rem;
}

.header-nav a {
    color: white;
    text-decoration: none;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    transition: background 0.3s;
}

.header-nav a:hover,
.header-nav a.active {
    background: rgba(255,255,255,0.2);
}

.header-user {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

/* User Dropdown */
.user-dropdown {
    position: relative;
}

.user-dropdown-btn {
    background: rgba(255,255,255,0.2);
    border: none;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.user-dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    color: #333;
    min-width: 200px;
    border-radius: 5px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    margin-top: 0.5rem;
}

.user-dropdown.active .user-dropdown-menu {
    display: block;
}

.user-dropdown-menu a {
    display: block;
    padding: 0.75rem 1rem;
    color: #333;
    text-decoration: none;
}

.user-dropdown-menu a:hover {
    background: #f0f0f0;
}

.dropdown-header {
    padding: 1rem;
    border-bottom: 1px solid #ddd;
}

.logout-link {
    color: #d32f2f !important;
}

/* Mobile Menu */
.mobile-menu-toggle {
    display: none;
    flex-direction: column;
    gap: 4px;
    background: none;
    border: none;
    cursor: pointer;
}

.mobile-menu-toggle span {
    width: 25px;
    height: 3px;
    background: white;
    border-radius: 2px;
}

.mobile-nav-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 2000;
}

.mobile-nav-overlay.active {
    display: flex;
}

.mobile-nav-content {
    background: white;
    width: 80%;
    max-width: 300px;
    height: 100%;
    margin-left: auto;
    padding: 2rem;
}

.mobile-nav a {
    display: block;
    padding: 1rem;
    color: #333;
    text-decoration: none;
    border-bottom: 1px solid #eee;
}

/* Flash Messages */
.flash-message {
    position: fixed;
    top: 80px;
    right: 20px;
    max-width: 400px;
    z-index: 9999;
    animation: slideIn 0.3s ease;
}

.flash-content {
    padding: 1rem 1.5rem;
    border-radius: 5px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    position: relative;
}

.flash-success .flash-content {
    background: #4caf50;
    color: white;
}

.flash-error .flash-content {
    background: #f44336;
    color: white;
}

.flash-info .flash-content {
    background: #2196f3;
    color: white;
}

@keyframes slideIn {
    from {
        transform: translateX(400px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@media (max-width: 768px) {
    .header-nav, .header-user .btn {
        display: none;
    }
    
    .mobile-menu-toggle {
        display: flex;
    }
}
</style>
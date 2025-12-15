<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/functions.php';

// Get active elections
$stmt = $pdo->query("SELECT * FROM elections WHERE status = 'active' ORDER BY created_at DESC");
$active_elections = $stmt->fetchAll();

// Get approved products (winning candidates)
$stmt = $pdo->query("SELECT c.*, e.title as election_title FROM candidates c 
                     JOIN elections e ON c.election_id = e.id 
                     WHERE c.is_approved = 1 
                     ORDER BY c.approved_at DESC LIMIT 10");
$approved_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting System - Home</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="container">
        <div class="hero-section">
            <h1>Welcome to Our Voting System</h1>
            <p>Make your voice heard in company decisions</p>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-welcome">
                    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="../admin/dashboard.php" class="btn btn-primary">Go to Admin Dashboard</a>
                    <?php else: ?>
                        <a href="vote.php" class="btn btn-primary">Vote Now</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="cta-buttons">
                    <a href="login.php" class="btn btn-primary">Login</a>
                    <a href="register.php" class="btn btn-secondary">Register</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Active Elections Section -->
        <section class="active-elections">
            <h2>Active Elections</h2>
            <?php if (count($active_elections) > 0): ?>
                <div class="election-grid">
                    <?php foreach ($active_elections as $election): ?>
                        <div class="election-card">
                            <h3><?php echo htmlspecialchars($election['title']); ?></h3>
                            <p><?php echo htmlspecialchars($election['description']); ?></p>
                            <div class="election-meta">
                                <span class="date">Ends: <?php echo date('M d, Y', strtotime($election['end_date'])); ?></span>
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'voter'): ?>
                                    <?php if (hasUserVoted($pdo, $_SESSION['user_id'], $election['id'])): ?>
                                        <span class="badge voted">✓ Voted</span>
                                    <?php else: ?>
                                        <a href="vote.php?election_id=<?php echo $election['id']; ?>" class="btn btn-small">Vote Now</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="no-data">No active elections at the moment.</p>
            <?php endif; ?>
        </section>

        <!-- Approved Products Section -->
        <section class="approved-products">
            <h2>Recently Approved Products</h2>
            <?php if (count($approved_products) > 0): ?>
                <div class="product-grid">
                    <?php foreach ($approved_products as $product): ?>
                        <div class="product-card">
                            <?php if ($product['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php endif; ?>
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p><?php echo htmlspecialchars($product['description']); ?></p>
                            <span class="election-name">From: <?php echo htmlspecialchars($product['election_title']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="approved_products.php" class="btn btn-link">View All Approved Products →</a>
            <?php else: ?>
                <p class="no-data">No approved products yet.</p>
            <?php endif; ?>
        </section>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
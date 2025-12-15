<?php
session_start();
require_once '../inc/config.php';

// Get all approved products
$stmt = $pdo->query("SELECT c.*, e.title as election_title, e.end_date 
                     FROM candidates c 
                     JOIN elections e ON c.election_id = e.id 
                     WHERE c.is_approved = 1 
                     ORDER BY c.approved_at DESC");
$approved_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approved Products - Voting System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Approved Products & Proposals</h1>
            <p>Products and proposals that have been democratically approved by our team</p>
        </div>
        
        <?php if (count($approved_products) > 0): ?>
            <div class="products-grid">
                <?php foreach ($approved_products as $product): ?>
                    <div class="product-card-large">
                        <?php if ($product['image_url']): ?>
                            <div class="product-image">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            </div>
                        <?php endif; ?>
                        
                        <div class="product-content">
                            <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                            
                            <div class="product-meta">
                                <span class="badge badge-success">✓ Approved</span>
                                <span class="election-ref">From: <?php echo htmlspecialchars($product['election_title']); ?></span>
                            </div>
                            
                            <p class="product-description">
                                <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                            </p>
                            
                            <?php if ($product['approved_at']): ?>
                                <p class="approval-date">
                                    <small>Approved on: <?php echo date('F d, Y', strtotime($product['approved_at'])); ?></small>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($product['additional_info']): ?>
                                <div class="additional-info">
                                    <h4>Additional Information:</h4>
                                    <p><?php echo nl2br(htmlspecialchars($product['additional_info'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <h3>No Approved Products Yet</h3>
                <p>Products and proposals will appear here once they are approved through our voting system.</p>
                <a href="index.php" class="btn btn-primary">View Active Elections</a>
            </div>
        <?php endif; ?>
        
        <div class="page-footer">
            <a href="index.php" class="btn btn-secondary">← Back to Home</a>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
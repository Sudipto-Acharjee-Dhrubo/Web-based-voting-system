<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';

requireAdmin();

$error = '';
$success = '';

// Get all closed elections with results
$stmt = $pdo->query("SELECT e.*, 
                    SUM(CASE WHEN v.vote_choice = 'yes' THEN 1 ELSE 0 END) as yes_votes,
                    SUM(CASE WHEN v.vote_choice = 'no' THEN 1 ELSE 0 END) as no_votes,
                    COUNT(v.id) as total_votes
                    FROM elections e
                    LEFT JOIN votes v ON e.id = v.election_id
                    WHERE e.status = 'closed'
                    GROUP BY e.id
                    ORDER BY e.end_date DESC");
$closed_elections = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-sidebar">
            <h3>Admin Menu</h3>
            <nav class="admin-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="create_election.php">Create Election</a>
                <a href="manage_elections.php">Manage Elections</a>
                <a href="add_candidate.php">Add Candidate</a>
                <a href="manage_candidates.php">Manage Candidates</a>
                <a href="assign_voters.php">Assign Voters</a>
                <a href="view_results.php">View Results</a>
                <a href="publish_product.php" class="active">Final Results</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Closed Elections - Final Results</h1>
                <p>View the final outcomes of completed elections</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if (count($closed_elections) > 0): ?>
                <div class="dashboard-section">
                    <?php foreach ($closed_elections as $election): ?>
                        <div class="election-result-card">
                            <h2><?php echo htmlspecialchars($election['title']); ?></h2>
                            <p><?php echo htmlspecialchars($election['description']); ?></p>
                            
                            <div class="election-meta">
                                <span>Closed: <?php echo date('M d, Y', strtotime($election['end_date'])); ?></span>
                                <span>Total Votes: <?php echo $election['total_votes']; ?></span>
                            </div>
                            
                            <div class="yes-no-results-compact">
                                <div class="result-item">
                                    <span class="result-label">YES</span>
                                    <span class="result-value"><?php echo $election['yes_votes']; ?></span>
                                    <span class="result-percent">
                                        (<?php echo $election['total_votes'] > 0 ? round(($election['yes_votes'] / $election['total_votes']) * 100, 1) : 0; ?>%)
                                    </span>
                                </div>
                                
                                <div class="result-item">
                                    <span class="result-label">NO</span>
                                    <span class="result-value"><?php echo $election['no_votes']; ?></span>
                                    <span class="result-percent">
                                        (<?php echo $election['total_votes'] > 0 ? round(($election['no_votes'] / $election['total_votes']) * 100, 1) : 0; ?>%)
                                    </span>
                                </div>
                            </div>
                            
                            <?php if ($election['total_votes'] > 0): ?>
                                <?php if ($election['yes_votes'] > $election['no_votes']): ?>
                                    <div class="final-decision approved">
                                        <h3>✓ APPROVED</h3>
                                        <p>This proposal was accepted by the majority</p>
                                    </div>
                                <?php elseif ($election['no_votes'] > $election['yes_votes']): ?>
                                    <div class="final-decision rejected">
                                        <h3>✗ REJECTED</h3>
                                        <p>This proposal was rejected by the majority</p>
                                    </div>
                                <?php else: ?>
                                    <div class="final-decision tie">
                                        <h3>⚖️ TIE</h3>
                                        <p>Equal votes - requires additional decision</p>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="final-decision no-votes">
                                    <h3>No Votes Cast</h3>
                                    <p>This election received no votes</p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="action-footer">
                                <a href="view_results.php?election_id=<?php echo $election['id']; ?>" 
                                   class="btn btn-secondary">View Detailed Results</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <h3>No Closed Elections Yet</h3>
                    <p>Elections will appear here once they are closed and voting has ended.</p>
                    <a href="manage_elections.php" class="btn btn-primary">Manage Elections</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
    .election-result-card {
        background: white;
        padding: 2rem;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }
    
    .election-result-card h2 {
        color: #667eea;
        margin-bottom: 1rem;
    }
    
    .election-meta {
        display: flex;
        gap: 2rem;
        margin: 1rem 0;
        color: #666;
        font-size: 0.9rem;
    }
    
    .yes-no-results-compact {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin: 1.5rem 0;
    }
    
    .result-item {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        text-align: center;
    }
    
    .result-label {
        display: block;
        font-size: 0.9rem;
        color: #666;
        margin-bottom: 0.5rem;
    }
    
    .result-value {
        display: block;
        font-size: 2.5rem;
        font-weight: bold;
        color: #333;
    }
    
    .result-percent {
        display: block;
        font-size: 1.1rem;
        color: #666;
        margin-top: 0.5rem;
    }
    
    .final-decision {
        padding: 1.5rem;
        border-radius: 8px;
        text-align: center;
        margin: 1.5rem 0;
    }
    
    .final-decision h3 {
        margin: 0 0 0.5rem 0;
        font-size: 1.8rem;
    }
    
    .final-decision p {
        margin: 0;
    }
    
    .final-decision.approved {
        background: #e8f5e9;
        border: 2px solid #4caf50;
        color: #2e7d32;
    }
    
    .final-decision.rejected {
        background: #ffebee;
        border: 2px solid #f44336;
        color: #c62828;
    }
    
    .final-decision.tie {
        background: #fff3e0;
        border: 2px solid #ff9800;
        color: #e65100;
    }
    
    .final-decision.no-votes {
        background: #e3f2fd;
        border: 2px solid #2196f3;
        color: #1565c0;
    }
    
    .action-footer {
        text-align: center;
        margin-top: 1.5rem;
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publish Products - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-sidebar">
            <h3>Admin Menu</h3>
            <nav class="admin-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="create_election.php">Create Election</a>
                <a href="manage_elections.php">Manage Elections</a>
                <a href="add_candidate.php">Add Candidate</a>
                <a href="manage_candidates.php">Manage Candidates</a>
                <a href="assign_voters.php">Assign Voters</a>
                <a href="view_results.php">View Results</a>
                <a href="publish_product.php" class="active">Publish Products</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Publish Products</h1>
                <p>Approve winning candidates to display them publicly on the website</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <br><a href="../public/approved_products.php">View on Website →</a>
                </div>
            <?php endif; ?>
            
            <!-- Quick Publish for Selected Candidate -->
            <?php if ($selected_candidate && !$selected_candidate['is_approved']): ?>
                <div class="publish-preview">
                    <h2>Ready to Publish</h2>
                    <div class="product-preview-card">
                        <?php if ($selected_candidate['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($selected_candidate['image_url']); ?>" alt="">
                        <?php endif; ?>
                        <div class="preview-content">
                            <h3><?php echo htmlspecialchars($selected_candidate['name']); ?></h3>
                            <p class="election-badge">From: <?php echo htmlspecialchars($selected_candidate['election_title']); ?></p>
                            <p><?php echo htmlspecialchars($selected_candidate['description']); ?></p>
                            <div class="stats">
                                <span>🗳️ Received <?php echo $selected_candidate['vote_count']; ?> votes</span>
                            </div>
                            
                            <form method="POST" action="">
                                <input type="hidden" name="candidate_id" value="<?php echo $selected_candidate['id']; ?>">
                                <button type="submit" name="publish" class="btn btn-primary btn-large">
                                    ✓ Publish to Website
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Winning Candidates (Ready to Publish) -->
            <div class="dashboard-section">
                <h2>Winning Candidates (Ready to Publish)</h2>
                <?php if (count($winning_candidates) > 0): ?>
                    <div class="products-grid">
                        <?php foreach ($winning_candidates as $candidate): ?>
                            <div class="product-card">
                                <?php if ($candidate['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($candidate['image_url']); ?>" alt="">
                                <?php endif; ?>
                                <div class="product-info">
                                    <h3><?php echo htmlspecialchars($candidate['name']); ?></h3>
                                    <p class="election-name"><?php echo htmlspecialchars($candidate['election_title']); ?></p>
                                    <p><?php echo htmlspecialchars($candidate['description']); ?></p>
                                    
                                    <div class="vote-stats">
                                        <span class="badge badge-success">🏆 Winner</span>
                                        <span><?php echo $candidate['vote_count']; ?> votes</span>
                                    </div>
                                    
                                    <form method="POST" action="">
                                        <input type="hidden" name="candidate_id" value="<?php echo $candidate['id']; ?>">
                                        <button type="submit" name="publish" class="btn btn-primary btn-full">
                                            Publish to Website
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <p>No winning candidates ready to publish at the moment.</p>
                        <p>Winners appear here automatically when elections have votes.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Already Published Products -->
            <div class="dashboard-section">
                <h2>Published Products (Live on Website)</h2>
                <?php if (count($published_products) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>From Election</th>
                                <th>Votes Received</th>
                                <th>Published Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($published_products as $product): ?>
                                <tr>
                                    <td>
                                        <?php if ($product['image_url']): ?>
                                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                                 alt="" class="table-image">
                                        <?php endif; ?>
                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['election_title']); ?></td>
                                    <td><?php echo $product['vote_count']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($product['approved_at'])); ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="candidate_id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" name="unpublish" 
                                                    class="btn btn-small btn-danger"
                                                    onclick="return confirm('Remove this product from public view?')">
                                                Unpublish
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="page-footer">
                        <a href="../public/approved_products.php" class="btn btn-secondary" target="_blank">
                            View Public Page →
                        </a>
                    </div>
                <?php else: ?>
                    <p class="no-data">No products published yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
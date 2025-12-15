<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';

// Check if user is admin
requireAdmin();

// Get statistics
$stats = [];

// Total elections
$stmt = $pdo->query("SELECT COUNT(*) FROM elections");
$stats['total_elections'] = $stmt->fetchColumn();

// Active elections
$stmt = $pdo->query("SELECT COUNT(*) FROM elections WHERE status = 'active'");
$stats['active_elections'] = $stmt->fetchColumn();

// Total users
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'voter'");
$stats['total_voters'] = $stmt->fetchColumn();

// Total votes cast
$stmt = $pdo->query("SELECT COUNT(*) FROM votes");
$stats['total_votes'] = $stmt->fetchColumn();

// YES votes
$stmt = $pdo->query("SELECT COUNT(*) FROM votes WHERE vote_choice = 'yes'");
$stats['yes_votes'] = $stmt->fetchColumn();

// NO votes
$stmt = $pdo->query("SELECT COUNT(*) FROM votes WHERE vote_choice = 'no'");
$stats['no_votes'] = $stmt->fetchColumn();

// Total candidates
$stmt = $pdo->query("SELECT COUNT(*) FROM candidates");
$stats['total_candidates'] = $stmt->fetchColumn();

// Approved products
$stmt = $pdo->query("SELECT COUNT(*) FROM candidates WHERE is_approved = 1");
$stats['approved_products'] = $stmt->fetchColumn();

// Recent elections
$stmt = $pdo->query("SELECT * FROM elections ORDER BY created_at DESC LIMIT 5");
$recent_elections = $stmt->fetchAll();

// Recent votes
$stmt = $pdo->query("SELECT v.*, u.username, e.title as election_title, c.name as candidate_name
                     FROM votes v
                     JOIN users u ON v.user_id = u.id
                     JOIN elections e ON v.election_id = e.id
                     JOIN candidates c ON v.candidate_id = c.id
                     ORDER BY v.voted_at DESC LIMIT 10");
$recent_votes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Voting System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-sidebar">
            <h3>Admin Menu</h3>
            <nav class="admin-nav">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="create_election.php">Create Election</a>
                <a href="manage_elections.php">Manage Elections</a>
                <a href="add_candidate.php">Add Candidate</a>
                <a href="manage_candidates.php">Manage Candidates</a>
                <a href="assign_voters.php">Assign Voters</a>
                <a href="view_results.php">View Results</a>
                <a href="publish_product.php">Publish Products</a>
                <a href="../public/index.php">← Back to Site</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Admin Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <h3><?php echo $stats['total_elections']; ?></h3>
                    <p>Total Elections</p>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <h3><?php echo $stats['active_elections']; ?></h3>
                    <p>Active Elections</p>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <h3><?php echo $stats['total_voters']; ?></h3>
                    <p>Total Voters</p>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🗳️</div>
                    <h3><?php echo $stats['total_votes']; ?></h3>
                    <p>Total Votes</p>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #4caf50, #45a049);">
                    <div class="stat-icon">✓</div>
                    <h3><?php echo $stats['yes_votes']; ?></h3>
                    <p>YES Votes</p>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #f44336, #e53935);">
                    <div class="stat-icon">✗</div>
                    <h3><?php echo $stats['no_votes']; ?></h3>
                    <p>NO Votes</p>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📋</div>
                    <h3><?php echo $stats['total_candidates']; ?></h3>
                    <p>Total Candidates</p>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🎉</div>
                    <h3><?php echo $stats['approved_products']; ?></h3>
                    <p>Approved Products</p>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-buttons">
                    <a href="create_election.php" class="btn btn-primary">+ Create Election</a>
                    <a href="add_candidate.php" class="btn btn-secondary">+ Add Candidate</a>
                    <a href="assign_voters.php" class="btn btn-secondary">Assign Voters</a>
                    <a href="view_results.php" class="btn btn-secondary">View Results</a>
                </div>
            </div>
            
            <!-- Recent Elections -->
            <div class="dashboard-section">
                <h2>Recent Elections</h2>
                <?php if (count($recent_elections) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_elections as $election): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($election['title']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $election['status']; ?>">
                                            <?php echo ucfirst($election['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($election['start_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($election['end_date'])); ?></td>
                                    <td>
                                        <a href="view_results.php?election_id=<?php echo $election['id']; ?>" class="btn-link">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <a href="manage_elections.php" class="btn btn-link">View All Elections →</a>
                <?php else: ?>
                    <p class="no-data">No elections yet. <a href="create_election.php">Create your first election</a></p>
                <?php endif; ?>
            </div>
            
            <!-- Recent Votes Activity -->
            <div class="dashboard-section">
                <h2>Recent Voting Activity</h2>
                <?php if (count($recent_votes) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Voter</th>
                                <th>Election</th>
                                <th>Candidate</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_votes as $vote): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($vote['username']); ?></td>
                                    <td><?php echo htmlspecialchars($vote['election_title']); ?></td>
                                    <td><?php echo htmlspecialchars($vote['candidate_name']); ?></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($vote['voted_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="no-data">No votes cast yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
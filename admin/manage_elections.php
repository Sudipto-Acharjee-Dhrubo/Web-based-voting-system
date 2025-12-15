<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';

requireAdmin();

$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $election_id = (int)$_GET['id'];
    
    try {
        // Delete related records first
        $pdo->prepare("DELETE FROM votes WHERE election_id = ?")->execute([$election_id]);
        $pdo->prepare("DELETE FROM election_voters WHERE election_id = ?")->execute([$election_id]);
        $pdo->prepare("DELETE FROM candidates WHERE election_id = ?")->execute([$election_id]);
        $pdo->prepare("DELETE FROM elections WHERE id = ?")->execute([$election_id]);
        
        $success = 'Election deleted successfully';
    } catch (PDOException $e) {
        $error = 'Failed to delete election';
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $election_id = (int)$_POST['election_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE elections SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $election_id]);
        $success = 'Election status updated';
    } catch (PDOException $e) {
        $error = 'Failed to update status';
    }
}

// Get all elections with vote counts
$stmt = $pdo->query("SELECT e.*, 
                     COUNT(DISTINCT v.id) as total_votes,
                     COUNT(DISTINCT c.id) as total_candidates,
                     COUNT(DISTINCT ev.user_id) as assigned_voters
                     FROM elections e
                     LEFT JOIN votes v ON e.id = v.election_id
                     LEFT JOIN candidates c ON e.id = c.election_id
                     LEFT JOIN election_voters ev ON e.id = ev.election_id
                     GROUP BY e.id
                     ORDER BY e.created_at DESC");
$elections = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Elections - Admin</title>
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
                <a href="manage_elections.php" class="active">Manage Elections</a>
                <a href="add_candidate.php">Add Candidate</a>
                <a href="manage_candidates.php">Manage Candidates</a>
                <a href="assign_voters.php">Assign Voters</a>
                <a href="view_results.php">View Results</a>
                <a href="publish_product.php">Publish Products</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Manage Elections</h1>
                <a href="create_election.php" class="btn btn-primary">+ Create New Election</a>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if (count($elections) > 0): ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Candidates</th>
                                <th>Voters</th>
                                <th>Votes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($elections as $election): ?>
                                <tr>
                                    <td><?php echo $election['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($election['title']); ?></strong>
                                        <br><small><?php echo substr(htmlspecialchars($election['description']), 0, 50); ?>...</small>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="election_id" value="<?php echo $election['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="status-select">
                                                <option value="draft" <?php echo $election['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                                <option value="active" <?php echo $election['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="closed" <?php echo $election['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($election['start_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($election['end_date'])); ?></td>
                                    <td><?php echo $election['total_candidates']; ?></td>
                                    <td><?php echo $election['assigned_voters']; ?></td>
                                    <td><?php echo $election['total_votes']; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="view_results.php?election_id=<?php echo $election['id']; ?>" 
                                               class="btn btn-small btn-secondary" title="View Results">📊</a>
                                            <a href="add_candidate.php?election_id=<?php echo $election['id']; ?>" 
                                               class="btn btn-small btn-secondary" title="Add Candidates">➕</a>
                                            <a href="assign_voters.php?election_id=<?php echo $election['id']; ?>" 
                                               class="btn btn-small btn-secondary" title="Assign Voters">👥</a>
                                            <a href="?delete=1&id=<?php echo $election['id']; ?>" 
                                               class="btn btn-small btn-danger" 
                                               onclick="return confirm('Are you sure? This will delete all votes and candidates!')"
                                               title="Delete">🗑️</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="info-box">
                    <h3>Legend:</h3>
                    <ul>
                        <li><strong>Draft:</strong> Election is being prepared, not visible to voters</li>
                        <li><strong>Active:</strong> Voting is open, voters can cast their votes</li>
                        <li><strong>Closed:</strong> Voting has ended, results are final</li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <h3>No Elections Yet</h3>
                    <p>Get started by creating your first election!</p>
                    <a href="create_election.php" class="btn btn-primary">Create Election</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
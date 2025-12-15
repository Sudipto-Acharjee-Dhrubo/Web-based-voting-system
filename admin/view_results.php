<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';

requireAdmin();

// Get election ID
$election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

// Get all elections for dropdown
$stmt = $pdo->query("SELECT id, title FROM elections ORDER BY created_at DESC");
$elections = $stmt->fetchAll();

$election = null;
$results = [];
$vote_details = [];

if ($election_id > 0) {
    // Get election details
    $stmt = $pdo->prepare("SELECT * FROM elections WHERE id = ?");
    $stmt->execute([$election_id]);
    $election = $stmt->fetch();
    
    if ($election) {
        // Get results with vote counts (YES/NO format)
        $stmt = $pdo->prepare("SELECT 
                               SUM(CASE WHEN vote_choice = 'yes' THEN 1 ELSE 0 END) as yes_votes,
                               SUM(CASE WHEN vote_choice = 'no' THEN 1 ELSE 0 END) as no_votes,
                               COUNT(*) as total_votes
                               FROM votes 
                               WHERE election_id = ?");
        $stmt->execute([$election_id]);
        $vote_data = $stmt->fetch();
        
        $yes_votes = $vote_data['yes_votes'] ?? 0;
        $no_votes = $vote_data['no_votes'] ?? 0;
        $total_votes = $vote_data['total_votes'] ?? 0;
        
        // Get detailed vote information
        $stmt = $pdo->prepare("SELECT v.*, u.username, u.full_name, c.name as candidate_name
                               FROM votes v
                               JOIN users u ON v.user_id = u.id
                               JOIN candidates c ON v.candidate_id = c.id
                               WHERE v.election_id = ?
                               ORDER BY v.voted_at DESC");
        $stmt->execute([$election_id]);
        $vote_details = $stmt->fetchAll();
        
        // Calculate statistics
        $total_votes = array_sum(array_column($results, 'vote_count'));
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM election_voters WHERE election_id = ?");
        $stmt->execute([$election_id]);
        $total_voters = $stmt->fetchColumn();
        
        $participation_rate = $total_voters > 0 ? round(($total_votes / $total_voters) * 100, 1) : 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="view_results.php" class="active">View Results</a>
                <a href="publish_product.php">Publish Products</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Election Results (Admin View)</h1>
            </div>
            
            <!-- Election Selector -->
            <div class="form-container">
                <form method="GET" action="" class="filter-form">
                    <div class="form-group">
                        <label for="election_id">Select Election:</label>
                        <select name="election_id" id="election_id" onchange="this.form.submit()">
                            <option value="0">-- Choose Election --</option>
                            <?php foreach ($elections as $elec): ?>
                                <option value="<?php echo $elec['id']; ?>" 
                                        <?php echo $election_id == $elec['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($elec['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            
            <?php if ($election): ?>
                <!-- Election Details -->
                <div class="election-details">
                    <h2><?php echo htmlspecialchars($election['title']); ?></h2>
                    <p><?php echo htmlspecialchars($election['description']); ?></p>
                    <div class="election-meta">
                        <span class="badge badge-<?php echo $election['status']; ?>">
                            <?php echo ucfirst($election['status']); ?>
                        </span>
                        <span>Start: <?php echo date('M d, Y', strtotime($election['start_date'])); ?></span>
                        <span>End: <?php echo date('M d, Y', strtotime($election['end_date'])); ?></span>
                    </div>
                </div>
                
                <!-- Statistics -->
                <div class="stats-row">
                    <div class="stat-card">
                        <h3><?php echo $total_votes; ?></h3>
                        <p>Total Votes Cast</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_voters; ?></h3>
                        <p>Eligible Voters</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $participation_rate; ?>%</h3>
                        <p>Participation Rate</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo count($results ?? []); ?></h3>
                        <p>Total Candidates</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #4caf50, #45a049);">
                        <h3><?php echo $yes_votes; ?></h3>
                        <p>YES Votes</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f44336, #e53935);">
                        <h3><?php echo $no_votes; ?></h3>
                        <p>NO Votes</p>
                    </div>
                </div>
                
                <!-- Chart -->
                <?php if ($total_votes > 0): ?>
                    <div class="chart-container">
                        <canvas id="resultsChart"></canvas>
                    </div>
                    
                    <!-- YES/NO Results Display -->
                    <div class="yes-no-results">
                        <div class="vote-result-card vote-yes">
                            <div class="vote-icon">✓</div>
                            <div class="vote-count"><?php echo $yes_votes; ?></div>
                            <div class="vote-label">YES Votes</div>
                            <div class="vote-percentage">
                                <?php echo $total_votes > 0 ? round(($yes_votes / $total_votes) * 100, 1) : 0; ?>%
                            </div>
                        </div>
                        
                        <div class="vote-result-card vote-no">
                            <div class="vote-icon">✗</div>
                            <div class="vote-count"><?php echo $no_votes; ?></div>
                            <div class="vote-label">NO Votes</div>
                            <div class="vote-percentage">
                                <?php echo $total_votes > 0 ? round(($no_votes / $total_votes) * 100, 1) : 0; ?>%
                            </div>
                        </div>
                    </div>
                    
                    <!-- Decision Result -->
                    <div class="dashboard-section">
                        <h2>Final Decision</h2>
                        <?php if ($yes_votes > $no_votes): ?>
                            <div class="alert alert-success">
                                <h3>✓ Proposal APPROVED</h3>
                                <p>YES votes won with <?php echo $yes_votes; ?> votes (<?php echo round(($yes_votes / $total_votes) * 100, 1); ?>%)</p>
                            </div>
                        <?php elseif ($no_votes > $yes_votes): ?>
                            <div class="alert alert-error">
                                <h3>✗ Proposal REJECTED</h3>
                                <p>NO votes won with <?php echo $no_votes; ?> votes (<?php echo round(($no_votes / $total_votes) * 100, 1); ?>%)</p>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <h3>⚖️ TIE RESULT</h3>
                                <p>Equal votes: <?php echo $yes_votes; ?> YES vs <?php echo $no_votes; ?> NO</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Results Table -->
                    <div class="dashboard-section">
                        <h2>Detailed Results</h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Choice</th>
                                    <th>Votes</th>
                                    <th>Percentage</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong style="color: #4caf50;">✓ YES</strong></td>
                                    <td><?php echo $yes_votes; ?></td>
                                    <td><?php echo round(($yes_votes / $total_votes) * 100, 1); ?>%</td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo round(($yes_votes / $total_votes) * 100, 1); ?>%; background: #4caf50;"></div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong style="color: #f44336;">✗ NO</strong></td>
                                    <td><?php echo $no_votes; ?></td>
                                    <td><?php echo round(($no_votes / $total_votes) * 100, 1); ?>%</td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo round(($no_votes / $total_votes) * 100, 1); ?>%; background: #f44336;"></div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Vote Details (Admin Only) -->
                    <div class="dashboard-section">
                        <h2>Vote Audit Log</h2>
                        <?php if (count($vote_details) > 0): ?>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Voter</th>
                                        <th>Full Name</th>
                                        <th>Voted For</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($vote_details as $vote): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($vote['username']); ?></td>
                                            <td><?php echo htmlspecialchars($vote['full_name']); ?></td>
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
                    
                    <!-- Export Options -->
                    <div class="export-section">
                        <h3>Export Results</h3>
                        <button onclick="exportToCSV()" class="btn btn-secondary">📊 Export to CSV</button>
                        <button onclick="window.print()" class="btn btn-secondary">🖨️ Print Results</button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <p>No votes cast yet in this election.</p>
                    </div>
                <?php endif; ?>
                
            <?php elseif ($election_id > 0): ?>
                <div class="alert alert-error">Election not found.</div>
            <?php else: ?>
                <div class="alert alert-info">Please select an election to view results.</div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if ($election && $total_votes > 0): ?>
    <script>
        const ctx = document.getElementById('resultsChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['YES', 'NO'],
                datasets: [{
                    data: [<?php echo $yes_votes; ?>, <?php echo $no_votes; ?>],
                    backgroundColor: [
                        'rgba(76, 175, 80, 0.8)',
                        'rgba(244, 67, 54, 0.8)'
                    ],
                    borderColor: [
                        'rgba(76, 175, 80, 1)',
                        'rgba(244, 67, 54, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { size: 16 },
                            padding: 20
                        }
                    },
                    title: {
                        display: true,
                        text: 'Vote Distribution',
                        font: { size: 20 }
                    }
                }
            }
        });
        
        function exportToCSV() {
            const yesVotes = <?php echo $yes_votes; ?>;
            const noVotes = <?php echo $no_votes; ?>;
            const totalVotes = <?php echo $total_votes; ?>;
            
            let csv = 'Choice,Votes,Percentage\n';
            csv += `YES,${yesVotes},${((yesVotes / totalVotes) * 100).toFixed(1)}%\n`;
            csv += `NO,${noVotes},${((noVotes / totalVotes) * 100).toFixed(1)}%\n`;
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'election_results_<?php echo $election_id; ?>.csv';
            a.click();
        }
    </script>
    
    <style>
    .yes-no-results {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin: 2rem 0;
    }
    
    .vote-result-card {
        background: white;
        padding: 2rem;
        border-radius: 15px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .vote-yes { border: 3px solid #4caf50; }
    .vote-no { border: 3px solid #f44336; }
    
    .vote-result-card .vote-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
    }
    
    .vote-yes .vote-icon { color: #4caf50; }
    .vote-no .vote-icon { color: #f44336; }
    
    .vote-result-card .vote-count {
        font-size: 3rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    
    .vote-yes .vote-count { color: #4caf50; }
    .vote-no .vote-count { color: #f44336; }
    
    .vote-result-card .vote-label {
        font-size: 1.2rem;
        color: #666;
        margin-bottom: 0.5rem;
    }
    
    .vote-result-card .vote-percentage {
        font-size: 1.5rem;
        font-weight: bold;
        color: #333;
    }
    
    @media (max-width: 768px) {
        .yes-no-results { grid-template-columns: 1fr; }
    }
    </style>
    <?php endif; ?>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/functions.php';

$election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

if ($election_id === 0) {
    header('Location: index.php');
    exit();
}

// Get election details
$stmt = $pdo->prepare("SELECT * FROM elections WHERE id = ?");
$stmt->execute([$election_id]);
$election = $stmt->fetch();

if (!$election) {
    die('Election not found');
}

// Get vote results (YES/NO format)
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

// Get total eligible voters
$stmt = $pdo->prepare("SELECT COUNT(*) FROM election_voters WHERE election_id = ?");
$stmt->execute([$election_id]);
$total_voters = $stmt->fetchColumn();

$participation_rate = $total_voters > 0 ? round(($total_votes / $total_voters) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results - <?php echo htmlspecialchars($election['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="container">
        <div class="results-header">
            <h1>Election Results</h1>
            <h2><?php echo htmlspecialchars($election['title']); ?></h2>
            <p><?php echo htmlspecialchars($election['description']); ?></p>
            
            <div class="stats-row">
                <div class="stat-card">
                    <h3><?php echo $total_votes; ?></h3>
                    <p>Total Votes</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $total_voters; ?></h3>
                    <p>Eligible Voters</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $participation_rate; ?>%</h3>
                    <p>Participation Rate</p>
                </div>
            </div>
        </div>
        
        <!-- Chart -->
        <div class="chart-container">
            <canvas id="resultsChart"></canvas>
        </div>
        
        <!-- YES/NO Results -->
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
        <div class="decision-result">
            <?php if ($total_votes > 0): ?>
                <?php if ($yes_votes > $no_votes): ?>
                    <div class="alert alert-success">
                        <h3>✓ Proposal APPROVED</h3>
                        <p>The majority voted YES (<?php echo $yes_votes; ?> vs <?php echo $no_votes; ?>)</p>
                    </div>
                <?php elseif ($no_votes > $yes_votes): ?>
                    <div class="alert alert-error">
                        <h3>✗ Proposal REJECTED</h3>
                        <p>The majority voted NO (<?php echo $no_votes; ?> vs <?php echo $yes_votes; ?>)</p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <h3>⚖️ TIE</h3>
                        <p>Equal votes on both sides (<?php echo $yes_votes; ?> vs <?php echo $no_votes; ?>)</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    <h3>No votes cast yet</h3>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Detailed Results Table -->
        <div class="results-table">
            <h3>Detailed Breakdown</h3>
            <table>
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
                        <td><?php echo $total_votes > 0 ? round(($yes_votes / $total_votes) * 100, 1) : 0; ?>%</td>
                        <td>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $total_votes > 0 ? round(($yes_votes / $total_votes) * 100, 1) : 0; ?>%; background: #4caf50;"></div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td><strong style="color: #f44336;">✗ NO</strong></td>
                        <td><?php echo $no_votes; ?></td>
                        <td><?php echo $total_votes > 0 ? round(($no_votes / $total_votes) * 100, 1) : 0; ?>%</td>
                        <td>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $total_votes > 0 ? round(($no_votes / $total_votes) * 100, 1) : 0; ?>%; background: #f44336;"></div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="results-footer">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin'): ?>
                <a href="../admin/view_results.php?election_id=<?php echo $election_id; ?>" class="btn btn-primary">
                    Admin View
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Chart.js configuration for YES/NO voting
        const ctx = document.getElementById('resultsChart').getContext('2d');
        const resultsChart = new Chart(ctx, {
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
                            font: {
                                size: 16
                            },
                            padding: 20
                        }
                    },
                    title: {
                        display: true,
                        text: 'Vote Distribution',
                        font: {
                            size: 20
                        }
                    }
                }
            }
        });
    </script>
    
    <style>
    /* YES/NO Results Styling */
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
        transition: transform 0.3s ease;
    }
    
    .vote-result-card:hover {
        transform: translateY(-5px);
    }
    
    .vote-yes {
        border: 3px solid #4caf50;
    }
    
    .vote-no {
        border: 3px solid #f44336;
    }
    
    .vote-result-card .vote-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
    }
    
    .vote-yes .vote-icon {
        color: #4caf50;
    }
    
    .vote-no .vote-icon {
        color: #f44336;
    }
    
    .vote-result-card .vote-count {
        font-size: 3rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    
    .vote-yes .vote-count {
        color: #4caf50;
    }
    
    .vote-no .vote-count {
        color: #f44336;
    }
    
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
    
    .decision-result {
        margin: 2rem 0;
    }
    
    .decision-result .alert h3 {
        margin: 0 0 0.5rem 0;
        font-size: 1.8rem;
    }
    
    @media (max-width: 768px) {
        .yes-no-results {
            grid-template-columns: 1fr;
        }
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
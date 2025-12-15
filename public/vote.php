<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';
require_once '../inc/functions.php';

// Check if user is logged in as voter
requireVoter();

$error = '';
$success = '';

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote_choice'])) {
    $vote_choice = $_POST['vote_choice']; // 'yes' or 'no'
    $election_id = (int)$_POST['election_id'];
    $user_id = $_SESSION['user_id'];
    
    try {
        // Check if user has already voted
        if (hasUserVoted($pdo, $user_id, $election_id)) {
            $error = 'You have already voted in this election';
        } else {
            // Check if user is assigned to this election
            $stmt = $pdo->prepare("SELECT * FROM election_voters WHERE election_id = ? AND user_id = ?");
            $stmt->execute([$election_id, $user_id]);
            
            $isAssigned = $stmt->fetch();
            
            // If not assigned, auto-assign the voter
            if (!$isAssigned) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO election_voters (election_id, user_id, assigned_at) VALUES (?, ?, NOW())");
                    $stmt->execute([$election_id, $user_id]);
                } catch (PDOException $e) {
                    // Ignore duplicate entry errors
                }
            }
            
            // Now insert the vote
            $stmt = $pdo->prepare("INSERT INTO votes (election_id, candidate_id, user_id, vote_choice, voted_at) 
                                  VALUES (?, NULL, ?, ?, NOW())");
            $stmt->execute([$election_id, $user_id, $vote_choice]);
            
            $success = 'Your vote has been recorded successfully!';
        }
    } catch (PDOException $e) {
        $error = 'Failed to record vote. Please try again. Error: ' . $e->getMessage();
    }
}

// Get election to vote on
$election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;
$election = null;
$candidates = [];

if ($election_id > 0) {
    // Get specific election
    $stmt = $pdo->prepare("SELECT * FROM elections WHERE id = ? AND status = 'active'");
    $stmt->execute([$election_id]);
    $election = $stmt->fetch();
} else {
    // Get all active elections assigned to this voter
    $stmt = $pdo->prepare("SELECT DISTINCT e.* FROM elections e
                          JOIN election_voters ev ON e.id = ev.election_id
                          WHERE ev.user_id = ? AND e.status = 'active'
                          ORDER BY e.end_date ASC");
    $stmt->execute([$_SESSION['user_id']]);
    $assigned_elections = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote - Voting System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="container">
        <h1>Cast Your Vote</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
                <br><a href="results.php?election_id=<?php echo $election_id; ?>">View Results</a>
            </div>
        <?php endif; ?>
        
        <?php if ($election): ?>
            <!-- Specific Election Voting -->
            <div class="election-details">
                <h2><?php echo htmlspecialchars($election['title']); ?></h2>
                <p><?php echo htmlspecialchars($election['description']); ?></p>
                <p class="election-meta">
                    <strong>Ends:</strong> <?php echo date('F d, Y \a\t h:i A', strtotime($election['end_date'])); ?>
                </p>
            </div>
            
            <?php if (hasUserVoted($pdo, $_SESSION['user_id'], $election_id)): ?>
                <div class="alert alert-info">
                    <strong>✓ You have already voted in this election</strong>
                    <br><a href="results.php?election_id=<?php echo $election_id; ?>">View Results</a>
                </div>
            <?php else: ?>
                <form method="POST" action="" class="vote-form">
                    <input type="hidden" name="election_id" value="<?php echo $election['id']; ?>">
                    
                    <h3>Cast Your Vote:</h3>
                    <p style="text-align: center; color: #666; margin-bottom: 2rem;">
                        Choose YES to approve this proposal, or NO to reject it.
                    </p>
                    
                    <div class="yes-no-buttons">
                        <button type="submit" name="vote_choice" value="yes" class="btn-vote btn-vote-yes"
                                onclick="return confirm('Vote YES for this proposal?')">
                            <span class="vote-icon">✓</span>
                            <span class="vote-text">YES</span>
                            <span class="vote-subtext">I Approve</span>
                        </button>
                        
                        <button type="submit" name="vote_choice" value="no" class="btn-vote btn-vote-no"
                                onclick="return confirm('Vote NO for this proposal?')">
                            <span class="vote-icon">✗</span>
                            <span class="vote-text">NO</span>
                            <span class="vote-subtext">I Reject</span>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
            
        <?php elseif (isset($assigned_elections) && count($assigned_elections) > 0): ?>
            <!-- List of Elections -->
            <h2>Your Assigned Elections</h2>
            <div class="election-grid">
                <?php foreach ($assigned_elections as $elec): ?>
                    <div class="election-card">
                        <h3><?php echo htmlspecialchars($elec['title']); ?></h3>
                        <p><?php echo htmlspecialchars($elec['description']); ?></p>
                        <div class="election-meta">
                            <span>Ends: <?php echo date('M d, Y', strtotime($elec['end_date'])); ?></span>
                            <?php if (hasUserVoted($pdo, $_SESSION['user_id'], $elec['id'])): ?>
                                <span class="badge voted">✓ Voted</span>
                                <a href="results.php?election_id=<?php echo $elec['id']; ?>" class="btn btn-small">View Results</a>
                            <?php else: ?>
                                <a href="vote.php?election_id=<?php echo $elec['id']; ?>" class="btn btn-primary btn-small">Vote Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
        <?php else: ?>
            <div class="alert alert-info">
                <p>No active elections assigned to you at the moment.</p>
                <a href="index.php" class="btn btn-secondary">Back to Home</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="../assets/js/main.js"></script>
    
    <style>
    /* YES/NO Voting Buttons */
    .yes-no-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin: 2rem 0;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }
    
    .btn-vote {
        padding: 3rem 2rem;
        border: 3px solid;
        border-radius: 15px;
        font-size: 1.2rem;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
        background: white;
    }
    
    .btn-vote-yes {
        border-color: #4caf50;
        color: #4caf50;
    }
    
    .btn-vote-yes:hover {
        background: #4caf50;
        color: white;
        transform: translateY(-5px) scale(1.05);
        box-shadow: 0 10px 25px rgba(76, 175, 80, 0.3);
    }
    
    .btn-vote-no {
        border-color: #f44336;
        color: #f44336;
    }
    
    .btn-vote-no:hover {
        background: #f44336;
        color: white;
        transform: translateY(-5px) scale(1.05);
        box-shadow: 0 10px 25px rgba(244, 67, 54, 0.3);
    }
    
    .vote-icon {
        font-size: 3rem;
        font-weight: bold;
    }
    
    .vote-text {
        font-size: 2rem;
    }
    
    .vote-subtext {
        font-size: 0.9rem;
        opacity: 0.8;
    }
    
    @media (max-width: 768px) {
        .yes-no-buttons {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        
        .btn-vote {
            padding: 2rem 1.5rem;
        }
        
        .vote-icon {
            font-size: 2rem;
        }
        
        .vote-text {
            font-size: 1.5rem;
        }
    }
    </style>
</body>
</html>
<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';

requireAdmin();

$error = '';
$success = '';

// Get all elections
$stmt = $pdo->query("SELECT id, title, status FROM elections ORDER BY created_at DESC");
$elections = $stmt->fetchAll();

// Get all voters
$stmt = $pdo->query("SELECT id, username, email, full_name FROM users WHERE role = 'voter' AND is_active = 1 ORDER BY username");
$voters = $stmt->fetchAll();

$selected_election = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;
$assigned_voters = [];

if ($selected_election > 0) {
    // Get already assigned voters for this election
    $stmt = $pdo->prepare("SELECT user_id FROM election_voters WHERE election_id = ?");
    $stmt->execute([$selected_election]);
    $assigned_voters = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $election_id = (int)$_POST['election_id'];
    $selected_voters = isset($_POST['voters']) ? $_POST['voters'] : [];
    
    if (empty($election_id)) {
        $error = 'Please select an election';
    } else {
        try {
            // Remove all existing assignments for this election
            $stmt = $pdo->prepare("DELETE FROM election_voters WHERE election_id = ?");
            $stmt->execute([$election_id]);
            
            // If voters are selected, insert new assignments
            if (!empty($selected_voters)) {
                $stmt = $pdo->prepare("INSERT INTO election_voters (election_id, user_id, assigned_at) VALUES (?, ?, NOW())");
                
                foreach ($selected_voters as $voter_id) {
                    $stmt->execute([$election_id, (int)$voter_id]);
                }
                
                $success = count($selected_voters) . ' voter(s) assigned successfully!';
            } else {
                $success = 'All voter assignments cleared. Any voter can now participate in this election.';
            }
            
            $selected_election = $election_id;
            
            // Refresh assigned voters
            $stmt = $pdo->prepare("SELECT user_id FROM election_voters WHERE election_id = ?");
            $stmt->execute([$selected_election]);
            $assigned_voters = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            $error = 'Failed to assign voters. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Voters - Admin</title>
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
                <a href="assign_voters.php" class="active">Assign Voters</a>
                <a href="view_results.php">View Results</a>
                <a href="publish_product.php">Publish Products</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Assign Voters to Election</h1>
                <p>Select which voters can participate in each election</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if (count($elections) === 0): ?>
                <div class="alert alert-info">
                    <strong>No elections found!</strong>
                    <br>You need to <a href="create_election.php">create an election</a> first.
                </div>
            <?php elseif (count($voters) === 0): ?>
                <div class="alert alert-info">
                    <strong>No voters found!</strong>
                    <br>Users need to register as voters first.
                </div>
            <?php else: ?>
                <div class="form-container">
                    <form method="POST" action="" class="admin-form">
                        <div class="form-group">
                            <label for="election_id">Select Election *</label>
                            <select id="election_id" name="election_id" required onchange="this.form.submit()">
                                <option value="">-- Choose Election --</option>
                                <?php foreach ($elections as $election): ?>
                                    <option value="<?php echo $election['id']; ?>" 
                                            <?php echo ($selected_election == $election['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($election['title']); ?> 
                                        (<?php echo ucfirst($election['status']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <?php if ($selected_election > 0): ?>
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" id="select_all"> 
                                    <strong>Select/Deselect All Voters</strong>
                                </label>
                            </div>
                            
                            <div class="voters-grid">
                                <?php foreach ($voters as $voter): ?>
                                    <div class="voter-checkbox">
                                        <label>
                                            <input type="checkbox" name="voters[]" value="<?php echo $voter['id']; ?>" 
                                                   class="voter-checkbox-item"
                                                   <?php echo in_array($voter['id'], $assigned_voters) ? 'checked' : ''; ?>>
                                            <div class="voter-info">
                                                <strong><?php echo htmlspecialchars($voter['username']); ?></strong>
                                                <small><?php echo htmlspecialchars($voter['email']); ?></small>
                                                <?php if ($voter['full_name']): ?>
                                                    <small><?php echo htmlspecialchars($voter['full_name']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Save Voter Assignments</button>
                                <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        <?php endif; ?>
                    </form>
                    
                    <?php if ($selected_election > 0 && count($assigned_voters) > 0): ?>
                        <div class="info-box">
                            <h3>Currently Assigned: <?php echo count($assigned_voters); ?> voter(s)</h3>
                            <p>Only these voters can participate in this election.</p>
                        </div>
                    <?php elseif ($selected_election > 0 && count($assigned_voters) === 0): ?>
                        <div class="info-box" style="border-color: #4caf50; background: #e8f5e9;">
                            <h3>✓ Open Election</h3>
                            <p>No specific voters assigned. All voters can participate in this election.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Select/Deselect All functionality
        document.getElementById('select_all')?.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.voter-checkbox-item');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // Update "Select All" state when individual checkboxes change
        document.querySelectorAll('.voter-checkbox-item').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allCheckboxes = document.querySelectorAll('.voter-checkbox-item');
                const checkedCheckboxes = document.querySelectorAll('.voter-checkbox-item:checked');
                const selectAll = document.getElementById('select_all');
                
                if (selectAll) {
                    selectAll.checked = allCheckboxes.length === checkedCheckboxes.length;
                }
            });
        });
    </script>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
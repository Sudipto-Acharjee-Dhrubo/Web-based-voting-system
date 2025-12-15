<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';

requireAdmin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'];
    
    // Validation
    if (empty($title) || empty($description) || empty($start_date) || empty($end_date)) {
        $error = 'Please fill in all required fields';
    } elseif (strtotime($end_date) <= strtotime($start_date)) {
        $error = 'End date must be after start date';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO elections (title, description, start_date, end_date, status, created_by, created_at) 
                                  VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$title, $description, $start_date, $end_date, $status, $_SESSION['user_id']]);
            
            $election_id = $pdo->lastInsertId();
            $success = 'Election created successfully!';
            
            // Redirect to add candidates
            header("Location: add_candidate.php?election_id=$election_id&created=success");
            exit();
        } catch (PDOException $e) {
            $error = 'Failed to create election. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Election - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-sidebar">
            <h3>Admin Menu</h3>
            <nav class="admin-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="create_election.php" class="active">Create Election</a>
                <a href="manage_elections.php">Manage Elections</a>
                <a href="add_candidate.php">Add Candidate</a>
                <a href="manage_candidates.php">Manage Candidates</a>
                <a href="assign_voters.php">Assign Voters</a>
                <a href="view_results.php">View Results</a>
                <a href="publish_product.php">Publish Products</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Create New Election</h1>
                <p>Set up a new voting election or proposal</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" action="" class="admin-form">
                    <div class="form-group">
                        <label for="title">Election Title *</label>
                        <input type="text" id="title" name="title" required 
                               placeholder="e.g., New Software Purchase Decision"
                               value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>">
                        <small>A clear, descriptive title for the election</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="5" required 
                                  placeholder="Provide details about what voters are deciding on..."><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                        <small>Explain what this election is about and what voters need to know</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date">Start Date *</label>
                            <input type="datetime-local" id="start_date" name="start_date" required
                                   value="<?php echo isset($start_date) ? $start_date : date('Y-m-d\TH:i'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">End Date *</label>
                            <input type="datetime-local" id="end_date" name="end_date" required
                                   value="<?php echo isset($end_date) ? $end_date : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Election Status *</label>
                        <select id="status" name="status" required>
                            <option value="draft" <?php echo (isset($status) && $status === 'draft') ? 'selected' : ''; ?>>
                                Draft (not visible to voters)
                            </option>
                            <option value="active" <?php echo (isset($status) && $status === 'active') ? 'selected' : ''; ?>>
                                Active (voters can vote)
                            </option>
                            <option value="closed" <?php echo (isset($status) && $status === 'closed') ? 'selected' : ''; ?>>
                                Closed (voting ended)
                            </option>
                        </select>
                        <small>You can change this status later</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Create Election</button>
                        <a href="manage_elections.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
                
                <div class="info-box">
                    <h3>Next Steps After Creating:</h3>
                    <ol>
                        <li>Add candidates/proposals to the election</li>
                        <li>Assign voters who can participate</li>
                        <li>Set the election status to "Active" when ready</li>
                        <li>Monitor voting progress in the dashboard</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
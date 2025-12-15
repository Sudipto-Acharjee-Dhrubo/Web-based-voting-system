<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';

requireAdmin();

$error = '';
$success = '';

// Get all elections for dropdown
$stmt = $pdo->query("SELECT id, title, status FROM elections ORDER BY created_at DESC");
$elections = $stmt->fetchAll();

// Get election_id from URL if provided
$selected_election = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

if (isset($_GET['created']) && $_GET['created'] === 'success') {
    $success = 'Election created! Now add candidates/proposals.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $election_id = (int)$_POST['election_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $image_url = trim($_POST['image_url']);
    $additional_info = trim($_POST['additional_info']);
    
    // Validation
    if (empty($election_id) || empty($name)) {
        $error = 'Please select an election and enter candidate name';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO candidates (election_id, name, description, image_url, additional_info, created_at) 
                                  VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$election_id, $name, $description, $image_url, $additional_info]);
            
            $success = 'Candidate added successfully!';
            
            // Clear form
            $name = $description = $image_url = $additional_info = '';
        } catch (PDOException $e) {
            $error = 'Failed to add candidate. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Candidate - Admin</title>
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
                <a href="add_candidate.php" class="active">Add Candidate</a>
                <a href="manage_candidates.php">Manage Candidates</a>
                <a href="assign_voters.php">Assign Voters</a>
                <a href="view_results.php">View Results</a>
                <a href="publish_product.php">Publish Products</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Add Candidate/Proposal</h1>
                <p>Add options that voters can choose from</p>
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
                        <label for="election_id">Select Election *</label>
                        <select id="election_id" name="election_id" required>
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
                    
                    <div class="form-group">
                        <label for="name">Candidate/Proposal Name *</label>
                        <input type="text" id="name" name="name" required 
                               placeholder="e.g., Adobe Creative Suite, New Coffee Machine, etc."
                               value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4" 
                                  placeholder="Provide details about this option..."><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="image_url">Image URL (optional)</label>
                        <input type="url" id="image_url" name="image_url" 
                               placeholder="https://example.com/image.jpg"
                               value="<?php echo isset($image_url) ? htmlspecialchars($image_url) : ''; ?>">
                        <small>Enter a full URL to an image (JPG, PNG, etc.)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="additional_info">Additional Information</label>
                        <textarea id="additional_info" name="additional_info" rows="3" 
                                  placeholder="Extra details, pricing, benefits, etc."><?php echo isset($additional_info) ? htmlspecialchars($additional_info) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Add Candidate</button>
                        <button type="submit" name="add_another" class="btn btn-secondary">Add & Add Another</button>
                        <a href="manage_candidates.php" class="btn btn-link">View All Candidates</a>
                    </div>
                </form>
                
                <?php if (count($elections) === 0): ?>
                    <div class="alert alert-info">
                        <strong>No elections found!</strong>
                        <br>You need to <a href="create_election.php">create an election</a> first before adding candidates.
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Recently Added Candidates -->
            <?php if ($selected_election > 0): ?>
                <?php
                $stmt = $pdo->prepare("SELECT * FROM candidates WHERE election_id = ? ORDER BY created_at DESC LIMIT 5");
                $stmt->execute([$selected_election]);
                $recent_candidates = $stmt->fetchAll();
                ?>
                
                <?php if (count($recent_candidates) > 0): ?>
                    <div class="dashboard-section">
                        <h2>Candidates in This Election</h2>
                        <div class="candidates-list">
                            <?php foreach ($recent_candidates as $candidate): ?>
                                <div class="candidate-item">
                                    <?php if ($candidate['image_url']): ?>
                                        <img src="<?php echo htmlspecialchars($candidate['image_url']); ?>" alt="">
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($candidate['name']); ?></strong>
                                        <p><?php echo htmlspecialchars($candidate['description']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
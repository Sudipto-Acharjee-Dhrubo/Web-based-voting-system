<?php
session_start();
require_once '../inc/config.php';
require_once '../inc/auth.php';

requireAdmin();

$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $candidate_id = (int)$_GET['id'];
    
    try {
        // Delete votes for this candidate first
        $pdo->prepare("DELETE FROM votes WHERE candidate_id = ?")->execute([$candidate_id]);
        $pdo->prepare("DELETE FROM candidates WHERE id = ?")->execute([$candidate_id]);
        
        $success = 'Candidate deleted successfully';
    } catch (PDOException $e) {
        $error = 'Failed to delete candidate';
    }
}

// Handle edit
if (isset($_POST['update_candidate'])) {
    $candidate_id = (int)$_POST['candidate_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $image_url = trim($_POST['image_url']);
    $additional_info = trim($_POST['additional_info']);
    
    try {
        $stmt = $pdo->prepare("UPDATE candidates SET name = ?, description = ?, image_url = ?, additional_info = ? WHERE id = ?");
        $stmt->execute([$name, $description, $image_url, $additional_info, $candidate_id]);
        $success = 'Candidate updated successfully';
    } catch (PDOException $e) {
        $error = 'Failed to update candidate';
    }
}

// Get filter
$filter_election = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

// Get all elections for filter
$stmt = $pdo->query("SELECT id, title FROM elections ORDER BY created_at DESC");
$elections = $stmt->fetchAll();

// Get candidates
if ($filter_election > 0) {
    $stmt = $pdo->prepare("SELECT c.*, e.title as election_title, 
                          COUNT(v.id) as vote_count
                          FROM candidates c
                          JOIN elections e ON c.election_id = e.id
                          LEFT JOIN votes v ON c.id = v.candidate_id
                          WHERE c.election_id = ?
                          GROUP BY c.id
                          ORDER BY c.created_at DESC");
    $stmt->execute([$filter_election]);
} else {
    $stmt = $pdo->query("SELECT c.*, e.title as election_title, 
                        COUNT(v.id) as vote_count
                        FROM candidates c
                        JOIN elections e ON c.election_id = e.id
                        LEFT JOIN votes v ON c.id = v.candidate_id
                        GROUP BY c.id
                        ORDER BY c.created_at DESC");
}
$candidates = $stmt->fetchAll();

// Get candidate for editing
$edit_candidate = null;
if (isset($_GET['edit']) && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM candidates WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $edit_candidate = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates - Admin</title>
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
                <a href="manage_candidates.php" class="active">Manage Candidates</a>
                <a href="assign_voters.php">Assign Voters</a>
                <a href="view_results.php">View Results</a>
                <a href="publish_product.php">Publish Products</a>
            </nav>
        </div>
        
        <div class="admin-content">
            <div class="page-header">
                <h1>Manage Candidates</h1>
                <a href="add_candidate.php" class="btn btn-primary">+ Add New Candidate</a>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <!-- Edit Form (appears when edit button clicked) -->
            <?php if ($edit_candidate): ?>
                <div class="form-container edit-form">
                    <h2>Edit Candidate</h2>
                    <form method="POST" action="" class="admin-form">
                        <input type="hidden" name="candidate_id" value="<?php echo $edit_candidate['id']; ?>">
                        
                        <div class="form-group">
                            <label for="name">Name *</label>
                            <input type="text" id="name" name="name" required 
                                   value="<?php echo htmlspecialchars($edit_candidate['name']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($edit_candidate['description']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="image_url">Image URL</label>
                            <input type="url" id="image_url" name="image_url" 
                                   value="<?php echo htmlspecialchars($edit_candidate['image_url']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="additional_info">Additional Info</label>
                            <textarea id="additional_info" name="additional_info" rows="2"><?php echo htmlspecialchars($edit_candidate['additional_info']); ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="update_candidate" class="btn btn-primary">Update Candidate</button>
                            <a href="manage_candidates.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
            
            <!-- Filter -->
            <div class="filter-section">
                <form method="GET" action="" class="filter-form">
                    <label for="election_id">Filter by Election:</label>
                    <select name="election_id" id="election_id" onchange="this.form.submit()">
                        <option value="0">All Elections</option>
                        <?php foreach ($elections as $election): ?>
                            <option value="<?php echo $election['id']; ?>" 
                                    <?php echo $filter_election == $election['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($election['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            
            <!-- Candidates Table -->
            <?php if (count($candidates) > 0): ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Election</th>
                                <th>Description</th>
                                <th>Votes</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($candidates as $candidate): ?>
                                <tr>
                                    <td><?php echo $candidate['id']; ?></td>
                                    <td>
                                        <?php if ($candidate['image_url']): ?>
                                            <img src="<?php echo htmlspecialchars($candidate['image_url']); ?>" 
                                                 alt="" class="table-image">
                                        <?php else: ?>
                                            <span class="no-image">No image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($candidate['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($candidate['election_title']); ?></td>
                                    <td><?php echo substr(htmlspecialchars($candidate['description']), 0, 50); ?>...</td>
                                    <td><?php echo $candidate['vote_count']; ?></td>
                                    <td>
                                        <?php if ($candidate['is_approved']): ?>
                                            <span class="badge badge-success">✓ Approved</span>
                                        <?php else: ?>
                                            <span class="badge badge-draft">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=1&id=<?php echo $candidate['id']; ?>" 
                                               class="btn btn-small btn-secondary" title="Edit">✏️</a>
                                            <a href="?delete=1&id=<?php echo $candidate['id']; ?>" 
                                               class="btn btn-small btn-danger" 
                                               onclick="return confirm('Delete this candidate? All votes for it will be removed!')"
                                               title="Delete">🗑️</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <h3>No Candidates Found</h3>
                    <?php if ($filter_election > 0): ?>
                        <p>No candidates in this election yet.</p>
                    <?php else: ?>
                        <p>No candidates added yet. Start by adding candidates to your elections!</p>
                    <?php endif; ?>
                    <a href="add_candidate.php" class="btn btn-primary">Add Candidate</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
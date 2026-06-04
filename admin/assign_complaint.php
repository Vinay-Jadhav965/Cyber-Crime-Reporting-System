<?php
require_once '../db.php';
requireLogin('admin');

// Get complaint ID
$complaint_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$complaint_id) {
    $_SESSION['error'] = "Invalid complaint ID";
    header('Location: complaints.php');
    exit();
}

// Get complaint details
$complaint = fetchOne("SELECT c.*, u.name as user_name, u.email as user_email 
                        FROM complaints c 
                        LEFT JOIN users u ON c.user_id = u.id 
                        WHERE c.id = ?", [$complaint_id]);

if (!$complaint) {
    $_SESSION['error'] = "Complaint not found";
    header('Location: complaints.php');
    exit();
}

// Get active officers
$officers = fetchAll("SELECT * FROM officers WHERE status = 'active' ORDER BY name");

// Handle assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $officer_id = sanitizeInput($_POST['officer_id']);
    $notes = sanitizeInput($_POST['notes']);

    // Validation
    $errors = [];
    
    if (empty($officer_id)) {
        $errors[] = "Please select an officer";
    }
    
    // Assign complaint if no errors
    if (empty($errors)) {
        try {
            // Update complaint with assigned officer
            update('complaints', [
                'officer_id' => $officer_id,
                'status' => 'assigned',
                'assigned_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$complaint_id]);
            
            // Add initial update
            $updateData = [
                'complaint_id' => $complaint_id,
                'officer_id' => $officer_id,
                'status' => 'assigned',
                'notes' => $notes ?: 'Complaint assigned to officer for investigation.',
                'remarks' => 'Assigned by admin'
            ];
            
            insert('complaint_updates', $updateData);
            
            $_SESSION['success'] = "Complaint assigned successfully!";
            header('Location: complaints.php');
            exit();
            
        } catch (Exception $e) {
            $errors[] = "Assignment failed: " . $e->getMessage();
        }
    }
}

// Handle bulk assignment
if (isset($_GET['bulk']) && $_GET['bulk'] === 'true') {
    // Get all pending complaints
    $pending_complaints = fetchAll("SELECT * FROM complaints WHERE status = 'pending'");
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $officer_id = sanitizeInput($_POST['officer_id']);
        $notes = sanitizeInput($_POST['notes']);
        
        if (empty($officer_id)) {
            $errors[] = "Please select an officer";
        }
        
        if (empty($errors)) {
            $assigned_count = 0;
            
            foreach ($pending_complaints as $complaint) {
                try {
                    // Update complaint
                    update('complaints', [
                        'officer_id' => $officer_id,
                        'status' => 'assigned',
                        'assigned_at' => date('Y-m-d H:i:s')
                    ], 'id = ?', [$complaint['id']]);
                    
                    // Add update
                    insert('complaint_updates', [
                        'complaint_id' => $complaint['id'],
                        'officer_id' => $officer_id,
                        'status' => 'assigned',
                        'notes' => $notes ?: 'Complaint assigned to officer for investigation.',
                        'remarks' => 'Bulk assignment by admin'
                    ]);
                    
                    $assigned_count++;
                } catch (Exception $e) {
                    // Continue with next complaint if one fails
                    continue;
                }
            }
            
            $_SESSION['success'] = "$assigned_count complaints assigned successfully!";
            header('Location: complaints.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Complaint - Cyber Crime Reporting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <nav class="navbar navbar-expand-lg navbar-dark">
                <div class="container-fluid">
                    <a class="navbar-brand" href="../index.php">
                        <i class="fas fa-shield-alt me-2"></i>Cyber Crime Reporting System
                    </a>
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav ms-auto">
                            <li class="nav-item">
                                <a class="nav-link" href="dashboard.php">
                                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="complaints.php">
                                    <i class="fas fa-list me-1"></i>Complaints
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="users.php">
                                    <i class="fas fa-users me-1"></i>Users
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="officers.php">
                                    <i class="fas fa-user-shield me-1"></i>Officers
                                </a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-user-shield me-1"></i><?php echo htmlspecialchars(getCurrentUser()['name']); ?>
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="profile.php">
                                        <i class="fas fa-user-edit me-1"></i>Edit Profile
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="logout.php">
                                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                                    </a></li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container my-4">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-user-plus me-2"></i>
                            <?php echo isset($_GET['bulk']) && $_GET['bulk'] === 'true' ? 'Bulk Assign Complaints' : 'Assign Complaint'; ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <h6><i class="fas fa-exclamation-triangle me-2"></i>Please fix the following errors:</h6>
                                <?php foreach ($errors as $error): ?>
                                    <p class="mb-1"><?php echo $error; ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!isset($_GET['bulk']) || $_GET['bulk'] !== 'true'): ?>
                            <!-- Complaint Details -->
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>Complaint Details</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>ID:</strong> #<?php echo str_pad($complaint['id'], 6, '0', STR_PAD_LEFT); ?></p>
                                        <p><strong>Title:</strong> <?php echo htmlspecialchars($complaint['title']); ?></p>
                                        <p><strong>Type:</strong> <?php echo htmlspecialchars($complaint['type']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Priority:</strong> 
                                            <span class="badge priority-<?php echo $complaint['priority']; ?>">
                                                <?php echo ucfirst($complaint['priority']); ?>
                                            </span>
                                        </p>
                                        <p><strong>Filed by:</strong> <?php echo htmlspecialchars($complaint['user_name']); ?></p>
                                        <p><strong>Date:</strong> <?php echo formatDate($complaint['created_at']); ?></p>
                                    </div>
                                </div>
                                <p><strong>Description:</strong></p>
                                <div class="p-3 bg-light rounded">
                                    <?php echo nl2br(htmlspecialchars(substr($complaint['description'], 0, 300))); ?>...
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Bulk Assignment Info -->
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-exclamation-triangle me-2"></i>Bulk Assignment</h6>
                                <p>You are about to assign all pending complaints to a single officer. 
                                   Currently there are <?php echo count($pending_complaints); ?> pending complaints.</p>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="needs-validation" novalidate>
                            <div class="mb-3">
                                <label for="officer_id" class="form-label">Select Officer *</label>
                                <select class="form-select" id="officer_id" name="officer_id" required>
                                    <option value="">Choose an officer...</option>
                                    <?php foreach ($officers as $officer): ?>
                                        <option value="<?php echo $officer['id']; ?>">
                                            <?php echo htmlspecialchars($officer['name']); ?> - 
                                            <?php echo htmlspecialchars($officer['badge_number']); ?>
                                            (<?php echo htmlspecialchars($officer['department'] ?: 'No Department'); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select an officer</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Assignment Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" 
                                          placeholder="Enter any specific instructions or notes for the officer..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                                <div class="form-text">Optional: Add any specific instructions for the officer</div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-user-plus me-2"></i>
                                    <?php echo isset($_GET['bulk']) && $_GET['bulk'] === 'true' ? 'Assign All Pending' : 'Assign Complaint'; ?>
                                </button>
                                <a href="complaints.php" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <p>&copy; 2024 Cyber Crime Reporting System. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>
</html>

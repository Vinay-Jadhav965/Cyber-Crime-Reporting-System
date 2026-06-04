<?php
require_once '../db.php';
requireLogin('officer');

// Get officer information
$officer = getCurrentUser();
$officerDetails = fetchOne("SELECT * FROM officers WHERE id = ?", [$officer['id']]);

// Get officer's assigned complaints
$complaints = fetchAll("SELECT c.*, u.name as user_name, u.email as user_email, u.phone as user_phone
                        FROM complaints c 
                        LEFT JOIN users u ON c.user_id = u.id 
                        WHERE c.officer_id = ? 
                        ORDER BY c.created_at DESC", [$officer['id']]);

// Get complaint statistics
$stats = [
    'total' => count($complaints),
    'assigned' => 0,
    'in_progress' => 0,
    'resolved' => 0,
    'closed' => 0
];

foreach ($complaints as $complaint) {
    $stats[$complaint['status']]++;
}

// Get recent updates
$recent_updates = fetchAll("SELECT cu.*, c.title as complaint_title 
                           FROM complaint_updates cu 
                           LEFT JOIN complaints c ON cu.complaint_id = c.id 
                           WHERE cu.officer_id = ? 
                           ORDER BY cu.created_at DESC LIMIT 5", [$officer['id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Officer Dashboard - Cyber Crime Reporting System</title>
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
                                <a class="nav-link active" href="dashboard.php">
                                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="my_complaints.php">
                                    <i class="fas fa-list me-1"></i>My Complaints
                                </a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-badge me-1"></i><?php echo htmlspecialchars($officer['name']); ?>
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
            <div class="col-lg-12">
                <h2 class="mb-4">
                    <i class="fas fa-tachometer-alt me-2"></i>Officer Dashboard
                    <small class="text-muted">Welcome, <?php echo htmlspecialchars($officer['name']); ?></small>
                </h2>
            </div>
        </div>

        <!-- Officer Info Card -->
        <div class="row mb-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-badge me-2"></i>Officer Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-3">
                                <p><strong>Name:</strong><br><?php echo htmlspecialchars($officerDetails['name']); ?></p>
                            </div>
                            <div class="col-lg-3">
                                <p><strong>Badge Number:</strong><br><?php echo htmlspecialchars($officerDetails['badge_number']); ?></p>
                            </div>
                            <div class="col-lg-3">
                                <p><strong>Department:</strong><br><?php echo htmlspecialchars($officerDetails['department'] ?: 'Not specified'); ?></p>
                            </div>
                            <div class="col-lg-3">
                                <p><strong>Status:</strong><br>
                                    <span class="badge bg-success">Active</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Assigned</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <h3><?php echo $stats['assigned']; ?></h3>
                    <p>Pending Review</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <h3><?php echo $stats['in_progress']; ?></h3>
                    <p>In Progress</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <h3><?php echo $stats['resolved']; ?></h3>
                    <p>Resolved</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-3 col-md-6 mb-2">
                                <a href="my_complaints.php?status=assigned" class="btn btn-warning btn-lg w-100">
                                    <i class="fas fa-clipboard-list me-2"></i>Review Pending
                                </a>
                            </div>
                            <div class="col-lg-3 col-md-6 mb-2">
                                <a href="my_complaints.php?status=in_progress" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-spinner me-2"></i>Active Cases
                                </a>
                            </div>
                            <div class="col-lg-3 col-md-6 mb-2">
                                <a href="my_complaints.php?status=resolved" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-check-circle me-2"></i>Resolved Cases
                                </a>
                            </div>
                            <div class="col-lg-3 col-md-6 mb-2">
                                <a href="my_complaints.php" class="btn btn-info btn-lg w-100">
                                    <i class="fas fa-list me-2"></i>All Complaints
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Pending Complaints -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>Pending Review
                            <span class="badge bg-warning"><?php echo $stats['assigned']; ?></span>
                        </h5>
                        <a href="my_complaints.php?status=assigned" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php 
                        $pending_complaints = array_filter($complaints, fn($c) => $c['status'] === 'assigned');
                        if (empty($pending_complaints)): 
                        ?>
                            <div class="text-center py-3">
                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                <p class="mb-0 text-muted">No pending complaints to review</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($pending_complaints, 0, 5) as $complaint): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($complaint['title']); ?></h6>
                                            <small class="text-muted">
                                                By: <?php echo htmlspecialchars($complaint['user_name']); ?> | 
                                                <?php echo formatDate($complaint['created_at']); ?>
                                            </small>
                                        </div>
                                        <a href="update_complaint.php?id=<?php echo $complaint['id']; ?>" 
                                           class="btn btn-sm btn-primary">Update</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Updates -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>Recent Updates
                        </h5>
                        <a href="my_complaints.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_updates)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-clock fa-2x text-muted mb-2"></i>
                                <p class="mb-0 text-muted">No updates made yet</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recent_updates as $update): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($update['complaint_title']); ?></h6>
                                                <small class="text-muted">
                                                    Status: <?php echo htmlspecialchars($update['status']); ?> | 
                                                    <?php echo formatDate($update['created_at']); ?>
                                                </small>
                                                <br>
                                                <small><?php echo htmlspecialchars(substr($update['notes'], 0, 60)); ?>...</small>
                                            </div>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($update['status']); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Complaints -->
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>Your Assigned Complaints
                        </h5>
                        <a href="my_complaints.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($complaints)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                                <h5>No complaints assigned</h5>
                                <p class="text-muted">You haven't been assigned any complaints yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Complaint ID</th>
                                            <th>Title</th>
                                            <th>User</th>
                                            <th>Status</th>
                                            <th>Priority</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($complaints, 0, 5) as $complaint): ?>
                                            <tr class="complaint-card <?php echo $complaint['status']; ?>">
                                                <td>
                                                    <strong>#<?php echo str_pad($complaint['id'], 6, '0', STR_PAD_LEFT); ?></strong>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($complaint['title']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo substr(htmlspecialchars($complaint['description']), 0, 50); ?>...
                                                        </small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($complaint['user_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($complaint['user_email']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?php echo $complaint['status']; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge priority-<?php echo $complaint['priority']; ?>">
                                                        <?php echo ucfirst($complaint['priority']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div>
                                                        <?php echo formatDate($complaint['created_at'], 'd M Y'); ?>
                                                        <br>
                                                        <small class="text-muted"><?php echo formatDate($complaint['created_at'], 'h:i A'); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="view_complaint.php?id=<?php echo $complaint['id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <?php if ($complaint['status'] !== 'resolved' && $complaint['status'] !== 'closed'): ?>
                                                            <a href="update_complaint.php?id=<?php echo $complaint['id']; ?>" 
                                                               class="btn btn-sm btn-outline-success" title="Update Status">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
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

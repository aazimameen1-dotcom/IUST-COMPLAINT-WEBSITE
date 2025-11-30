<?php
$pageTitle = 'Dashboard - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireLogin();

$user = getCurrentUser();
$userId = $_SESSION['user_id'];

// Get user stats
$totalComplaints = db()->count('complaints', 'user_id = ?', [$userId]);
$pendingComplaints = db()->count('complaints', 'user_id = ? AND status IN (?, ?)', [$userId, 'pending', 'in_review']);
$resolvedComplaints = db()->count('complaints', 'user_id = ? AND status = ?', [$userId, 'resolved']);
$escalatedComplaints = db()->count('complaints', 'user_id = ? AND status = ?', [$userId, 'escalated']);

// Get recent complaints
$recentComplaints = db()->fetchAll(
    "SELECT c.*, cat.name as category_name 
     FROM complaints c 
     JOIN complaint_categories cat ON c.category_id = cat.id 
     WHERE c.user_id = ? 
     ORDER BY c.created_at DESC 
     LIMIT 5",
    [$userId]
);

// Get recent notifications
$recentNotifications = db()->fetchAll(
    "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5",
    [$userId]
);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="py-4">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3 col-xl-2 d-none d-lg-block">
                <?php include __DIR__ . '/includes/sidebar.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-9 col-xl-10">
                <!-- Welcome Section -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold mb-1">Welcome, <?= sanitize($user['name']) ?>!</h4>
                        <p class="text-muted mb-0">Here's an overview of your complaints</p>
                    </div>
                    <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>New Complaint
                    </a>
                </div>
                
                <!-- Stats Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="card bg-primary bg-opacity-10 border-0">
                            <div class="card-body text-center">
                                <i class="fas fa-file-alt fa-2x text-primary mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $totalComplaints ?></h3>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card bg-warning bg-opacity-10 border-0">
                            <div class="card-body text-center">
                                <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $pendingComplaints ?></h3>
                                <small class="text-muted">Pending</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card bg-success bg-opacity-10 border-0">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $resolvedComplaints ?></h3>
                                <small class="text-muted">Resolved</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card bg-danger bg-opacity-10 border-0">
                            <div class="card-body text-center">
                                <i class="fas fa-exclamation-triangle fa-2x text-danger mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $escalatedComplaints ?></h3>
                                <small class="text-muted">Escalated</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row g-4">
                    <!-- Recent Complaints -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold">Recent Complaints</h6>
                                <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="btn btn-sm btn-link">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recentComplaints)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No complaints yet</p>
                                        <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="btn btn-primary btn-sm">
                                            File Your First Complaint
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Title</th>
                                                    <th>Category</th>
                                                    <th>Status</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentComplaints as $complaint): ?>
                                                    <tr class="cursor-pointer" onclick="window.location='<?= BASE_URL ?>/dashboard/complaint-detail.php?id=<?= $complaint['id'] ?>'">
                                                        <td><code><?= $complaint['complaint_id'] ?></code></td>
                                                        <td><?= sanitize(substr($complaint['title'], 0, 30)) ?>...</td>
                                                        <td><span class="badge bg-secondary"><?= sanitize($complaint['category_name']) ?></span></td>
                                                        <td>
                                                            <span class="badge bg-<?= getStatusBadgeClass($complaint['status']) ?>">
                                                                <?= ucfirst(str_replace('_', ' ', $complaint['status'])) ?>
                                                            </span>
                                                        </td>
                                                        <td><?= formatDate($complaint['created_at']) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Notifications -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold">Notifications</h6>
                                <a href="<?= BASE_URL ?>/dashboard/notifications.php" class="btn btn-sm btn-link">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recentNotifications)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                                        <p class="text-muted small mb-0">No notifications</p>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recentNotifications as $notification): ?>
                                            <a href="<?= BASE_URL ?>/dashboard/complaint-detail.php?id=<?= $notification['complaint_id'] ?>" 
                                               class="list-group-item list-group-item-action <?= !$notification['is_read'] ? 'bg-light' : '' ?>">
                                                <div class="d-flex align-items-start">
                                                    <i class="fas fa-bell text-primary me-2 mt-1"></i>
                                                    <div>
                                                        <p class="mb-1 small fw-bold"><?= sanitize($notification['title']) ?></p>
                                                        <small class="text-muted"><?= timeAgo($notification['created_at']) ?></small>
                                                    </div>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Quick Links -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Quick Links</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="btn btn-outline-primary">
                                        <i class="fas fa-plus me-2"></i>File New Complaint
                                    </a>
                                    <a href="<?= BASE_URL ?>/pages/guidelines.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-book me-2"></i>View Guidelines
                                    </a>
                                    <a href="<?= BASE_URL ?>/pages/faq.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-question-circle me-2"></i>FAQ
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Mobile Bottom Navigation -->
<nav class="mobile-nav d-lg-none">
    <a href="<?= BASE_URL ?>/dashboard/index.php" class="nav-link active">
        <i class="fas fa-home"></i>
        Home
    </a>
    <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="nav-link">
        <i class="fas fa-clipboard-list"></i>
        Complaints
    </a>
    <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="nav-link">
        <i class="fas fa-plus-circle"></i>
        New
    </a>
    <a href="<?= BASE_URL ?>/dashboard/notifications.php" class="nav-link">
        <i class="fas fa-bell"></i>
        Alerts
    </a>
    <a href="<?= BASE_URL ?>/dashboard/profile.php" class="nav-link">
        <i class="fas fa-user"></i>
        Profile
    </a>
</nav>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

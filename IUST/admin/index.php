<?php
$pageTitle = 'Admin Dashboard - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$user = getCurrentUser();

// Get stats
$totalComplaints = db()->count('complaints');
$pendingComplaints = db()->count('complaints', 'status = ?', ['pending']);
$inReviewComplaints = db()->count('complaints', 'status = ?', ['in_review']);
$resolvedComplaints = db()->count('complaints', 'status = ?', ['resolved']);
$escalatedComplaints = db()->count('complaints', 'status = ?', ['escalated']);
$totalUsers = db()->count('users', 'role IN (?, ?, ?)', ['student', 'faculty', 'staff']);

// Get complaints by category
$categoryStats = db()->fetchAll(
    "SELECT cat.name, COUNT(c.id) as count 
     FROM complaint_categories cat 
     LEFT JOIN complaints c ON cat.id = c.category_id 
     GROUP BY cat.id 
     ORDER BY count DESC"
);

// Get recent complaints
$recentComplaints = db()->fetchAll(
    "SELECT c.*, cat.name as category_name, u.name as user_name, u.university_id
     FROM complaints c 
     JOIN complaint_categories cat ON c.category_id = cat.id 
     JOIN users u ON c.user_id = u.id
     ORDER BY c.created_at DESC 
     LIMIT 10"
);

// Get SLA breached complaints (>15 days)
$slaBreached = db()->count('complaints', 'status IN (?, ?) AND DATEDIFF(NOW(), created_at) > ?', ['pending', 'in_review', COMPLAINT_SLA_DAYS]);

// Monthly trend data
$monthlyData = db()->fetchAll(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count 
     FROM complaints 
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY month 
     ORDER BY month"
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold mb-1">Admin Dashboard</h4>
                        <p class="text-muted mb-0">Welcome back, <?= sanitize($user['name']) ?></p>
                    </div>
                    <div>
                        <a href="<?= BASE_URL ?>/admin/complaints.php?status=pending" class="btn btn-warning me-2">
                            <i class="fas fa-clock me-1"></i> <?= $pendingComplaints ?> Pending
                        </a>
                        <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-primary">
                            <i class="fas fa-chart-bar me-1"></i> Reports
                        </a>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-6 col-lg-2">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center py-3">
                                <i class="fas fa-file-alt fa-2x mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $totalComplaints ?></h3>
                                <small>Total</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="card bg-warning text-dark">
                            <div class="card-body text-center py-3">
                                <i class="fas fa-clock fa-2x mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $pendingComplaints ?></h3>
                                <small>Pending</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center py-3">
                                <i class="fas fa-search fa-2x mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $inReviewComplaints ?></h3>
                                <small>In Review</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center py-3">
                                <i class="fas fa-check-circle fa-2x mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $resolvedComplaints ?></h3>
                                <small>Resolved</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="card bg-danger text-white">
                            <div class="card-body text-center py-3">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $escalatedComplaints ?></h3>
                                <small>Escalated</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="card bg-secondary text-white">
                            <div class="card-body text-center py-3">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <h3 class="fw-bold mb-0"><?= $totalUsers ?></h3>
                                <small>Users</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- SLA Alert -->
                <?php if ($slaBreached > 0): ?>
                    <div class="alert alert-danger d-flex align-items-center mb-4">
                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                        <div>
                            <strong><?= $slaBreached ?> complaint(s) have breached SLA</strong>
                            <p class="mb-0 small">These complaints have been open for more than <?= COMPLAINT_SLA_DAYS ?> days.</p>
                        </div>
                        <a href="<?= BASE_URL ?>/admin/complaints.php?sla_breached=1" class="btn btn-danger ms-auto">View</a>
                    </div>
                <?php endif; ?>
                
                <div class="row g-4">
                    <!-- Recent Complaints -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold">Recent Complaints</h6>
                                <a href="<?= BASE_URL ?>/admin/complaints.php" class="btn btn-sm btn-link">View All</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>User</th>
                                            <th>Title</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentComplaints as $complaint): ?>
                                            <tr class="cursor-pointer" onclick="window.location='<?= BASE_URL ?>/admin/complaint-detail.php?id=<?= $complaint['id'] ?>'">
                                                <td><code><?= $complaint['complaint_id'] ?></code></td>
                                                <td>
                                                    <small><?= sanitize($complaint['user_name']) ?></small>
                                                    <br><code class="small"><?= $complaint['university_id'] ?></code>
                                                </td>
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
                        </div>
                    </div>
                    
                    <!-- Category Stats -->
                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Complaints by Category</h6>
                            </div>
                            <div class="card-body">
                                <?php foreach ($categoryStats as $stat): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span><?= sanitize($stat['name']) ?></span>
                                        <span class="badge bg-primary rounded-pill"><?= $stat['count'] ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Quick Actions -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="<?= BASE_URL ?>/admin/complaints.php?status=pending" class="btn btn-outline-warning">
                                        <i class="fas fa-clock me-2"></i>View Pending
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-primary">
                                        <i class="fas fa-users me-2"></i>Manage Users
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-tags me-2"></i>Categories
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-info">
                                        <i class="fas fa-chart-line me-2"></i>Reports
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

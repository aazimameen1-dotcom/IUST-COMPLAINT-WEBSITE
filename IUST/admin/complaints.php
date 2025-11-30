<?php
$pageTitle = 'Manage Complaints - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireAdmin();

// Filters
$statusFilter = $_GET['status'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$assignedFilter = $_GET['assigned'] ?? '';
$search = $_GET['search'] ?? '';
$slaBreached = isset($_GET['sla_breached']);

// Build query
$where = ['1=1'];
$params = [];

if ($statusFilter) {
    $where[] = 'c.status = ?';
    $params[] = $statusFilter;
}

if ($categoryFilter) {
    $where[] = 'c.category_id = ?';
    $params[] = $categoryFilter;
}

if ($assignedFilter === 'unassigned') {
    $where[] = 'c.assigned_to IS NULL';
} elseif ($assignedFilter === 'me') {
    $where[] = 'c.assigned_to = ?';
    $params[] = $_SESSION['user_id'];
}

if ($search) {
    $where[] = '(c.complaint_id LIKE ? OR c.title LIKE ? OR u.name LIKE ? OR u.university_id LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($slaBreached) {
    $where[] = 'c.status IN (?, ?) AND DATEDIFF(NOW(), c.created_at) > ?';
    $params[] = 'pending';
    $params[] = 'in_review';
    $params[] = COMPLAINT_SLA_DAYS;
}

$whereClause = implode(' AND ', $where);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$totalComplaints = db()->fetch(
    "SELECT COUNT(*) as count FROM complaints c JOIN users u ON c.user_id = u.id WHERE $whereClause",
    $params
)['count'];
$totalPages = ceil($totalComplaints / $perPage);

$complaints = db()->fetchAll(
    "SELECT c.*, cat.name as category_name, u.name as user_name, u.university_id,
            a.name as assigned_name, DATEDIFF(NOW(), c.created_at) as days_open
     FROM complaints c 
     JOIN complaint_categories cat ON c.category_id = cat.id 
     JOIN users u ON c.user_id = u.id
     LEFT JOIN users a ON c.assigned_to = a.id
     WHERE $whereClause 
     ORDER BY c.created_at DESC 
     LIMIT $perPage OFFSET $offset",
    $params
);

$categories = db()->fetchAll("SELECT * FROM complaint_categories WHERE is_active = 1 ORDER BY name");
$admins = db()->fetchAll("SELECT id, name FROM users WHERE role IN ('super_admin', 'category_admin') ORDER BY name");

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
                        <h4 class="fw-bold mb-1">Manage Complaints</h4>
                        <p class="text-muted mb-0"><?= number_format($totalComplaints) ?> complaint(s) found</p>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-primary">
                        <i class="fas fa-download me-2"></i>Export
                    </a>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <input type="text" class="form-control" name="search" placeholder="Search ID, Title, User..."
                                       value="<?= sanitize($search) ?>">
                            </div>
                            <div class="col-md-2">
                                <select class="form-select" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="in_review" <?= $statusFilter === 'in_review' ? 'selected' : '' ?>>In Review</option>
                                    <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                    <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                    <option value="escalated" <?= $statusFilter === 'escalated' ? 'selected' : '' ?>>Escalated</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select class="form-select" name="category">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select class="form-select" name="assigned">
                                    <option value="">All Assignments</option>
                                    <option value="unassigned" <?= $assignedFilter === 'unassigned' ? 'selected' : '' ?>>Unassigned</option>
                                    <option value="me" <?= $assignedFilter === 'me' ? 'selected' : '' ?>>Assigned to Me</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="<?= BASE_URL ?>/admin/complaints.php" class="btn btn-outline-secondary">Clear</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Complaints Table -->
                <?php if (empty($complaints)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                            <h5>No complaints found</h5>
                            <p class="text-muted">Try adjusting your filters.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Complaint ID</th>
                                        <th>User</th>
                                        <th>Title</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Assigned</th>
                                        <th>Days</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($complaints as $complaint): ?>
                                        <tr class="<?= $complaint['days_open'] > COMPLAINT_SLA_DAYS && in_array($complaint['status'], ['pending', 'in_review']) ? 'table-danger' : '' ?>">
                                            <td><code><?= $complaint['complaint_id'] ?></code></td>
                                            <td>
                                                <strong><?= sanitize($complaint['user_name']) ?></strong>
                                                <br><small class="text-muted"><?= $complaint['university_id'] ?></small>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/admin/complaint-detail.php?id=<?= $complaint['id'] ?>" class="text-dark">
                                                    <?= sanitize(substr($complaint['title'], 0, 35)) ?>...
                                                </a>
                                                <?php if ($complaint['is_anonymous']): ?>
                                                    <i class="fas fa-user-secret text-muted ms-1" title="Anonymous"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge bg-secondary"><?= sanitize($complaint['category_name']) ?></span></td>
                                            <td>
                                                <span class="badge bg-<?= getStatusBadgeClass($complaint['status']) ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $complaint['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= getPriorityBadgeClass($complaint['priority']) ?>">
                                                    <?= ucfirst($complaint['priority']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= $complaint['assigned_name'] ? sanitize($complaint['assigned_name']) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td>
                                                <span class="<?= $complaint['days_open'] > COMPLAINT_SLA_DAYS ? 'text-danger fw-bold' : '' ?>">
                                                    <?= $complaint['days_open'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/admin/complaint-detail.php?id=<?= $complaint['id'] ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= $statusFilter ?>&category=<?= $categoryFilter ?>&search=<?= $search ?>">
                                        Previous
                                    </a>
                                </li>
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>&status=<?= $statusFilter ?>&category=<?= $categoryFilter ?>&search=<?= $search ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= $statusFilter ?>&category=<?= $categoryFilter ?>&search=<?= $search ?>">
                                        Next
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

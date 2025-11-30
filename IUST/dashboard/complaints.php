<?php
$pageTitle = 'My Complaints - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireLogin();

$userId = $_SESSION['user_id'];

// Filters
$statusFilter = $_GET['status'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where = ['c.user_id = ?'];
$params = [$userId];

if ($statusFilter) {
    $where[] = 'c.status = ?';
    $params[] = $statusFilter;
}

if ($categoryFilter) {
    $where[] = 'c.category_id = ?';
    $params[] = $categoryFilter;
}

if ($search) {
    $where[] = '(c.complaint_id LIKE ? OR c.title LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$totalComplaints = db()->count('complaints c', $whereClause, $params);
$totalPages = ceil($totalComplaints / $perPage);

$complaints = db()->fetchAll(
    "SELECT c.*, cat.name as category_name 
     FROM complaints c 
     JOIN complaint_categories cat ON c.category_id = cat.id 
     WHERE $whereClause 
     ORDER BY c.created_at DESC 
     LIMIT $perPage OFFSET $offset",
    $params
);

$categories = db()->fetchAll("SELECT * FROM complaint_categories WHERE is_active = 1 ORDER BY name");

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
                        <h4 class="fw-bold mb-1">My Complaints</h4>
                        <p class="text-muted mb-0">View and track all your complaints</p>
                    </div>
                    <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>New Complaint
                    </a>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <input type="text" class="form-control" name="search" placeholder="Search by ID or Title"
                                       value="<?= sanitize($search) ?>">
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="in_review" <?= $statusFilter === 'in_review' ? 'selected' : '' ?>>In Review</option>
                                    <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                    <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                    <option value="escalated" <?= $statusFilter === 'escalated' ? 'selected' : '' ?>>Escalated</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="category">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="btn btn-outline-secondary">Clear</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Complaints List -->
                <?php if (empty($complaints)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                            <h5>No complaints found</h5>
                            <p class="text-muted">You haven't filed any complaints yet or no complaints match your filters.</p>
                            <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>File Your First Complaint
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Desktop Table View -->
                    <div class="card d-none d-md-block">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Complaint ID</th>
                                        <th>Title</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($complaints as $complaint): ?>
                                        <tr>
                                            <td><code><?= $complaint['complaint_id'] ?></code></td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/dashboard/complaint-detail.php?id=<?= $complaint['id'] ?>" class="text-dark fw-bold">
                                                    <?= sanitize(substr($complaint['title'], 0, 40)) ?>...
                                                </a>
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
                                            <td><?= formatDate($complaint['created_at']) ?></td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/dashboard/complaint-detail.php?id=<?= $complaint['id'] ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Mobile Card View -->
                    <div class="d-md-none">
                        <?php foreach ($complaints as $complaint): ?>
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <code class="small"><?= $complaint['complaint_id'] ?></code>
                                        <span class="badge bg-<?= getStatusBadgeClass($complaint['status']) ?>">
                                            <?= ucfirst(str_replace('_', ' ', $complaint['status'])) ?>
                                        </span>
                                    </div>
                                    <h6 class="fw-bold mb-2">
                                        <a href="<?= BASE_URL ?>/dashboard/complaint-detail.php?id=<?= $complaint['id'] ?>" class="text-dark">
                                            <?= sanitize($complaint['title']) ?>
                                        </a>
                                    </h6>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-secondary"><?= sanitize($complaint['category_name']) ?></span>
                                        <small class="text-muted"><?= formatDate($complaint['created_at']) ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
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
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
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

<!-- Mobile Bottom Navigation -->
<nav class="mobile-nav d-lg-none">
    <a href="<?= BASE_URL ?>/dashboard/index.php" class="nav-link">
        <i class="fas fa-home"></i>
        Home
    </a>
    <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="nav-link active">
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

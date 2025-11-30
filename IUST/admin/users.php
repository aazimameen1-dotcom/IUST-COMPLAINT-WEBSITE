<?php
$pageTitle = 'Manage Users - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireAdmin();

if (!isSuperAdmin()) {
    flash('error', 'Access denied.');
    redirect('/admin/index.php');
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);
    
    if ($userId && $userId !== $_SESSION['user_id']) {
        switch ($action) {
            case 'toggle_status':
                $user = db()->fetch("SELECT is_active FROM users WHERE id = ?", [$userId]);
                $newStatus = $user['is_active'] ? 0 : 1;
                db()->update('users', ['is_active' => $newStatus], 'id = :id', ['id' => $userId]);
                flash('success', 'User status updated.');
                break;
                
            case 'change_role':
                $newRole = $_POST['role'] ?? '';
                if (in_array($newRole, ['student', 'faculty', 'staff', 'category_admin', 'super_admin'])) {
                    db()->update('users', ['role' => $newRole], 'id = :id', ['id' => $userId]);
                    flash('success', 'User role updated.');
                }
                break;
        }
    }
    redirect('/admin/users.php');
}

// Filters
$roleFilter = $_GET['role'] ?? '';
$search = $_GET['search'] ?? '';

$where = ['1=1'];
$params = [];

if ($roleFilter) {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
}

if ($search) {
    $where[] = '(name LIKE ? OR email LIKE ? OR university_id LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$totalUsers = db()->count('users', $whereClause, $params);
$totalPages = ceil($totalUsers / $perPage);

$users = db()->fetchAll(
    "SELECT u.*, 
            (SELECT COUNT(*) FROM complaints WHERE user_id = u.id) as complaint_count
     FROM users u 
     WHERE $whereClause 
     ORDER BY u.created_at DESC 
     LIMIT $perPage OFFSET $offset",
    $params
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
                        <h4 class="fw-bold mb-1">Manage Users</h4>
                        <p class="text-muted mb-0"><?= number_format($totalUsers) ?> user(s) found</p>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-4">
                                <input type="text" class="form-control" name="search" placeholder="Search name, email, ID..."
                                       value="<?= sanitize($search) ?>">
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="role">
                                    <option value="">All Roles</option>
                                    <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
                                    <option value="faculty" <?= $roleFilter === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                                    <option value="staff" <?= $roleFilter === 'staff' ? 'selected' : '' ?>>Staff</option>
                                    <option value="category_admin" <?= $roleFilter === 'category_admin' ? 'selected' : '' ?>>Category Admin</option>
                                    <option value="super_admin" <?= $roleFilter === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-secondary">Clear</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Users Table -->
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>User</th>
                                    <th>University ID</th>
                                    <th>Role</th>
                                    <th>Complaints</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= $user['profile_picture'] ? BASE_URL . '/uploads/profiles/' . $user['profile_picture'] : BASE_URL . '/assets/images/default-avatar.png' ?>" 
                                                     class="rounded-circle me-2" width="40" height="40">
                                                <div>
                                                    <strong><?= sanitize($user['name']) ?></strong>
                                                    <br><small class="text-muted"><?= sanitize($user['email']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><code><?= $user['university_id'] ?></code></td>
                                        <td>
                                            <form method="POST" action="" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="change_role">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <select class="form-select form-select-sm" name="role" onchange="this.form.submit()"
                                                        <?= $user['id'] === $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                                    <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                                                    <option value="faculty" <?= $user['role'] === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                                                    <option value="staff" <?= $user['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                                                    <option value="category_admin" <?= $user['role'] === 'category_admin' ? 'selected' : '' ?>>Category Admin</option>
                                                    <option value="super_admin" <?= $user['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/admin/complaints.php?search=<?= $user['university_id'] ?>">
                                                <?= $user['complaint_count'] ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $user['is_active'] ? 'success' : 'danger' ?>">
                                                <?= $user['is_active'] ? 'Active' : 'Blocked' ?>
                                            </span>
                                        </td>
                                        <td><?= formatDate($user['created_at']) ?></td>
                                        <td>
                                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                <form method="POST" action="" class="d-inline">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-<?= $user['is_active'] ? 'warning' : 'success' ?>"
                                                            onclick="return confirm('Are you sure?')">
                                                        <i class="fas fa-<?= $user['is_active'] ? 'ban' : 'check' ?>"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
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
                                <a class="page-link" href="?page=<?= $page - 1 ?>&role=<?= $roleFilter ?>&search=<?= $search ?>">Previous</a>
                            </li>
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>&role=<?= $roleFilter ?>&search=<?= $search ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page + 1 ?>&role=<?= $roleFilter ?>&search=<?= $search ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

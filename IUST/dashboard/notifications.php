<?php
$pageTitle = 'Notifications - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireLogin();

$userId = $_SESSION['user_id'];

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    db()->query("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$userId]);
    flash('success', 'All notifications marked as read.');
    redirect('/dashboard/notifications.php');
}

// Mark single as read
if (isset($_GET['mark_read'])) {
    $notifId = (int)$_GET['mark_read'];
    db()->query("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [$notifId, $userId]);
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$totalNotifications = db()->count('notifications', 'user_id = ?', [$userId]);
$totalPages = ceil($totalNotifications / $perPage);

$notifications = db()->fetchAll(
    "SELECT n.*, c.complaint_id as complaint_code
     FROM notifications n
     LEFT JOIN complaints c ON n.complaint_id = c.id
     WHERE n.user_id = ?
     ORDER BY n.created_at DESC
     LIMIT $perPage OFFSET $offset",
    [$userId]
);

$unreadCount = db()->count('notifications', 'user_id = ? AND is_read = 0', [$userId]);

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
                        <h4 class="fw-bold mb-1">Notifications</h4>
                        <p class="text-muted mb-0">
                            <?= $unreadCount ?> unread notification<?= $unreadCount !== 1 ? 's' : '' ?>
                        </p>
                    </div>
                    <?php if ($unreadCount > 0): ?>
                        <a href="?mark_all_read=1" class="btn btn-outline-primary">
                            <i class="fas fa-check-double me-2"></i>Mark All as Read
                        </a>
                    <?php endif; ?>
                </div>
                
                <?php if (empty($notifications)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                            <h5>No notifications yet</h5>
                            <p class="text-muted">You'll receive notifications when there are updates on your complaints.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $notification): ?>
                                <a href="<?= $notification['complaint_id'] ? BASE_URL . '/dashboard/complaint-detail.php?id=' . $notification['complaint_id'] : '#' ?>" 
                                   class="list-group-item list-group-item-action <?= !$notification['is_read'] ? 'bg-light' : '' ?>">
                                    <div class="d-flex align-items-start">
                                        <div class="flex-shrink-0 me-3">
                                            <?php
                                            $icons = [
                                                'complaint_submitted' => 'fa-file-alt text-primary',
                                                'status_change' => 'fa-exchange-alt text-info',
                                                'comment' => 'fa-comment text-secondary',
                                                'assignment' => 'fa-user-check text-warning',
                                                'resolution' => 'fa-check-circle text-success',
                                                'info_request' => 'fa-question-circle text-warning',
                                                'system' => 'fa-bell text-dark'
                                            ];
                                            $icon = $icons[$notification['type']] ?? 'fa-bell text-primary';
                                            ?>
                                            <div class="bg-body-secondary rounded-circle p-2">
                                                <i class="fas <?= $icon ?>"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <h6 class="mb-1 fw-bold"><?= sanitize($notification['title']) ?></h6>
                                                <small class="text-muted"><?= timeAgo($notification['created_at']) ?></small>
                                            </div>
                                            <p class="mb-1 text-muted"><?= sanitize($notification['message']) ?></p>
                                            <?php if ($notification['complaint_code']): ?>
                                                <small class="text-primary">
                                                    <i class="fas fa-hashtag me-1"></i><?= $notification['complaint_code'] ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!$notification['is_read']): ?>
                                            <span class="badge bg-primary rounded-pill ms-2">New</span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>">Previous</a>
                                </li>
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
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
    <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="nav-link">
        <i class="fas fa-clipboard-list"></i>
        Complaints
    </a>
    <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="nav-link">
        <i class="fas fa-plus-circle"></i>
        New
    </a>
    <a href="<?= BASE_URL ?>/dashboard/notifications.php" class="nav-link active">
        <i class="fas fa-bell"></i>
        Alerts
    </a>
    <a href="<?= BASE_URL ?>/dashboard/profile.php" class="nav-link">
        <i class="fas fa-user"></i>
        Profile
    </a>
</nav>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

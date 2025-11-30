<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="text-center p-4 border-bottom">
            <?php $user = getCurrentUser(); ?>
            <img src="<?= $user['profile_picture'] ? BASE_URL . '/uploads/profiles/' . $user['profile_picture'] : BASE_URL . '/assets/images/default-avatar.png' ?>" 
                 class="rounded-circle mb-3" width="80" height="80" alt="Profile">
            <h6 class="fw-bold mb-1"><?= sanitize($user['name']) ?></h6>
            <small class="text-muted"><?= sanitize($user['university_id']) ?></small>
        </div>
        
        <nav class="sidebar-nav">
            <a href="<?= BASE_URL ?>/dashboard/index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="nav-link <?= $currentPage === 'new-complaint.php' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i> File Complaint
            </a>
            <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="nav-link <?= $currentPage === 'complaints.php' ? 'active' : '' ?>">
                <i class="fas fa-clipboard-list"></i> My Complaints
            </a>
            <a href="<?= BASE_URL ?>/dashboard/notifications.php" class="nav-link <?= $currentPage === 'notifications.php' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i> Notifications
                <?php 
                $unread = db()->count('notifications', 'user_id = ? AND is_read = 0', [$_SESSION['user_id']]);
                if ($unread > 0): 
                ?>
                    <span class="badge bg-danger ms-auto"><?= $unread ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/dashboard/profile.php" class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-user"></i> Profile
            </a>
            
            <hr class="my-2">
            
            <a href="<?= BASE_URL ?>/pages/guidelines.php" class="nav-link">
                <i class="fas fa-book"></i> Guidelines
            </a>
            <a href="<?= BASE_URL ?>/pages/faq.php" class="nav-link">
                <i class="fas fa-question-circle"></i> FAQ
            </a>
            <a href="<?= BASE_URL ?>/pages/contact.php" class="nav-link">
                <i class="fas fa-envelope"></i> Contact Support
            </a>
            
            <hr class="my-2">
            
            <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-link text-danger">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>
</div>

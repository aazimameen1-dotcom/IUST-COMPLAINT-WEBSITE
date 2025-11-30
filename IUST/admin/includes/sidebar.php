<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$user = getCurrentUser();
?>
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="text-center p-4 border-bottom bg-gradient-primary text-white">
            <i class="fas fa-shield-alt fa-3x mb-2"></i>
            <h6 class="fw-bold mb-1">Admin Panel</h6>
            <small><?= ucfirst($user['role']) ?></small>
        </div>
        
        <nav class="sidebar-nav">
            <a href="<?= BASE_URL ?>/admin/index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/admin/complaints.php" class="nav-link <?= $currentPage === 'complaints.php' ? 'active' : '' ?>">
                <i class="fas fa-clipboard-list"></i> All Complaints
                <?php 
                $pending = db()->count('complaints', 'status = ?', ['pending']);
                if ($pending > 0): 
                ?>
                    <span class="badge bg-warning ms-auto"><?= $pending ?></span>
                <?php endif; ?>
            </a>
            
            <?php if (isSuperAdmin()): ?>
                <a href="<?= BASE_URL ?>/admin/users.php" class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> Users
                </a>
                <a href="<?= BASE_URL ?>/admin/categories.php" class="nav-link <?= $currentPage === 'categories.php' ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i> Categories
                </a>
                <a href="<?= BASE_URL ?>/admin/faq.php" class="nav-link <?= $currentPage === 'faq.php' ? 'active' : '' ?>">
                    <i class="fas fa-question-circle"></i> FAQ Management
                </a>
            <?php endif; ?>
            
            <a href="<?= BASE_URL ?>/admin/reports.php" class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            
            <?php if (isSuperAdmin()): ?>
                <a href="<?= BASE_URL ?>/admin/settings.php" class="nav-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i> Settings
                </a>
            <?php endif; ?>
            
            <hr class="my-2">
            
            <a href="<?= BASE_URL ?>/dashboard/index.php" class="nav-link">
                <i class="fas fa-user"></i> User Dashboard
            </a>
            <a href="<?= BASE_URL ?>" class="nav-link">
                <i class="fas fa-home"></i> Main Site
            </a>
            
            <hr class="my-2">
            
            <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-link text-danger">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>
</div>

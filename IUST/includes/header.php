<?php
require_once __DIR__ . '/../config/config.php';

$currentUser = getCurrentUser();
$theme = $_COOKIE['theme'] ?? getSetting('default_theme', 'light');
$unreadNotifications = 0;
if (isLoggedIn()) {
    $unreadNotifications = db()->count('notifications', 'user_id = ? AND is_read = 0', [$_SESSION['user_id']]);
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'IUST Complaint Portal' ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/favicon.png">
    
    <!-- MDB Bootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-body-tertiary shadow-sm sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>">
                <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="IUST" height="40" class="me-2">
                <span class="fw-bold text-primary d-none d-md-inline">IUST Grievance Portal</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-mdb-toggle="collapse" data-mdb-target="#navbarContent">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>"><i class="fas fa-home me-1"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/pages/guidelines.php"><i class="fas fa-book me-1"></i> Guidelines</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/pages/faq.php"><i class="fas fa-question-circle me-1"></i> FAQ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/pages/contact.php"><i class="fas fa-envelope me-1"></i> Contact</a>
                    </li>
                </ul>
                
                <div class="d-flex align-items-center">
                    <!-- Theme Toggle -->
                    <button class="btn btn-link nav-link me-3" id="themeToggle" title="Toggle Theme">
                        <i class="fas fa-moon" id="themeIcon"></i>
                    </button>
                    
                    <?php if (isLoggedIn()): ?>
                        <!-- Notifications -->
                        <div class="dropdown me-3">
                            <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-mdb-toggle="dropdown">
                                <i class="fas fa-bell fa-lg"></i>
                                <?php if ($unreadNotifications > 0): ?>
                                    <span class="badge rounded-pill badge-notification bg-danger"><?= $unreadNotifications ?></span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end notification-dropdown" aria-labelledby="notificationDropdown">
                                <li><h6 class="dropdown-header">Notifications</h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <li class="notification-list" id="notificationList">
                                    <div class="text-center py-3 text-muted">Loading...</div>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center" href="<?= BASE_URL ?>/dashboard/notifications.php">View All</a></li>
                            </ul>
                        </div>
                        
                        <!-- User Menu -->
                        <div class="dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-mdb-toggle="dropdown">
                                <img src="<?= $currentUser['profile_picture'] ? BASE_URL . '/uploads/profiles/' . $currentUser['profile_picture'] : BASE_URL . '/assets/images/default-avatar.png' ?>" 
                                     class="rounded-circle me-2" height="35" width="35" alt="Profile">
                                <span class="d-none d-md-inline"><?= sanitize($currentUser['name']) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <div class="dropdown-header">
                                        <strong><?= sanitize($currentUser['name']) ?></strong>
                                        <small class="d-block text-muted"><?= ucfirst($currentUser['role']) ?></small>
                                    </div>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <?php if (isAdmin()): ?>
                                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/index.php"><i class="fas fa-tachometer-alt me-2"></i> Admin Panel</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/dashboard/index.php"><i class="fas fa-columns me-2"></i> Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/dashboard/profile.php"><i class="fas fa-user me-2"></i> Profile</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/dashboard/complaints.php"><i class="fas fa-clipboard-list me-2"></i> My Complaints</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-primary me-2">Login</a>
                        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Flash Messages -->
    <?php if ($successMsg = flash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show m-3" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?= $successMsg ?>
            <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($errorMsg = flash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?= $errorMsg ?>
            <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
        </div>
    <?php endif; ?>

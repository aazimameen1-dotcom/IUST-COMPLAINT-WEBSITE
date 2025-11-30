<?php
$pageTitle = 'My Profile - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireLogin();

$user = getCurrentUser();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $semester = trim($_POST['semester'] ?? '');
        
        if (empty($name)) {
            $errors[] = 'Name is required.';
        }
        
        if (empty($errors)) {
            $updateData = [
                'name' => $name,
                'mobile' => $mobile,
                'department' => $department,
                'course' => $course,
                'semester' => $semester
            ];
            
            // Handle profile picture upload
            if (!empty($_FILES['profile_picture']['name'])) {
                $file = $_FILES['profile_picture'];
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                
                if (in_array($file['type'], $allowedTypes) && $file['size'] <= 2 * 1024 * 1024) {
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = 'profile_' . $user['id'] . '_' . time() . '.' . $ext;
                    $uploadDir = __DIR__ . '/../uploads/profiles/';
                    
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                        // Delete old profile picture
                        if ($user['profile_picture'] && file_exists($uploadDir . $user['profile_picture'])) {
                            unlink($uploadDir . $user['profile_picture']);
                        }
                        $updateData['profile_picture'] = $filename;
                    }
                } else {
                    $errors[] = 'Invalid profile picture. Max size: 2MB. Allowed: JPG, PNG, GIF.';
                }
            }
            
            if (empty($errors)) {
                db()->update('users', $updateData, 'id = :id', ['id' => $user['id']]);
                $_SESSION['user_name'] = $name;
                flash('success', 'Profile updated successfully.');
                redirect('/dashboard/profile.php');
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($currentPassword)) {
            $errors[] = 'Current password is required.';
        } elseif (!password_verify($currentPassword, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        }
        
        if (empty($newPassword)) {
            $errors[] = 'New password is required.';
        } elseif (strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        }
        
        if (empty($errors)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            db()->update('users', ['password' => $hashedPassword], 'id = :id', ['id' => $user['id']]);
            flash('success', 'Password changed successfully.');
            redirect('/dashboard/profile.php');
        }
    }
}

// Refresh user data
$user = getCurrentUser();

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
                        <h4 class="fw-bold mb-1">My Profile</h4>
                        <p class="text-muted mb-0">Manage your account settings</p>
                    </div>
                </div>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Profile Info -->
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-user me-2"></i>Profile Information</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <?= csrfField() ?>
                                    
                                    <div class="text-center mb-4">
                                        <img src="<?= $user['profile_picture'] ? BASE_URL . '/uploads/profiles/' . $user['profile_picture'] : BASE_URL . '/assets/images/default-avatar.png' ?>" 
                                             class="rounded-circle mb-3" width="120" height="120" alt="Profile" id="profilePreview">
                                        <div>
                                            <label for="profile_picture" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-camera me-1"></i>Change Photo
                                            </label>
                                            <input type="file" id="profile_picture" name="profile_picture" 
                                                   accept="image/*" class="d-none" onchange="previewImage(this)">
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <div class="form-outline">
                                                <input type="text" id="name" name="name" class="form-control" required
                                                       value="<?= sanitize($user['name']) ?>">
                                                <label class="form-label" for="name">Full Name *</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <div class="form-outline">
                                                <input type="text" class="form-control" value="<?= sanitize($user['university_id']) ?>" disabled>
                                                <label class="form-label">University ID</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <div class="form-outline">
                                                <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled>
                                                <label class="form-label">Email</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <div class="form-outline">
                                                <input type="tel" id="mobile" name="mobile" class="form-control"
                                                       value="<?= sanitize($user['mobile']) ?>">
                                                <label class="form-label" for="mobile">Mobile Number</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4 mb-4">
                                            <div class="form-outline">
                                                <input type="text" id="department" name="department" class="form-control"
                                                       value="<?= sanitize($user['department']) ?>">
                                                <label class="form-label" for="department">Department</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-4">
                                            <div class="form-outline">
                                                <input type="text" id="course" name="course" class="form-control"
                                                       value="<?= sanitize($user['course']) ?>">
                                                <label class="form-label" for="course">Course</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-4">
                                            <div class="form-outline">
                                                <input type="text" id="semester" name="semester" class="form-control"
                                                       value="<?= sanitize($user['semester']) ?>">
                                                <label class="form-label" for="semester">Semester</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Changes
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Change Password -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-lock me-2"></i>Change Password</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <?= csrfField() ?>
                                    
                                    <div class="row">
                                        <div class="col-md-4 mb-4">
                                            <div class="form-outline">
                                                <input type="password" id="current_password" name="current_password" class="form-control" required>
                                                <label class="form-label" for="current_password">Current Password</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-4">
                                            <div class="form-outline">
                                                <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8">
                                                <label class="form-label" for="new_password">New Password</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-4">
                                            <div class="form-outline">
                                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                                <label class="form-label" for="confirm_password">Confirm Password</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Account Info -->
                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Account Information</h6>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-3">
                                        <small class="text-muted d-block">Role</small>
                                        <span class="badge bg-primary"><?= ucfirst($user['role']) ?></span>
                                    </li>
                                    <li class="mb-3">
                                        <small class="text-muted d-block">Account Status</small>
                                        <span class="badge bg-<?= $user['is_active'] ? 'success' : 'danger' ?>">
                                            <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </li>
                                    <li class="mb-3">
                                        <small class="text-muted d-block">Email Verified</small>
                                        <span class="badge bg-<?= $user['email_verified'] ? 'success' : 'warning' ?>">
                                            <?= $user['email_verified'] ? 'Verified' : 'Pending' ?>
                                        </span>
                                    </li>
                                    <li>
                                        <small class="text-muted d-block">Member Since</small>
                                        <strong><?= formatDate($user['created_at']) ?></strong>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Quick Stats</h6>
                            </div>
                            <div class="card-body">
                                <?php
                                $totalComplaints = db()->count('complaints', 'user_id = ?', [$user['id']]);
                                $resolvedComplaints = db()->count('complaints', 'user_id = ? AND status = ?', [$user['id'], 'resolved']);
                                ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Total Complaints</span>
                                    <strong><?= $totalComplaints ?></strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Resolved</span>
                                    <strong class="text-success"><?= $resolvedComplaints ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profilePreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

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
    <a href="<?= BASE_URL ?>/dashboard/notifications.php" class="nav-link">
        <i class="fas fa-bell"></i>
        Alerts
    </a>
    <a href="<?= BASE_URL ?>/dashboard/profile.php" class="nav-link active">
        <i class="fas fa-user"></i>
        Profile
    </a>
</nav>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

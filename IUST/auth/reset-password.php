<?php
$pageTitle = 'Reset Password - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$validToken = false;

if (empty($token)) {
    flash('error', 'Invalid reset link.');
    redirect('/auth/forgot-password.php');
}

// Verify token
$user = db()->fetch(
    "SELECT * FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()",
    [$token]
);

if (!$user) {
    flash('error', 'Invalid or expired reset link. Please request a new one.');
    redirect('/auth/forgot-password.php');
}

$validToken = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($password)) {
        $error = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        db()->update('users', [
            'password' => $hashedPassword,
            'reset_token' => null,
            'reset_token_expiry' => null
        ], 'id = :id', ['id' => $user['id']]);
        
        flash('success', 'Password reset successfully. You can now login with your new password.');
        redirect('/auth/login.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="card-icon primary mx-auto mb-3">
                                <i class="fas fa-lock"></i>
                            </div>
                            <h4 class="fw-bold">Reset Password</h4>
                            <p class="text-muted">Enter your new password</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <?= csrfField() ?>
                            
                            <div class="form-outline mb-4">
                                <input type="password" id="password" name="password" class="form-control form-control-lg" required minlength="8">
                                <label class="form-label" for="password">New Password</label>
                            </div>
                            
                            <div class="form-outline mb-4">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control form-control-lg" required>
                                <label class="form-label" for="confirm_password">Confirm Password</label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg w-100 mb-4">
                                <i class="fas fa-save me-2"></i>Reset Password
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <a href="<?= BASE_URL ?>/auth/login.php" class="text-primary">
                                <i class="fas fa-arrow-left me-1"></i> Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

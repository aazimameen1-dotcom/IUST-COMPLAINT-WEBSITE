<?php
$pageTitle = 'Forgot Password - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $user = db()->fetch("SELECT * FROM users WHERE email = ?", [$email]);
        
        if ($user) {
            // Generate reset token
            $resetToken = generateToken();
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            db()->update('users', [
                'reset_token' => $resetToken,
                'reset_token_expiry' => $expiry
            ], 'id = :id', ['id' => $user['id']]);
            
            // TODO: Send email with reset link
            // $resetLink = BASE_URL . '/auth/reset-password.php?token=' . $resetToken;
            
            $success = 'If an account exists with this email, you will receive a password reset link shortly.';
        } else {
            // Don't reveal if email exists or not
            $success = 'If an account exists with this email, you will receive a password reset link shortly.';
        }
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
                                <i class="fas fa-key"></i>
                            </div>
                            <h4 class="fw-bold">Forgot Password?</h4>
                            <p class="text-muted">Enter your email to receive a reset link</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="">
                                <?= csrfField() ?>
                                
                                <div class="form-outline mb-4">
                                    <input type="email" id="email" name="email" class="form-control form-control-lg" required>
                                    <label class="form-label" for="email">Email Address</label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-lg w-100 mb-4">
                                    <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                                </button>
                            </form>
                        <?php endif; ?>
                        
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

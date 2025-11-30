<?php
$pageTitle = 'Login - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/dashboard/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($identifier) || empty($password)) {
        $error = 'Please enter your email/ID and password.';
    } else {
        // Check if identifier is email or university ID
        $user = db()->fetch(
            "SELECT * FROM users WHERE (email = ? OR university_id = ?) AND is_active = 1",
            [$identifier, $identifier]
        );
        
        if ($user && password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            
            // Update last login (optional - add column if needed)
            
            flash('success', 'Welcome back, ' . $user['name'] . '!');
            
            // Redirect based on role
            $redirectUrl = $_SESSION['redirect_after_login'] ?? null;
            unset($_SESSION['redirect_after_login']);
            
            if ($redirectUrl) {
                header("Location: " . $redirectUrl);
                exit;
            } elseif (in_array($user['role'], ['super_admin', 'category_admin'])) {
                redirect('/admin/index.php');
            } else {
                redirect('/dashboard/index.php');
            }
        } else {
            $error = 'Invalid credentials. Please try again.';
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
                            <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="IUST" height="60" class="mb-3">
                            <h4 class="fw-bold">Welcome Back</h4>
                            <p class="text-muted">Sign in to your account</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" class="needs-validation" novalidate>
                            <?= csrfField() ?>
                            
                            <div class="form-outline mb-4">
                                <input type="text" id="identifier" name="identifier" class="form-control form-control-lg" required 
                                       value="<?= sanitize($_POST['identifier'] ?? '') ?>">
                                <label class="form-label" for="identifier">Email or University ID</label>
                            </div>
                            
                            <div class="form-outline mb-4">
                                <input type="password" id="password" name="password" class="form-control form-control-lg" required>
                                <label class="form-label" for="password">Password</label>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <a href="<?= BASE_URL ?>/auth/forgot-password.php" class="text-primary">Forgot password?</a>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg w-100 mb-4">
                                <i class="fas fa-sign-in-alt me-2"></i>Sign In
                            </button>
                            
                            <div class="text-center">
                                <p class="mb-0">Don't have an account? 
                                    <a href="<?= BASE_URL ?>/auth/register.php" class="fw-bold text-primary">Register here</a>
                                </p>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="<?= BASE_URL ?>" class="text-muted">
                        <i class="fas fa-arrow-left me-1"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

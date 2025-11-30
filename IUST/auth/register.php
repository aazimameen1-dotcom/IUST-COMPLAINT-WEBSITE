<?php
$pageTitle = 'Register - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/dashboard/index.php');
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Sanitize inputs
        $name = trim($_POST['name'] ?? '');
        $universityId = trim($_POST['university_id'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $role = $_POST['role'] ?? 'student';
        $department = trim($_POST['department'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $semester = trim($_POST['semester'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($name)) {
            $errors[] = 'Name is required.';
        }
        
        if (empty($universityId)) {
            $errors[] = 'University ID is required.';
        } elseif (db()->count('users', 'university_id = ?', [$universityId]) > 0) {
            $errors[] = 'This University ID is already registered.';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (db()->count('users', 'email = ?', [$email]) > 0) {
            $errors[] = 'This email is already registered.';
        }
        
        if (!in_array($role, ['student', 'faculty', 'staff'])) {
            $errors[] = 'Invalid role selected.';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
        
        // If no errors, create user
        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $verificationToken = generateToken();
            
            try {
                $userId = db()->insert('users', [
                    'name' => $name,
                    'university_id' => $universityId,
                    'email' => $email,
                    'mobile' => $mobile,
                    'role' => $role,
                    'department' => $department,
                    'course' => $course,
                    'semester' => $semester,
                    'password' => $hashedPassword,
                    'verification_token' => $verificationToken,
                    'email_verified' => 1 // Set to 0 if email verification is required
                ]);
                
                // TODO: Send verification email
                
                $success = true;
                flash('success', 'Registration successful! You can now login.');
                redirect('/auth/login.php');
                
            } catch (Exception $e) {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="IUST" height="60" class="mb-3">
                            <h4 class="fw-bold">Create Account</h4>
                            <p class="text-muted">Register to submit and track complaints</p>
                        </div>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= $error ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" class="needs-validation" novalidate>
                            <?= csrfField() ?>
                            
                            <div class="form-outline mb-4">
                                <input type="text" id="name" name="name" class="form-control" required
                                       value="<?= sanitize($_POST['name'] ?? '') ?>">
                                <label class="form-label" for="name">Full Name *</label>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="form-outline">
                                        <input type="text" id="university_id" name="university_id" class="form-control" required
                                               value="<?= sanitize($_POST['university_id'] ?? '') ?>">
                                        <label class="form-label" for="university_id">University ID *</label>
                                    </div>
                                    <small class="text-muted">Enrollment/Employee Number</small>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Select Role</option>
                                        <option value="student" <?= ($_POST['role'] ?? '') === 'student' ? 'selected' : '' ?>>Student</option>
                                        <option value="faculty" <?= ($_POST['role'] ?? '') === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                                        <option value="staff" <?= ($_POST['role'] ?? '') === 'staff' ? 'selected' : '' ?>>Staff</option>
                                    </select>
                                    <label class="form-label" for="role">Role *</label>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="form-outline">
                                        <input type="email" id="email" name="email" class="form-control" required
                                               value="<?= sanitize($_POST['email'] ?? '') ?>">
                                        <label class="form-label" for="email">Email Address *</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="form-outline">
                                        <input type="tel" id="mobile" name="mobile" class="form-control"
                                               value="<?= sanitize($_POST['mobile'] ?? '') ?>">
                                        <label class="form-label" for="mobile">Mobile Number</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="form-outline">
                                        <input type="text" id="department" name="department" class="form-control"
                                               value="<?= sanitize($_POST['department'] ?? '') ?>">
                                        <label class="form-label" for="department">Department</label>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-4">
                                    <div class="form-outline">
                                        <input type="text" id="course" name="course" class="form-control"
                                               value="<?= sanitize($_POST['course'] ?? '') ?>">
                                        <label class="form-label" for="course">Course</label>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-4">
                                    <div class="form-outline">
                                        <input type="text" id="semester" name="semester" class="form-control"
                                               value="<?= sanitize($_POST['semester'] ?? '') ?>">
                                        <label class="form-label" for="semester">Semester</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="form-outline">
                                        <input type="password" id="password" name="password" class="form-control" required minlength="8">
                                        <label class="form-label" for="password">Password *</label>
                                    </div>
                                    <small class="text-muted">Minimum 8 characters</small>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="form-outline">
                                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                        <label class="form-label" for="confirm_password">Confirm Password *</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="<?= BASE_URL ?>/pages/terms.php" target="_blank">Terms of Use</a> 
                                    and <a href="<?= BASE_URL ?>/pages/privacy.php" target="_blank">Privacy Policy</a>
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg w-100 mb-4">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </button>
                            
                            <div class="text-center">
                                <p class="mb-0">Already have an account? 
                                    <a href="<?= BASE_URL ?>/auth/login.php" class="fw-bold text-primary">Sign in here</a>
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

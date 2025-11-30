<?php
$pageTitle = 'Contact Us - IUST Complaint Portal';
require_once __DIR__ . '/../includes/header.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $userId = isLoggedIn() ? $_SESSION['user_id'] : null;
        
        db()->insert('contact_messages', [
            'user_id' => $userId,
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message
        ]);
        
        $success = 'Your message has been sent successfully. We will get back to you soon.';
    }
}

$user = getCurrentUser();
?>

<main class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="fw-bold">Contact Us</h1>
            <p class="text-muted">Get in touch with our support team</p>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="row g-4">
                    <!-- Contact Form -->
                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-envelope me-2"></i>Send us a Message</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($success): ?>
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle me-2"></i><?= $success ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger">
                                        <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <?= csrfField() ?>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <div class="form-outline">
                                                <input type="text" id="name" name="name" class="form-control" required
                                                       value="<?= $user ? sanitize($user['name']) : sanitize($_POST['name'] ?? '') ?>">
                                                <label class="form-label" for="name">Your Name *</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <div class="form-outline">
                                                <input type="email" id="email" name="email" class="form-control" required
                                                       value="<?= $user ? sanitize($user['email']) : sanitize($_POST['email'] ?? '') ?>">
                                                <label class="form-label" for="email">Email Address *</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <div class="form-outline">
                                            <input type="text" id="subject" name="subject" class="form-control" required
                                                   value="<?= sanitize($_POST['subject'] ?? '') ?>">
                                            <label class="form-label" for="subject">Subject *</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <div class="form-outline">
                                            <textarea id="message" name="message" class="form-control" rows="5" required><?= sanitize($_POST['message'] ?? '') ?></textarea>
                                            <label class="form-label" for="message">Your Message *</label>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Send Message
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contact Info -->
                    <div class="col-lg-5">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Contact Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex mb-4">
                                    <div class="flex-shrink-0">
                                        <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                                            <i class="fas fa-map-marker-alt text-primary"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="fw-bold mb-1">Address</h6>
                                        <p class="text-muted mb-0">
                                            Islamic University of Science and Technology<br>
                                            Awantipora, Pulwama<br>
                                            Jammu & Kashmir - 192122
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="d-flex mb-4">
                                    <div class="flex-shrink-0">
                                        <div class="bg-success bg-opacity-10 rounded-circle p-3">
                                            <i class="fas fa-phone text-success"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="fw-bold mb-1">Phone</h6>
                                        <p class="text-muted mb-0">+91-1933-247954</p>
                                    </div>
                                </div>
                                
                                <div class="d-flex mb-4">
                                    <div class="flex-shrink-0">
                                        <div class="bg-info bg-opacity-10 rounded-circle p-3">
                                            <i class="fas fa-envelope text-info"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="fw-bold mb-1">Email</h6>
                                        <p class="text-muted mb-0">grievance@iust.ac.in</p>
                                    </div>
                                </div>
                                
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                                            <i class="fas fa-clock text-warning"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="fw-bold mb-1">Office Hours</h6>
                                        <p class="text-muted mb-0">
                                            Monday - Friday: 9:00 AM - 5:00 PM<br>
                                            Saturday: 9:00 AM - 1:00 PM
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Important Cells -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-phone-alt me-2"></i>Important Cells</h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-3">
                                        <strong>Anti-Ragging Cell</strong>
                                        <br><small class="text-muted">antiragging@iust.ac.in</small>
                                    </li>
                                    <li class="mb-3">
                                        <strong>Women's Grievance Cell</strong>
                                        <br><small class="text-muted">womenscell@iust.ac.in</small>
                                    </li>
                                    <li class="mb-3">
                                        <strong>Examination Cell</strong>
                                        <br><small class="text-muted">exam@iust.ac.in</small>
                                    </li>
                                    <li>
                                        <strong>Student Welfare</strong>
                                        <br><small class="text-muted">studentwelfare@iust.ac.in</small>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
$pageTitle = 'IUST Complaint & Redressal Portal';
require_once __DIR__ . '/includes/header.php';

// Get categories for display
$categories = db()->fetchAll("SELECT * FROM complaint_categories WHERE is_active = 1 ORDER BY name");

// Get some stats
$totalComplaints = db()->count('complaints');
$resolvedComplaints = db()->count('complaints', 'status = ?', ['resolved']);
$pendingComplaints = db()->count('complaints', 'status IN (?, ?)', ['pending', 'in_review']);
?>

<main>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <h1 class="hero-title fade-in">IUST Online Complaint & Redressal System</h1>
                    <p class="hero-subtitle fade-in">A transparent platform for students, faculty, and staff to submit complaints and track their resolution. Your voice matters to us.</p>
                    <div class="d-flex flex-wrap gap-3 fade-in">
                        <?php if (isLoggedIn()): ?>
                            <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="btn btn-light btn-lg">
                                <i class="fas fa-plus-circle me-2"></i>File a Complaint
                            </a>
                            <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="btn btn-outline-light btn-lg">
                                <i class="fas fa-list me-2"></i>My Complaints
                            </a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-light btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>Login to Submit Complaint
                            </a>
                            <a href="<?= BASE_URL ?>/pages/guidelines.php" class="btn btn-outline-light btn-lg">
                                <i class="fas fa-book me-2"></i>View Guidelines
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block text-center">
                    <img src="<?= BASE_URL ?>/assets/images/hero-illustration.svg" alt="Complaint Portal" class="img-fluid" style="max-height: 400px;">
                </div>
            </div>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="py-5 bg-body-tertiary">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card stat-card h-100">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-number text-primary"><?= number_format($totalComplaints) ?></div>
                        <div class="stat-label">Total Complaints</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stat-card h-100">
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-number text-success"><?= number_format($resolvedComplaints) ?></div>
                        <div class="stat-label">Resolved</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stat-card h-100">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-number text-warning"><?= number_format($pendingComplaints) ?></div>
                        <div class="stat-label">In Progress</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- How It Works Section -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">How It Works</h2>
                <p class="text-muted">Simple steps to file and track your complaint</p>
            </div>
            <div class="row g-4">
                <div class="col-md-3">
                    <div class="step-item">
                        <div class="step-number">1</div>
                        <h5 class="fw-bold">Register / Login</h5>
                        <p class="text-muted small">Create an account using your university ID or login if you already have one.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step-item">
                        <div class="step-number">2</div>
                        <h5 class="fw-bold">Submit Complaint</h5>
                        <p class="text-muted small">Select category, describe your issue, and attach any supporting documents.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step-item">
                        <div class="step-number">3</div>
                        <h5 class="fw-bold">Committee Reviews</h5>
                        <p class="text-muted small">Your complaint is assigned to the relevant committee for review and action.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step-item">
                        <div class="step-number">4</div>
                        <h5 class="fw-bold">Get Resolution</h5>
                        <p class="text-muted small">Track progress and receive updates until your complaint is resolved.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Categories Section -->
    <section class="py-5 bg-body-tertiary">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Complaint Categories</h2>
                <p class="text-muted">Select the appropriate category for your complaint</p>
            </div>
            <div class="row g-4">
                <?php foreach ($categories as $category): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card category-card h-100">
                            <div class="card-body d-flex align-items-start">
                                <div class="category-icon me-3">
                                    <i class="fas <?= $category['icon'] ?>"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-2"><?= sanitize($category['name']) ?></h5>
                                    <p class="text-muted small mb-3"><?= sanitize($category['description']) ?></p>
                                    <?php if (isLoggedIn()): ?>
                                        <a href="<?= BASE_URL ?>/dashboard/new-complaint.php?category=<?= $category['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            File Complaint <i class="fas fa-arrow-right ms-1"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-sm btn-outline-primary">
                                            Login to File <i class="fas fa-arrow-right ms-1"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- Important Links Section -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Important Cells & Committees</h2>
                <p class="text-muted">Direct links to specialized grievance cells</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 text-center p-4 hover-lift">
                        <div class="card-icon danger mx-auto">
                            <i class="fas fa-hand-paper"></i>
                        </div>
                        <h6 class="fw-bold">Anti-Ragging Cell</h6>
                        <p class="text-muted small mb-0">Report ragging incidents confidentially</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 text-center p-4 hover-lift">
                        <div class="card-icon info mx-auto">
                            <i class="fas fa-female"></i>
                        </div>
                        <h6 class="fw-bold">Women's Grievance Cell</h6>
                        <p class="text-muted small mb-0">For gender-related complaints</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 text-center p-4 hover-lift">
                        <div class="card-icon warning mx-auto">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h6 class="fw-bold">Examination Cell</h6>
                        <p class="text-muted small mb-0">Exam-related grievances</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 text-center p-4 hover-lift">
                        <div class="card-icon success mx-auto">
                            <i class="fas fa-users"></i>
                        </div>
                        <h6 class="fw-bold">Student Welfare</h6>
                        <p class="text-muted small mb-0">General student support</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- FAQ Preview Section -->
    <section class="py-5 bg-body-tertiary">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Frequently Asked Questions</h2>
                <p class="text-muted">Quick answers to common questions</p>
            </div>
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="accordion" id="faqAccordion">
                        <?php 
                        $faqs = db()->fetchAll("SELECT * FROM faq WHERE is_active = 1 ORDER BY display_order LIMIT 4");
                        foreach ($faqs as $index => $faq): 
                        ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button <?= $index > 0 ? 'collapsed' : '' ?>" type="button" 
                                            data-mdb-toggle="collapse" data-mdb-target="#faq<?= $faq['id'] ?>">
                                        <?= sanitize($faq['question']) ?>
                                    </button>
                                </h2>
                                <div id="faq<?= $faq['id'] ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>" 
                                     data-mdb-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        <?= sanitize($faq['answer']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="<?= BASE_URL ?>/pages/faq.php" class="btn btn-outline-primary">
                            View All FAQs <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="py-5 bg-gradient-primary text-white">
        <div class="container text-center">
            <h2 class="fw-bold mb-3">Ready to Submit Your Complaint?</h2>
            <p class="mb-4 opacity-75">Your concerns are important to us. Let us help you resolve them.</p>
            <?php if (isLoggedIn()): ?>
                <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="btn btn-light btn-lg">
                    <i class="fas fa-plus-circle me-2"></i>File a Complaint Now
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-light btn-lg me-2">
                    <i class="fas fa-user-plus me-2"></i>Register Now
                </a>
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </a>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

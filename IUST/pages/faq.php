<?php
$pageTitle = 'FAQ - IUST Complaint Portal';
require_once __DIR__ . '/../includes/header.php';

$faqs = db()->fetchAll("SELECT * FROM faq WHERE is_active = 1 ORDER BY display_order, id");

// Group by category
$faqsByCategory = [];
foreach ($faqs as $faq) {
    $category = $faq['category'] ?: 'General';
    $faqsByCategory[$category][] = $faq;
}
?>

<main class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="fw-bold">Frequently Asked Questions</h1>
            <p class="text-muted">Find answers to common questions about the complaint portal</p>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php foreach ($faqsByCategory as $category => $categoryFaqs): ?>
                    <h5 class="fw-bold mb-3 mt-4">
                        <i class="fas fa-folder-open me-2 text-primary"></i><?= sanitize($category) ?>
                    </h5>
                    <div class="accordion mb-4" id="faq<?= md5($category) ?>">
                        <?php foreach ($categoryFaqs as $index => $faq): ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" 
                                            data-mdb-toggle="collapse" data-mdb-target="#faq<?= $faq['id'] ?>">
                                        <?= sanitize($faq['question']) ?>
                                    </button>
                                </h2>
                                <div id="faq<?= $faq['id'] ?>" class="accordion-collapse collapse" 
                                     data-mdb-parent="#faq<?= md5($category) ?>">
                                    <div class="accordion-body">
                                        <?= nl2br(sanitize($faq['answer'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                
                <div class="card bg-light mt-5">
                    <div class="card-body text-center">
                        <h5 class="fw-bold">Still have questions?</h5>
                        <p class="text-muted">Can't find the answer you're looking for? Contact our support team.</p>
                        <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-primary">
                            <i class="fas fa-envelope me-2"></i>Contact Support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

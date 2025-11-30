    <!-- Footer -->
    <footer class="bg-body-tertiary text-center text-lg-start mt-auto">
        <div class="container p-4">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4 mb-md-0">
                    <h5 class="text-uppercase fw-bold mb-4">
                        <i class="fas fa-university me-2"></i>IUST
                    </h5>
                    <p>
                        Islamic University of Science and Technology<br>
                        Awantipora, Pulwama<br>
                        Jammu & Kashmir - 192122
                    </p>
                    <p>
                        <i class="fas fa-phone me-2"></i> +91-1933-247954<br>
                        <i class="fas fa-envelope me-2"></i> grievance@iust.ac.in
                    </p>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4 mb-md-0">
                    <h5 class="text-uppercase fw-bold mb-4">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="<?= BASE_URL ?>" class="text-reset">Home</a></li>
                        <li class="mb-2"><a href="<?= BASE_URL ?>/pages/guidelines.php" class="text-reset">Guidelines</a></li>
                        <li class="mb-2"><a href="<?= BASE_URL ?>/pages/faq.php" class="text-reset">FAQ</a></li>
                        <li class="mb-2"><a href="<?= BASE_URL ?>/pages/contact.php" class="text-reset">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <h5 class="text-uppercase fw-bold mb-4">Important Cells</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-reset">Anti-Ragging Cell</a></li>
                        <li class="mb-2"><a href="#" class="text-reset">Women's Grievance Cell</a></li>
                        <li class="mb-2"><a href="#" class="text-reset">Examination Cell</a></li>
                        <li class="mb-2"><a href="#" class="text-reset">Student Welfare</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <h5 class="text-uppercase fw-bold mb-4">Connect With Us</h5>
                    <div class="mb-3">
                        <a href="#" class="btn btn-floating btn-lg m-1 text-white" style="background-color: #3b5998;">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="btn btn-floating btn-lg m-1 text-white" style="background-color: #55acee;">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="btn btn-floating btn-lg m-1 text-white" style="background-color: #0082ca;">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="#" class="btn btn-floating btn-lg m-1 text-white" style="background-color: #c61118;">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                    <a href="https://iust.ac.in" target="_blank" class="btn btn-outline-primary">
                        <i class="fas fa-external-link-alt me-2"></i>Visit IUST Website
                    </a>
                </div>
            </div>
        </div>
        
        <div class="text-center p-3 bg-body-secondary">
            <p class="mb-0">
                © <?= date('Y') ?> <a class="text-reset fw-bold" href="https://iust.ac.in">IUST</a> - All Rights Reserved |
                <a href="<?= BASE_URL ?>/pages/privacy.php" class="text-reset">Privacy Policy</a> |
                <a href="<?= BASE_URL ?>/pages/terms.php" class="text-reset">Terms of Use</a>
            </p>
        </div>
    </footer>
    
    <!-- MDB Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
    
    <?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>

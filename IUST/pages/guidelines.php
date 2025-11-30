<?php
$pageTitle = 'Guidelines - IUST Complaint Portal';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="fw-bold">Complaint Filing Guidelines</h1>
            <p class="text-muted">Please read these guidelines before submitting a complaint</p>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- How to File -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>How to File a Complaint</h5>
                    </div>
                    <div class="card-body">
                        <ol class="mb-0">
                            <li class="mb-3">
                                <strong>Register/Login:</strong> Create an account using your university ID and email, or login if you already have an account.
                            </li>
                            <li class="mb-3">
                                <strong>Select Category:</strong> Choose the most appropriate category for your complaint (Academic, Examination, Hostel, Transport, etc.).
                            </li>
                            <li class="mb-3">
                                <strong>Provide Details:</strong> Write a clear and detailed description of your complaint. Include:
                                <ul class="mt-2">
                                    <li>What happened</li>
                                    <li>When it happened (date and time)</li>
                                    <li>Where it happened (location)</li>
                                    <li>Who was involved (if applicable)</li>
                                </ul>
                            </li>
                            <li class="mb-3">
                                <strong>Attach Evidence:</strong> Upload any supporting documents, photos, or screenshots that can help verify your complaint.
                            </li>
                            <li>
                                <strong>Submit:</strong> Review your complaint and submit. You'll receive a unique Complaint ID for tracking.
                            </li>
                        </ol>
                    </div>
                </div>
                
                <!-- What Makes a Good Complaint -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>What Makes a Good Complaint</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="fw-bold text-success"><i class="fas fa-thumbs-up me-2"></i>Do:</h6>
                                <ul>
                                    <li>Be specific and factual</li>
                                    <li>Provide exact dates and times</li>
                                    <li>Include relevant names and locations</li>
                                    <li>Attach supporting evidence</li>
                                    <li>Use respectful language</li>
                                    <li>State what resolution you expect</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold text-danger"><i class="fas fa-thumbs-down me-2"></i>Don't:</h6>
                                <ul>
                                    <li>Use abusive or threatening language</li>
                                    <li>Make false accusations</li>
                                    <li>Submit duplicate complaints</li>
                                    <li>Include irrelevant information</li>
                                    <li>Share confidential data unnecessarily</li>
                                    <li>Misuse the system for personal vendettas</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Evidence Guidelines -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-paperclip me-2"></i>Evidence Guidelines</h5>
                    </div>
                    <div class="card-body">
                        <p>Supporting evidence strengthens your complaint. Acceptable evidence includes:</p>
                        <ul>
                            <li><strong>Documents:</strong> Official letters, notices, emails, receipts</li>
                            <li><strong>Photos:</strong> Images showing the issue (infrastructure problems, etc.)</li>
                            <li><strong>Screenshots:</strong> Digital communications, error messages</li>
                            <li><strong>PDFs:</strong> Scanned documents, reports</li>
                        </ul>
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>File Requirements:</strong> Maximum 5MB per file. Supported formats: JPG, PNG, PDF, DOC, DOCX
                        </div>
                    </div>
                </div>
                
                <!-- Timeline -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Resolution Timeline</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Status</th>
                                    <th>Description</th>
                                    <th>Expected Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge bg-warning">Pending</span></td>
                                    <td>Complaint received, awaiting review</td>
                                    <td>1-2 days</td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-info">In Review</span></td>
                                    <td>Being investigated by the committee</td>
                                    <td>5-10 days</td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-success">Resolved</span></td>
                                    <td>Action taken, complaint closed</td>
                                    <td>Within 15 days</td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-dark">Escalated</span></td>
                                    <td>Referred to higher authority</td>
                                    <td>Additional 7-10 days</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Anonymity -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-user-secret me-2"></i>Anonymity & Privacy</h5>
                    </div>
                    <div class="card-body">
                        <p>We understand that some complaints may be sensitive. Here's how we handle privacy:</p>
                        <ul>
                            <li><strong>Anonymous Option:</strong> You can request that your identity be hidden from the accused party.</li>
                            <li><strong>Committee Access:</strong> The grievance committee will always have access to your details for investigation purposes.</li>
                            <li><strong>Confidentiality:</strong> All complaint details are kept confidential and only shared with relevant authorities.</li>
                            <li><strong>Data Protection:</strong> Your personal information is protected as per university data protection policies.</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Misuse Warning -->
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-exclamation-circle me-2"></i>Warning Against Misuse</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">
                            Filing false, frivolous, or malicious complaints is a serious offense. Such actions may result in:
                        </p>
                        <ul class="mt-3 mb-0">
                            <li>Disciplinary action as per university rules</li>
                            <li>Suspension of portal access</li>
                            <li>Legal action in severe cases</li>
                        </ul>
                    </div>
                </div>
                
                <div class="text-center mt-5">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus-circle me-2"></i>File a Complaint
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i>Login to File Complaint
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
$pageTitle = 'File New Complaint - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireLogin();

$categories = db()->fetchAll("SELECT * FROM complaint_categories WHERE is_active = 1 ORDER BY name");
$errors = [];
$success = false;

// Pre-select category if passed in URL
$selectedCategory = $_GET['category'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $subcategoryId = (int)($_POST['subcategory_id'] ?? 0) ?: null;
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $incidentDate = $_POST['incident_date'] ?? null;
        $isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;
        
        // Validation
        if (empty($categoryId)) {
            $errors[] = 'Please select a category.';
        }
        
        if (empty($title)) {
            $errors[] = 'Complaint title is required.';
        } elseif (strlen($title) < 10) {
            $errors[] = 'Title must be at least 10 characters.';
        }
        
        if (empty($description)) {
            $errors[] = 'Description is required.';
        } elseif (strlen($description) < 50) {
            $errors[] = 'Description must be at least 50 characters.';
        }
        
        if (!isset($_POST['confirm_true'])) {
            $errors[] = 'You must confirm that the information is true.';
        }
        
        if (empty($errors)) {
            $complaintId = generateComplaintId();
            
            try {
                $id = db()->insert('complaints', [
                    'complaint_id' => $complaintId,
                    'user_id' => $_SESSION['user_id'],
                    'category_id' => $categoryId,
                    'subcategory_id' => $subcategoryId,
                    'title' => $title,
                    'description' => $description,
                    'location' => $location,
                    'incident_date' => $incidentDate ?: null,
                    'is_anonymous' => $isAnonymous,
                    'status' => 'pending',
                    'priority' => 'medium'
                ]);
                
                // Handle file uploads
                if (!empty($_FILES['attachments']['name'][0])) {
                    $uploadDir = __DIR__ . '/../uploads/complaints/' . $id . '/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    foreach ($_FILES['attachments']['name'] as $key => $filename) {
                        if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                            $tmpName = $_FILES['attachments']['tmp_name'][$key];
                            $fileSize = $_FILES['attachments']['size'][$key];
                            $fileType = $_FILES['attachments']['type'][$key];
                            
                            // Validate file
                            if ($fileSize > MAX_FILE_SIZE) continue;
                            
                            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            if (!in_array($ext, ALLOWED_FILE_TYPES)) continue;
                            
                            $newFilename = uniqid() . '.' . $ext;
                            $destination = $uploadDir . $newFilename;
                            
                            if (move_uploaded_file($tmpName, $destination)) {
                                db()->insert('complaint_attachments', [
                                    'complaint_id' => $id,
                                    'file_name' => $filename,
                                    'file_path' => 'complaints/' . $id . '/' . $newFilename,
                                    'file_type' => $fileType,
                                    'file_size' => $fileSize
                                ]);
                            }
                        }
                    }
                }
                
                // Add initial timeline entry
                db()->insert('complaint_updates', [
                    'complaint_id' => $id,
                    'user_id' => $_SESSION['user_id'],
                    'update_type' => 'status_change',
                    'new_status' => 'pending',
                    'comment' => 'Complaint submitted successfully.'
                ]);
                
                // Create notification
                db()->insert('notifications', [
                    'user_id' => $_SESSION['user_id'],
                    'complaint_id' => $id,
                    'title' => 'Complaint Submitted',
                    'message' => "Your complaint #{$complaintId} has been submitted successfully and is pending review.",
                    'type' => 'complaint_submitted'
                ]);
                
                flash('success', "Complaint submitted successfully! Your Complaint ID is: {$complaintId}");
                redirect('/dashboard/complaint-detail.php?id=' . $id);
                
            } catch (Exception $e) {
                $errors[] = 'Failed to submit complaint. Please try again.';
            }
        }
    }
}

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
                        <h4 class="fw-bold mb-1">File New Complaint</h4>
                        <p class="text-muted mb-0">Submit your grievance for review</p>
                    </div>
                    <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back
                    </a>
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
                
                <div class="card">
                    <div class="card-body p-4">
                        <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <?= csrfField() ?>
                            
                            <div class="row">
                                <!-- Category Selection -->
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">Category *</label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>" <?= ($selectedCategory == $cat['id'] || ($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                                                <?= sanitize($cat['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Subcategory -->
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">Sub-category</label>
                                    <select class="form-select" id="subcategory_id" name="subcategory_id">
                                        <option value="">Select Sub-category (Optional)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Title -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Complaint Title *</label>
                                <input type="text" class="form-control" name="title" required minlength="10"
                                       placeholder="Brief title describing your complaint"
                                       value="<?= sanitize($_POST['title'] ?? '') ?>">
                                <small class="text-muted">Minimum 10 characters</small>
                            </div>
                            
                            <!-- Description -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Detailed Description *</label>
                                <textarea class="form-control" name="description" rows="6" required minlength="50"
                                          placeholder="Provide a detailed description of your complaint. Include all relevant information such as what happened, when, where, and who was involved."><?= sanitize($_POST['description'] ?? '') ?></textarea>
                                <small class="text-muted">Minimum 50 characters. Be as detailed as possible.</small>
                            </div>
                            
                            <div class="row">
                                <!-- Location -->
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">Location</label>
                                    <input type="text" class="form-control" name="location"
                                           placeholder="e.g., Department, Block, Hostel, etc."
                                           value="<?= sanitize($_POST['location'] ?? '') ?>">
                                </div>
                                
                                <!-- Incident Date -->
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">Date of Incident</label>
                                    <input type="date" class="form-control" name="incident_date"
                                           max="<?= date('Y-m-d') ?>"
                                           value="<?= $_POST['incident_date'] ?? '' ?>">
                                </div>
                            </div>
                            
                            <!-- File Upload -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Attachments</label>
                                <div class="file-upload-area" id="uploadArea">
                                    <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                    <p class="mb-1">Drag & drop files here or click to browse</p>
                                    <small class="text-muted">Supported: JPG, PNG, PDF, DOC (Max 5MB each)</small>
                                    <input type="file" id="fileInput" name="attachments[]" multiple 
                                           accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx" class="d-none">
                                </div>
                                <div class="file-preview" id="filePreview"></div>
                            </div>
                            
                            <!-- Anonymous Option -->
                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_anonymous" name="is_anonymous"
                                           <?= isset($_POST['is_anonymous']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="is_anonymous">
                                        <strong>Request anonymity</strong> - My identity will be hidden from the accused party
                                    </label>
                                </div>
                                <small class="text-muted ms-4">Note: The grievance committee will still have access to your details for investigation.</small>
                            </div>
                            
                            <!-- Confirmation -->
                            <div class="mb-4 p-3 bg-light rounded">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="confirm_true" name="confirm_true" required>
                                    <label class="form-check-label" for="confirm_true">
                                        <strong>I confirm that the information provided above is true and accurate to the best of my knowledge.</strong>
                                        Filing false complaints may result in disciplinary action.
                                    </label>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Submit Complaint
                                </button>
                                <a href="<?= BASE_URL ?>/dashboard/index.php" class="btn btn-outline-secondary btn-lg">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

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
    <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="nav-link active">
        <i class="fas fa-plus-circle"></i>
        New
    </a>
    <a href="<?= BASE_URL ?>/dashboard/notifications.php" class="nav-link">
        <i class="fas fa-bell"></i>
        Alerts
    </a>
    <a href="<?= BASE_URL ?>/dashboard/profile.php" class="nav-link">
        <i class="fas fa-user"></i>
        Profile
    </a>
</nav>

<script>
// Load subcategories when category changes
document.getElementById('category_id').addEventListener('change', function() {
    const categoryId = this.value;
    const subcategorySelect = document.getElementById('subcategory_id');
    
    subcategorySelect.innerHTML = '<option value="">Loading...</option>';
    
    if (categoryId) {
        fetch('<?= BASE_URL ?>/api/subcategories.php?category_id=' + categoryId)
            .then(response => response.json())
            .then(data => {
                subcategorySelect.innerHTML = '<option value="">Select Sub-category (Optional)</option>';
                data.forEach(sub => {
                    subcategorySelect.innerHTML += `<option value="${sub.id}">${sub.name}</option>`;
                });
            });
    } else {
        subcategorySelect.innerHTML = '<option value="">Select Sub-category (Optional)</option>';
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
$pageTitle = 'Settings - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireAdmin();

if (!isSuperAdmin()) {
    flash('error', 'Access denied.');
    redirect('/admin/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'university_name' => $_POST['university_name'] ?? '',
        'university_short_name' => $_POST['university_short_name'] ?? '',
        'support_email' => $_POST['support_email'] ?? '',
        'support_phone' => $_POST['support_phone'] ?? '',
        'university_address' => $_POST['university_address'] ?? '',
        'allow_anonymous' => isset($_POST['allow_anonymous']) ? '1' : '0',
        'complaint_sla_days' => $_POST['complaint_sla_days'] ?? '15',
        'default_theme' => $_POST['default_theme'] ?? 'light'
    ];
    
    foreach ($settings as $key => $value) {
        db()->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
    }
    
    flash('success', 'Settings updated successfully.');
    redirect('/admin/settings.php');
}

// Get current settings
$settings = [];
$rows = db()->fetchAll("SELECT setting_key, setting_value FROM settings");
foreach ($rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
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
                        <h4 class="fw-bold mb-1">Portal Settings</h4>
                        <p class="text-muted mb-0">Configure portal settings</p>
                    </div>
                </div>
                
                <form method="POST" action="">
                    <?= csrfField() ?>
                    
                    <div class="row">
                        <div class="col-lg-6">
                            <!-- General Settings -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-university me-2"></i>University Information</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">University Name</label>
                                        <input type="text" class="form-control" name="university_name" 
                                               value="<?= sanitize($settings['university_name'] ?? '') ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Short Name</label>
                                        <input type="text" class="form-control" name="university_short_name" 
                                               value="<?= sanitize($settings['university_short_name'] ?? '') ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Address</label>
                                        <textarea class="form-control" name="university_address" rows="2"><?= sanitize($settings['university_address'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Contact Settings -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-phone me-2"></i>Contact Information</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Support Email</label>
                                        <input type="email" class="form-control" name="support_email" 
                                               value="<?= sanitize($settings['support_email'] ?? '') ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Support Phone</label>
                                        <input type="text" class="form-control" name="support_phone" 
                                               value="<?= sanitize($settings['support_phone'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6">
                            <!-- Complaint Settings -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-cog me-2"></i>Complaint Settings</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">SLA Days (Resolution Target)</label>
                                        <input type="number" class="form-control" name="complaint_sla_days" 
                                               value="<?= sanitize($settings['complaint_sla_days'] ?? '15') ?>" min="1" max="90">
                                        <small class="text-muted">Complaints open longer than this will be flagged</small>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="allow_anonymous" name="allow_anonymous"
                                               <?= ($settings['allow_anonymous'] ?? '1') === '1' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="allow_anonymous">
                                            Allow anonymous complaints
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Appearance Settings -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-palette me-2"></i>Appearance</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Default Theme</label>
                                        <select class="form-select" name="default_theme">
                                            <option value="light" <?= ($settings['default_theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
                                            <option value="dark" <?= ($settings['default_theme'] ?? 'light') === 'dark' ? 'selected' : '' ?>>Dark</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i>Save Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

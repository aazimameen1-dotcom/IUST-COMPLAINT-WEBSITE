<?php
$pageTitle = 'Manage FAQ - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireAdmin();

if (!isSuperAdmin()) {
    flash('error', 'Access denied.');
    redirect('/admin/index.php');
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $question = trim($_POST['question'] ?? '');
            $answer = trim($_POST['answer'] ?? '');
            $category = trim($_POST['category'] ?? 'General');
            $order = (int)($_POST['display_order'] ?? 0);
            
            if (!empty($question) && !empty($answer)) {
                db()->insert('faq', [
                    'question' => $question,
                    'answer' => $answer,
                    'category' => $category,
                    'display_order' => $order
                ]);
                flash('success', 'FAQ added successfully.');
            }
            break;
            
        case 'edit':
            $id = (int)($_POST['faq_id'] ?? 0);
            $question = trim($_POST['question'] ?? '');
            $answer = trim($_POST['answer'] ?? '');
            $category = trim($_POST['category'] ?? 'General');
            $order = (int)($_POST['display_order'] ?? 0);
            
            if ($id && !empty($question) && !empty($answer)) {
                db()->update('faq', [
                    'question' => $question,
                    'answer' => $answer,
                    'category' => $category,
                    'display_order' => $order
                ], 'id = :id', ['id' => $id]);
                flash('success', 'FAQ updated successfully.');
            }
            break;
            
        case 'toggle':
            $id = (int)($_POST['faq_id'] ?? 0);
            if ($id) {
                $faq = db()->fetch("SELECT is_active FROM faq WHERE id = ?", [$id]);
                db()->update('faq', ['is_active' => !$faq['is_active']], 'id = :id', ['id' => $id]);
                flash('success', 'FAQ status updated.');
            }
            break;
            
        case 'delete':
            $id = (int)($_POST['faq_id'] ?? 0);
            if ($id) {
                db()->delete('faq', 'id = ?', [$id]);
                flash('success', 'FAQ deleted.');
            }
            break;
    }
    redirect('/admin/faq.php');
}

$faqs = db()->fetchAll("SELECT * FROM faq ORDER BY display_order, id");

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
                        <h4 class="fw-bold mb-1">Manage FAQ</h4>
                        <p class="text-muted mb-0">Add and edit frequently asked questions</p>
                    </div>
                    <button class="btn btn-primary" data-mdb-toggle="modal" data-mdb-target="#addFaqModal">
                        <i class="fas fa-plus me-2"></i>Add FAQ
                    </button>
                </div>
                
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="50">Order</th>
                                    <th>Question</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th width="150">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($faqs as $faq): ?>
                                    <tr class="<?= !$faq['is_active'] ? 'opacity-50' : '' ?>">
                                        <td><?= $faq['display_order'] ?></td>
                                        <td>
                                            <strong><?= sanitize(substr($faq['question'], 0, 60)) ?>...</strong>
                                            <br><small class="text-muted"><?= sanitize(substr($faq['answer'], 0, 80)) ?>...</small>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= sanitize($faq['category']) ?></span></td>
                                        <td>
                                            <span class="badge bg-<?= $faq['is_active'] ? 'success' : 'danger' ?>">
                                                <?= $faq['is_active'] ? 'Active' : 'Inactive' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="editFaq(<?= htmlspecialchars(json_encode($faq)) ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" action="" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="faq_id" value="<?= $faq['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-<?= $faq['is_active'] ? 'warning' : 'success' ?>">
                                                    <i class="fas fa-<?= $faq['is_active'] ? 'eye-slash' : 'eye' ?>"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="faq_id" value="<?= $faq['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                        onclick="return confirm('Delete this FAQ?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Add FAQ Modal -->
<div class="modal fade" id="addFaqModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add FAQ</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Question *</label>
                            <input type="text" class="form-control" name="question" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category" value="General">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Answer *</label>
                        <textarea class="form-control" name="answer" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Display Order</label>
                        <input type="number" class="form-control" name="display_order" value="0" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add FAQ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit FAQ Modal -->
<div class="modal fade" id="editFaqModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit FAQ</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="faq_id" id="editFaqId">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Question *</label>
                            <input type="text" class="form-control" name="question" id="editFaqQuestion" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category" id="editFaqCategory">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Answer *</label>
                        <textarea class="form-control" name="answer" id="editFaqAnswer" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Display Order</label>
                        <input type="number" class="form-control" name="display_order" id="editFaqOrder" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editFaq(faq) {
    document.getElementById('editFaqId').value = faq.id;
    document.getElementById('editFaqQuestion').value = faq.question;
    document.getElementById('editFaqAnswer').value = faq.answer;
    document.getElementById('editFaqCategory').value = faq.category || 'General';
    document.getElementById('editFaqOrder').value = faq.display_order || 0;
    new mdb.Modal(document.getElementById('editFaqModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

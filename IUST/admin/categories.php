<?php
$pageTitle = 'Manage Categories - IUST Complaint Portal';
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
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $icon = trim($_POST['icon'] ?? 'fa-folder');
            
            if (!empty($name)) {
                db()->insert('complaint_categories', [
                    'name' => $name,
                    'description' => $description,
                    'icon' => $icon
                ]);
                flash('success', 'Category added successfully.');
            }
            break;
            
        case 'edit':
            $id = (int)($_POST['category_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $icon = trim($_POST['icon'] ?? 'fa-folder');
            
            if ($id && !empty($name)) {
                db()->update('complaint_categories', [
                    'name' => $name,
                    'description' => $description,
                    'icon' => $icon
                ], 'id = :id', ['id' => $id]);
                flash('success', 'Category updated successfully.');
            }
            break;
            
        case 'toggle':
            $id = (int)($_POST['category_id'] ?? 0);
            if ($id) {
                $cat = db()->fetch("SELECT is_active FROM complaint_categories WHERE id = ?", [$id]);
                db()->update('complaint_categories', ['is_active' => !$cat['is_active']], 'id = :id', ['id' => $id]);
                flash('success', 'Category status updated.');
            }
            break;
            
        case 'add_subcategory':
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            
            if ($categoryId && !empty($name)) {
                db()->insert('complaint_subcategories', [
                    'category_id' => $categoryId,
                    'name' => $name
                ]);
                flash('success', 'Subcategory added.');
            }
            break;
    }
    redirect('/admin/categories.php');
}

$categories = db()->fetchAll(
    "SELECT c.*, 
            (SELECT COUNT(*) FROM complaints WHERE category_id = c.id) as complaint_count,
            (SELECT COUNT(*) FROM complaint_subcategories WHERE category_id = c.id) as subcategory_count
     FROM complaint_categories c 
     ORDER BY c.name"
);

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
                        <h4 class="fw-bold mb-1">Manage Categories</h4>
                        <p class="text-muted mb-0">Organize complaint categories</p>
                    </div>
                    <button class="btn btn-primary" data-mdb-toggle="modal" data-mdb-target="#addCategoryModal">
                        <i class="fas fa-plus me-2"></i>Add Category
                    </button>
                </div>
                
                <div class="row g-4">
                    <?php foreach ($categories as $category): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 <?= !$category['is_active'] ? 'opacity-50' : '' ?>">
                                <div class="card-body">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="category-icon me-3">
                                            <i class="fas <?= $category['icon'] ?>"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="fw-bold mb-1"><?= sanitize($category['name']) ?></h5>
                                            <p class="text-muted small mb-0"><?= sanitize($category['description']) ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mb-3">
                                        <span class="badge bg-primary"><?= $category['complaint_count'] ?> complaints</span>
                                        <span class="badge bg-secondary"><?= $category['subcategory_count'] ?> subcategories</span>
                                    </div>
                                    
                                    <div class="btn-group w-100">
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="editCategory(<?= htmlspecialchars(json_encode($category)) ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-outline-secondary"
                                                onclick="addSubcategory(<?= $category['id'] ?>, '<?= sanitize($category['name']) ?>')">
                                            <i class="fas fa-plus"></i> Sub
                                        </button>
                                        <form method="POST" action="" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="category_id" value="<?= $category['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-<?= $category['is_active'] ? 'warning' : 'success' ?>">
                                                <i class="fas fa-<?= $category['is_active'] ? 'eye-slash' : 'eye' ?>"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Category</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Icon (Font Awesome class)</label>
                        <input type="text" class="form-control" name="icon" value="fa-folder" placeholder="e.g., fa-graduation-cap">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Category</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="category_id" id="editCategoryId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name *</label>
                        <input type="text" class="form-control" name="name" id="editCategoryName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="editCategoryDesc" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Icon</label>
                        <input type="text" class="form-control" name="icon" id="editCategoryIcon">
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

<!-- Add Subcategory Modal -->
<div class="modal fade" id="addSubcategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Subcategory to <span id="subcatParentName"></span></h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_subcategory">
                <input type="hidden" name="category_id" id="subcatCategoryId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Subcategory Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Subcategory</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCategory(category) {
    document.getElementById('editCategoryId').value = category.id;
    document.getElementById('editCategoryName').value = category.name;
    document.getElementById('editCategoryDesc').value = category.description || '';
    document.getElementById('editCategoryIcon').value = category.icon || 'fa-folder';
    new mdb.Modal(document.getElementById('editCategoryModal')).show();
}

function addSubcategory(categoryId, categoryName) {
    document.getElementById('subcatCategoryId').value = categoryId;
    document.getElementById('subcatParentName').textContent = categoryName;
    new mdb.Modal(document.getElementById('addSubcategoryModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

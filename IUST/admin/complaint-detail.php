<?php
$pageTitle = 'Complaint Details - Admin - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$complaintId = (int)($_GET['id'] ?? 0);

// Get complaint
$complaint = db()->fetch(
    "SELECT c.*, cat.name as category_name, subcat.name as subcategory_name,
            u.name as user_name, u.university_id, u.email as user_email, u.mobile as user_mobile,
            u.department as user_department, u.course as user_course,
            a.name as assigned_name
     FROM complaints c 
     JOIN complaint_categories cat ON c.category_id = cat.id 
     LEFT JOIN complaint_subcategories subcat ON c.subcategory_id = subcat.id
     JOIN users u ON c.user_id = u.id
     LEFT JOIN users a ON c.assigned_to = a.id
     WHERE c.id = ?",
    [$complaintId]
);

if (!$complaint) {
    flash('error', 'Complaint not found.');
    redirect('/admin/complaints.php');
}

// Get attachments
$attachments = db()->fetchAll(
    "SELECT * FROM complaint_attachments WHERE complaint_id = ?",
    [$complaintId]
);

// Get timeline/updates
$updates = db()->fetchAll(
    "SELECT cu.*, u.name as user_name, u.role as user_role
     FROM complaint_updates cu
     JOIN users u ON cu.user_id = u.id
     WHERE cu.complaint_id = ?
     ORDER BY cu.created_at DESC",
    [$complaintId]
);

// Get admins for assignment
$admins = db()->fetchAll("SELECT id, name FROM users WHERE role IN ('super_admin', 'category_admin') ORDER BY name");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_status':
            $newStatus = $_POST['status'] ?? '';
            $comment = trim($_POST['comment'] ?? '');
            $priority = $_POST['priority'] ?? $complaint['priority'];
            
            if (in_array($newStatus, ['pending', 'in_review', 'resolved', 'rejected', 'escalated'])) {
                $updateData = ['status' => $newStatus, 'priority' => $priority];
                
                if ($newStatus === 'resolved') {
                    $updateData['resolved_at'] = date('Y-m-d H:i:s');
                    $updateData['resolution_details'] = $comment;
                }
                
                db()->update('complaints', $updateData, 'id = :id', ['id' => $complaintId]);
                
                // Add timeline entry
                db()->insert('complaint_updates', [
                    'complaint_id' => $complaintId,
                    'user_id' => $_SESSION['user_id'],
                    'update_type' => 'status_change',
                    'old_status' => $complaint['status'],
                    'new_status' => $newStatus,
                    'comment' => $comment
                ]);
                
                // Notify user
                db()->insert('notifications', [
                    'user_id' => $complaint['user_id'],
                    'complaint_id' => $complaintId,
                    'title' => 'Complaint Status Updated',
                    'message' => "Your complaint #{$complaint['complaint_id']} status has been changed to " . ucfirst(str_replace('_', ' ', $newStatus)),
                    'type' => 'status_change'
                ]);
                
                flash('success', 'Status updated successfully.');
            }
            break;
            
        case 'assign':
            $assignTo = (int)($_POST['assign_to'] ?? 0);
            
            db()->update('complaints', ['assigned_to' => $assignTo ?: null], 'id = :id', ['id' => $complaintId]);
            
            $assignedName = $assignTo ? db()->fetch("SELECT name FROM users WHERE id = ?", [$assignTo])['name'] : 'Unassigned';
            
            db()->insert('complaint_updates', [
                'complaint_id' => $complaintId,
                'user_id' => $_SESSION['user_id'],
                'update_type' => 'assignment',
                'comment' => "Complaint assigned to: $assignedName"
            ]);
            
            if ($assignTo) {
                db()->insert('notifications', [
                    'user_id' => $assignTo,
                    'complaint_id' => $complaintId,
                    'title' => 'Complaint Assigned',
                    'message' => "Complaint #{$complaint['complaint_id']} has been assigned to you.",
                    'type' => 'assignment'
                ]);
            }
            
            flash('success', 'Assignment updated.');
            break;
            
        case 'add_comment':
            $comment = trim($_POST['comment'] ?? '');
            $isInternal = isset($_POST['is_internal']) ? 1 : 0;
            
            if (!empty($comment)) {
                db()->insert('complaint_updates', [
                    'complaint_id' => $complaintId,
                    'user_id' => $_SESSION['user_id'],
                    'update_type' => 'comment',
                    'comment' => $comment,
                    'is_internal' => $isInternal
                ]);
                
                if (!$isInternal) {
                    db()->insert('notifications', [
                        'user_id' => $complaint['user_id'],
                        'complaint_id' => $complaintId,
                        'title' => 'New Comment on Complaint',
                        'message' => "A new comment has been added to your complaint #{$complaint['complaint_id']}",
                        'type' => 'comment'
                    ]);
                }
                
                flash('success', 'Comment added.');
            }
            break;
            
        case 'request_info':
            $request = trim($_POST['info_request'] ?? '');
            
            if (!empty($request)) {
                db()->insert('complaint_updates', [
                    'complaint_id' => $complaintId,
                    'user_id' => $_SESSION['user_id'],
                    'update_type' => 'info_request',
                    'comment' => $request
                ]);
                
                db()->insert('notifications', [
                    'user_id' => $complaint['user_id'],
                    'complaint_id' => $complaintId,
                    'title' => 'Information Requested',
                    'message' => "Additional information has been requested for your complaint #{$complaint['complaint_id']}",
                    'type' => 'info_request'
                ]);
                
                flash('success', 'Information request sent.');
            }
            break;
    }
    
    redirect('/admin/complaint-detail.php?id=' . $complaintId);
}

// Refresh complaint data
$complaint = db()->fetch(
    "SELECT c.*, cat.name as category_name, subcat.name as subcategory_name,
            u.name as user_name, u.university_id, u.email as user_email, u.mobile as user_mobile,
            u.department as user_department, u.course as user_course,
            a.name as assigned_name
     FROM complaints c 
     JOIN complaint_categories cat ON c.category_id = cat.id 
     LEFT JOIN complaint_subcategories subcat ON c.subcategory_id = subcat.id
     JOIN users u ON c.user_id = u.id
     LEFT JOIN users a ON c.assigned_to = a.id
     WHERE c.id = ?",
    [$complaintId]
);

$daysOpen = floor((time() - strtotime($complaint['created_at'])) / 86400);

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
                        <h4 class="fw-bold mb-1">Complaint Details</h4>
                        <p class="text-muted mb-0">
                            <code><?= $complaint['complaint_id'] ?></code>
                            <?php if ($daysOpen > COMPLAINT_SLA_DAYS && in_array($complaint['status'], ['pending', 'in_review'])): ?>
                                <span class="badge bg-danger ms-2">SLA Breached</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/complaints.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to List
                    </a>
                </div>
                
                <div class="row">
                    <!-- Main Info -->
                    <div class="col-lg-8">
                        <!-- Complaint Details -->
                        <div class="card mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold"><?= sanitize($complaint['title']) ?></h6>
                                <span class="badge bg-<?= getStatusBadgeClass($complaint['status']) ?> fs-6">
                                    <?= ucfirst(str_replace('_', ' ', $complaint['status'])) ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="row mb-4">
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Category</small>
                                        <strong><?= sanitize($complaint['category_name']) ?></strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Priority</small>
                                        <span class="badge bg-<?= getPriorityBadgeClass($complaint['priority']) ?>">
                                            <?= ucfirst($complaint['priority']) ?>
                                        </span>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Days Open</small>
                                        <strong class="<?= $daysOpen > COMPLAINT_SLA_DAYS ? 'text-danger' : '' ?>">
                                            <?= $daysOpen ?> days
                                        </strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Submitted</small>
                                        <strong><?= formatDate($complaint['created_at']) ?></strong>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <small class="text-muted d-block mb-2">Description</small>
                                    <div class="p-3 bg-light rounded">
                                        <?= nl2br(sanitize($complaint['description'])) ?>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <?php if ($complaint['location']): ?>
                                        <div class="col-md-6 mb-3">
                                            <small class="text-muted d-block">Location</small>
                                            <strong><i class="fas fa-map-marker-alt me-1"></i> <?= sanitize($complaint['location']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($complaint['incident_date']): ?>
                                        <div class="col-md-6 mb-3">
                                            <small class="text-muted d-block">Incident Date</small>
                                            <strong><i class="fas fa-calendar me-1"></i> <?= formatDate($complaint['incident_date']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Attachments -->
                        <?php if (!empty($attachments)): ?>
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-paperclip me-2"></i>Attachments (<?= count($attachments) ?>)</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <?php foreach ($attachments as $attachment): ?>
                                            <div class="col-md-4">
                                                <div class="border rounded p-3 text-center">
                                                    <?php 
                                                    $ext = pathinfo($attachment['file_name'], PATHINFO_EXTENSION);
                                                    $isImage = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif']);
                                                    ?>
                                                    <?php if ($isImage): ?>
                                                        <img src="<?= BASE_URL ?>/uploads/<?= $attachment['file_path'] ?>" 
                                                             class="img-fluid rounded mb-2" style="max-height: 100px;">
                                                    <?php else: ?>
                                                        <i class="fas fa-file-<?= $ext === 'pdf' ? 'pdf' : 'alt' ?> fa-3x text-muted mb-2"></i>
                                                    <?php endif; ?>
                                                    <p class="small mb-0 text-truncate"><?= sanitize($attachment['file_name']) ?></p>
                                                    <a href="<?= BASE_URL ?>/uploads/<?= $attachment['file_path'] ?>" 
                                                       target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                                        <i class="fas fa-download me-1"></i>Download
                                                    </a>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Timeline -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i>Timeline</h6>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <?php foreach ($updates as $update): ?>
                                        <div class="timeline-item <?= $update['update_type'] ?>">
                                            <div class="timeline-content <?= $update['is_internal'] ? 'border-warning' : '' ?>">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div>
                                                        <strong><?= sanitize($update['user_name']) ?></strong>
                                                        <span class="badge bg-<?= $update['user_role'] === 'super_admin' ? 'danger' : 'info' ?> ms-1">
                                                            <?= ucfirst(str_replace('_', ' ', $update['user_role'])) ?>
                                                        </span>
                                                        <?php if ($update['is_internal']): ?>
                                                            <span class="badge bg-warning ms-1">Internal</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <small class="text-muted"><?= formatDateTime($update['created_at']) ?></small>
                                                </div>
                                                
                                                <?php if ($update['update_type'] === 'status_change'): ?>
                                                    <p class="mb-0">
                                                        <i class="fas fa-exchange-alt me-1"></i>
                                                        Status: 
                                                        <?php if ($update['old_status']): ?>
                                                            <span class="badge bg-<?= getStatusBadgeClass($update['old_status']) ?>"><?= ucfirst(str_replace('_', ' ', $update['old_status'])) ?></span>
                                                            <i class="fas fa-arrow-right mx-1"></i>
                                                        <?php endif; ?>
                                                        <span class="badge bg-<?= getStatusBadgeClass($update['new_status']) ?>"><?= ucfirst(str_replace('_', ' ', $update['new_status'])) ?></span>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <?php if ($update['comment']): ?>
                                                    <p class="mb-0 mt-2"><?= nl2br(sanitize($update['comment'])) ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Add Comment -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-comment me-2"></i>Add Comment</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="add_comment">
                                    <div class="mb-3">
                                        <textarea class="form-control" name="comment" rows="3" required
                                                  placeholder="Add a comment or note..."></textarea>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="is_internal" name="is_internal">
                                            <label class="form-check-label" for="is_internal">
                                                Internal note (not visible to user)
                                            </label>
                                        </div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-paper-plane me-2"></i>Add Comment
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sidebar Actions -->
                    <div class="col-lg-4">
                        <!-- User Info -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">
                                    <i class="fas fa-user me-2"></i>Complainant
                                    <?php if ($complaint['is_anonymous']): ?>
                                        <span class="badge bg-warning ms-2">Anonymous</span>
                                    <?php endif; ?>
                                </h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-2"><strong><?= sanitize($complaint['user_name']) ?></strong></p>
                                <p class="mb-2"><code><?= $complaint['university_id'] ?></code></p>
                                <p class="mb-2"><i class="fas fa-envelope me-2"></i><?= sanitize($complaint['user_email']) ?></p>
                                <?php if ($complaint['user_mobile']): ?>
                                    <p class="mb-2"><i class="fas fa-phone me-2"></i><?= sanitize($complaint['user_mobile']) ?></p>
                                <?php endif; ?>
                                <?php if ($complaint['user_department']): ?>
                                    <p class="mb-0"><i class="fas fa-building me-2"></i><?= sanitize($complaint['user_department']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Update Status -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-edit me-2"></i>Update Status</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="update_status">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status" required>
                                            <option value="pending" <?= $complaint['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="in_review" <?= $complaint['status'] === 'in_review' ? 'selected' : '' ?>>In Review</option>
                                            <option value="resolved" <?= $complaint['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                            <option value="rejected" <?= $complaint['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                            <option value="escalated" <?= $complaint['status'] === 'escalated' ? 'selected' : '' ?>>Escalated</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Priority</label>
                                        <select class="form-select" name="priority">
                                            <option value="low" <?= $complaint['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
                                            <option value="medium" <?= $complaint['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
                                            <option value="high" <?= $complaint['priority'] === 'high' ? 'selected' : '' ?>>High</option>
                                            <option value="urgent" <?= $complaint['priority'] === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Comment / Resolution</label>
                                        <textarea class="form-control" name="comment" rows="3" 
                                                  placeholder="Add notes about this status change..."></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-save me-2"></i>Update
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Assignment -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-user-check me-2"></i>Assignment</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="assign">
                                    
                                    <div class="mb-3">
                                        <select class="form-select" name="assign_to">
                                            <option value="">Unassigned</option>
                                            <?php foreach ($admins as $admin): ?>
                                                <option value="<?= $admin['id'] ?>" <?= $complaint['assigned_to'] == $admin['id'] ? 'selected' : '' ?>>
                                                    <?= sanitize($admin['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-user-plus me-2"></i>Assign
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Request Info -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-question-circle me-2"></i>Request Information</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="request_info">
                                    
                                    <div class="mb-3">
                                        <textarea class="form-control" name="info_request" rows="3" required
                                                  placeholder="What additional information do you need from the user?"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-outline-warning w-100">
                                        <i class="fas fa-paper-plane me-2"></i>Send Request
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

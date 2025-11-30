<?php
$pageTitle = 'Complaint Details - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireLogin();

$complaintId = (int)($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'];

// Get complaint
$complaint = db()->fetch(
    "SELECT c.*, cat.name as category_name, subcat.name as subcategory_name,
            u.name as assigned_name
     FROM complaints c 
     JOIN complaint_categories cat ON c.category_id = cat.id 
     LEFT JOIN complaint_subcategories subcat ON c.subcategory_id = subcat.id
     LEFT JOIN users u ON c.assigned_to = u.id
     WHERE c.id = ? AND c.user_id = ?",
    [$complaintId, $userId]
);

if (!$complaint) {
    flash('error', 'Complaint not found.');
    redirect('/dashboard/complaints.php');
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
     WHERE cu.complaint_id = ? AND (cu.is_internal = 0 OR cu.user_id = ?)
     ORDER BY cu.created_at DESC",
    [$complaintId, $userId]
);

// Handle user reply
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_reply'])) {
        $reply = trim($_POST['reply'] ?? '');
        
        if (!empty($reply)) {
            db()->insert('complaint_updates', [
                'complaint_id' => $complaintId,
                'user_id' => $userId,
                'update_type' => 'user_reply',
                'comment' => $reply
            ]);
            
            flash('success', 'Your reply has been added.');
            redirect('/dashboard/complaint-detail.php?id=' . $complaintId);
        }
    }
    
    if (isset($_POST['mark_satisfied'])) {
        db()->update('complaints', [
            'user_satisfied' => 1,
            'satisfaction_date' => date('Y-m-d H:i:s')
        ], 'id = :id', ['id' => $complaintId]);
        
        db()->insert('complaint_updates', [
            'complaint_id' => $complaintId,
            'user_id' => $userId,
            'update_type' => 'comment',
            'comment' => 'User marked the resolution as satisfactory.'
        ]);
        
        flash('success', 'Thank you for your feedback!');
        redirect('/dashboard/complaint-detail.php?id=' . $complaintId);
    }
    
    if (isset($_POST['request_reopen'])) {
        $reason = trim($_POST['reopen_reason'] ?? '');
        
        if (!empty($reason) && $complaint['status'] === 'resolved' && !$complaint['user_satisfied']) {
            db()->update('complaints', [
                'status' => 'in_review',
                'reopened' => 1,
                'reopen_count' => $complaint['reopen_count'] + 1
            ], 'id = :id', ['id' => $complaintId]);
            
            db()->insert('complaint_updates', [
                'complaint_id' => $complaintId,
                'user_id' => $userId,
                'update_type' => 'reopen',
                'old_status' => 'resolved',
                'new_status' => 'in_review',
                'comment' => 'Complaint reopened. Reason: ' . $reason
            ]);
            
            flash('success', 'Complaint has been reopened for review.');
            redirect('/dashboard/complaint-detail.php?id=' . $complaintId);
        }
    }
}

// Calculate days open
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
                        </p>
                    </div>
                    <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to List
                    </a>
                </div>
                
                <div class="row">
                    <!-- Complaint Info -->
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold"><?= sanitize($complaint['title']) ?></h6>
                                <span class="badge bg-<?= getStatusBadgeClass($complaint['status']) ?> fs-6">
                                    <?= ucfirst(str_replace('_', ' ', $complaint['status'])) ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="row mb-4">
                                    <div class="col-md-4 mb-3">
                                        <small class="text-muted d-block">Category</small>
                                        <strong><?= sanitize($complaint['category_name']) ?></strong>
                                        <?php if ($complaint['subcategory_name']): ?>
                                            <span class="text-muted">/ <?= sanitize($complaint['subcategory_name']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <small class="text-muted d-block">Priority</small>
                                        <span class="badge bg-<?= getPriorityBadgeClass($complaint['priority']) ?>">
                                            <?= ucfirst($complaint['priority']) ?>
                                        </span>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <small class="text-muted d-block">Days Open</small>
                                        <strong class="<?= $daysOpen > COMPLAINT_SLA_DAYS ? 'text-danger' : '' ?>">
                                            <?= $daysOpen ?> days
                                            <?php if ($daysOpen > COMPLAINT_SLA_DAYS): ?>
                                                <i class="fas fa-exclamation-triangle text-danger ms-1"></i>
                                            <?php endif; ?>
                                        </strong>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <small class="text-muted d-block mb-2">Description</small>
                                    <p class="mb-0"><?= nl2br(sanitize($complaint['description'])) ?></p>
                                </div>
                                
                                <?php if ($complaint['location']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted d-block">Location</small>
                                        <strong><i class="fas fa-map-marker-alt me-1"></i> <?= sanitize($complaint['location']) ?></strong>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($complaint['incident_date']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted d-block">Incident Date</small>
                                        <strong><i class="fas fa-calendar me-1"></i> <?= formatDate($complaint['incident_date']) ?></strong>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($complaint['is_anonymous']): ?>
                                    <div class="alert alert-info mb-0">
                                        <i class="fas fa-user-secret me-2"></i>
                                        This complaint was filed with anonymity request.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Attachments -->
                        <?php if (!empty($attachments)): ?>
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-paperclip me-2"></i>Attachments</h6>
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
                                <h6 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i>Timeline & Updates</h6>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <?php foreach ($updates as $update): ?>
                                        <div class="timeline-item <?= $update['update_type'] ?>">
                                            <div class="timeline-content">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <strong>
                                                        <?= sanitize($update['user_name']) ?>
                                                        <span class="badge bg-secondary ms-1"><?= ucfirst($update['user_role']) ?></span>
                                                    </strong>
                                                    <small class="text-muted"><?= formatDateTime($update['created_at']) ?></small>
                                                </div>
                                                
                                                <?php if ($update['update_type'] === 'status_change'): ?>
                                                    <p class="mb-0">
                                                        <i class="fas fa-exchange-alt me-1"></i>
                                                        Status changed 
                                                        <?php if ($update['old_status']): ?>
                                                            from <span class="badge bg-<?= getStatusBadgeClass($update['old_status']) ?>"><?= ucfirst(str_replace('_', ' ', $update['old_status'])) ?></span>
                                                        <?php endif; ?>
                                                        to <span class="badge bg-<?= getStatusBadgeClass($update['new_status']) ?>"><?= ucfirst(str_replace('_', ' ', $update['new_status'])) ?></span>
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
                        
                        <!-- Add Reply -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-reply me-2"></i>Add Reply</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <?= csrfField() ?>
                                    <div class="mb-3">
                                        <textarea class="form-control" name="reply" rows="3" 
                                                  placeholder="Add additional information or respond to admin queries..."></textarea>
                                    </div>
                                    <button type="submit" name="add_reply" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-2"></i>Send Reply
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sidebar Info -->
                    <div class="col-lg-4">
                        <!-- Status Card -->
                        <div class="card mb-4">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <?php
                                    $statusIcons = [
                                        'pending' => 'fa-clock text-warning',
                                        'in_review' => 'fa-search text-info',
                                        'resolved' => 'fa-check-circle text-success',
                                        'rejected' => 'fa-times-circle text-danger',
                                        'escalated' => 'fa-exclamation-triangle text-dark'
                                    ];
                                    ?>
                                    <i class="fas <?= $statusIcons[$complaint['status']] ?> fa-4x"></i>
                                </div>
                                <h5 class="fw-bold"><?= ucfirst(str_replace('_', ' ', $complaint['status'])) ?></h5>
                                <p class="text-muted small mb-0">
                                    Submitted on <?= formatDate($complaint['created_at']) ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Assigned To -->
                        <?php if ($complaint['assigned_to']): ?>
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-bold">Assigned To</h6>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                                            <i class="fas fa-user text-primary"></i>
                                        </div>
                                        <div>
                                            <strong><?= sanitize($complaint['assigned_name']) ?></strong>
                                            <small class="d-block text-muted">Grievance Committee</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Resolution -->
                        <?php if ($complaint['status'] === 'resolved'): ?>
                            <div class="card mb-4 border-success">
                                <div class="card-header bg-success text-white">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-check-circle me-2"></i>Resolution</h6>
                                </div>
                                <div class="card-body">
                                    <?php if ($complaint['resolution_details']): ?>
                                        <p class="mb-3"><?= nl2br(sanitize($complaint['resolution_details'])) ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($complaint['resolved_at']): ?>
                                        <small class="text-muted">Resolved on <?= formatDateTime($complaint['resolved_at']) ?></small>
                                    <?php endif; ?>
                                    
                                    <?php if (!$complaint['user_satisfied']): ?>
                                        <hr>
                                        <p class="small text-muted mb-3">Are you satisfied with the resolution?</p>
                                        <form method="POST" action="" class="d-grid gap-2">
                                            <?= csrfField() ?>
                                            <button type="submit" name="mark_satisfied" class="btn btn-success btn-sm">
                                                <i class="fas fa-thumbs-up me-1"></i>Yes, I'm Satisfied
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" data-mdb-toggle="modal" data-mdb-target="#reopenModal">
                                                <i class="fas fa-redo me-1"></i>Request Reopen
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <div class="alert alert-success mb-0 mt-3">
                                            <i class="fas fa-check me-2"></i>You marked this as satisfactory
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Info Card -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Information</h6>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <small class="text-muted">Complaint ID</small>
                                        <br><code><?= $complaint['complaint_id'] ?></code>
                                    </li>
                                    <li class="mb-2">
                                        <small class="text-muted">Submitted</small>
                                        <br><?= formatDateTime($complaint['created_at']) ?>
                                    </li>
                                    <li class="mb-2">
                                        <small class="text-muted">Last Updated</small>
                                        <br><?= formatDateTime($complaint['updated_at']) ?>
                                    </li>
                                    <?php if ($complaint['reopened']): ?>
                                        <li>
                                            <span class="badge bg-warning">Reopened <?= $complaint['reopen_count'] ?> time(s)</span>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Reopen Modal -->
<div class="modal fade" id="reopenModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request Reopen</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <?= csrfField() ?>
                <div class="modal-body">
                    <p class="text-muted">Please provide a reason for reopening this complaint:</p>
                    <textarea class="form-control" name="reopen_reason" rows="4" required
                              placeholder="Explain why you are not satisfied with the resolution..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" name="request_reopen" class="btn btn-danger">Request Reopen</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mobile Bottom Navigation -->
<nav class="mobile-nav d-lg-none">
    <a href="<?= BASE_URL ?>/dashboard/index.php" class="nav-link">
        <i class="fas fa-home"></i>
        Home
    </a>
    <a href="<?= BASE_URL ?>/dashboard/complaints.php" class="nav-link active">
        <i class="fas fa-clipboard-list"></i>
        Complaints
    </a>
    <a href="<?= BASE_URL ?>/dashboard/new-complaint.php" class="nav-link">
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

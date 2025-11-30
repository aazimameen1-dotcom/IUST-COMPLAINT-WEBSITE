<?php
$pageTitle = 'Reports & Analytics - IUST Complaint Portal';
require_once __DIR__ . '/../config/config.php';
requireAdmin();

// Date range filter
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Get statistics
$totalComplaints = db()->count('complaints', 'DATE(created_at) BETWEEN ? AND ?', [$startDate, $endDate]);
$resolvedComplaints = db()->count('complaints', 'status = ? AND DATE(created_at) BETWEEN ? AND ?', ['resolved', $startDate, $endDate]);
$pendingComplaints = db()->count('complaints', 'status IN (?, ?) AND DATE(created_at) BETWEEN ? AND ?', ['pending', 'in_review', $startDate, $endDate]);

// Resolution rate
$resolutionRate = $totalComplaints > 0 ? round(($resolvedComplaints / $totalComplaints) * 100, 1) : 0;

// Average resolution time
$avgResolution = db()->fetch(
    "SELECT AVG(DATEDIFF(resolved_at, created_at)) as avg_days 
     FROM complaints 
     WHERE status = 'resolved' AND resolved_at IS NOT NULL 
     AND DATE(created_at) BETWEEN ? AND ?",
    [$startDate, $endDate]
)['avg_days'] ?? 0;

// Complaints by category
$byCategory = db()->fetchAll(
    "SELECT cat.name, COUNT(c.id) as count 
     FROM complaint_categories cat 
     LEFT JOIN complaints c ON cat.id = c.category_id AND DATE(c.created_at) BETWEEN ? AND ?
     GROUP BY cat.id 
     ORDER BY count DESC",
    [$startDate, $endDate]
);

// Complaints by status
$byStatus = db()->fetchAll(
    "SELECT status, COUNT(*) as count 
     FROM complaints 
     WHERE DATE(created_at) BETWEEN ? AND ?
     GROUP BY status",
    [$startDate, $endDate]
);

// Monthly trend
$monthlyTrend = db()->fetchAll(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
     FROM complaints 
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
     GROUP BY month 
     ORDER BY month"
);

// Top complainants
$topUsers = db()->fetchAll(
    "SELECT u.name, u.university_id, COUNT(c.id) as count 
     FROM users u 
     JOIN complaints c ON u.id = c.user_id 
     WHERE DATE(c.created_at) BETWEEN ? AND ?
     GROUP BY u.id 
     ORDER BY count DESC 
     LIMIT 10",
    [$startDate, $endDate]
);

// Export functionality
if (isset($_GET['export'])) {
    $format = $_GET['export'];
    
    $complaints = db()->fetchAll(
        "SELECT c.complaint_id, c.title, cat.name as category, c.status, c.priority,
                u.name as user_name, u.university_id, c.created_at, c.resolved_at
         FROM complaints c 
         JOIN complaint_categories cat ON c.category_id = cat.id 
         JOIN users u ON c.user_id = u.id
         WHERE DATE(c.created_at) BETWEEN ? AND ?
         ORDER BY c.created_at DESC",
        [$startDate, $endDate]
    );
    
    if ($format === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="complaints_report_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Complaint ID', 'Title', 'Category', 'Status', 'Priority', 'User', 'University ID', 'Created', 'Resolved']);
        
        foreach ($complaints as $c) {
            fputcsv($output, [
                $c['complaint_id'],
                $c['title'],
                $c['category'],
                $c['status'],
                $c['priority'],
                $c['user_name'],
                $c['university_id'],
                $c['created_at'],
                $c['resolved_at'] ?? '-'
            ]);
        }
        
        fclose($output);
        exit;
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
                        <h4 class="fw-bold mb-1">Reports & Analytics</h4>
                        <p class="text-muted mb-0">Insights and statistics</p>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-primary dropdown-toggle" data-mdb-toggle="dropdown">
                            <i class="fas fa-download me-2"></i>Export
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="?start_date=<?= $startDate ?>&end_date=<?= $endDate ?>&export=csv">
                                <i class="fas fa-file-csv me-2"></i>Export as CSV
                            </a></li>
                        </ul>
                    </div>
                </div>
                
                <!-- Date Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" value="<?= $startDate ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" value="<?= $endDate ?>">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter me-2"></i>Apply Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Summary Stats -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h2 class="fw-bold mb-0"><?= $totalComplaints ?></h2>
                                <small>Total Complaints</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h2 class="fw-bold mb-0"><?= $resolutionRate ?>%</h2>
                                <small>Resolution Rate</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h2 class="fw-bold mb-0"><?= round($avgResolution, 1) ?></h2>
                                <small>Avg. Days to Resolve</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-dark">
                            <div class="card-body text-center">
                                <h2 class="fw-bold mb-0"><?= $pendingComplaints ?></h2>
                                <small>Pending</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row g-4">
                    <!-- By Category -->
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Complaints by Category</h6>
                            </div>
                            <div class="card-body">
                                <?php foreach ($byCategory as $cat): ?>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span><?= sanitize($cat['name']) ?></span>
                                            <strong><?= $cat['count'] ?></strong>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar" style="width: <?= $totalComplaints > 0 ? ($cat['count'] / $totalComplaints * 100) : 0 ?>%"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- By Status -->
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Complaints by Status</h6>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <?php 
                                    $statusColors = [
                                        'pending' => 'warning',
                                        'in_review' => 'info',
                                        'resolved' => 'success',
                                        'rejected' => 'danger',
                                        'escalated' => 'dark'
                                    ];
                                    foreach ($byStatus as $status): 
                                    ?>
                                        <div class="col">
                                            <div class="p-3">
                                                <h3 class="fw-bold text-<?= $statusColors[$status['status']] ?? 'secondary' ?>"><?= $status['count'] ?></h3>
                                                <small class="text-muted"><?= ucfirst(str_replace('_', ' ', $status['status'])) ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Monthly Trend -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Monthly Trend (Last 12 Months)</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Month</th>
                                                <th>Total</th>
                                                <th>Resolved</th>
                                                <th>Rate</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($monthlyTrend as $month): ?>
                                                <tr>
                                                    <td><?= date('M Y', strtotime($month['month'] . '-01')) ?></td>
                                                    <td><?= $month['total'] ?></td>
                                                    <td><?= $month['resolved'] ?></td>
                                                    <td>
                                                        <span class="badge bg-<?= $month['total'] > 0 && ($month['resolved'] / $month['total'] * 100) >= 70 ? 'success' : 'warning' ?>">
                                                            <?= $month['total'] > 0 ? round($month['resolved'] / $month['total'] * 100) : 0 ?>%
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Top Users -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0 fw-bold">Top Complainants</h6>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($topUsers as $index => $user): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="badge bg-secondary me-2"><?= $index + 1 ?></span>
                                                <?= sanitize($user['name']) ?>
                                                <br><small class="text-muted"><?= $user['university_id'] ?></small>
                                            </div>
                                            <span class="badge bg-primary rounded-pill"><?= $user['count'] ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

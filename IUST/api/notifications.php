<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'recent':
        $notifications = db()->fetchAll(
            "SELECT n.*, c.complaint_id as complaint_code
             FROM notifications n
             LEFT JOIN complaints c ON n.complaint_id = c.id
             WHERE n.user_id = ?
             ORDER BY n.created_at DESC
             LIMIT 5",
            [$userId]
        );
        
        $result = [];
        foreach ($notifications as $n) {
            $result[] = [
                'id' => $n['id'],
                'title' => $n['title'],
                'message' => $n['message'],
                'type' => $n['type'],
                'is_read' => (bool)$n['is_read'],
                'time_ago' => timeAgo($n['created_at']),
                'link' => $n['complaint_id'] ? BASE_URL . '/dashboard/complaint-detail.php?id=' . $n['complaint_id'] : '#'
            ];
        }
        
        echo json_encode(['success' => true, 'notifications' => $result]);
        break;
        
    case 'mark_read':
        $data = json_decode(file_get_contents('php://input'), true);
        $notifId = (int)($data['id'] ?? 0);
        
        if ($notifId) {
            db()->query("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [$notifId, $userId]);
        }
        
        echo json_encode(['success' => true]);
        break;
        
    case 'mark_all_read':
        db()->query("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$userId]);
        echo json_encode(['success' => true]);
        break;
        
    case 'count':
        $count = db()->count('notifications', 'user_id = ? AND is_read = 0', [$userId]);
        echo json_encode(['success' => true, 'count' => $count]);
        break;
        
    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}

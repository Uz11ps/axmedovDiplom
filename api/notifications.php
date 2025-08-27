<?php
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    $db = new Database();
    $pdo = $db->getPDO();
    
    switch ($action) {
        case 'mark_read':
            $input = json_decode(file_get_contents('php://input'), true);
            $notification_id = (int)($input['notification_id'] ?? 0);
            
            if ($notification_id > 0) {
                $stmt = $pdo->prepare("INSERT IGNORE INTO notification_reads (notification_id, user_id) VALUES (?, ?)");
                $result = $stmt->execute([$notification_id, $_SESSION['user_id']]);
                
                if ($result) {
                    logActivity('notification_read', 'notifications', $notification_id);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Database error']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
            }
            break;
            
        case 'mark_all_read':
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO notification_reads (notification_id, user_id)
                SELECT id, ? FROM notifications 
                WHERE id NOT IN (
                    SELECT notification_id FROM notification_reads WHERE user_id = ?
                )
            ");
            $result = $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
            
            if ($result) {
                logActivity('all_notifications_read');
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Database error']);
            }
            break;
            
        case 'delete':
            if (!isAdmin()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied']);
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $notification_id = (int)($input['notification_id'] ?? 0);
            
            if ($notification_id > 0) {
                $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
                $result = $stmt->execute([$notification_id]);
                
                if ($result) {
                    logActivity('notification_deleted', 'notifications', $notification_id);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Database error']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
            }
            break;
            
        case 'count':
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count
                FROM notifications n
                LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
                WHERE nr.id IS NULL 
                AND (n.expires_at IS NULL OR n.expires_at > NOW())
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $result = $stmt->fetch();
            
            echo json_encode(['success' => true, 'count' => (int)$result['count']]);
            break;
            
        case 'get':
            $notification_id = (int)($_GET['id'] ?? 0);
            
            if ($notification_id > 0) {
                $stmt = $pdo->prepare("
                    SELECT n.*, c.name as category_name, c.color as category_color, c.icon as category_icon,
                           CONCAT(u.first_name, ' ', u.last_name) as author_name,
                           nr.read_at
                    FROM notifications n
                    LEFT JOIN notification_categories c ON n.category_id = c.id
                    LEFT JOIN users u ON n.author_id = u.id
                    LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
                    WHERE n.id = ?
                ");
                $stmt->execute([$_SESSION['user_id'], $notification_id]);
                $notification = $stmt->fetch();
                
                if ($notification) {
                    echo json_encode(['success' => true, 'notification' => $notification]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Notification not found']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
            }
            break;
            
        case 'list':
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 10);
            $category = $_GET['category'] ?? '';
            $offset = ($page - 1) * $limit;
            
            $whereClause = "";
            $params = [$_SESSION['user_id']];
            
            if (!empty($category)) {
                $whereClause = "AND n.category_id = ?";
                $params[] = (int)$category;
            }
            
            $stmt = $pdo->prepare("
                SELECT n.*, c.name as category_name, c.color as category_color, c.icon as category_icon,
                       CONCAT(u.first_name, ' ', u.last_name) as author_name,
                       nr.read_at
                FROM notifications n
                LEFT JOIN notification_categories c ON n.category_id = c.id
                LEFT JOIN users u ON n.author_id = u.id
                LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
                WHERE (n.expires_at IS NULL OR n.expires_at > NOW()) $whereClause
                ORDER BY n.is_pinned DESC, n.created_at DESC
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute($params);
            $notifications = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'notifications' => $notifications]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    error_log("Notifications API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
?> 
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
        case 'get':
            $message_id = (int)($_GET['id'] ?? 0);
            
            if ($message_id > 0) {
                $stmt = $pdo->prepare("
                    SELECT m.*, 
                           CONCAT(sender.first_name, ' ', sender.last_name) as sender_name,
                           sender.email as sender_email,
                           CONCAT(receiver.first_name, ' ', receiver.last_name) as receiver_name,
                           receiver.email as receiver_email
                    FROM messages m
                    LEFT JOIN users sender ON m.sender_id = sender.id
                    LEFT JOIN users receiver ON m.receiver_id = receiver.id
                    WHERE m.id = ? AND (m.sender_id = ? OR m.receiver_id = ?)
                ");
                $stmt->execute([$message_id, $_SESSION['user_id'], $_SESSION['user_id']]);
                $message = $stmt->fetch();
                
                if ($message) {
                    // Отмечаем как прочитанное, если это входящее сообщение
                    if ($message['receiver_id'] == $_SESSION['user_id'] && !$message['is_read']) {
                        $updateStmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
                        $updateStmt->execute([$message_id]);
                        $message['is_read'] = 1;
                    }
                    
                    echo json_encode(['success' => true, 'message' => $message]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Message not found']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid message ID']);
            }
            break;
            
        case 'send':
            $input = json_decode(file_get_contents('php://input'), true);
            $receiver_id = (int)($input['receiver_id'] ?? 0);
            $subject = clean($input['subject'] ?? '');
            $content = clean($input['content'] ?? '');
            $parent_id = !empty($input['parent_id']) ? (int)$input['parent_id'] : null;
            
            if ($receiver_id > 0 && !empty($subject) && !empty($content)) {
                $stmt = $pdo->prepare("
                    INSERT INTO messages (sender_id, receiver_id, subject, content, parent_id) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $result = $stmt->execute([$_SESSION['user_id'], $receiver_id, $subject, $content, $parent_id]);
                
                if ($result) {
                    $message_id = $pdo->lastInsertId();
                    logActivity('message_sent', 'messages', $message_id);
                    echo json_encode(['success' => true, 'message_id' => $message_id]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Database error']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid input data']);
            }
            break;
            
        case 'mark_read':
            $input = json_decode(file_get_contents('php://input'), true);
            $message_id = (int)($input['message_id'] ?? 0);
            
            if ($message_id > 0) {
                $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?");
                $result = $stmt->execute([$message_id, $_SESSION['user_id']]);
                
                if ($result) {
                    logActivity('message_read', 'messages', $message_id);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Database error']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid message ID']);
            }
            break;
            
        case 'mark_all_read':
            $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND is_read = 0");
            $result = $stmt->execute([$_SESSION['user_id']]);
            
            if ($result) {
                logActivity('all_messages_read');
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Database error']);
            }
            break;
            
        case 'delete':
            $input = json_decode(file_get_contents('php://input'), true);
            $message_id = (int)($input['message_id'] ?? 0);
            
            if ($message_id > 0) {
                // Проверяем, что пользователь может удалить это сообщение
                $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
                $stmt->execute([$message_id, $_SESSION['user_id'], $_SESSION['user_id']]);
                $message = $stmt->fetch();
                
                if ($message) {
                    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
                    $result = $stmt->execute([$message_id]);
                    
                    if ($result) {
                        logActivity('message_deleted', 'messages', $message_id);
                        echo json_encode(['success' => true]);
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Database error']);
                    }
                } else {
                    echo json_encode(['success' => false, 'error' => 'Message not found or permission denied']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid message ID']);
            }
            break;
            
        case 'unread_count':
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
            $stmt->execute([$_SESSION['user_id']]);
            $result = $stmt->fetch();
            
            echo json_encode(['success' => true, 'count' => (int)$result['count']]);
            break;
            
        case 'list':
            $folder = $_GET['folder'] ?? 'inbox';
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 15);
            $search = $_GET['search'] ?? '';
            $offset = ($page - 1) * $limit;
            
            $whereClause = "";
            $params = [];
            
            if ($folder === 'sent') {
                $whereClause = "WHERE m.sender_id = ?";
                $params[] = $_SESSION['user_id'];
            } else {
                $whereClause = "WHERE m.receiver_id = ?";
                $params[] = $_SESSION['user_id'];
            }
            
            if (!empty($search)) {
                $whereClause .= " AND (m.subject LIKE ? OR m.content LIKE ?)";
                $searchTerm = '%' . $search . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $stmt = $pdo->prepare("
                SELECT m.*, 
                       CONCAT(sender.first_name, ' ', sender.last_name) as sender_name,
                       sender.avatar as sender_avatar,
                       CONCAT(receiver.first_name, ' ', receiver.last_name) as receiver_name,
                       receiver.avatar as receiver_avatar
                FROM messages m
                LEFT JOIN users sender ON m.sender_id = sender.id
                LEFT JOIN users receiver ON m.receiver_id = receiver.id
                $whereClause
                ORDER BY m.is_read ASC, m.created_at DESC
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute($params);
            $messages = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'messages' => $messages]);
            break;
            
        case 'conversation':
            $user_id = (int)($_GET['user_id'] ?? 0);
            
            if ($user_id > 0) {
                $stmt = $pdo->prepare("
                    SELECT m.*, 
                           CONCAT(sender.first_name, ' ', sender.last_name) as sender_name,
                           CONCAT(receiver.first_name, ' ', receiver.last_name) as receiver_name
                    FROM messages m
                    LEFT JOIN users sender ON m.sender_id = sender.id
                    LEFT JOIN users receiver ON m.receiver_id = receiver.id
                    WHERE (m.sender_id = ? AND m.receiver_id = ?) 
                       OR (m.sender_id = ? AND m.receiver_id = ?)
                    ORDER BY m.created_at ASC
                ");
                $stmt->execute([$_SESSION['user_id'], $user_id, $user_id, $_SESSION['user_id']]);
                $messages = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'messages' => $messages]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    error_log("Messages API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
?> 
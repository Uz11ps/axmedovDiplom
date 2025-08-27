<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();
$action = $_GET['action'] ?? 'inbox';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'send') {
        $receiver_id = (int)($_POST['receiver_id'] ?? 0);
        $subject = clean($_POST['subject'] ?? '');
        $content = clean($_POST['content'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        
        if ($receiver_id > 0 && !empty($subject) && !empty($content)) {
            $db = new Database();
            $pdo = $db->getPDO();
            
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, subject, content, parent_id) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$_SESSION['user_id'], $receiver_id, $subject, $content, $parent_id])) {
                $success = 'Сообщение успешно отправлено!';
                logActivity('message_sent', 'messages', $pdo->lastInsertId());
            } else {
                $error = 'Ошибка при отправке сообщения';
            }
        } else {
            $error = 'Заполните все обязательные поля';
        }
    }
    
    if ($action === 'mark_read') {
        $message_id = (int)($_POST['message_id'] ?? 0);
        
        if ($message_id > 0) {
            $db = new Database();
            $pdo = $db->getPDO();
            
            $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?");
            if ($stmt->execute([$message_id, $_SESSION['user_id']])) {
                echo json_encode(['success' => true]);
                exit;
            }
        }
    }
}

// Получение данных
$db = new Database();
$pdo = $db->getPDO();

// Получение списка пользователей для отправки сообщений
$stmt = $pdo->prepare("SELECT id, first_name, last_name, email FROM users WHERE is_active = 1 AND id != ? ORDER BY first_name, last_name");
$stmt->execute([$_SESSION['user_id']]);
$users = $stmt->fetchAll();

// Получение сообщений в зависимости от действия
$page = (int)($_GET['page'] ?? 1);
$limit = 15;
$offset = ($page - 1) * $limit;

switch ($action) {
    case 'sent':
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   CONCAT(u.first_name, ' ', u.last_name) as receiver_name,
                   u.avatar as receiver_avatar
            FROM messages m
            LEFT JOIN users u ON m.receiver_id = u.id
            WHERE m.sender_id = ?
            ORDER BY m.created_at DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute([$_SESSION['user_id']]);
        break;
        
    case 'inbox':
    default:
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                   u.avatar as sender_avatar
            FROM messages m
            LEFT JOIN users u ON m.sender_id = u.id
            WHERE m.receiver_id = ?
            ORDER BY m.is_read ASC, m.created_at DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute([$_SESSION['user_id']]);
        break;
}

$messages = $stmt->fetchAll();

// Подсчет общего количества
$count_query = $action === 'sent' ? 
    "SELECT COUNT(*) FROM messages WHERE sender_id = ?" : 
    "SELECT COUNT(*) FROM messages WHERE receiver_id = ?";
$stmt = $pdo->prepare($count_query);
$stmt->execute([$_SESSION['user_id']]);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Статистика
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сообщения - Система информирования персонала</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
</head>
<body class="dashboard-page">
    <?php include 'includes/sidebar.php'; ?>
    
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-envelope me-2"></i>Сообщения</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#composeModal">
                    <i class="fas fa-pen me-2"></i>Написать сообщение
                </button>
            </div>
            
            <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Боковая панель -->
                <div class="col-lg-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-grid gap-2 mb-3">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#composeModal">
                                    <i class="fas fa-pen me-2"></i>Написать
                                </button>
                            </div>
                            
                            <div class="list-group list-group-flush">
                                <a href="messages.php?action=inbox" 
                                   class="list-group-item list-group-item-action <?= $action === 'inbox' ? 'active' : '' ?>">
                                    <i class="fas fa-inbox me-2"></i>Входящие
                                    <?php if ($unread_count > 0): ?>
                                    <span class="badge bg-primary rounded-pill float-end"><?= $unread_count ?></span>
                                    <?php endif; ?>
                                </a>
                                <a href="messages.php?action=sent" 
                                   class="list-group-item list-group-item-action <?= $action === 'sent' ? 'active' : '' ?>">
                                    <i class="fas fa-paper-plane me-2"></i>Отправленные
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Список сообщений -->
                <div class="col-lg-9">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <?php if ($action === 'sent'): ?>
                                <i class="fas fa-paper-plane me-2"></i>Отправленные сообщения
                                <?php else: ?>
                                <i class="fas fa-inbox me-2"></i>Входящие сообщения
                                <?php if ($unread_count > 0): ?>
                                <span class="badge bg-primary ms-2"><?= $unread_count ?> непрочитанных</span>
                                <?php endif; ?>
                                <?php endif; ?>
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($messages)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-envelope-open text-muted mb-3" style="font-size: 4rem;"></i>
                                <h4>Сообщений нет</h4>
                                <p class="text-muted">
                                    <?= $action === 'sent' ? 'Вы еще не отправляли сообщений' : 'У вас нет входящих сообщений' ?>
                                </p>
                            </div>
                            <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($messages as $message): ?>
                                <div class="list-group-item list-group-item-action <?= !$message['is_read'] && $action === 'inbox' ? 'list-group-item-primary' : '' ?>"
                                     onclick="openMessage(<?= $message['id'] ?>)" style="cursor: pointer;">
                                    <div class="d-flex w-100 justify-content-between align-items-start">
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-3">
                                                <?php 
                                                $avatar = $action === 'sent' ? $message['receiver_avatar'] : $message['sender_avatar'];
                                                if ($avatar): 
                                                ?>
                                                <img src="<?= clean($avatar) ?>" alt="Avatar" class="rounded-circle" width="40" height="40">
                                                <?php else: ?>
                                                <div class="avatar-placeholder">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-1 <?= !$message['is_read'] && $action === 'inbox' ? 'fw-bold' : '' ?>">
                                                    <?= $action === 'sent' ? 'Кому: ' . clean($message['receiver_name']) : 'От: ' . clean($message['sender_name']) ?>
                                                </h6>
                                                <p class="mb-1 <?= !$message['is_read'] && $action === 'inbox' ? 'fw-bold' : '' ?>">
                                                    <?= clean($message['subject']) ?>
                                                </p>
                                                <small class="text-muted">
                                                    <?= mb_substr(clean($message['content']), 0, 100) ?>...
                                                </small>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted"><?= timeAgo($message['created_at']) ?></small>
                                            <?php if (!$message['is_read'] && $action === 'inbox'): ?>
                                            <br><span class="badge bg-primary">Новое</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Пагинация -->
                        <?php if ($totalPages > 1): ?>
                        <div class="card-footer">
                            <nav>
                                <ul class="pagination justify-content-center mb-0">
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?action=<?= $action ?>&page=<?= $i ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Модальное окно написания сообщения -->
    <div class="modal fade" id="composeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen me-2"></i>Написать сообщение
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="?action=send">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Получатель *</label>
                            <select name="receiver_id" class="form-select" required>
                                <option value="">Выберите получателя</option>
                                <?php foreach ($users as $u): ?>
                                <option value="<?= $u['id'] ?>">
                                    <?= clean($u['first_name'] . ' ' . $u['last_name']) ?> (<?= clean($u['email']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Тема *</label>
                            <input type="text" name="subject" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Сообщение *</label>
                            <textarea name="content" class="form-control" rows="6" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Отправить
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Модальное окно просмотра сообщения -->
    <div class="modal fade" id="messageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="messageModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="messageModalBody">
                    <!-- Содержимое загружается через AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    <button type="button" class="btn btn-primary" onclick="replyToMessage()">
                        <i class="fas fa-reply me-2"></i>Ответить
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/messages.js"></script>
    
    <script>
        let currentMessageId = null;
        
        function openMessage(messageId) {
            currentMessageId = messageId;
            
            fetch(`api/messages.php?action=get&id=${messageId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('messageModalTitle').textContent = data.message.subject;
                        document.getElementById('messageModalBody').innerHTML = `
                            <div class="message-header mb-3">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong>От:</strong> ${data.message.sender_name}<br>
                                        <strong>Кому:</strong> ${data.message.receiver_name}<br>
                                        <strong>Дата:</strong> ${data.message.created_at}
                                    </div>
                                </div>
                            </div>
                            <div class="message-content">
                                ${data.message.content.replace(/\n/g, '<br>')}
                            </div>
                        `;
                        
                        new bootstrap.Modal(document.getElementById('messageModal')).show();
                        
                        // Отмечаем как прочитанное
                        if (!data.message.is_read) {
                            markAsRead(messageId);
                        }
                    }
                });
        }
        
        function markAsRead(messageId) {
            fetch('messages.php?action=mark_read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `message_id=${messageId}`
            });
        }
        
        function replyToMessage() {
            // Функция ответа на сообщение
            document.getElementById('messageModal').querySelector('.btn-close').click();
            new bootstrap.Modal(document.getElementById('composeModal')).show();
        }
    </script>
</body>
</html> 
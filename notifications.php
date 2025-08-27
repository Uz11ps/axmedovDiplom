<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();
$action = $_GET['action'] ?? 'list';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create' && isAdmin()) {
        $title = clean($_POST['title'] ?? '');
        $content = clean($_POST['content'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 1);
        $priority = $_POST['priority'] ?? 'medium';
        $expires_at = $_POST['expires_at'] ?? null;
        
        if (!empty($title) && !empty($content)) {
            $db = new Database();
            $pdo = $db->getPDO();
            
            $stmt = $pdo->prepare("
                INSERT INTO notifications (title, content, category_id, author_id, priority, expires_at) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$title, $content, $category_id, $_SESSION['user_id'], $priority, $expires_at])) {
                $success = 'Уведомление успешно создано!';
                logActivity('notification_created', 'notifications', $pdo->lastInsertId());
            } else {
                $error = 'Ошибка при создании уведомления';
            }
        } else {
            $error = 'Заполните все обязательные поля';
        }
    }
}

// Получение данных
$db = new Database();
$pdo = $db->getPDO();

// Получение категорий
$stmt = $pdo->query("SELECT * FROM notification_categories ORDER BY name");
$categories = $stmt->fetchAll();

// Получение уведомлений
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;

$whereClause = "";
$params = [];

if (isset($_GET['category']) && !empty($_GET['category'])) {
    $whereClause = "WHERE n.category_id = ?";
    $params[] = (int)$_GET['category'];
}

$stmt = $pdo->prepare("
    SELECT n.*, c.name as category_name, c.color as category_color, c.icon as category_icon,
           CONCAT(u.first_name, ' ', u.last_name) as author_name,
           nr.read_at
    FROM notifications n
    LEFT JOIN notification_categories c ON n.category_id = c.id
    LEFT JOIN users u ON n.author_id = u.id
    LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
    $whereClause
    ORDER BY n.is_pinned DESC, n.created_at DESC
    LIMIT $limit OFFSET $offset
");

$params = array_merge([($_SESSION['user_id'])], $params);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Подсчет общего количества
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications n $whereClause");
if (!empty($params) && count($params) > 1) {
    $stmt->execute(array_slice($params, 1));
} else {
    $stmt->execute();
}
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $limit);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Уведомления - Система информирования персонала</title>
    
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
                <h2><i class="fas fa-bell me-2"></i>Уведомления</h2>
                <?php if (isAdmin()): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createNotificationModal">
                    <i class="fas fa-plus me-2"></i>Создать уведомление
                </button>
                <?php endif; ?>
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
            
            <!-- Фильтры -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Категория</label>
                            <select name="category" class="form-select">
                                <option value="">Все категории</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" <?= ($_GET['category'] ?? '') == $category['id'] ? 'selected' : '' ?>>
                                    <?= clean($category['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter me-1"></i>Фильтровать
                            </button>
                            <a href="notifications.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Сбросить
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Список уведомлений -->
            <div class="row">
                <?php if (empty($notifications)): ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-bell-slash text-muted mb-3" style="font-size: 4rem;"></i>
                        <h4>Уведомлений нет</h4>
                        <p class="text-muted">В данный момент нет уведомлений для отображения</p>
                    </div>
                </div>
                <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                <div class="col-12 mb-3">
                    <div class="card notification-card <?= $notification['read_at'] ? '' : 'unread' ?>">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="notification-icon me-3" style="background-color: <?= $notification['category_color'] ?>">
                                    <i class="<?= $notification['category_icon'] ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="mb-1"><?= clean($notification['title']) ?></h5>
                                        <div class="notification-meta">
                                            <span class="badge bg-<?= $notification['priority'] === 'high' ? 'danger' : ($notification['priority'] === 'medium' ? 'warning' : 'secondary') ?>">
                                                <?= ucfirst($notification['priority']) ?>
                                            </span>
                                            <?php if ($notification['is_pinned']): ?>
                                            <i class="fas fa-thumbtack text-warning ms-2"></i>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <p class="mb-2"><?= nl2br(clean($notification['content'])) ?></p>
                                    <div class="notification-footer">
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i><?= clean($notification['author_name']) ?>
                                            <i class="fas fa-clock ms-3 me-1"></i><?= timeAgo($notification['created_at']) ?>
                                            <i class="fas fa-tag ms-3 me-1"></i><?= clean($notification['category_name']) ?>
                                        </small>
                                        <div class="notification-actions">
                                            <?php if (!$notification['read_at']): ?>
                                            <button class="btn btn-sm btn-outline-primary" onclick="markAsRead(<?= $notification['id'] ?>)">
                                                <i class="fas fa-check me-1"></i>Отметить как прочитанное
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Пагинация -->
            <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?><?= isset($_GET['category']) ? '&category=' . $_GET['category'] : '' ?>">
                            <?= $i ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Модальное окно создания уведомления -->
    <?php if (isAdmin()): ?>
    <div class="modal fade" id="createNotificationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>Создать уведомление
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="?action=create">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Заголовок *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Содержание *</label>
                            <textarea name="content" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Категория</label>
                                <select name="category_id" class="form-select">
                                    <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>"><?= clean($category['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Приоритет</label>
                                <select name="priority" class="form-select">
                                    <option value="low">Низкий</option>
                                    <option value="medium" selected>Средний</option>
                                    <option value="high">Высокий</option>
                                    <option value="urgent">Срочный</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="form-label">Дата истечения (необязательно)</label>
                            <input type="datetime-local" name="expires_at" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Отправить уведомление
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/notifications.js"></script>
</body>
</html> 
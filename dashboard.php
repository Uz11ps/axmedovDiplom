<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();
$stats = getDashboardStats();
$notifications = getUnreadNotifications();

// Получаем данные для графиков
$notificationsByMonth = getChartData('notifications_by_month');
$usersByDepartment = getChartData('users_by_department');
$activityByDay = getChartData('activity_by_day');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управления - Система информирования персонала</title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
</head>
<body class="dashboard-page">
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <i class="fas fa-users-cog"></i>
            </div>
            <h4>СИП</h4>
            <small>Система Информирования Персонала</small>
        </div>
        
        <ul class="sidebar-menu">
            <li class="menu-item active">
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Главная</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="notifications.php">
                    <i class="fas fa-bell"></i>
                    <span>Уведомления</span>
                    <?php if (count($notifications) > 0): ?>
                    <span class="badge bg-danger"><?= count($notifications) ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="menu-item">
                <a href="calendar.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Календарь</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="messages.php">
                    <i class="fas fa-envelope"></i>
                    <span>Сообщения</span>
                    <?php if (isset($stats['unread_messages']) && $stats['unread_messages'] > 0): ?>
                    <span class="badge bg-primary"><?= $stats['unread_messages'] ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="menu-item">
                <a href="profile.php">
                    <i class="fas fa-user"></i>
                    <span>Профиль</span>
                </a>
            </li>
            
            <?php if (isAdmin()): ?>
            <li class="menu-divider"></li>
            <li class="menu-header">Администрирование</li>
            <li class="menu-item">
                <a href="admin/dashboard.php">
                    <i class="fas fa-cogs"></i>
                    <span>Админ панель</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="admin/users.php">
                    <i class="fas fa-users"></i>
                    <span>Пользователи</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
        
        <div class="sidebar-footer">
            <a href="auth/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Выход</span>
            </a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="main-header">
            <div class="header-left">
                <button class="sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">Добро пожаловать, <?= clean($user['first_name']) ?>!</h1>
            </div>
            
            <div class="header-right">
                <!-- Notifications Dropdown -->
                <div class="dropdown">
                    <button class="header-btn" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-bell"></i>
                        <?php if (count($notifications) > 0): ?>
                        <span class="notification-badge"><?= count($notifications) ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notification-dropdown">
                        <div class="dropdown-header">
                            <h6>Уведомления</h6>
                            <?php if (count($notifications) > 0): ?>
                            <span class="badge bg-primary"><?= count($notifications) ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (empty($notifications)): ?>
                        <div class="dropdown-item-text text-center py-3">
                            <i class="fas fa-check-circle text-success mb-2"></i><br>
                            Все уведомления прочитаны
                        </div>
                        <?php else: ?>
                        <?php foreach (array_slice($notifications, 0, 5) as $notification): ?>
                        <a href="notifications.php?id=<?= $notification['id'] ?>" class="dropdown-item">
                            <div class="notification-item">
                                <div class="notification-icon" style="background-color: <?= $notification['category_color'] ?>">
                                    <i class="<?= $notification['category_icon'] ?>"></i>
                                </div>
                                <div class="notification-content">
                                    <h6><?= clean($notification['title']) ?></h6>
                                    <p><?= mb_substr(clean($notification['content']), 0, 60) ?>...</p>
                                    <small><?= timeAgo($notification['created_at']) ?></small>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                        <div class="dropdown-divider"></div>
                        <a href="notifications.php" class="dropdown-item text-center">
                            Показать все уведомления
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- User Dropdown -->
                <div class="dropdown">
                    <button class="header-btn user-btn" type="button" data-bs-toggle="dropdown">
                        <div class="user-avatar">
                            <?php if ($user['avatar']): ?>
                            <img src="<?= clean($user['avatar']) ?>" alt="Avatar">
                            <?php else: ?>
                            <i class="fas fa-user"></i>
                            <?php endif; ?>
                        </div>
                        <span><?= clean($user['first_name']) ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <div class="dropdown-header">
                            <h6><?= clean($user['first_name'] . ' ' . $user['last_name']) ?></h6>
                            <small><?= clean($user['email']) ?></small>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="profile.php">
                            <i class="fas fa-user me-2"></i>Профиль
                        </a>
                        <a class="dropdown-item" href="settings.php">
                            <i class="fas fa-cog me-2"></i>Настройки
                        </a>
                        <?php if (isAdmin()): ?>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="admin/dashboard.php">
                            <i class="fas fa-shield-alt me-2"></i>Админ панель
                        </a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-danger" href="auth/logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Выход
                        </a>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Content -->
        <div class="content">
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-primary">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="counter"><?= $stats['total_users'] ?></h3>
                            <span>Активных пользователей</span>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-success">
                        <div class="stats-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="counter"><?= $stats['notifications_month'] ?></h3>
                            <span>Уведомлений за месяц</span>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-warning">
                        <div class="stats-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="counter"><?= $stats['events_week'] ?></h3>
                            <span>События на неделе</span>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-info">
                        <div class="stats-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="counter"><?= $stats['unread_messages'] ?? 0 ?></h3>
                            <span>Непрочитанных сообщений</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-lg-8">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h5><i class="fas fa-chart-line me-2"></i>Активность уведомлений</h5>
                            <div class="chart-controls">
                                <select class="form-select form-select-sm" id="chartPeriod">
                                    <option value="12">12 месяцев</option>
                                    <option value="6">6 месяцев</option>
                                    <option value="3">3 месяца</option>
                                </select>
                            </div>
                        </div>
                        <div class="chart-body">
                            <canvas id="notificationsChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h5><i class="fas fa-chart-pie me-2"></i>Пользователи по отделам</h5>
                        </div>
                        <div class="chart-body">
                            <canvas id="departmentsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="activity-card">
                        <div class="activity-header">
                            <h5><i class="fas fa-clock me-2"></i>Последние уведомления</h5>
                            <a href="notifications.php" class="btn btn-outline-primary btn-sm">
                                Показать все
                            </a>
                        </div>
                        <div class="activity-body">
                            <?php if (empty($notifications)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-check-circle text-success mb-2" style="font-size: 48px;"></i>
                                <h6>Все уведомления прочитаны!</h6>
                                <p class="text-muted">У вас нет непрочитанных уведомлений</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($notifications as $notification): ?>
                            <div class="activity-item">
                                <div class="activity-icon" style="background-color: <?= $notification['category_color'] ?>">
                                    <i class="<?= $notification['category_icon'] ?>"></i>
                                </div>
                                <div class="activity-content">
                                    <h6><?= clean($notification['title']) ?></h6>
                                    <p><?= clean($notification['content']) ?></p>
                                    <div class="activity-meta">
                                        <span class="activity-author">
                                            <i class="fas fa-user me-1"></i>
                                            <?= clean($notification['author_name']) ?>
                                        </span>
                                        <span class="activity-time">
                                            <i class="fas fa-clock me-1"></i>
                                            <?= timeAgo($notification['created_at']) ?>
                                        </span>
                                        <span class="activity-priority priority-<?= $notification['priority'] ?>">
                                            <?= ucfirst($notification['priority']) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="activity-actions">
                                    <button class="btn btn-sm btn-outline-primary" onclick="markAsRead(<?= $notification['id'] ?>)">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="quick-actions-card">
                        <div class="quick-actions-header">
                            <h5><i class="fas fa-bolt me-2"></i>Быстрые действия</h5>
                        </div>
                        <div class="quick-actions-body">
                            <?php if (isAdmin()): ?>
                            <!-- Админские быстрые действия -->
                            <a href="admin/users.php" class="quick-action-item">
                                <div class="quick-action-icon bg-primary">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Добавить пользователя</h6>
                                    <small>Создать новый аккаунт</small>
                                </div>
                            </a>
                            
                            <a href="#" onclick="showMassNotificationModal()" class="quick-action-item">
                                <div class="quick-action-icon bg-success">
                                    <i class="fas fa-bullhorn"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Массовое уведомление</h6>
                                    <small>Отправить всем пользователям</small>
                                </div>
                            </a>
                            
                            <a href="admin/reports.php" class="quick-action-item">
                                <div class="quick-action-icon bg-warning">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Создать отчет</h6>
                                    <small>Аналитика и статистика</small>
                                </div>
                            </a>
                            
                            <a href="admin/settings.php" class="quick-action-item">
                                <div class="quick-action-icon bg-info">
                                    <i class="fas fa-cogs"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Настройки системы</h6>
                                    <small>Конфигурация</small>
                                </div>
                            </a>
                            
                            <a href="#" onclick="backupDatabase()" class="quick-action-item">
                                <div class="quick-action-icon bg-secondary">
                                    <i class="fas fa-database"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Резервная копия</h6>
                                    <small>Backup базы данных</small>
                                </div>
                            </a>
                            
                            <a href="#" onclick="clearCache()" class="quick-action-item">
                                <div class="quick-action-icon bg-dark">
                                    <i class="fas fa-broom"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Очистить кеш</h6>
                                    <small>Очистка временных файлов</small>
                                </div>
                            </a>
                            <?php else: ?>
                            <!-- Обычные пользовательские действия -->
                            <a href="notifications.php?action=create" class="quick-action-item">
                                <div class="quick-action-icon bg-primary">
                                    <i class="fas fa-plus"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Создать уведомление</h6>
                                    <small>Отправить новое уведомление</small>
                                </div>
                            </a>
                            
                            <a href="calendar.php?action=create" class="quick-action-item">
                                <div class="quick-action-icon bg-success">
                                    <i class="fas fa-calendar-plus"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Добавить событие</h6>
                                    <small>Создать новое событие</small>
                                </div>
                            </a>
                            
                            <a href="messages.php?action=compose" class="quick-action-item">
                                <div class="quick-action-icon bg-info">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Отправить сообщение</h6>
                                    <small>Написать личное сообщение</small>
                                </div>
                            </a>
                            
                            <a href="profile.php" class="quick-action-item">
                                <div class="quick-action-icon bg-warning">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="quick-action-content">
                                    <h6>Мой профиль</h6>
                                    <small>Редактировать данные</small>
                                </div>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Модальное окно массового уведомления -->
    <?php if (isAdmin()): ?>
    <div class="modal fade" id="massNotificationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-bullhorn me-2"></i>Массовое уведомление
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="massNotificationForm" onsubmit="handleMassNotification(event)">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Заголовок *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Сообщение *</label>
                            <textarea name="message" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Получатели</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="recipients" value="all" id="recipientsAll" checked>
                                <label class="form-check-label" for="recipientsAll">
                                    Все пользователи
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="recipients" value="active" id="recipientsActive">
                                <label class="form-check-label" for="recipientsActive">
                                    Только активные пользователи
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="recipients" value="role" id="recipientsRole">
                                <label class="form-check-label" for="recipientsRole">
                                    По роли
                                </label>
                            </div>
                        </div>
                        <div class="mb-3" id="roleSelect" style="display: none;">
                            <label class="form-label">Выберите роль</label>
                            <select name="role_id" class="form-select">
                                <option value="">Выберите роль</option>
                                <?php
                                $db = new Database();
                                $pdo = $db->getPDO();
                                $stmt = $pdo->query("SELECT * FROM roles ORDER BY name");
                                $roles = $stmt->fetchAll();
                                foreach ($roles as $role):
                                ?>
                                <option value="<?= $role['id'] ?>"><?= clean($role['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Тип уведомления</label>
                            <select name="type" class="form-select">
                                <option value="info">Информация</option>
                                <option value="warning">Предупреждение</option>
                                <option value="success">Успех</option>
                                <option value="error">Ошибка</option>
                            </select>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="send_email" id="sendEmail">
                            <label class="form-check-label" for="sendEmail">
                                Отправить также по email
                            </label>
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="assets/js/dashboard.js"></script>
    
    <script>
        // Данные для графиков
        const notificationsData = <?= json_encode($notificationsByMonth) ?>;
        const departmentsData = <?= json_encode($usersByDepartment) ?>;
        const activityData = <?= json_encode($activityByDay) ?>;
        
        // Инициализация графиков
        document.addEventListener('DOMContentLoaded', function() {
            initCharts(notificationsData, departmentsData, activityData);
        });
        
        // Функция для отметки уведомления как прочитанного
        function markAsRead(notificationId) {
            fetch('api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'mark_read',
                    notification_id: notificationId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
    </script>
</body>
</html> 
<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$stats = getDashboardStats();

// Расширенная статистика для админа
$db = new Database();
$pdo = $db->getPDO();

// Статистика пользователей по ролям
$stmt = $pdo->query("
    SELECT r.name as role, COUNT(u.id) as count 
    FROM roles r 
    LEFT JOIN users u ON r.id = u.role_id AND u.is_active = 1
    GROUP BY r.id, r.name
");
$usersByRole = $stmt->fetchAll();

// Активность за последние 7 дней
$stmt = $pdo->query("
    SELECT DATE(created_at) as date, COUNT(*) as count
    FROM activity_logs 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date
");
$weeklyActivity = $stmt->fetchAll();

// Топ активных пользователей
$stmt = $pdo->query("
    SELECT u.first_name, u.last_name, u.email, COUNT(al.id) as activity_count
    FROM users u
    LEFT JOIN activity_logs al ON u.id = al.user_id
    WHERE u.is_active = 1 AND al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY u.id
    ORDER BY activity_count DESC
    LIMIT 10
");
$topUsers = $stmt->fetchAll();

// Последние зарегистрированные пользователи
$stmt = $pdo->query("
    SELECT u.*, r.name as role_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    ORDER BY u.created_at DESC
    LIMIT 5
");
$recentUsers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ панель - Система информирования персонала</title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
</head>
<body class="dashboard-page admin-page">
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h4>Админ панель</h4>
            <small>Система управления</small>
        </div>
        
        <ul class="sidebar-menu">
            <li class="menu-item active">
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Обзор</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="users.php">
                    <i class="fas fa-users"></i>
                    <span>Пользователи</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="notifications.php">
                    <i class="fas fa-bell"></i>
                    <span>Уведомления</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="events.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>События</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Отчеты</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="settings.php">
                    <i class="fas fa-cogs"></i>
                    <span>Настройки</span>
                </a>
            </li>
            
            <li class="menu-divider"></li>
            <li class="menu-header">Пользователь</li>
            <li class="menu-item">
                <a href="../dashboard.php">
                    <i class="fas fa-home"></i>
                    <span>Главная</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../profile.php">
                    <i class="fas fa-user"></i>
                    <span>Профиль</span>
                </a>
            </li>
        </ul>
        
        <div class="sidebar-footer">
            <a href="../auth/logout.php" class="logout-btn">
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
                <h1 class="page-title">
                    <i class="fas fa-shield-alt me-2"></i>
                    Админ панель
                </h1>
            </div>
            
            <div class="header-right">
                <div class="dropdown">
                    <button class="header-btn user-btn" type="button" data-bs-toggle="dropdown">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <span><?= clean($user['first_name']) ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <div class="dropdown-header">
                            <h6><?= clean($user['first_name'] . ' ' . $user['last_name']) ?></h6>
                            <small>Администратор</small>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="../dashboard.php">
                            <i class="fas fa-home me-2"></i>Главная
                        </a>
                        <a class="dropdown-item" href="../profile.php">
                            <i class="fas fa-user me-2"></i>Профиль
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-danger" href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Выход
                        </a>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Content -->
        <div class="content">
            <!-- Alert для админа -->
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Добро пожаловать в админ панель!</strong> 
                Здесь вы можете управлять всеми аспектами системы информирования персонала.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            
            <!-- Enhanced Stats Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="admin-stats-card stats-primary">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="counter"><?= $stats['total_users'] ?></h3>
                            <span>Всего пользователей</span>
                            <div class="stats-trend">
                                <i class="fas fa-arrow-up"></i>
                                <small>+12% за месяц</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="admin-stats-card stats-success">
                        <div class="stats-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="counter"><?= $stats['notifications_month'] ?></h3>
                            <span>Уведомлений за месяц</span>
                            <div class="stats-trend">
                                <i class="fas fa-arrow-up"></i>
                                <small>+8% за неделю</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="admin-stats-card stats-warning">
                        <div class="stats-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="counter"><?= $stats['events_week'] ?></h3>
                            <span>Активных событий</span>
                            <div class="stats-trend">
                                <i class="fas fa-arrow-down"></i>
                                <small>-3% за неделю</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="admin-stats-card stats-info">
                        <div class="stats-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="counter"><?= count($weeklyActivity) ?></h3>
                            <span>Активных дней</span>
                            <div class="stats-trend">
                                <i class="fas fa-equals"></i>
                                <small>Стабильно</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-lg-8">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h5><i class="fas fa-chart-area me-2"></i>Активность пользователей</h5>
                            <div class="chart-controls">
                                <button class="btn btn-outline-primary btn-sm me-2" onclick="exportData('activity', 'csv')">
                                    <i class="fas fa-download me-1"></i>Экспорт
                                </button>
                                <select class="form-select form-select-sm">
                                    <option>7 дней</option>
                                    <option>30 дней</option>
                                    <option>90 дней</option>
                                </select>
                            </div>
                        </div>
                        <div class="chart-body">
                            <canvas id="activityChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h5><i class="fas fa-chart-pie me-2"></i>Пользователи по ролям</h5>
                        </div>
                        <div class="chart-body">
                            <canvas id="rolesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Admin Tables Row -->
            <div class="row">
                <div class="col-lg-6">
                    <div class="admin-table-card">
                        <div class="card-header">
                            <h5><i class="fas fa-star me-2"></i>Топ активных пользователей</h5>
                            <a href="users.php" class="btn btn-outline-primary btn-sm">
                                Все пользователи
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Пользователь</th>
                                            <th>Email</th>
                                            <th class="text-center">Активность</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($topUsers as $index => $topUser): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-rank"><?= $index + 1 ?></div>
                                                    <div class="user-details">
                                                        <strong><?= clean($topUser['first_name'] . ' ' . $topUser['last_name']) ?></strong>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?= clean($topUser['email']) ?></small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary"><?= $topUser['activity_count'] ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="admin-table-card">
                        <div class="card-header">
                            <h5><i class="fas fa-user-plus me-2"></i>Новые пользователи</h5>
                            <a href="users.php?filter=recent" class="btn btn-outline-success btn-sm">
                                Все новые
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Пользователь</th>
                                            <th>Роль</th>
                                            <th>Дата регистрации</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentUsers as $recentUser): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar-sm">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                    <div class="user-details">
                                                        <strong><?= clean($recentUser['first_name'] . ' ' . $recentUser['last_name']) ?></strong>
                                                        <br><small class="text-muted"><?= clean($recentUser['email']) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?= clean($recentUser['role_name']) ?></span>
                                            </td>
                                            <td>
                                                <small><?= date('d.m.Y', strtotime($recentUser['created_at'])) ?></small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="quick-actions-admin">
                        <h5><i class="fas fa-bolt me-2"></i>Быстрые действия администратора</h5>
                        <div class="admin-actions-grid">
                            <a href="users.php?action=create" class="admin-action-item">
                                <div class="action-icon bg-primary">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Добавить пользователя</h6>
                                    <small>Создать новый аккаунт</small>
                                </div>
                            </a>
                            
                            <a href="notifications.php?action=broadcast" class="admin-action-item">
                                <div class="action-icon bg-warning">
                                    <i class="fas fa-bullhorn"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Массовое уведомление</h6>
                                    <small>Отправить всем пользователям</small>
                                </div>
                            </a>
                            
                            <a href="reports.php" class="admin-action-item">
                                <div class="action-icon bg-info">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Создать отчет</h6>
                                    <small>Аналитика и статистика</small>
                                </div>
                            </a>
                            
                            <a href="settings.php" class="admin-action-item">
                                <div class="action-icon bg-secondary">
                                    <i class="fas fa-cogs"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Настройки системы</h6>
                                    <small>Конфигурация</small>
                                </div>
                            </a>
                            
                            <a href="#" onclick="backupDatabase()" class="admin-action-item">
                                <div class="action-icon bg-success">
                                    <i class="fas fa-download"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Резервная копия</h6>
                                    <small>Backup базы данных</small>
                                </div>
                            </a>
                            
                            <a href="#" onclick="clearCache()" class="admin-action-item">
                                <div class="action-icon bg-danger">
                                    <i class="fas fa-trash"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Очистить кеш</h6>
                                    <small>Очистка временных файлов</small>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/dashboard.js"></script>
    <script src="../assets/js/admin.js"></script>
    
    <script>
        // Данные для графиков админа
        const weeklyActivityData = <?= json_encode($weeklyActivity) ?>;
        const usersByRoleData = <?= json_encode($usersByRole) ?>;
        
        // Инициализация админских графиков
        document.addEventListener('DOMContentLoaded', function() {
            initAdminCharts(weeklyActivityData, usersByRoleData);
        });
        
        // Функции для быстрых действий
        function backupDatabase() {
            if (confirm('Создать резервную копию базы данных?')) {
                fetch('../api/admin.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'backup_database'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Резервная копия создана успешно', 'success');
                    } else {
                        showNotification('Ошибка создания резервной копии', 'error');
                    }
                });
            }
        }
        
        function clearCache() {
            if (confirm('Очистить кеш системы?')) {
                fetch('../api/admin.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'clear_cache'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Кеш очищен успешно', 'success');
                    } else {
                        showNotification('Ошибка очистки кеша', 'error');
                    }
                });
            }
        }
    </script>
</body>
</html> 
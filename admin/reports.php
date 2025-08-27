<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = new Database();
$pdo = $db->getPDO();

// Получение статистики
$stats = [];

// Пользователи
$stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
        SUM(CASE WHEN created_at > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_users_month,
        SUM(CASE WHEN last_login > DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as active_week
    FROM users
");
$stats['users'] = $stmt->fetch();

// Уведомления
$stmt = $pdo->query("
    SELECT 
        COUNT(DISTINCT n.id) as total_notifications,
        SUM(CASE WHEN n.created_at > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as notifications_month,
        COALESCE(
            (SELECT COUNT(DISTINCT nr.notification_id) FROM notification_reads nr 
             INNER JOIN notifications n2 ON nr.notification_id = n2.id) / 
            NULLIF(COUNT(DISTINCT n.id), 0) * 100, 0
        ) as read_rate
    FROM notifications n
");
$stats['notifications'] = $stmt->fetch();

// Сообщения
$stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_messages,
        SUM(CASE WHEN created_at > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as messages_month
    FROM messages
");
$stats['messages'] = $stmt->fetch();

// События
$stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_events,
        SUM(CASE WHEN start_date > NOW() THEN 1 ELSE 0 END) as upcoming_events
    FROM events
");
$stats['events'] = $stmt->fetch();

// Активность по дням (последние 30 дней)
$stmt = $pdo->query("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as count
    FROM activity_logs 
    WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date
");
$activity_data = $stmt->fetchAll();

// Популярные действия
$stmt = $pdo->query("
    SELECT 
        action,
        COUNT(*) as count
    FROM activity_logs 
    WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY action
    ORDER BY count DESC
    LIMIT 10
");
$popular_actions = $stmt->fetchAll();

// Статистика по ролям
$stmt = $pdo->query("
    SELECT 
        r.name as role_name,
        COUNT(u.id) as user_count
    FROM roles r
    LEFT JOIN users u ON r.id = u.role_id AND u.is_active = 1
    GROUP BY r.id, r.name
    ORDER BY user_count DESC
");
$role_stats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отчеты и аналитика - Админ панель</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dashboard-page admin-page">
    <?php include '../includes/admin-sidebar.php'; ?>
    
    <main class="main-content">
        <?php include '../includes/admin-header.php'; ?>
        
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-chart-bar me-2"></i>Отчеты и аналитика</h2>
                <div class="btn-group">
                    <button class="btn btn-primary" onclick="exportReport('pdf')">
                        <i class="fas fa-file-pdf me-2"></i>Экспорт PDF
                    </button>
                    <button class="btn btn-success" onclick="exportReport('excel')">
                        <i class="fas fa-file-excel me-2"></i>Экспорт Excel
                    </button>
                    <button class="btn btn-info" onclick="scheduleReport()">
                        <i class="fas fa-clock me-2"></i>Настроить отправку
                    </button>
                </div>
            </div>
            
            <!-- Основная статистика -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-primary">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?= number_format($stats['users']['total_users']) ?></h3>
                            <span>Всего пользователей</span>
                            <div class="stats-trend">
                                <small class="text-success">
                                    <i class="fas fa-arrow-up"></i>
                                    +<?= $stats['users']['new_users_month'] ?> за месяц
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-success">
                        <div class="stats-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?= number_format($stats['notifications']['total_notifications']) ?></h3>
                            <span>Уведомлений</span>
                            <div class="stats-trend">
                                <small class="text-info">
                                    <?= number_format($stats['notifications']['read_rate'], 1) ?>% прочитано
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-warning">
                        <div class="stats-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?= number_format($stats['messages']['total_messages']) ?></h3>
                            <span>Сообщений</span>
                            <div class="stats-trend">
                                <small class="text-primary">
                                    +<?= $stats['messages']['messages_month'] ?> за месяц
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-info">
                        <div class="stats-icon">
                            <i class="fas fa-calendar"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?= number_format($stats['events']['total_events']) ?></h3>
                            <span>События</span>
                            <div class="stats-trend">
                                <small class="text-warning">
                                    <?= $stats['events']['upcoming_events'] ?> предстоящих
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- График активности -->
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-line me-2"></i>Активность пользователей</h5>
                            <div class="card-actions">
                                <select class="form-select form-select-sm" id="activityPeriod" onchange="updateActivityChart()">
                                    <option value="7">Последние 7 дней</option>
                                    <option value="30" selected>Последние 30 дней</option>
                                    <option value="90">Последние 3 месяца</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="activityChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Статистика по ролям -->
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-user-tag me-2"></i>Распределение по ролям</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="rolesChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Популярные действия -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-fire me-2"></i>Популярные действия</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Действие</th>
                                            <th>Количество</th>
                                            <th>Процент</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $total_actions = array_sum(array_column($popular_actions, 'count'));
                                        foreach ($popular_actions as $action): 
                                            $percentage = $total_actions > 0 ? ($action['count'] / $total_actions) * 100 : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <i class="fas fa-dot-circle me-2 text-primary"></i>
                                                <?= clean(ucfirst(str_replace('_', ' ', $action['action']))) ?>
                                            </td>
                                            <td><?= number_format($action['count']) ?></td>
                                            <td>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar" style="width: <?= $percentage ?>%"></div>
                                                </div>
                                                <small><?= number_format($percentage, 1) ?>%</small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Системная информация -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-server me-2"></i>Системная информация</h5>
                        </div>
                        <div class="card-body">
                            <div class="system-info">
                                <div class="info-item">
                                    <span class="info-label">PHP версия:</span>
                                    <span class="info-value"><?= PHP_VERSION ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Использование памяти:</span>
                                    <span class="info-value"><?= round(memory_get_usage(true) / 1024 / 1024, 2) ?> MB</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Время работы:</span>
                                    <span class="info-value" id="uptime">-</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Размер БД:</span>
                                    <span class="info-value" id="dbSize">-</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Активные сессии:</span>
                                    <span class="info-value" id="activeSessions">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Детальные отчеты -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list-alt me-2"></i>Генерация отчетов</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <div class="report-card" onclick="generateReport('users')">
                                        <div class="report-icon">
                                            <i class="fas fa-users"></i>
                                        </div>
                                        <div class="report-content">
                                            <h6>Отчет по пользователям</h6>
                                            <p>Полная статистика пользователей</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="report-card" onclick="generateReport('activity')">
                                        <div class="report-icon">
                                            <i class="fas fa-chart-line"></i>
                                        </div>
                                        <div class="report-content">
                                            <h6>Отчет по активности</h6>
                                            <p>Анализ активности пользователей</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="report-card" onclick="generateReport('notifications')">
                                        <div class="report-icon">
                                            <i class="fas fa-bell"></i>
                                        </div>
                                        <div class="report-content">
                                            <h6>Отчет по уведомлениям</h6>
                                            <p>Статистика уведомлений</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="report-card" onclick="generateReport('security')">
                                        <div class="report-icon">
                                            <i class="fas fa-shield-alt"></i>
                                        </div>
                                        <div class="report-content">
                                            <h6>Отчет безопасности</h6>
                                            <p>Анализ безопасности системы</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Модальное окно настройки отправки отчетов -->
    <div class="modal fade" id="scheduleReportModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-clock me-2"></i>Настройка автоматической отправки
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="scheduleReportForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Тип отчета</label>
                            <select name="report_type" class="form-select" required>
                                <option value="">Выберите тип отчета</option>
                                <option value="users">Отчет по пользователям</option>
                                <option value="activity">Отчет по активности</option>
                                <option value="notifications">Отчет по уведомлениям</option>
                                <option value="security">Отчет безопасности</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Частота отправки</label>
                            <select name="frequency" class="form-select" required>
                                <option value="daily">Ежедневно</option>
                                <option value="weekly">Еженедельно</option>
                                <option value="monthly">Ежемесячно</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email для отправки</label>
                            <input type="email" name="email" class="form-control" value="<?= clean($user['email']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Время отправки</label>
                            <input type="time" name="send_time" class="form-control" value="09:00" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Сохранить настройки
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin-reports.js"></script>
    
    <script>
        // Данные для графиков
        const activityData = <?= json_encode($activity_data) ?>;
        const roleStats = <?= json_encode($role_stats) ?>;
        
        // Инициализация графиков
        document.addEventListener('DOMContentLoaded', function() {
            initActivityChart();
            initRolesChart();
            updateSystemInfo();
        });
    </script>
</body>
</html>
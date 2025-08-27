<?php
// Начинаем буферизацию вывода
ob_start();

session_start();
require_once __DIR__ . '/../config/database.php';

// Функция для проверки авторизации
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Функция для проверки роли пользователя
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Функция для проверки админа
function isAdmin() {
    return hasRole('admin');
}

// Функция для редиректа
function redirect($url) {
    if (!headers_sent()) {
        header("Location: $url");
        exit;
    } else {
        // Если заголовки уже отправлены, используем JavaScript
        echo "<script>window.location.href='$url';</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=$url'></noscript>";
        exit;
    }
}

// Функция для защиты от XSS
function clean($data) {
    if ($data === null) {
        return '';
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Функция для валидации email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Функция для генерации CSRF токена
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Функция для проверки CSRF токена
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Функция для получения данных пользователя
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = new Database();
    $pdo = $db->getPDO();
    
    $stmt = $pdo->prepare("
        SELECT u.*, r.name as role_name 
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    
    return $stmt->fetch();
}

// Функция для логирования активности
function logActivity($action, $table_name = null, $record_id = null, $details = null) {
    if (!isLoggedIn()) {
        return;
    }
    
    $db = new Database();
    $pdo = $db->getPDO();
    
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, table_name, record_id, details, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $_SESSION['user_id'],
        $action,
        $table_name,
        $record_id,
        $details ? json_encode($details) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}

// Функция для отправки уведомлений
function sendNotification($title, $content, $category_id = null, $priority = 'medium') {
    if (!isLoggedIn()) {
        return false;
    }
    
    $db = new Database();
    $pdo = $db->getPDO();
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (title, content, category_id, author_id, priority) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([$title, $content, $category_id, $_SESSION['user_id'], $priority]);
    
    if ($result) {
        logActivity('notification_created', 'notifications', $pdo->lastInsertId());
    }
    
    return $result;
}

// Функция для получения непрочитанных уведомлений
function getUnreadNotifications($user_id = null) {
    $user_id = $user_id ?? $_SESSION['user_id'];
    
    $db = new Database();
    $pdo = $db->getPDO();
    
    $stmt = $pdo->prepare("
        SELECT n.*, c.name as category_name, c.color as category_color, c.icon as category_icon,
               CONCAT(u.first_name, ' ', u.last_name) as author_name
        FROM notifications n
        LEFT JOIN notification_categories c ON n.category_id = c.id
        LEFT JOIN users u ON n.author_id = u.id
        LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
        WHERE nr.id IS NULL 
        AND (n.expires_at IS NULL OR n.expires_at > NOW())
        ORDER BY n.is_pinned DESC, n.priority DESC, n.created_at DESC
        LIMIT 10
    ");
    
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// Функция для отметки уведомления как прочитанного
function markNotificationAsRead($notification_id, $user_id = null) {
    $user_id = $user_id ?? $_SESSION['user_id'];
    
    $db = new Database();
    $pdo = $db->getPDO();
    
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO notification_reads (notification_id, user_id) 
        VALUES (?, ?)
    ");
    
    return $stmt->execute([$notification_id, $user_id]);
}

// Функция для получения статистики
function getDashboardStats() {
    $db = new Database();
    $pdo = $db->getPDO();
    
    $stats = [];
    
    // Общее количество пользователей
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    // Количество уведомлений за последние 30 дней
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM notifications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stats['notifications_month'] = $stmt->fetch()['total'];
    
    // Количество событий на этой неделе
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM events WHERE start_date >= CURDATE() AND start_date < DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
    $stats['events_week'] = $stmt->fetch()['total'];
    
    // Количество непрочитанных сообщений
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $stats['unread_messages'] = $stmt->fetch()['total'];
    }
    
    return $stats;
}

// Функция для получения данных для графиков
function getChartData($type) {
    $db = new Database();
    $pdo = $db->getPDO();
    
    switch ($type) {
        case 'notifications_by_month':
            $stmt = $pdo->query("
                SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as count
                FROM notifications 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY month
                ORDER BY month
            ");
            return $stmt->fetchAll();
            
        case 'users_by_department':
            $stmt = $pdo->query("
                SELECT 
                    COALESCE(department, 'Не указан') as department,
                    COUNT(*) as count
                FROM users 
                WHERE is_active = 1
                GROUP BY department
                ORDER BY count DESC
            ");
            return $stmt->fetchAll();
            
        case 'activity_by_day':
            $stmt = $pdo->query("
                SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as count
                FROM activity_logs 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY date
                ORDER BY date
            ");
            return $stmt->fetchAll();
            
        default:
            return [];
    }
}

// Функция для форматирования времени
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'только что';
    if ($time < 3600) return floor($time/60) . ' мин. назад';
    if ($time < 86400) return floor($time/3600) . ' ч. назад';
    if ($time < 2592000) return floor($time/86400) . ' дн. назад';
    
    return date('d.m.Y', strtotime($datetime));
}

// Функция для проверки remember_token при загрузке страницы
function checkRememberToken() {
    if (isLoggedIn() || !isset($_COOKIE['remember_token'])) {
        return false;
    }
    
    $token = $_COOKIE['remember_token'];
    
    $db = new Database();
    $pdo = $db->getPDO();
    
    $stmt = $pdo->prepare("
        SELECT u.*, r.name as role_name 
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.id 
        WHERE u.remember_token = ? AND u.is_active = 1
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Автоматически авторизуем пользователя
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role_name'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
        
        // Обновляем время последнего входа
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        // Логируем активность
        logActivity('auto_login_remember_token');
        
        return true;
    } else {
        // Удаляем некорректный cookie
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
        return false;
    }
}

// Функция для отправки email уведомлений
function sendNotificationEmail($email, $name, $title, $message) {
    // Простая отправка email через mail()
    // В реальном проекте лучше использовать PHPMailer или другую библиотеку
    
    $subject = "Уведомление: " . $title;
    $body = "
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Уведомление</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; }
            .content { background: #f8f9fa; padding: 20px; border-radius: 0 0 8px 8px; }
            .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Система информирования персонала</h2>
            </div>
            <div class='content'>
                <p>Здравствуйте, {$name}!</p>
                <h3>{$title}</h3>
                <p>{$message}</p>
                <hr>
                <p><small>Это автоматическое уведомление. Пожалуйста, не отвечайте на это письмо.</small></p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " Система информирования персонала</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@company.com" . "\r\n";
    
    return mail($email, $subject, $body, $headers);
}

// Автоматически проверяем remember_token при подключении файла
checkRememberToken();
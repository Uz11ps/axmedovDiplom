<?php
// Включаем отображение ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
require_once '../includes/functions.php';

// Логируем входящие данные для отладки
file_put_contents('../temp/api_debug.log', date('Y-m-d H:i:s') . " - API Call\n", FILE_APPEND);
file_put_contents('../temp/api_debug.log', "POST: " . json_encode($_POST) . "\n", FILE_APPEND);
file_put_contents('../temp/api_debug.log', "GET: " . json_encode($_GET) . "\n", FILE_APPEND);

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Доступ запрещен', 'debug' => 'Not logged in or not admin']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$db = new Database();
$pdo = $db->getPDO();

try {
    // Логируем начало обработки действия
    file_put_contents('../temp/api_debug.log', date('Y-m-d H:i:s') . " - Processing action: $action\n", FILE_APPEND);
    
    switch ($action) {
        case 'mass_notification':
            file_put_contents('../temp/api_debug.log', date('Y-m-d H:i:s') . " - Starting mass notification processing\n", FILE_APPEND);
            
            $title = clean($_POST['title'] ?? '');
            $message = clean($_POST['message'] ?? '');
            $recipients = $_POST['recipients'] ?? 'all';
            $type = clean($_POST['type'] ?? 'info');
            $role_id = isset($_POST['role_id']) ? (int)$_POST['role_id'] : null;
            $send_email = isset($_POST['send_email']);
            
            file_put_contents('../temp/api_debug.log', date('Y-m-d H:i:s') . " - Params: title='$title', message='$message', recipients='$recipients', type='$type'\n", FILE_APPEND);
            
            if (empty($title) || empty($message)) {
                throw new Exception('Заполните все обязательные поля');
            }
            
            // Получение списка получателей
            $whereClause = "WHERE 1=1";
            $params = [];
            
            if ($recipients === 'active') {
                $whereClause .= " AND is_active = 1";
            } elseif ($recipients === 'role' && $role_id) {
                $whereClause .= " AND role_id = ? AND is_active = 1";
                $params[] = $role_id;
            } elseif ($recipients === 'all') {
                $whereClause .= " AND is_active = 1";
            }
            
            $stmt = $pdo->prepare("SELECT id, email, first_name, last_name FROM users $whereClause");
            $stmt->execute($params);
            $users = $stmt->fetchAll();
            
            // Создаем одно общее уведомление
            $stmt = $pdo->prepare("
                INSERT INTO notifications (title, content, author_id, priority, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            
            if ($stmt->execute([$title, $message, $_SESSION['user_id'], $type])) {
                $notification_id = $pdo->lastInsertId();
                
                // Подсчитываем количество пользователей
                $sent_count = count($users);
                
                // Отправляем email всем пользователям если требуется
                if ($send_email) {
                    foreach ($users as $user) {
                        if (!empty($user['email'])) {
                            try {
                                sendNotificationEmail($user['email'], $user['first_name'], $title, $message);
                            } catch (Exception $e) {
                                // Логируем ошибку отправки email, но не прерываем процесс
                                file_put_contents('../temp/api_debug.log', date('Y-m-d H:i:s') . " - Email error for {$user['email']}: " . $e->getMessage() . "\n", FILE_APPEND);
                            }
                        }
                    }
                }
            } else {
                throw new Exception('Ошибка при создании уведомления');
            }
            
            logActivity('mass_notification_sent', 'notifications', $sent_count);
            
            echo json_encode([
                'success' => true,
                'message' => "Уведомление отправлено {$sent_count} пользователям",
                'sent_count' => $sent_count
            ]);
            break;
            
        case 'backup_database':
            $backup_file = backupDatabase();
            
            if ($backup_file) {
                logActivity('database_backup', 'system', 0);
                echo json_encode([
                    'success' => true,
                    'message' => 'Резервная копия создана успешно',
                    'file' => $backup_file,
                    'download_url' => 'api/admin.php?action=download_backup&file=' . urlencode(basename($backup_file))
                ]);
            } else {
                throw new Exception('Ошибка при создании резервной копии');
            }
            break;
            
        case 'download_backup':
            $file = $_GET['file'] ?? '';
            $backup_path = '../backups/' . basename($file);
            
            if (file_exists($backup_path) && strpos($file, '..') === false) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $file . '"');
                header('Content-Length: ' . filesize($backup_path));
                readfile($backup_path);
                exit;
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Файл не найден']);
            }
            break;
            
        case 'clear_cache':
            $cleared = clearSystemCache();
            
            logActivity('cache_cleared', 'system', 0);
            
            echo json_encode([
                'success' => true,
                'message' => 'Кеш очищен успешно',
                'cleared_files' => $cleared
            ]);
            break;
            
        case 'clear_temp_files':
            $cleared = clearTempFiles();
            
            logActivity('temp_files_cleared', 'system', 0);
            
            echo json_encode([
                'success' => true,
                'message' => 'Временные файлы очищены',
                'cleared_size' => formatBytes($cleared)
            ]);
            break;
            
        case 'optimize_database':
            $optimized = optimizeDatabase();
            
            logActivity('database_optimized', 'system', 0);
            
            echo json_encode([
                'success' => true,
                'message' => 'База данных оптимизирована',
                'tables_optimized' => $optimized
            ]);
            break;
            
        case 'system_info':
            $info = getSystemInfo();
            echo json_encode(['success' => true, 'data' => $info]);
            break;
            
        case 'get_user':
            $user_id = (int)($_GET['id'] ?? 0);
            
            if ($user_id <= 0) {
                throw new Exception('Некорректный ID пользователя');
            }
            
            $stmt = $pdo->prepare("
                SELECT u.*, r.name as role_name 
                FROM users u 
                LEFT JOIN roles r ON u.role_id = r.id 
                WHERE u.id = ?
            ");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                throw new Exception('Пользователь не найден');
            }
            
            echo json_encode(['success' => true, 'user' => $user]);
            break;
            
        case 'export_users':
            $format = $_GET['format'] ?? 'csv';
            
            $stmt = $pdo->query("
                SELECT u.username, u.email, u.first_name, u.last_name, r.name as role, 
                       u.department, u.position, u.phone, u.is_active, u.created_at, u.last_login
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.id
                ORDER BY u.created_at DESC
            ");
            $users = $stmt->fetchAll();
            
            if ($format === 'csv') {
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="users_' . date('Y-m-d') . '.csv"');
                
                $output = fopen('php://output', 'w');
                
                // Заголовки
                fputcsv($output, [
                    'Логин', 'Email', 'Имя', 'Фамилия', 'Роль', 'Отдел', 'Должность', 
                    'Телефон', 'Активен', 'Дата регистрации', 'Последний вход'
                ]);
                
                // Данные
                foreach ($users as $user) {
                    fputcsv($output, [
                        $user['username'],
                        $user['email'],
                        $user['first_name'],
                        $user['last_name'],
                        $user['role'],
                        $user['department'],
                        $user['position'],
                        $user['phone'],
                        $user['is_active'] ? 'Да' : 'Нет',
                        $user['created_at'],
                        $user['last_login']
                    ]);
                }
                
                fclose($output);
                exit;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $users,
                'count' => count($users)
            ]);
            break;
            
        case 'generate_report':
            $report_type = $_POST['report_type'] ?? '';
            $format = $_POST['format'] ?? 'json';
            
            $report_data = [];
            
            switch ($report_type) {
                case 'users':
                    $report_data = generateUsersReport();
                    break;
                case 'activity':
                    $report_data = generateActivityReport();
                    break;
                case 'notifications':
                    $report_data = generateNotificationsReport();
                    break;
                case 'security':
                    $report_data = generateSecurityReport();
                    break;
                default:
                    throw new Exception('Неизвестный тип отчета');
            }
            
            logActivity('report_generated', 'reports', 0, $report_type);
            
            if ($format === 'pdf') {
                // Генерация PDF отчета
                $pdf_file = generatePDFReport($report_type, $report_data);
                echo json_encode([
                    'success' => true,
                    'message' => 'PDF отчет создан',
                    'download_url' => 'api/admin.php?action=download_report&file=' . urlencode(basename($pdf_file))
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'data' => $report_data,
                    'generated_at' => date('Y-m-d H:i:s')
                ]);
            }
            break;
            
        case 'global_search':
            $query = clean($_GET['q'] ?? '');
            
            if (strlen($query) < 2) {
                throw new Exception('Запрос должен содержать минимум 2 символа');
            }
            
            $results = performGlobalSearch($query);
            
            echo json_encode([
                'success' => true,
                'results' => $results,
                'query' => $query
            ]);
            break;
            
        case 'toggle_maintenance':
            $enabled = isset($_POST['enabled']) && $_POST['enabled'] === 'true';
            $message = clean($_POST['message'] ?? '');
            $estimated_time = clean($_POST['estimated_time'] ?? '');
            
            $maintenance_file = '../maintenance.json';
            
            if ($enabled) {
                $maintenance_data = [
                    'enabled' => true,
                    'message' => $message,
                    'estimated_time' => $estimated_time,
                    'started_at' => date('Y-m-d H:i:s'),
                    'started_by' => $_SESSION['user_id']
                ];
                
                file_put_contents($maintenance_file, json_encode($maintenance_data));
                logActivity('maintenance_enabled', 'system', 0);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Режим обслуживания включен'
                ]);
            } else {
                if (file_exists($maintenance_file)) {
                    unlink($maintenance_file);
                }
                
                logActivity('maintenance_disabled', 'system', 0);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Режим обслуживания отключен'
                ]);
            }
            break;
            
        case 'test_email':
            $test_email = clean($_POST['email'] ?? '');
            
            if (empty($test_email)) {
                throw new Exception('Укажите email для тестирования');
            }
            
            $subject = 'Тест настроек SMTP';
            $message = 'Это тестовое сообщение для проверки настроек SMTP. Если вы получили это письмо, настройки работают корректно.';
            
            if (sendEmail($test_email, $subject, $message)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Тестовое письмо отправлено успешно'
                ]);
            } else {
                throw new Exception('Ошибка при отправке тестового письма');
            }
            break;
            
        default:
            throw new Exception('Неизвестное действие');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => [
            'action' => $action,
            'line' => $e->getLine(),
            'file' => basename($e->getFile())
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Ошибка базы данных: ' . $e->getMessage(),
        'debug' => [
            'action' => $action,
            'sql_error' => $e->getMessage()
        ]
    ]);
}

// Вспомогательные функции
function backupDatabase() {
    $db = new Database();
    $config = $db->getConfig();
    
    $backup_dir = '../backups';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filepath = $backup_dir . '/' . $filename;
    
    $command = sprintf(
        'mysqldump --host=%s --user=%s --password=%s %s > %s',
        escapeshellarg($config['host']),
        escapeshellarg($config['username']),
        escapeshellarg($config['password']),
        escapeshellarg($config['database']),
        escapeshellarg($filepath)
    );
    
    exec($command, $output, $return_code);
    
    return $return_code === 0 ? $filepath : false;
}

function clearSystemCache() {
    $cache_dir = '../cache';
    $cleared = 0;
    
    if (is_dir($cache_dir)) {
        $files = glob($cache_dir . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $cleared++;
            }
        }
    }
    
    return $cleared;
}

function clearTempFiles() {
    $temp_dir = '../temp';
    $total_size = 0;
    
    if (is_dir($temp_dir)) {
        $files = glob($temp_dir . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                $total_size += filesize($file);
                unlink($file);
            }
        }
    }
    
    return $total_size;
}

function optimizeDatabase() {
    $db = new Database();
    $pdo = $db->getPDO();
    
    $tables = ['users', 'notifications', 'messages', 'events', 'activity_logs'];
    $optimized = 0;
    
    foreach ($tables as $table) {
        try {
            $pdo->exec("OPTIMIZE TABLE $table");
            $optimized++;
        } catch (Exception $e) {
            // Игнорируем ошибки оптимизации
        }
    }
    
    return $optimized;
}

function getSystemInfo() {
    $db = new Database();
    $pdo = $db->getPDO();
    
    // Размер базы данных
    $stmt = $pdo->query("
        SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS db_size_mb
        FROM information_schema.tables 
        WHERE table_schema = DATABASE()
    ");
    $db_size = $stmt->fetchColumn();
    
    // Активные сессии
    $session_count = count(glob(session_save_path() . '/sess_*'));
    
    return [
        'php_version' => PHP_VERSION,
        'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2),
        'db_size' => $db_size . ' MB',
        'active_sessions' => $session_count,
        'uptime' => getServerUptime(),
        'disk_space' => getDiskSpace()
    ];
}

function getServerUptime() {
    if (function_exists('sys_getloadavg')) {
        $uptime = shell_exec('uptime');
        return trim($uptime);
    }
    return 'Недоступно';
}

function getDiskSpace() {
    $bytes = disk_free_space('.');
    return formatBytes($bytes);
}

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

function performGlobalSearch($query) {
    $db = new Database();
    $pdo = $db->getPDO();
    
    $results = [];
    
    // Поиск пользователей
    $stmt = $pdo->prepare("
        SELECT 'user' as type, id, CONCAT(first_name, ' ', last_name) as title, email as subtitle
        FROM users 
        WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR username LIKE ?
        LIMIT 5
    ");
    $searchTerm = '%' . $query . '%';
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['users'] = $stmt->fetchAll();
    
    // Поиск уведомлений
    $stmt = $pdo->prepare("
        SELECT 'notification' as type, id, title, LEFT(content, 100) as subtitle
        FROM notifications 
        WHERE title LIKE ? OR content LIKE ?
        LIMIT 5
    ");
    $stmt->execute([$searchTerm, $searchTerm]);
    $results['notifications'] = $stmt->fetchAll();
    
    // Поиск сообщений
    $stmt = $pdo->prepare("
        SELECT 'message' as type, id, subject as title, LEFT(content, 100) as subtitle
        FROM messages 
        WHERE subject LIKE ? OR content LIKE ?
        LIMIT 5
    ");
    $stmt->execute([$searchTerm, $searchTerm]);
    $results['messages'] = $stmt->fetchAll();
    
    return $results;
}

function generateUsersReport() {
    $db = new Database();
    $pdo = $db->getPDO();
    
    $report = [];
    
    // Общая статистика
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN created_at > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_month
        FROM users
    ");
    $report['summary'] = $stmt->fetch();
    
    // По ролям
    $stmt = $pdo->query("
        SELECT r.name, COUNT(u.id) as count
        FROM roles r
        LEFT JOIN users u ON r.id = u.role_id AND u.is_active = 1
        GROUP BY r.id, r.name
    ");
    $report['by_role'] = $stmt->fetchAll();
    
    // По отделам
    $stmt = $pdo->query("
        SELECT department, COUNT(*) as count
        FROM users 
        WHERE is_active = 1 AND department IS NOT NULL AND department != ''
        GROUP BY department
        ORDER BY count DESC
    ");
    $report['by_department'] = $stmt->fetchAll();
    
    return $report;
}

function generateActivityReport() {
    $db = new Database();
    $pdo = $db->getPDO();
    
    $report = [];
    
    // Активность по дням
    $stmt = $pdo->query("
        SELECT DATE(created_at) as date, COUNT(*) as count
        FROM activity_logs 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date
    ");
    $report['daily_activity'] = $stmt->fetchAll();
    
    // Популярные действия
    $stmt = $pdo->query("
        SELECT action, COUNT(*) as count
        FROM activity_logs 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY action
        ORDER BY count DESC
        LIMIT 10
    ");
    $report['popular_actions'] = $stmt->fetchAll();
    
    return $report;
}

function generateNotificationsReport() {
    $db = new Database();
    $pdo = $db->getPDO();
    
    $report = [];
    
    // Общая статистика
    $stmt = $pdo->query("
        SELECT 
            COUNT(DISTINCT n.id) as total,
            COUNT(DISTINCT nr.notification_id) as read,
            COALESCE(COUNT(DISTINCT nr.notification_id) / NULLIF(COUNT(DISTINCT n.id), 0) * 100, 0) as read_rate
        FROM notifications n
        LEFT JOIN notification_reads nr ON n.id = nr.notification_id
    ");
    $report['summary'] = $stmt->fetch();
    
    // По типам
    $stmt = $pdo->query("
        SELECT type, COUNT(*) as count
        FROM notifications
        GROUP BY type
        ORDER BY count DESC
    ");
    $report['by_type'] = $stmt->fetchAll();
    
    return $report;
}

function generateSecurityReport() {
    $db = new Database();
    $pdo = $db->getPDO();
    
    $report = [];
    
    // Попытки входа
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_attempts,
            SUM(CASE WHEN action = 'login_success' THEN 1 ELSE 0 END) as successful,
            SUM(CASE WHEN action = 'login_failed' THEN 1 ELSE 0 END) as failed
        FROM activity_logs 
        WHERE action IN ('login_success', 'login_failed')
        AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $report['login_attempts'] = $stmt->fetch();
    
    // Активные сессии
    $report['active_sessions'] = count(glob(session_save_path() . '/sess_*'));
    
    return $report;
}
?>
</rewritten_file>
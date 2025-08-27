<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = new Database();
$pdo = $db->getPDO();

// Функции для получения настроек
function getSettings() {
    global $pdo;
    $settings = [];
    
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        // Если таблица настроек не существует, возвращаем пустой массив
        $settings = [];
    }
    
    return $settings;
}

function getEmailSettings() {
    global $pdo;
    $settings = [];
    
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'smtp_%'");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        $settings = [];
    }
    
    return $settings;
}

function getSecuritySettings() {
    global $pdo;
    $settings = [];
    
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'security_%' OR setting_key LIKE 'session_%'");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        $settings = [];
    }
    
    return $settings;
}

// Обработка сохранения настроек
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'general') {
        $site_name = clean($_POST['site_name'] ?? '');
        $site_description = clean($_POST['site_description'] ?? '');
        $admin_email = clean($_POST['admin_email'] ?? '');
        $timezone = clean($_POST['timezone'] ?? '');
        $language = clean($_POST['language'] ?? '');
        
        // Сохранение настроек в файл или БД
        $settings = [
            'site_name' => $site_name,
            'site_description' => $site_description,
            'admin_email' => $admin_email,
            'timezone' => $timezone,
            'language' => $language
        ];
        
        if (saveSettings($settings)) {
            $success = 'Общие настройки успешно сохранены!';
        } else {
            $error = 'Ошибка при сохранении настроек';
        }
    }
    
    if ($action === 'email') {
        $smtp_host = clean($_POST['smtp_host'] ?? '');
        $smtp_port = (int)($_POST['smtp_port'] ?? 587);
        $smtp_username = clean($_POST['smtp_username'] ?? '');
        $smtp_password = $_POST['smtp_password'] ?? '';
        $smtp_encryption = clean($_POST['smtp_encryption'] ?? '');
        
        $email_settings = [
            'smtp_host' => $smtp_host,
            'smtp_port' => $smtp_port,
            'smtp_username' => $smtp_username,
            'smtp_password' => $smtp_password,
            'smtp_encryption' => $smtp_encryption
        ];
        
        if (saveEmailSettings($email_settings)) {
            $success = 'Настройки email успешно сохранены!';
        } else {
            $error = 'Ошибка при сохранении настроек email';
        }
    }
    
    if ($action === 'security') {
        $session_timeout = (int)($_POST['session_timeout'] ?? 30);
        $max_login_attempts = (int)($_POST['max_login_attempts'] ?? 5);
        $password_min_length = (int)($_POST['password_min_length'] ?? 6);
        $require_2fa = isset($_POST['require_2fa']);
        $force_https = isset($_POST['force_https']);
        
        $security_settings = [
            'session_timeout' => $session_timeout,
            'max_login_attempts' => $max_login_attempts,
            'password_min_length' => $password_min_length,
            'require_2fa' => $require_2fa,
            'force_https' => $force_https
        ];
        
        if (saveSecuritySettings($security_settings)) {
            $success = 'Настройки безопасности успешно сохранены!';
        } else {
            $error = 'Ошибка при сохранении настроек безопасности';
        }
    }
}

// Получение текущих настроек
$current_settings = getSettings();
$email_settings = getEmailSettings();
$security_settings = getSecuritySettings();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки системы - Админ панель</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
</head>
<body class="dashboard-page admin-page">
    <?php include '../includes/admin-sidebar.php'; ?>
    
    <main class="main-content">
        <?php include '../includes/admin-header.php'; ?>
        
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-cogs me-2"></i>Настройки системы</h2>
                <div class="btn-group">
                    <button class="btn btn-warning" onclick="backupSettings()">
                        <i class="fas fa-download me-2"></i>Экспорт настроек
                    </button>
                    <button class="btn btn-info" onclick="importSettings()">
                        <i class="fas fa-upload me-2"></i>Импорт настроек
                    </button>
                </div>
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
            
            <!-- Навигация по вкладкам -->
            <ul class="nav nav-tabs mb-4" id="settingsTabs">
                <li class="nav-item">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#general">
                        <i class="fas fa-globe me-2"></i>Общие
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#email">
                        <i class="fas fa-envelope me-2"></i>Email
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#security">
                        <i class="fas fa-shield-alt me-2"></i>Безопасность
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#notifications">
                        <i class="fas fa-bell me-2"></i>Уведомления
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#maintenance">
                        <i class="fas fa-tools me-2"></i>Обслуживание
                    </button>
                </li>
            </ul>
            
            <div class="tab-content">
                <!-- Общие настройки -->
                <div class="tab-pane fade show active" id="general">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-globe me-2"></i>Общие настройки</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="general">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Название сайта</label>
                                            <input type="text" name="site_name" class="form-control" 
                                                   value="<?= clean($current_settings['site_name'] ?? 'Система информирования персонала') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Email администратора</label>
                                            <input type="email" name="admin_email" class="form-control" 
                                                   value="<?= clean($current_settings['admin_email'] ?? $user['email']) ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Описание сайта</label>
                                    <textarea name="site_description" class="form-control" rows="3"><?= clean($current_settings['site_description'] ?? '') ?></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Часовой пояс</label>
                                            <select name="timezone" class="form-select">
                                                <option value="Europe/Moscow" <?= ($current_settings['timezone'] ?? '') === 'Europe/Moscow' ? 'selected' : '' ?>>Москва (UTC+3)</option>
                                                <option value="Europe/Kiev" <?= ($current_settings['timezone'] ?? '') === 'Europe/Kiev' ? 'selected' : '' ?>>Киев (UTC+2)</option>
                                                <option value="Asia/Almaty" <?= ($current_settings['timezone'] ?? '') === 'Asia/Almaty' ? 'selected' : '' ?>>Алматы (UTC+6)</option>
                                                <option value="Asia/Tashkent" <?= ($current_settings['timezone'] ?? '') === 'Asia/Tashkent' ? 'selected' : '' ?>>Ташкент (UTC+5)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Язык системы</label>
                                            <select name="language" class="form-select">
                                                <option value="ru" <?= ($current_settings['language'] ?? 'ru') === 'ru' ? 'selected' : '' ?>>Русский</option>
                                                <option value="en" <?= ($current_settings['language'] ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                                                <option value="kz" <?= ($current_settings['language'] ?? '') === 'kz' ? 'selected' : '' ?>>Қазақша</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Сохранить настройки
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Настройки Email -->
                <div class="tab-pane fade" id="email">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-envelope me-2"></i>Настройки Email</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="email">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">SMTP Хост</label>
                                            <input type="text" name="smtp_host" class="form-control" 
                                                   value="<?= clean($email_settings['smtp_host'] ?? '') ?>" 
                                                   placeholder="smtp.gmail.com">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">SMTP Порт</label>
                                            <input type="number" name="smtp_port" class="form-control" 
                                                   value="<?= $email_settings['smtp_port'] ?? 587 ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">SMTP Пользователь</label>
                                            <input type="text" name="smtp_username" class="form-control" 
                                                   value="<?= clean($email_settings['smtp_username'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">SMTP Пароль</label>
                                            <input type="password" name="smtp_password" class="form-control" 
                                                   placeholder="Оставьте пустым, чтобы не изменять">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Шифрование</label>
                                    <select name="smtp_encryption" class="form-select">
                                        <option value="tls" <?= ($email_settings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS</option>
                                        <option value="ssl" <?= ($email_settings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                        <option value="none" <?= ($email_settings['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>Без шифрования</option>
                                    </select>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Сохранить настройки
                                    </button>
                                    <button type="button" class="btn btn-outline-info" onclick="testEmail()">
                                        <i class="fas fa-paper-plane me-2"></i>Тест отправки
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Настройки безопасности -->
                <div class="tab-pane fade" id="security">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-shield-alt me-2"></i>Настройки безопасности</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="security">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Время сессии (минуты)</label>
                                            <input type="number" name="session_timeout" class="form-control" 
                                                   value="<?= $security_settings['session_timeout'] ?? 30 ?>" min="5" max="1440">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Максимум попыток входа</label>
                                            <input type="number" name="max_login_attempts" class="form-control" 
                                                   value="<?= $security_settings['max_login_attempts'] ?? 5 ?>" min="3" max="10">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Минимальная длина пароля</label>
                                    <input type="number" name="password_min_length" class="form-control" 
                                           value="<?= $security_settings['password_min_length'] ?? 6 ?>" min="4" max="20">
                                </div>
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="require_2fa" 
                                               <?= !empty($security_settings['require_2fa']) ? 'checked' : '' ?>>
                                        <label class="form-check-label">
                                            Требовать двухфакторную аутентификацию
                                        </label>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="force_https" 
                                               <?= !empty($security_settings['force_https']) ? 'checked' : '' ?>>
                                        <label class="form-check-label">
                                            Принудительное использование HTTPS
                                        </label>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Сохранить настройки
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Настройки уведомлений -->
                <div class="tab-pane fade" id="notifications">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-bell me-2"></i>Настройки уведомлений</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Email уведомления</h6>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="emailNewUser" checked>
                                        <label class="form-check-label" for="emailNewUser">
                                            Новые пользователи
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="emailSystemErrors" checked>
                                        <label class="form-check-label" for="emailSystemErrors">
                                            Системные ошибки
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="emailBackupComplete">
                                        <label class="form-check-label" for="emailBackupComplete">
                                            Завершение резервного копирования
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6>Push уведомления</h6>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="pushNewMessage" checked>
                                        <label class="form-check-label" for="pushNewMessage">
                                            Новые сообщения
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="pushSystemAlert" checked>
                                        <label class="form-check-label" for="pushSystemAlert">
                                            Системные предупреждения
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="pushMaintenance">
                                        <label class="form-check-label" for="pushMaintenance">
                                            Режим обслуживания
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <hr>
                            <button class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Сохранить настройки
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Обслуживание -->
                <div class="tab-pane fade" id="maintenance">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-database me-2"></i>База данных</h5>
                                </div>
                                <div class="card-body">
                                    <div class="maintenance-actions">
                                        <button class="btn btn-warning mb-2 w-100" onclick="backupDatabase()">
                                            <i class="fas fa-download me-2"></i>Создать резервную копию
                                        </button>
                                        <button class="btn btn-info mb-2 w-100" onclick="optimizeDatabase()">
                                            <i class="fas fa-tools me-2"></i>Оптимизировать БД
                                        </button>
                                        <button class="btn btn-secondary mb-2 w-100" onclick="checkDatabase()">
                                            <i class="fas fa-check me-2"></i>Проверить целостность
                                        </button>
                                    </div>
                                    <div class="db-info mt-3">
                                        <small class="text-muted">
                                            Последняя резервная копия: <span id="lastBackup">-</span><br>
                                            Размер БД: <span id="dbSize">-</span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-broom me-2"></i>Очистка системы</h5>
                                </div>
                                <div class="card-body">
                                    <div class="maintenance-actions">
                                        <button class="btn btn-warning mb-2 w-100" onclick="clearCache()">
                                            <i class="fas fa-trash me-2"></i>Очистить кеш
                                        </button>
                                        <button class="btn btn-info mb-2 w-100" onclick="clearLogs()">
                                            <i class="fas fa-file-alt me-2"></i>Очистить логи
                                        </button>
                                        <button class="btn btn-secondary mb-2 w-100" onclick="clearTempFiles()">
                                            <i class="fas fa-folder me-2"></i>Временные файлы
                                        </button>
                                    </div>
                                    <div class="cache-info mt-3">
                                        <small class="text-muted">
                                            Размер кеша: <span id="cacheSize">-</span><br>
                                            Временные файлы: <span id="tempSize">-</span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-wrench me-2"></i>Режим обслуживания</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6>Включить режим обслуживания</h6>
                                            <p class="text-muted mb-0">Пользователи увидят страницу "Сайт на обслуживании"</p>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="maintenanceMode" onchange="toggleMaintenance()">
                                        </div>
                                    </div>
                                    <div id="maintenanceOptions" style="display: none;" class="mt-3">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label class="form-label">Сообщение для пользователей</label>
                                                <textarea class="form-control" rows="3" placeholder="Сайт временно недоступен..."></textarea>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Ожидаемое время восстановления</label>
                                                <input type="datetime-local" class="form-control">
                                            </div>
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
    
    <!-- Модальное окно импорта настроек -->
    <div class="modal fade" id="importSettingsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-upload me-2"></i>Импорт настроек
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Файл настроек</label>
                        <input type="file" class="form-control" accept=".json">
                    </div>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Внимание!</strong> Импорт настроек перезапишет текущие настройки системы.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="button" class="btn btn-warning">
                        <i class="fas fa-upload me-2"></i>Импортировать
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin-settings.js"></script>
</body>
</html>
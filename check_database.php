<?php
// Скрипт для проверки состояния базы данных

require_once 'config/database.php';

try {
    $db = new Database();
    $pdo = $db->getPDO();
    
    echo "<h2>🔍 Проверка состояния базы данных</h2>\n\n";
    
    // Проверка существования таблиц
    $tables_to_check = [
        'users' => 'Пользователи',
        'roles' => 'Роли',
        'notifications' => 'Уведомления',
        'notification_reads' => 'Прочитанные уведомления',
        'notification_categories' => 'Категории уведомлений',
        'messages' => 'Сообщения',
        'events' => 'События',
        'activity_logs' => 'Логи активности',
        'settings' => 'Настройки'
    ];
    
    echo "<h3>📋 Проверка таблиц:</h3>\n";
    foreach ($tables_to_check as $table => $description) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        
        if ($stmt->rowCount() > 0) {
            echo "✅ $description ($table) - существует\n";
        } else {
            echo "❌ $description ($table) - отсутствует\n";
        }
    }
    
    // Проверка колонок в таблице users
    echo "\n<h3>👤 Проверка колонок таблицы users:</h3>\n";
    $user_columns = [
        'role_id' => 'ID роли',
        'department' => 'Отдел',
        'position' => 'Должность',
        'phone' => 'Телефон',
        'avatar' => 'Аватар',
        'is_active' => 'Активность',
        'last_login' => 'Последний вход',
        'remember_token' => 'Токен запоминания'
    ];
    
    try {
        $stmt = $pdo->query("DESCRIBE users");
        $existing_columns = [];
        while ($row = $stmt->fetch()) {
            $existing_columns[] = $row['Field'];
        }
        
        foreach ($user_columns as $column => $description) {
            if (in_array($column, $existing_columns)) {
                echo "✅ $description ($column) - существует\n";
            } else {
                echo "❌ $description ($column) - отсутствует\n";
            }
        }
    } catch (Exception $e) {
        echo "❌ Ошибка при проверке таблицы users: " . $e->getMessage() . "\n";
    }
    
    // Проверка колонок в таблице notifications
    echo "\n<h3>🔔 Проверка колонок таблицы notifications:</h3>\n";
    $notification_columns = [
        'author_id' => 'ID автора',
        'category_id' => 'ID категории',
        'priority' => 'Приоритет',
        'expires_at' => 'Срок действия',
        'is_pinned' => 'Закреплено'
    ];
    
    try {
        $stmt = $pdo->query("DESCRIBE notifications");
        $existing_columns = [];
        while ($row = $stmt->fetch()) {
            $existing_columns[] = $row['Field'];
        }
        
        foreach ($notification_columns as $column => $description) {
            if (in_array($column, $existing_columns)) {
                echo "✅ $description ($column) - существует\n";
            } else {
                echo "❌ $description ($column) - отсутствует\n";
            }
        }
    } catch (Exception $e) {
        echo "❌ Ошибка при проверке таблицы notifications: " . $e->getMessage() . "\n";
    }
    
    // Проверка ролей
    echo "\n<h3>👥 Проверка ролей:</h3>\n";
    try {
        $stmt = $pdo->query("SELECT * FROM roles");
        $roles = $stmt->fetchAll();
        
        if (empty($roles)) {
            echo "❌ Роли не найдены\n";
        } else {
            foreach ($roles as $role) {
                echo "✅ Роль: {$role['name']} (ID: {$role['id']})\n";
            }
        }
    } catch (Exception $e) {
        echo "❌ Ошибка при проверке ролей: " . $e->getMessage() . "\n";
    }
    
    // Проверка настроек
    echo "\n<h3>⚙️ Проверка настроек:</h3>\n";
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM settings");
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            echo "✅ Настройки загружены ($count записей)\n";
        } else {
            echo "❌ Настройки не найдены\n";
        }
    } catch (Exception $e) {
        echo "❌ Ошибка при проверке настроек: " . $e->getMessage() . "\n";
    }
    
    // Проверка админа
    echo "\n<h3>🛡️ Проверка администраторов:</h3>\n";
    try {
        $stmt = $pdo->query("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE r.name = 'admin'");
        $admins = $stmt->fetchAll();
        
        if (empty($admins)) {
            echo "⚠️ Администраторы не найдены\n";
            echo "💡 Выполните: UPDATE users SET role_id = 1 WHERE id = [ваш_id];\n";
        } else {
            foreach ($admins as $admin) {
                echo "✅ Администратор: {$admin['username']} ({$admin['email']})\n";
            }
        }
    } catch (Exception $e) {
        echo "❌ Ошибка при проверке администраторов: " . $e->getMessage() . "\n";
    }
    
    echo "\n<h3>📝 Рекомендации:</h3>\n";
    echo "1. Если есть ошибки, выполните fix_database_simple.sql\n";
    echo "2. Запустите create_folders.php для создания папок\n";
    echo "3. Убедитесь, что у вас есть администратор\n";
    echo "4. Проверьте настройки в config/database.php\n";
    
} catch (Exception $e) {
    echo "❌ Критическая ошибка подключения к базе данных:\n";
    echo $e->getMessage() . "\n\n";
    echo "Проверьте настройки в config/database.php\n";
}
?> 
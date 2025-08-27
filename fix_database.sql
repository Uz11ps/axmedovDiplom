-- Скрипт для исправления структуры базы данных

-- Создание таблицы настроек если не существует
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(255) NOT NULL,
  `setting_value` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Вставка базовых настроек
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Система информирования персонала'),
('admin_email', 'admin@company.com'),
('site_description', 'Корпоративная система информирования персонала'),
('timezone', 'Europe/Moscow'),
('language', 'ru'),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_username', ''),
('smtp_password', ''),
('smtp_encryption', 'tls'),
('security_session_timeout', '3600'),
('security_max_login_attempts', '5'),
('security_min_password_length', '6'),
('security_enable_2fa', '0'),
('security_force_https', '0');

-- Создание таблицы ролей если не существует
CREATE TABLE IF NOT EXISTS `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text,
  `permissions` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Вставка базовых ролей
INSERT IGNORE INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'admin', 'Администратор системы'),
(2, 'user', 'Обычный пользователь'),
(3, 'moderator', 'Модератор');

-- Создание таблицы событий если не существует
CREATE TABLE IF NOT EXISTS `events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text,
  `start_date` datetime NOT NULL,
  `end_date` datetime,
  `location` varchar(255),
  `created_by` int(11),
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `start_date` (`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Обновление таблицы пользователей (совместимо со всеми версиями MySQL)
-- Добавляем колонки по одной с проверкой существования

-- Добавление role_id
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND column_name = 'role_id') > 0,
    'SELECT "Column role_id already exists"',
    'ALTER TABLE `users` ADD COLUMN `role_id` int(11) DEFAULT 2'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление department
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND column_name = 'department') > 0,
    'SELECT "Column department already exists"',
    'ALTER TABLE `users` ADD COLUMN `department` varchar(255)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление position
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND column_name = 'position') > 0,
    'SELECT "Column position already exists"',
    'ALTER TABLE `users` ADD COLUMN `position` varchar(255)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление phone
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND column_name = 'phone') > 0,
    'SELECT "Column phone already exists"',
    'ALTER TABLE `users` ADD COLUMN `phone` varchar(50)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление avatar
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND column_name = 'avatar') > 0,
    'SELECT "Column avatar already exists"',
    'ALTER TABLE `users` ADD COLUMN `avatar` varchar(255)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление is_active
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND column_name = 'is_active') > 0,
    'SELECT "Column is_active already exists"',
    'ALTER TABLE `users` ADD COLUMN `is_active` tinyint(1) NOT NULL DEFAULT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление last_login
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND column_name = 'last_login') > 0,
    'SELECT "Column last_login already exists"',
    'ALTER TABLE `users` ADD COLUMN `last_login` timestamp NULL'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление remember_token
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND column_name = 'remember_token') > 0,
    'SELECT "Column remember_token already exists"',
    'ALTER TABLE `users` ADD COLUMN `remember_token` varchar(255)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление индексов для пользователей
-- Индекс для role_id
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND index_name = 'idx_role_id') > 0,
    'SELECT "Index idx_role_id already exists"',
    'ALTER TABLE `users` ADD INDEX `idx_role_id` (`role_id`)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Индекс для is_active
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND index_name = 'idx_is_active') > 0,
    'SELECT "Index idx_is_active already exists"',
    'ALTER TABLE `users` ADD INDEX `idx_is_active` (`is_active`)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Индекс для remember_token
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE table_name = 'users' 
     AND table_schema = DATABASE() 
     AND index_name = 'idx_remember_token') > 0,
    'SELECT "Index idx_remember_token already exists"',
    'ALTER TABLE `users` ADD INDEX `idx_remember_token` (`remember_token`)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Обновление таблицы уведомлений
-- Добавление author_id
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'notifications' 
     AND table_schema = DATABASE() 
     AND column_name = 'author_id') > 0,
    'SELECT "Column author_id already exists"',
    'ALTER TABLE `notifications` ADD COLUMN `author_id` int(11)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление category_id
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'notifications' 
     AND table_schema = DATABASE() 
     AND column_name = 'category_id') > 0,
    'SELECT "Column category_id already exists"',
    'ALTER TABLE `notifications` ADD COLUMN `category_id` int(11)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление priority
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'notifications' 
     AND table_schema = DATABASE() 
     AND column_name = 'priority') > 0,
    'SELECT "Column priority already exists"',
    'ALTER TABLE `notifications` ADD COLUMN `priority` enum(\'low\',\'medium\',\'high\') DEFAULT \'medium\''
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление expires_at
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'notifications' 
     AND table_schema = DATABASE() 
     AND column_name = 'expires_at') > 0,
    'SELECT "Column expires_at already exists"',
    'ALTER TABLE `notifications` ADD COLUMN `expires_at` timestamp NULL'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление is_pinned
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'notifications' 
     AND table_schema = DATABASE() 
     AND column_name = 'is_pinned') > 0,
    'SELECT "Column is_pinned already exists"',
    'ALTER TABLE `notifications` ADD COLUMN `is_pinned` tinyint(1) DEFAULT 0'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Переименование колонки message в content если нужно
-- ALTER TABLE `notifications` CHANGE `message` `content` text;

-- Создание таблицы для отслеживания прочитанных уведомлений
CREATE TABLE IF NOT EXISTS `notification_reads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_user` (`notification_id`, `user_id`),
  KEY `notification_id` (`notification_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Создание таблицы категорий уведомлений
CREATE TABLE IF NOT EXISTS `notification_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `color` varchar(7) DEFAULT '#007bff',
  `icon` varchar(50) DEFAULT 'fas fa-info-circle',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Вставка базовых категорий
INSERT IGNORE INTO `notification_categories` (`name`, `color`, `icon`) VALUES
('Общие', '#007bff', 'fas fa-info-circle'),
('Важные', '#dc3545', 'fas fa-exclamation-triangle'),
('Система', '#6c757d', 'fas fa-cog'),
('События', '#28a745', 'fas fa-calendar');

-- Обновление таблицы сообщений
-- Добавление sender_id
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'messages' 
     AND table_schema = DATABASE() 
     AND column_name = 'sender_id') > 0,
    'SELECT "Column sender_id already exists"',
    'ALTER TABLE `messages` ADD COLUMN `sender_id` int(11)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление receiver_id
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'messages' 
     AND table_schema = DATABASE() 
     AND column_name = 'receiver_id') > 0,
    'SELECT "Column receiver_id already exists"',
    'ALTER TABLE `messages` ADD COLUMN `receiver_id` int(11)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление subject
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'messages' 
     AND table_schema = DATABASE() 
     AND column_name = 'subject') > 0,
    'SELECT "Column subject already exists"',
    'ALTER TABLE `messages` ADD COLUMN `subject` varchar(255)'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление is_read
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'messages' 
     AND table_schema = DATABASE() 
     AND column_name = 'is_read') > 0,
    'SELECT "Column is_read already exists"',
    'ALTER TABLE `messages` ADD COLUMN `is_read` tinyint(1) DEFAULT 0'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Добавление sent_at
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_name = 'messages' 
     AND table_schema = DATABASE() 
     AND column_name = 'sent_at') > 0,
    'SELECT "Column sent_at already exists"',
    'ALTER TABLE `messages` ADD COLUMN `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Переименование колонки message в content если нужно
-- ALTER TABLE `messages` CHANGE `message` `content` text;

-- Создание папок для файлов
-- mkdir -p ../backups
-- mkdir -p ../cache  
-- mkdir -p ../temp
-- mkdir -p ../uploads 
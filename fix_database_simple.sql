-- Упрощенный скрипт для исправления структуры базы данных
-- Выполняйте команды по одной, игнорируя ошибки о уже существующих колонках

-- Создание таблицы настроек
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

-- Создание таблицы ролей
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

-- Создание таблицы событий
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

-- Обновление таблицы пользователей (выполняйте по одной команде)
-- Игнорируйте ошибки "Duplicate column name"

ALTER TABLE `users` ADD COLUMN `role_id` int(11) DEFAULT 2;
ALTER TABLE `users` ADD COLUMN `department` varchar(255);
ALTER TABLE `users` ADD COLUMN `position` varchar(255);
ALTER TABLE `users` ADD COLUMN `phone` varchar(50);
ALTER TABLE `users` ADD COLUMN `avatar` varchar(255);
ALTER TABLE `users` ADD COLUMN `is_active` tinyint(1) NOT NULL DEFAULT 1;
ALTER TABLE `users` ADD COLUMN `last_login` timestamp NULL;
ALTER TABLE `users` ADD COLUMN `remember_token` varchar(255);

-- Добавление индексов для пользователей
ALTER TABLE `users` ADD INDEX `idx_role_id` (`role_id`);
ALTER TABLE `users` ADD INDEX `idx_is_active` (`is_active`);
ALTER TABLE `users` ADD INDEX `idx_remember_token` (`remember_token`);

-- Обновление таблицы уведомлений
ALTER TABLE `notifications` ADD COLUMN `author_id` int(11);
ALTER TABLE `notifications` ADD COLUMN `category_id` int(11);
ALTER TABLE `notifications` ADD COLUMN `priority` enum('low','medium','high') DEFAULT 'medium';
ALTER TABLE `notifications` ADD COLUMN `expires_at` timestamp NULL;
ALTER TABLE `notifications` ADD COLUMN `is_pinned` tinyint(1) DEFAULT 0;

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
ALTER TABLE `messages` ADD COLUMN `sender_id` int(11);
ALTER TABLE `messages` ADD COLUMN `receiver_id` int(11);
ALTER TABLE `messages` ADD COLUMN `subject` varchar(255);
ALTER TABLE `messages` ADD COLUMN `is_read` tinyint(1) DEFAULT 0;
ALTER TABLE `messages` ADD COLUMN `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Обновление админа (замените на ваш ID пользователя)
-- UPDATE `users` SET `role_id` = 1 WHERE `id` = 1;

-- Готово! Система должна работать без ошибок. 
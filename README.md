# 📢 Система информирования персонала

<div align="center">

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Bootstrap](https://img.shields.io/badge/Bootstrap-563D7C?style=for-the-badge&logo=bootstrap&logoColor=white)

**Современная автоматизированная система информирования персонала**

*Дипломный проект, разработанный с использованием современных веб-технологий*

[🚀 Демо](https://your-demo-link.com) • [📖 Документация](#-установка) • [🐛 Баг-репорты](https://github.com/Uz11ps/axmedovDiplom/issues)

</div>

---

## 🚀 Возможности

- **Авторизация и регистрация** с безопасной аутентификацией
- **Красивая админ панель** с расширенной статистикой
- **Система уведомлений** с категориями и приоритетами
- **Календарь событий** с возможностью участия
- **Личные сообщения** между пользователями
- **Интерактивные графики** и аналитика
- **Современный адаптивный дизайн** с анимациями
- **Система ролей** (администратор, менеджер, пользователь)
- **Логирование активности** пользователей
- **Экспорт данных** в различных форматах

## 📋 Требования

- **PHP 7.4+** с расширениями PDO, mbstring
- **MySQL 5.7+** или MariaDB 10.2+
- **Apache/Nginx** веб-сервер
- **Современный браузер** с поддержкой ES6

## 🔧 Установка

### 1. Клонирование проекта
```bash
git clone https://github.com/Uz11ps/axmedovDiplom.git
cd axmedovDiplom
```

### 2. Настройка базы данных

#### Создание базы данных
```sql
CREATE DATABASE staff_notification_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### Импорт структуры
```bash
mysql -u your_username -p staff_notification_system < config/init.sql
```

### 3. Настройка конфигурации

Скопируйте файл конфигурации и настройте подключение к БД:

```bash
cp config/database.example.php config/database.php
```

Отредактируйте `config/database.php`:

```php
private $host = 'localhost';
private $db_name = 'staff_notification_system';
private $username = 'your_username';
private $password = 'your_password';
```

### 4. Настройка веб-сервера

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]

# Security headers
Header always set X-Frame-Options DENY
Header always set X-Content-Type-Options nosniff
Header always set X-XSS-Protection "1; mode=block"
```

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass 127.0.0.1:9000;
    fastcgi_index index.php;
    include fastcgi_params;
}
```

## 👤 Учетные данные по умолчанию

**Администратор:**
- Логин: `admin`
- Пароль: `admin123`

## 📁 Структура проекта

```
├── admin/                  # Админ панель
│   ├── dashboard.php      # Главная админа
│   ├── users.php          # Управление пользователями
│   └── settings.php       # Настройки системы
├── assets/                # Статические ресурсы
│   ├── css/              # Стили
│   ├── js/               # JavaScript
│   └── images/           # Изображения
├── auth/                  # Аутентификация
│   ├── login.php         # Вход
│   ├── register.php      # Регистрация
│   └── logout.php        # Выход
├── config/               # Конфигурация
│   ├── database.php      # Подключение к БД
│   └── init.sql          # Структура БД
├── includes/             # Общие файлы
│   └── functions.php     # Основные функции
├── api/                  # API endpoints
│   ├── notifications.php # API уведомлений
│   └── stats.php         # API статистики
├── dashboard.php         # Главная страница
├── profile.php           # Профиль пользователя
├── notifications.php     # Страница уведомлений
├── calendar.php          # Календарь событий
├── messages.php          # Личные сообщения
└── index.php             # Точка входа
```

## 🎨 Дизайн и UI/UX

### Цветовая схема
- **Основной:** `#667eea` (синий градиент)
- **Вторичный:** `#764ba2` (фиолетовый)
- **Успех:** `#28a745` (зеленый)
- **Предупреждение:** `#ffc107` (желтый)
- **Опасность:** `#dc3545` (красный)
- **Информация:** `#17a2b8` (голубой)

### Особенности дизайна
- **Glassmorphism** эффекты в карточках
- **Плавные анимации** CSS3 transitions
- **Адаптивная верстка** Bootstrap 5
- **Современные иконки** Font Awesome 6
- **Интерактивные элементы** с hover эффектами

## 📊 Графики и аналитика

Система использует **Chart.js** для создания интерактивных графиков:

- **Линейные графики** активности по времени
- **Круговые диаграммы** распределения пользователей
- **Столбчатые диаграммы** статистики событий
- **Анимированные счетчики** на главной странице

## 🔐 Безопасность

### Реализованные меры:
- **Хеширование паролей** с bcrypt
- **CSRF защита** для форм
- **XSS защита** с htmlspecialchars
- **SQL инъекции** предотвращение через PDO
- **Валидация данных** на клиенте и сервере
- **Логирование действий** пользователей

### Рекомендации:
- Используйте HTTPS в продакшене
- Настройте регулярные бэкапы БД
- Обновляйте зависимости
- Мониторьте логи безопасности

## 📱 Адаптивность

Система полностью адаптивна и корректно отображается на:
- **Десктопах** (1920px+)
- **Планшетах** (768px - 1200px)
- **Смартфонах** (320px - 768px)

## 🚀 Производительность

### Оптимизации:
- **Ленивая загрузка** изображений
- **Минификация** CSS/JS в продакшене
- **Кеширование** статических ресурсов
- **Сжатие gzip** на сервере
- **Оптимизированные SQL** запросы

## 🔧 API Endpoints

### Уведомления
```
POST /api/notifications.php
{
    "action": "mark_read",
    "notification_id": 123
}
```

### Статистика
```
GET /api/stats.php
Response: {
    "success": true,
    "stats": {
        "total_users": 150,
        "notifications_month": 45,
        "events_week": 8
    }
}
```

## 🧪 Тестирование

### Функциональные тесты:
1. Авторизация/регистрация
2. Создание уведомлений
3. Управление пользователями
4. Работа с календарем
5. Отправка сообщений

### Тестовые данные:
```sql
-- Создание тестового пользователя
INSERT INTO users (username, email, password_hash, first_name, last_name, role_id) 
VALUES ('test_user', 'test@example.com', '$2y$10$hash...', 'Тест', 'Пользователь', 2);
```

## 📈 Развитие проекта

### Планируемые функции:
- **Push уведомления** в браузере
- **Мобильное приложение** на React Native
- **Интеграция с email** для уведомлений
- **Файловое хранилище** для документов
- **Система опросов** и голосований
- **Чат в реальном времени** с WebSocket

## 🐛 Отладка

### Включение режима отладки:
```php
// В config/database.php добавить:
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

### Проверка логов:
```bash
tail -f /var/log/apache2/error.log
# или
tail -f /var/log/nginx/error.log
```

## 🤝 Вклад в проект

Мы приветствуем вклад в развитие проекта! Если вы хотите внести изменения:

1. **Fork** репозиторий
2. Создайте **feature branch** (`git checkout -b feature/AmazingFeature`)
3. **Commit** ваши изменения (`git commit -m 'Add some AmazingFeature'`)
4. **Push** в branch (`git push origin feature/AmazingFeature`)
5. Откройте **Pull Request**

## 📄 Лицензия

Этот проект распространяется под лицензией MIT. Подробности в файле [LICENSE](LICENSE).

## 👨‍💻 Автор

**Axmedov** - *Дипломный проект* - [GitHub](https://github.com/Uz11ps)

## 📞 Поддержка

При возникновении проблем:

1. Проверьте **логи ошибок** сервера
2. Убедитесь в **корректности настроек** БД  
3. Проверьте **права доступа** к файлам
4. Очистите **кеш браузера**

### 🙋‍♂️ Часто задаваемые вопросы:

<details>
<summary><strong>Q: Не работает авторизация</strong></summary>
A: Проверьте настройки базы данных и убедитесь, что таблицы созданы корректно. Также убедитесь, что в таблице users есть тестовые данные.
</details>

<details>
<summary><strong>Q: Не отображаются графики</strong></summary>
A: Убедитесь, что Chart.js загружается корректно и нет ошибок в консоли браузера. Проверьте подключение к интернету для загрузки CDN.
</details>

<details>
<summary><strong>Q: Ошибка подключения к базе данных</strong></summary>
A: Проверьте правильность настроек в config/database.php и убедитесь, что MySQL сервер запущен.
</details>

---

<div align="center">

**⭐ Поставьте звезду, если проект был полезен!**

Made with ❤️ by [Axmedov](https://github.com/Uz11ps)

</div>

Этот проект разработан в образовательных целях для дипломной работы.

## 👨‍💻 Автор

**Разработчик:** [Ваше имя]
**Email:** your.email@example.com
**Дата:** 2024

---

*Система информирования персонала - современное решение для корпоративных коммуникаций* 
<?php
$user = getCurrentUser();
$notifications = getUnreadNotifications();
?>
<header class="main-header">
    <div class="header-left">
        <button class="sidebar-toggle">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="page-title">
            <?php
            $page_titles = [
                'dashboard.php' => 'Добро пожаловать, ' . clean($user['first_name']) . '!',
                'notifications.php' => 'Уведомления',
                'calendar.php' => 'Календарь событий',
                'messages.php' => 'Сообщения',
                'profile.php' => 'Профиль пользователя'
            ];
            echo $page_titles[basename($_SERVER['PHP_SELF'])] ?? 'Система информирования персонала';
            ?>
        </h1>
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
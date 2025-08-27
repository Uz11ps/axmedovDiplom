<?php
$current_page = basename($_SERVER['PHP_SELF']);
$notifications = getUnreadNotifications();
$stats = getDashboardStats();
?>
<nav class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-users-cog"></i>
        </div>
        <h4>СИП</h4>
        <small>Система Информирования Персонала</small>
    </div>
    
    <ul class="sidebar-menu">
        <li class="menu-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Главная</span>
            </a>
        </li>
        <li class="menu-item <?= $current_page === 'notifications.php' ? 'active' : '' ?>">
            <a href="notifications.php">
                <i class="fas fa-bell"></i>
                <span>Уведомления</span>
                <?php if (count($notifications) > 0): ?>
                <span class="badge bg-danger"><?= count($notifications) ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="menu-item <?= $current_page === 'calendar.php' ? 'active' : '' ?>">
            <a href="calendar.php">
                <i class="fas fa-calendar-alt"></i>
                <span>Календарь</span>
            </a>
        </li>
        <li class="menu-item <?= $current_page === 'messages.php' ? 'active' : '' ?>">
            <a href="messages.php">
                <i class="fas fa-envelope"></i>
                <span>Сообщения</span>
                <?php if (isset($stats['unread_messages']) && $stats['unread_messages'] > 0): ?>
                <span class="badge bg-primary"><?= $stats['unread_messages'] ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="menu-item <?= $current_page === 'profile.php' ? 'active' : '' ?>">
            <a href="profile.php">
                <i class="fas fa-user"></i>
                <span>Профиль</span>
            </a>
        </li>
        
        <?php if (isAdmin()): ?>
        <li class="menu-divider"></li>
        <li class="menu-header">Администрирование</li>
        <li class="menu-item <?= strpos($_SERVER['REQUEST_URI'], 'admin/') !== false ? 'active' : '' ?>">
            <a href="admin/dashboard.php">
                <i class="fas fa-cogs"></i>
                <span>Админ панель</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="admin/users.php">
                <i class="fas fa-users"></i>
                <span>Пользователи</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="admin/reports.php">
                <i class="fas fa-chart-bar"></i>
                <span>Отчеты</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
    
    <div class="sidebar-footer">
        <a href="auth/logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Выход</span>
        </a>
    </div>
</nav> 
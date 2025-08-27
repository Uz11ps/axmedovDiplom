<header class="main-header admin-header">
    <div class="header-left">
        <button class="sidebar-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="breadcrumb">
            <span class="breadcrumb-item">
                <i class="fas fa-shield-alt me-1"></i>Админ панель
            </span>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-item active">
                <?php
                $page_titles = [
                    'users.php' => 'Управление пользователями',
                    'reports.php' => 'Отчеты и аналитика',
                    'settings.php' => 'Настройки системы',
                    'index.php' => 'Главная панель'
                ];
                echo $page_titles[basename($_SERVER['PHP_SELF'])] ?? 'Админ панель';
                ?>
            </span>
        </div>
    </div>
    
    <div class="header-right">
        <!-- Системные уведомления -->
        <div class="header-item dropdown">
            <button class="header-btn" data-bs-toggle="dropdown">
                <i class="fas fa-exclamation-triangle"></i>
                <span class="badge" id="systemAlertsCount">0</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end notification-dropdown">
                <div class="dropdown-header">
                    <h6>Системные уведомления</h6>
                </div>
                <div class="dropdown-body" id="systemAlerts">
                    <div class="text-center py-3 text-muted">
                        <i class="fas fa-check-circle mb-2" style="font-size: 2rem;"></i>
                        <p>Все системы работают нормально</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Быстрые действия -->
        <div class="header-item dropdown">
            <button class="header-btn" data-bs-toggle="dropdown">
                <i class="fas fa-bolt"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end quick-actions-dropdown">
                <div class="dropdown-header">
                    <h6>Быстрые действия</h6>
                </div>
                <div class="dropdown-body">
                    <a href="#" class="dropdown-item" onclick="showCreateUserModal()">
                        <i class="fas fa-user-plus me-2"></i>Добавить пользователя
                    </a>
                    <a href="#" class="dropdown-item" onclick="showMassNotificationModal()">
                        <i class="fas fa-bullhorn me-2"></i>Массовое уведомление
                    </a>
                    <a href="#" class="dropdown-item" onclick="createReport()">
                        <i class="fas fa-file-alt me-2"></i>Создать отчет
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item text-warning" onclick="backupDatabase()">
                        <i class="fas fa-database me-2"></i>Резервная копия
                    </a>
                    <a href="#" class="dropdown-item text-info" onclick="clearCache()">
                        <i class="fas fa-broom me-2"></i>Очистить кеш
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Статистика в реальном времени -->
        <div class="header-stats">
            <div class="stat-item">
                <span class="stat-label">Онлайн</span>
                <span class="stat-value" id="onlineUsers">-</span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Нагрузка</span>
                <span class="stat-value" id="systemLoad">-</span>
            </div>
        </div>
        
        <!-- Поиск -->
        <div class="header-item">
            <div class="search-box">
                <input type="text" placeholder="Поиск..." id="globalSearch">
                <i class="fas fa-search"></i>
            </div>
        </div>
        
        <!-- Профиль администратора -->
        <div class="header-item dropdown">
            <button class="header-profile" data-bs-toggle="dropdown">
                <div class="profile-avatar">
                    <?php if (isset($user['avatar']) && $user['avatar']): ?>
                        <img src="<?= clean($user['avatar']) ?>" alt="Avatar">
                    <?php else: ?>
                        <div class="avatar-placeholder">
                            <i class="fas fa-user-shield"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="profile-info">
                    <span class="profile-name"><?= clean($user['first_name'] . ' ' . $user['last_name']) ?></span>
                    <span class="profile-role">Администратор</span>
                </div>
                <i class="fas fa-chevron-down"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end profile-dropdown">
                <div class="dropdown-header">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?php if (isset($user['avatar']) && $user['avatar']): ?>
                                <img src="<?= clean($user['avatar']) ?>" alt="Avatar">
                            <?php else: ?>
                                <div class="avatar-placeholder">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="profile-details">
                            <h6><?= clean($user['first_name'] . ' ' . $user['last_name']) ?></h6>
                            <p>Администратор системы</p>
                        </div>
                    </div>
                </div>
                <div class="dropdown-body">
                    <a href="../profile.php" class="dropdown-item">
                        <i class="fas fa-user me-2"></i>Мой профиль
                    </a>
                    <a href="../dashboard.php" class="dropdown-item">
                        <i class="fas fa-tachometer-alt me-2"></i>Пользовательская панель
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="settings.php" class="dropdown-item">
                        <i class="fas fa-cogs me-2"></i>Настройки
                    </a>
                    <a href="#" class="dropdown-item" onclick="viewLogs()">
                        <i class="fas fa-list-alt me-2"></i>Логи системы
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="../auth/logout.php" class="dropdown-item text-danger">
                        <i class="fas fa-sign-out-alt me-2"></i>Выйти
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Глобальный поиск -->
<div class="global-search-results" id="globalSearchResults" style="display: none;">
    <div class="search-results-header">
        <h6>Результаты поиска</h6>
        <button class="btn-close" onclick="hideGlobalSearch()"></button>
    </div>
    <div class="search-results-body" id="searchResultsBody">
        <!-- Результаты загружаются через AJAX -->
    </div>
</div> 
<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar admin-sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-shield-alt"></i>
            <span>Админ панель</span>
        </div>
    </div>
    
    <div class="sidebar-menu">
        <div class="menu-section">
            <div class="menu-title">Основное</div>
            <ul class="menu-list">
                <li class="menu-item <?= $current_page === 'index.php' ? 'active' : '' ?>">
                    <a href="../dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Главная панель</span>
                    </a>
                </li>
                <li class="menu-item <?= $current_page === 'users.php' ? 'active' : '' ?>">
                    <a href="users.php">
                        <i class="fas fa-users"></i>
                        <span>Пользователи</span>
                        <span class="badge" id="usersCount"></span>
                    </a>
                </li>
                <li class="menu-item <?= $current_page === 'reports.php' ? 'active' : '' ?>">
                    <a href="reports.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Отчеты</span>
                    </a>
                </li>
                <li class="menu-item <?= $current_page === 'settings.php' ? 'active' : '' ?>">
                    <a href="settings.php">
                        <i class="fas fa-cogs"></i>
                        <span>Настройки</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="menu-section">
            <div class="menu-title">Управление</div>
            <ul class="menu-list">
                <li class="menu-item">
                    <a href="../notifications.php">
                        <i class="fas fa-bell"></i>
                        <span>Уведомления</span>
                        <span class="badge" id="notificationsCount"></span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="../messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Сообщения</span>
                        <span class="badge" id="messagesCount"></span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="../calendar.php">
                        <i class="fas fa-calendar"></i>
                        <span>Календарь</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="menu-section">
            <div class="menu-title">Быстрые действия</div>
            <ul class="menu-list">
                <li class="menu-item">
                    <a href="#" onclick="showCreateUserModal()">
                        <i class="fas fa-user-plus"></i>
                        <span>Добавить пользователя</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="#" onclick="showMassNotificationModal()">
                        <i class="fas fa-bullhorn"></i>
                        <span>Массовое уведомление</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="#" onclick="createReport()">
                        <i class="fas fa-file-alt"></i>
                        <span>Создать отчет</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="#" onclick="backupDatabase()">
                        <i class="fas fa-database"></i>
                        <span>Резервная копия</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="#" onclick="clearCache()">
                        <i class="fas fa-broom"></i>
                        <span>Очистить кеш</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <?php if (isset($user['avatar']) && $user['avatar']): ?>
                    <img src="<?= clean($user['avatar']) ?>" alt="Avatar">
                <?php else: ?>
                    <div class="avatar-placeholder">
                        <i class="fas fa-user-shield"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="user-details">
                <div class="user-name"><?= clean($user['first_name'] . ' ' . $user['last_name']) ?></div>
                <div class="user-role">Администратор</div>
            </div>
        </div>
        <div class="sidebar-actions">
            <a href="../profile.php" class="action-btn" title="Профиль">
                <i class="fas fa-user"></i>
            </a>
            <a href="../auth/logout.php" class="action-btn" title="Выход">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</nav>

<!-- Модальное окно массового уведомления -->
<div class="modal fade" id="massNotificationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-bullhorn me-2"></i>Массовое уведомление
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="massNotificationForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Заголовок *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Сообщение *</label>
                        <textarea name="message" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Получатели</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="recipients" value="all" id="recipientsAll" checked>
                            <label class="form-check-label" for="recipientsAll">
                                Все пользователи
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="recipients" value="active" id="recipientsActive">
                            <label class="form-check-label" for="recipientsActive">
                                Только активные пользователи
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="recipients" value="role" id="recipientsRole">
                            <label class="form-check-label" for="recipientsRole">
                                По роли
                            </label>
                        </div>
                    </div>
                    <div class="mb-3" id="roleSelect" style="display: none;">
                        <label class="form-label">Выберите роль</label>
                        <select name="role_id" class="form-select">
                            <option value="">Выберите роль</option>
                            <?php
                            $db = new Database();
                            $pdo = $db->getPDO();
                            $stmt = $pdo->query("SELECT * FROM roles ORDER BY name");
                            $roles = $stmt->fetchAll();
                            foreach ($roles as $role):
                            ?>
                            <option value="<?= $role['id'] ?>"><?= clean($role['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Тип уведомления</label>
                        <select name="type" class="form-select">
                            <option value="info">Информация</option>
                            <option value="warning">Предупреждение</option>
                            <option value="success">Успех</option>
                            <option value="error">Ошибка</option>
                        </select>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="send_email" id="sendEmail">
                        <label class="form-check-label" for="sendEmail">
                            Отправить также по email
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Отправить уведомление
                    </button>
                </div>
            </form>
        </div>
    </div>
</div> 
<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$action = $_GET['action'] ?? 'list';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        $username = clean($_POST['username'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $first_name = clean($_POST['first_name'] ?? '');
        $last_name = clean($_POST['last_name'] ?? '');
        $role_id = (int)($_POST['role_id'] ?? 2);
        $department = clean($_POST['department'] ?? '');
        $position = clean($_POST['position'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        
        if (!empty($username) && !empty($email) && !empty($password) && !empty($first_name) && !empty($last_name)) {
            if (validateEmail($email)) {
                $db = new Database();
                $pdo = $db->getPDO();
                
                // Проверяем уникальность username и email
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                
                if (!$stmt->fetch()) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, department, position, phone) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    if ($stmt->execute([$username, $email, $password_hash, $first_name, $last_name, $role_id, $department, $position, $phone])) {
                        $success = 'Пользователь успешно создан!';
                        logActivity('user_created', 'users', $pdo->lastInsertId());
                    } else {
                        $error = 'Ошибка при создании пользователя';
                    }
                } else {
                    $error = 'Пользователь с таким логином или email уже существует';
                }
            } else {
                $error = 'Некорректный email адрес';
            }
        } else {
            $error = 'Заполните все обязательные поля';
        }
    }
    
    if ($action === 'update') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $first_name = clean($_POST['first_name'] ?? '');
        $last_name = clean($_POST['last_name'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $role_id = (int)($_POST['role_id'] ?? 2);
        $department = clean($_POST['department'] ?? '');
        $position = clean($_POST['position'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $is_active = isset($_POST['is_active']);
        
        if ($user_id > 0 && !empty($first_name) && !empty($last_name) && !empty($email)) {
            $db = new Database();
            $pdo = $db->getPDO();
            
            $stmt = $pdo->prepare("
                UPDATE users 
                SET first_name = ?, last_name = ?, email = ?, role_id = ?, department = ?, position = ?, phone = ?, is_active = ?
                WHERE id = ?
            ");
            
            if ($stmt->execute([$first_name, $last_name, $email, $role_id, $department, $position, $phone, $is_active, $user_id])) {
                $success = 'Пользователь успешно обновлен!';
                logActivity('user_updated', 'users', $user_id);
            } else {
                $error = 'Ошибка при обновлении пользователя';
            }
        }
    }
    
    if ($action === 'delete') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        
        if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
            $db = new Database();
            $pdo = $db->getPDO();
            
            $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                $success = 'Пользователь деактивирован!';
                logActivity('user_deactivated', 'users', $user_id);
            } else {
                $error = 'Ошибка при деактивации пользователя';
            }
        }
    }
}

// Получение данных
$db = new Database();
$pdo = $db->getPDO();

// Получение ролей
$stmt = $pdo->query("SELECT * FROM roles ORDER BY name");
$roles = $stmt->fetchAll();

// Получение пользователей
$page = (int)($_GET['page'] ?? 1);
$limit = 15;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$whereClause = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $whereClause .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params = array_fill(0, 4, $searchTerm);
}

if (!empty($role_filter)) {
    $whereClause .= " AND u.role_id = ?";
    $params[] = (int)$role_filter;
}

$stmt = $pdo->prepare("
    SELECT u.*, r.name as role_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    $whereClause
    ORDER BY u.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Подсчет общего количества
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users u $whereClause");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Статистика
$stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
        SUM(CASE WHEN role_id = 1 THEN 1 ELSE 0 END) as admin_users,
        SUM(CASE WHEN last_login > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as recent_users
    FROM users
");
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление пользователями - Админ панель</title>
    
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
                <h2><i class="fas fa-users me-2"></i>Управление пользователями</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                    <i class="fas fa-plus me-2"></i>Добавить пользователя
                </button>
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
            
            <!-- Статистика -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-primary">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?= $stats['total_users'] ?></h3>
                            <span>Всего пользователей</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-success">
                        <div class="stats-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?= $stats['active_users'] ?></h3>
                            <span>Активных</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-warning">
                        <div class="stats-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?= $stats['admin_users'] ?></h3>
                            <span>Администраторов</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card stats-info">
                        <div class="stats-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?= $stats['recent_users'] ?></h3>
                            <span>Активных за месяц</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Фильтры -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Поиск</label>
                            <input type="text" name="search" class="form-control" placeholder="Имя, email, логин..." 
                                   value="<?= clean($search) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Роль</label>
                            <select name="role" class="form-select">
                                <option value="">Все роли</option>
                                <?php foreach ($roles as $role): ?>
                                <option value="<?= $role['id'] ?>" <?= $role_filter == $role['id'] ? 'selected' : '' ?>>
                                    <?= clean($role['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-search me-1"></i>Поиск
                            </button>
                            <a href="users.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Сбросить
                            </a>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-success" onclick="exportUsers()">
                                <i class="fas fa-download me-1"></i>Экспорт
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Таблица пользователей -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Пользователь</th>
                                    <th>Email</th>
                                    <th>Роль</th>
                                    <th>Отдел</th>
                                    <th>Статус</th>
                                    <th>Последний вход</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-users text-muted mb-2" style="font-size: 3rem;"></i>
                                        <p class="text-muted">Пользователи не найдены</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($users as $u): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-3">
                                                <?php if ($u['avatar']): ?>
                                                <img src="<?= clean($u['avatar']) ?>" alt="Avatar">
                                                <?php else: ?>
                                                <div class="avatar-placeholder">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-0"><?= clean($u['first_name'] . ' ' . $u['last_name']) ?></h6>
                                                <small class="text-muted">@<?= clean($u['username']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= clean($u['email']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $u['role_id'] == 1 ? 'danger' : ($u['role_id'] == 3 ? 'warning' : 'primary') ?>">
                                            <?= clean($u['role_name']) ?>
                                        </span>
                                    </td>
                                    <td><?= clean($u['department'] ?: 'Не указан') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $u['is_active'] ? 'success' : 'secondary' ?>">
                                            <?= $u['is_active'] ? 'Активен' : 'Неактивен' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $u['last_login'] ? timeAgo($u['last_login']) : 'Никогда' ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" onclick="editUser(<?= $u['id'] ?>)" 
                                                    title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                            <button class="btn btn-outline-danger" onclick="deleteUser(<?= $u['id'] ?>)" 
                                                    title="Деактивировать">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Пагинация -->
                    <?php if ($totalPages > 1): ?>
                    <nav class="mt-3">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($role_filter) ? '&role=' . $role_filter : '' ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Модальное окно создания пользователя -->
    <div class="modal fade" id="createUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Добавить пользователя
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="?action=create">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Имя *</label>
                                    <input type="text" name="first_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Фамилия *</label>
                                    <input type="text" name="last_name" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Логин *</label>
                                    <input type="text" name="username" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Пароль *</label>
                            <input type="password" name="password" class="form-control" minlength="6" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Роль</label>
                                    <select name="role_id" class="form-select">
                                        <?php foreach ($roles as $role): ?>
                                        <option value="<?= $role['id'] ?>" <?= $role['id'] == 2 ? 'selected' : '' ?>>
                                            <?= clean($role['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Телефон</label>
                                    <input type="tel" name="phone" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Отдел</label>
                                    <input type="text" name="department" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Должность</label>
                                    <input type="text" name="position" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Создать пользователя
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Модальное окно редактирования пользователя -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-edit me-2"></i>Редактировать пользователя
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="?action=update" id="editUserForm">
                    <input type="hidden" name="user_id" id="editUserId">
                    <div class="modal-body" id="editUserBody">
                        <!-- Содержимое загружается через AJAX -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Сохранить изменения
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin-users.js"></script>
</body>
</html>
<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();
$action = $_GET['action'] ?? 'view';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'update') {
        $first_name = clean($_POST['first_name'] ?? '');
        $last_name = clean($_POST['last_name'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $department = clean($_POST['department'] ?? '');
        $position = clean($_POST['position'] ?? '');
        
        if (!empty($first_name) && !empty($last_name) && !empty($email)) {
            if (validateEmail($email)) {
                $db = new Database();
                $pdo = $db->getPDO();
                
                // Проверяем уникальность email
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $_SESSION['user_id']]);
                
                if (!$stmt->fetch()) {
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET first_name = ?, last_name = ?, email = ?, phone = ?, department = ?, position = ?
                        WHERE id = ?
                    ");
                    
                    if ($stmt->execute([$first_name, $last_name, $email, $phone, $department, $position, $_SESSION['user_id']])) {
                        $success = 'Профиль успешно обновлен!';
                        $_SESSION['full_name'] = $first_name . ' ' . $last_name;
                        logActivity('profile_updated');
                        
                        // Обновляем данные пользователя
                        $user = getCurrentUser();
                    } else {
                        $error = 'Ошибка при обновлении профиля';
                    }
                } else {
                    $error = 'Пользователь с таким email уже существует';
                }
            } else {
                $error = 'Некорректный email адрес';
            }
        } else {
            $error = 'Заполните все обязательные поля';
        }
    }
    
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
            if (password_verify($current_password, $user['password_hash'])) {
                if ($new_password === $confirm_password) {
                    if (strlen($new_password) >= 6) {
                        $db = new Database();
                        $pdo = $db->getPDO();
                        
                        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                        
                        if ($stmt->execute([$new_hash, $_SESSION['user_id']])) {
                            $success = 'Пароль успешно изменен!';
                            logActivity('password_changed');
                        } else {
                            $error = 'Ошибка при изменении пароля';
                        }
                    } else {
                        $error = 'Пароль должен содержать минимум 6 символов';
                    }
                } else {
                    $error = 'Пароли не совпадают';
                }
            } else {
                $error = 'Неверный текущий пароль';
            }
        } else {
            $error = 'Заполните все поля';
        }
    }
}

// Получение статистики активности пользователя
$db = new Database();
$pdo = $db->getPDO();

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_logins,
        MAX(created_at) as last_activity
    FROM activity_logs 
    WHERE user_id = ? AND action = 'user_login'
");
$stmt->execute([$_SESSION['user_id']]);
$activity_stats = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT COUNT(*) as sent_messages 
    FROM messages 
    WHERE sender_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$message_stats = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT COUNT(*) as created_events 
    FROM events 
    WHERE organizer_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$event_stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - Система информирования персонала</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
</head>
<body class="dashboard-page">
    <?php include 'includes/sidebar.php'; ?>
    
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user me-2"></i>Профиль пользователя</h2>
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
            
            <div class="row">
                <!-- Основная информация -->
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-user-edit me-2"></i>Личная информация</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="?action=update">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Имя *</label>
                                            <input type="text" name="first_name" class="form-control" 
                                                   value="<?= clean($user['first_name']) ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Фамилия *</label>
                                            <input type="text" name="last_name" class="form-control" 
                                                   value="<?= clean($user['last_name']) ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-control" 
                                           value="<?= clean($user['email']) ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Телефон</label>
                                    <input type="tel" name="phone" class="form-control" 
                                           value="<?= clean($user['phone']) ?>">
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Отдел</label>
                                            <input type="text" name="department" class="form-control" 
                                                   value="<?= clean($user['department']) ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Должность</label>
                                            <input type="text" name="position" class="form-control" 
                                                   value="<?= clean($user['position']) ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Сохранить изменения
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Изменение пароля -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-lock me-2"></i>Изменение пароля</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="?action=change_password">
                                <div class="mb-3">
                                    <label class="form-label">Текущий пароль *</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Новый пароль *</label>
                                    <input type="password" name="new_password" class="form-control" 
                                           minlength="6" required>
                                    <div class="form-text">Минимум 6 символов</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Подтверждение нового пароля *</label>
                                    <input type="password" name="confirm_password" class="form-control" 
                                           minlength="6" required>
                                </div>
                                
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-key me-2"></i>Изменить пароль
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Боковая панель -->
                <div class="col-lg-4">
                    <!-- Информация о пользователе -->
                    <div class="card mb-4">
                        <div class="card-body text-center">
                            <div class="user-avatar-large mb-3">
                                <?php if ($user['avatar']): ?>
                                <img src="<?= clean($user['avatar']) ?>" alt="Avatar" class="rounded-circle" width="100" height="100">
                                <?php else: ?>
                                <div class="avatar-placeholder-large">
                                    <i class="fas fa-user"></i>
                                </div>
                                <?php endif; ?>
                            </div>
                            <h4><?= clean($user['first_name'] . ' ' . $user['last_name']) ?></h4>
                            <p class="text-muted"><?= clean($user['email']) ?></p>
                            
                            <div class="row text-center mt-3">
                                <div class="col-4">
                                    <div class="profile-stat">
                                        <h5><?= $activity_stats['total_logins'] ?></h5>
                                        <small>Входов</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="profile-stat">
                                        <h5><?= $message_stats['sent_messages'] ?></h5>
                                        <small>Сообщений</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="profile-stat">
                                        <h5><?= $event_stats['created_events'] ?></h5>
                                        <small>Событий</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Информация об учетной записи -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-info-circle me-2"></i>Информация об учетной записи</h5>
                        </div>
                        <div class="card-body">
                            <div class="account-info">
                                <div class="info-item">
                                    <strong>Роль:</strong>
                                    <span class="badge bg-primary"><?= ucfirst($user['role_name']) ?></span>
                                </div>
                                <div class="info-item">
                                    <strong>Статус:</strong>
                                    <span class="badge bg-success">Активен</span>
                                </div>
                                <div class="info-item">
                                    <strong>Дата регистрации:</strong>
                                    <small><?= date('d.m.Y', strtotime($user['created_at'])) ?></small>
                                </div>
                                <div class="info-item">
                                    <strong>Последний вход:</strong>
                                    <small><?= $user['last_login'] ? timeAgo($user['last_login']) : 'Никогда' ?></small>
                                </div>
                                <?php if ($activity_stats['last_activity']): ?>
                                <div class="info-item">
                                    <strong>Последняя активность:</strong>
                                    <small><?= timeAgo($activity_stats['last_activity']) ?></small>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Валидация формы смены пароля
        document.querySelector('form[action="?action=change_password"]').addEventListener('submit', function(e) {
            const newPassword = document.querySelector('input[name="new_password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Пароли не совпадают!');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Пароль должен содержать минимум 6 символов!');
                return false;
            }
        });
        
        // Подтверждение изменения пароля
        document.querySelector('button[type="submit"]:last-of-type').addEventListener('click', function(e) {
            if (!confirm('Вы уверены, что хотите изменить пароль?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html> 
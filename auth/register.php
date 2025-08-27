<?php
require_once '../includes/functions.php';

// Если пользователь уже авторизован, перенаправляем его
if (isLoggedIn()) {
    redirect('../dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = clean($_POST['first_name'] ?? '');
    $last_name = clean($_POST['last_name'] ?? '');
    $department = clean($_POST['department'] ?? '');
    $position = clean($_POST['position'] ?? '');
    
    // Валидация
    if (empty($username) || empty($email) || empty($password) || empty($first_name) || empty($last_name)) {
        $error = 'Заполните все обязательные поля';
    } elseif (!validateEmail($email)) {
        $error = 'Некорректный email адрес';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } else {
        $db = new Database();
        $pdo = $db->getPDO();
        
        // Проверяем уникальность username и email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким логином или email уже существует';
        } else {
            // Создаем нового пользователя
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password_hash, first_name, last_name, department, position, role_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 2)
            ");
            
            if ($stmt->execute([$username, $email, $password_hash, $first_name, $last_name, $department, $position])) {
                $success = 'Регистрация успешна! Теперь вы можете войти в систему';
                
                // Очищаем поля
                $username = $email = $first_name = $last_name = $department = $position = '';
            } else {
                $error = 'Ошибка при создании аккаунта';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Система информирования персонала</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/auth.css" rel="stylesheet">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-background">
            <div class="floating-shapes">
                <div class="shape shape-1"></div>
                <div class="shape shape-2"></div>
                <div class="shape shape-3"></div>
                <div class="shape shape-4"></div>
            </div>
        </div>
        
        <div class="container-fluid h-100">
            <div class="row h-100 justify-content-center align-items-center">
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="auth-card">
                        <div class="auth-header text-center mb-4">
                            <div class="auth-logo">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <h2 class="auth-title">Создать аккаунт</h2>
                            <p class="auth-subtitle">Присоединяйтесь к системе информирования персонала</p>
                        </div>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?= $success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="auth-form">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="first_name" class="form-label">
                                            <i class="fas fa-user me-2"></i>Имя *
                                        </label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" 
                                               value="<?= clean($_POST['first_name'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="last_name" class="form-label">
                                            <i class="fas fa-user me-2"></i>Фамилия *
                                        </label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" 
                                               value="<?= clean($_POST['last_name'] ?? '') ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    <i class="fas fa-at me-2"></i>Логин *
                                </label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?= clean($_POST['username'] ?? '') ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">
                                    <i class="fas fa-envelope me-2"></i>Email *
                                </label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= clean($_POST['email'] ?? '') ?>" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">
                                            <i class="fas fa-lock me-2"></i>Пароль *
                                        </label>
                                        <div class="password-input">
                                            <input type="password" class="form-control" id="password" name="password" required>
                                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">
                                            <i class="fas fa-lock me-2"></i>Повторите пароль *
                                        </label>
                                        <div class="password-input">
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="department" class="form-label">
                                            <i class="fas fa-building me-2"></i>Отдел
                                        </label>
                                        <select class="form-select" id="department" name="department">
                                            <option value="">Выберите отдел</option>
                                            <option value="IT отдел" <?= ($_POST['department'] ?? '') === 'IT отдел' ? 'selected' : '' ?>>IT отдел</option>
                                            <option value="HR отдел" <?= ($_POST['department'] ?? '') === 'HR отдел' ? 'selected' : '' ?>>HR отдел</option>
                                            <option value="Бухгалтерия" <?= ($_POST['department'] ?? '') === 'Бухгалтерия' ? 'selected' : '' ?>>Бухгалтерия</option>
                                            <option value="Продажи" <?= ($_POST['department'] ?? '') === 'Продажи' ? 'selected' : '' ?>>Продажи</option>
                                            <option value="Маркетинг" <?= ($_POST['department'] ?? '') === 'Маркетинг' ? 'selected' : '' ?>>Маркетинг</option>
                                            <option value="Производство" <?= ($_POST['department'] ?? '') === 'Производство' ? 'selected' : '' ?>>Производство</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="position" class="form-label">
                                            <i class="fas fa-briefcase me-2"></i>Должность
                                        </label>
                                        <input type="text" class="form-control" id="position" name="position" 
                                               value="<?= clean($_POST['position'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        Я соглашаюсь с <a href="#" class="auth-link">условиями использования</a> и 
                                        <a href="#" class="auth-link">политикой конфиденциальности</a>
                                    </label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-user-plus me-2"></i>Создать аккаунт
                                <span class="btn-loading d-none">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </span>
                            </button>
                        </form>
                        
                        <div class="auth-links text-center">
                            <span class="text-muted">Уже есть аккаунт?</span>
                            <a href="login.php" class="auth-link">
                                <i class="fas fa-sign-in-alt me-1"></i>Войти
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/auth.js"></script>
</body>
</html> 